<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/nav.php';
$pdo = get_db();
require_auth();

$products = get_products($pdo, true);
$productsById = [];
foreach ($products as $p) {
    $productsById[(int)$p['product_id']] = $p;
}

$activeTaxPercent = get_tax_percent($pdo);
$canDelete = has_role(['admin', 'manager']);

$flash = '';
$error = '';

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'saved') {
        $flash = 'Sales record saved successfully.';
    } elseif ($_GET['msg'] === 'deleted') {
        $flash = 'Sales record deleted and stock restored.';
    } elseif ($_GET['msg'] === 'missing') {
        $error = 'Record no longer exists.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $recordId = (int)($_POST['customer_id'] ?? 0);

    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif ($action === 'save') {
        $customerName = trim($_POST['customer_name'] ?? '');
        $postedQty = [];
        foreach (($_POST['qty'] ?? []) as $pid => $val) {
            $postedQty[(int)$pid] = max(0, min(MAX_ITEM_QTY, (int)$val));
        }

        $bill = calculate_dynamic_bill($products, $postedQty, $activeTaxPercent);

        if ($customerName === '') {
            $error = 'Please enter Customer Name before saving.';
        } elseif ($bill['sub_total'] <= 0) {
            $error = 'Please add at least one item before saving.';
        } else {
            // Check stock availability considering existing quantities if updating
            $oldItems = [];
            if ($recordId > 0) {
                $stOld = $pdo->prepare("SELECT product_id, quantity FROM sale_items WHERE sale_id = ?");
                $stOld->execute([$recordId]);
                foreach ($stOld->fetchAll() as $row) {
                    $oldItems[(int)$row['product_id']] = (int)$row['quantity'];
                }
            }

            foreach ($bill['lines'] as $line) {
                $pid = $line['product_id'];
                $avail = (int)$productsById[$pid]['stock_qty'] + ($oldItems[$pid] ?? 0);
                if ($line['quantity'] > $avail) {
                    $error = 'Insufficient stock for ' . $line['item_name'] . ' (Available: ' . $avail . ').';
                    break;
                }
            }

            if ($error === '') {
                $saleDate = date('d-m-Y H:i:s');
                $legacyCols = [
                    'fish' => 0, 'cheese_burger' => 0, 'ham_burger' => 0, 'filet_meal' => 0,
                    'burger_meal' => 0, 'chicken_burger' => 0, 'chicken_legend' => 0, 'chicken_nuggets' => 0,
                    'tea' => 0, 'coffee' => 0, 'orange' => 0, 'cola' => 0, 'ice_tea' => 0,
                ];
                foreach ($bill['lines'] as $line) {
                    if (!empty($line['slug']) && array_key_exists($line['slug'], $legacyCols)) {
                        $legacyCols[$line['slug']] = $line['quantity'];
                    }
                }

                $pdo->beginTransaction();
                try {
                    if ($recordId > 0) {
                        $stmt = $pdo->prepare("
                            UPDATE sales SET
                                customer_name = ?,
                                fish = ?, cheese_burger = ?, ham_burger = ?, filet_meal = ?, burger_meal = ?,
                                chicken_burger = ?, chicken_legend = ?, chicken_nuggets = ?,
                                tea = ?, coffee = ?, orange = ?, cola = ?, ice_tea = ?,
                                cost_of_drinks = ?, cost_of_meal = ?, sub_total = ?, tax_rate = ?, tax = ?, total = ?,
                                sale_date = ?
                            WHERE customer_id = ?
                        ");
                        $stmt->execute([
                            $customerName,
                            $legacyCols['fish'], $legacyCols['cheese_burger'], $legacyCols['ham_burger'],
                            $legacyCols['filet_meal'], $legacyCols['burger_meal'], $legacyCols['chicken_burger'],
                            $legacyCols['chicken_legend'], $legacyCols['chicken_nuggets'],
                            $legacyCols['tea'], $legacyCols['coffee'], $legacyCols['orange'],
                            $legacyCols['cola'], $legacyCols['ice_tea'],
                            $bill['cost_of_drinks'], $bill['cost_of_meal'], $bill['sub_total'],
                            $bill['tax_rate'], $bill['tax'], $bill['total'],
                            $saleDate,
                            $recordId,
                        ]);

                        if ($stmt->rowCount() === 0) {
                            $pdo->rollBack();
                            header('Location: pos.php?new=1&msg=missing');
                            exit;
                        }

                        // Restore old stock then deduct new stock
                        $stRestore = $pdo->prepare("UPDATE products SET stock_qty = stock_qty + ? WHERE product_id = ?");
                        foreach ($oldItems as $oldPid => $oldQty) {
                            $stRestore->execute([$oldQty, $oldPid]);
                        }
                        $pdo->prepare("DELETE FROM sale_items WHERE sale_id = ?")->execute([$recordId]);
                        $savedId = $recordId;
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO sales (
                                customer_name, fish, cheese_burger, ham_burger, filet_meal, burger_meal,
                                chicken_burger, chicken_legend, chicken_nuggets,
                                tea, coffee, orange, cola, ice_tea,
                                cost_of_drinks, cost_of_meal, sub_total, tax_rate, tax, total,
                                order_source, created_by, sale_date
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'POS', ?, ?)
                        ");
                        $stmt->execute([
                            $customerName,
                            $legacyCols['fish'], $legacyCols['cheese_burger'], $legacyCols['ham_burger'],
                            $legacyCols['filet_meal'], $legacyCols['burger_meal'], $legacyCols['chicken_burger'],
                            $legacyCols['chicken_legend'], $legacyCols['chicken_nuggets'],
                            $legacyCols['tea'], $legacyCols['coffee'], $legacyCols['orange'],
                            $legacyCols['cola'], $legacyCols['ice_tea'],
                            $bill['cost_of_drinks'], $bill['cost_of_meal'], $bill['sub_total'],
                            $bill['tax_rate'], $bill['tax'], $bill['total'],
                            $_SESSION['rms_user'],
                            $saleDate,
                        ]);
                        $savedId = (int)$pdo->lastInsertId();
                    }

                    $insItem = $pdo->prepare("
                        INSERT INTO sale_items (sale_id, product_id, item_name, category, quantity, unit_price, line_total)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stDeduct = $pdo->prepare("UPDATE products SET stock_qty = MAX(0, stock_qty - ?) WHERE product_id = ?");
                    foreach ($bill['lines'] as $line) {
                        $insItem->execute([
                            $savedId,
                            $line['product_id'],
                            $line['item_name'],
                            $line['category'],
                            $line['quantity'],
                            $line['unit_price'],
                            $line['line_total'],
                        ]);
                        $stDeduct->execute([$line['quantity'], $line['product_id']]);
                    }

                    $pdo->commit();
                    header('Location: pos.php?id=' . $savedId . '&msg=saved');
                    exit;
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = 'Failed to save order: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'delete' && $recordId > 0) {
        if (!$canDelete) {
            $error = 'Only Admin or Manager roles can delete sales records.';
        } else {
            $pdo->beginTransaction();
            try {
                $stOld = $pdo->prepare("SELECT product_id, quantity FROM sale_items WHERE sale_id = ?");
                $stOld->execute([$recordId]);
                $oldRows = $stOld->fetchAll();

                $delStmt = $pdo->prepare("DELETE FROM sales WHERE customer_id = ?");
                $delStmt->execute([$recordId]);
                if ($delStmt->rowCount() === 0) {
                    $pdo->rollBack();
                    header('Location: pos.php?new=1&msg=missing');
                    exit;
                }

                $stRestore = $pdo->prepare("UPDATE products SET stock_qty = stock_qty + ? WHERE product_id = ?");
                foreach ($oldRows as $row) {
                    $stRestore->execute([(int)$row['quantity'], (int)$row['product_id']]);
                }

                $pdo->commit();
                header('Location: pos.php?new=1&msg=deleted');
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Failed to delete order.';
            }
        }
    }
}

// Fetch all record IDs for Previous / Next navigation
$allIds = array_map('intval', $pdo->query("SELECT customer_id FROM sales ORDER BY customer_id ASC")->fetchAll(PDO::FETCH_COLUMN));

$currentRecord = null;
$requestedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($requestedId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM sales WHERE customer_id = ? LIMIT 1");
    $stmt->execute([$requestedId]);
    $currentRecord = $stmt->fetch() ?: null;
    if ($currentRecord === null && !isset($_GET['msg'])) {
        $error = 'Requested sales record was not found.';
    }
}

$prevId = null;
$nextId = null;
if ($currentRecord !== null) {
    $idx = array_search((int)$currentRecord['customer_id'], $allIds, true);
    if ($idx !== false) {
        if ($idx > 0) {
            $prevId = $allIds[$idx - 1];
        }
        if ($idx < count($allIds) - 1) {
            $nextId = $allIds[$idx + 1];
        }
    }
} elseif (!empty($allIds)) {
    $prevId = end($allIds);
}

$customerIdDisplay = $currentRecord ? (string)$currentRecord['customer_id'] : '(New)';
$customerIdHidden = $currentRecord ? (int)$currentRecord['customer_id'] : 0;
$customerNameVal = $_POST['customer_name'] ?? ($currentRecord['customer_name'] ?? '');
$saleDateVal = $currentRecord['sale_date'] ?? date('d-m-Y H:i:s');
$displayTaxPercent = $currentRecord ? (float)$currentRecord['tax_rate'] : $activeTaxPercent;

// Map quantities for each active product
$itemValues = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qty'])) {
    foreach ($products as $p) {
        $pid = (int)$p['product_id'];
        $itemValues[$pid] = max(0, min(MAX_ITEM_QTY, (int)($_POST['qty'][$pid] ?? 0)));
    }
} elseif ($currentRecord !== null) {
    $stItems = $pdo->prepare("SELECT product_id, quantity FROM sale_items WHERE sale_id = ?");
    $stItems->execute([$customerIdHidden]);
    foreach ($stItems->fetchAll() as $row) {
        $itemValues[(int)$row['product_id']] = (int)$row['quantity'];
    }
}

if ($currentRecord !== null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $billDrinks = (float)$currentRecord['cost_of_drinks'];
    $billMeal = (float)$currentRecord['cost_of_meal'];
    $billSubTotal = (float)$currentRecord['sub_total'];
    $billTax = (float)$currentRecord['tax'];
    $billTotal = (float)$currentRecord['total'];
} else {
    $calc = calculate_dynamic_bill($products, $itemValues, $displayTaxPercent);
    $billDrinks = $calc['cost_of_drinks'];
    $billMeal = $calc['cost_of_meal'];
    $billSubTotal = $calc['sub_total'];
    $billTax = $calc['tax'];
    $billTotal = $calc['total'];
}

$foodProducts = array_values(array_filter($products, fn($p) => $p['category'] === 'Food'));
$drinkProducts = array_values(array_filter($products, fn($p) => $p['category'] === 'Drinks'));
$lowStockItems = array_values(array_filter($products, fn($p) => (int)$p['stock_qty'] <= (int)$p['low_stock_threshold']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Billing — Restaurant Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="pos-wrapper">
    <?php render_pos_ribbon($pdo, 'pos'); ?>

    <main class="pos-board">
        <?php if (!empty($lowStockItems)): ?>
            <div class="alert-warn">
                Low Stock Alert:
                <?php
                $names = array_map(fn($i) => htmlspecialchars($i['name']) . ' (' . (int)$i['stock_qty'] . ' left)', $lowStockItems);
                echo implode(', ', $names);
                ?>
            </div>
        <?php endif; ?>

        <?php if ($flash !== ''): ?>
            <div class="alert-ok"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form id="posForm" method="post" action="pos.php<?= $customerIdHidden > 0 ? '?id=' . $customerIdHidden : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="customer_id" value="<?= $customerIdHidden ?>">
            <input type="hidden" id="formAction" name="action" value="save">

            <div class="pos-top-bar">
                <div class="pos-customer-inputs">
                    <label for="customer_name" class="pos-tag">CUSTOMER NAME</label>
                    <input type="text" id="customer_name" name="customer_name" class="pos-input-light"
                           value="<?= htmlspecialchars($customerNameVal) ?>" placeholder="Enter customer name">
                    <span class="pos-tag pos-tag-green">CUSTOMER ID</span>
                    <input type="text" class="pos-input-light" style="width:95px; text-align:center;"
                           value="<?= htmlspecialchars($customerIdDisplay) ?>" readonly>
                </div>
                <div style="font-size:13px; color:#d7ccb8;">
                    Saved Records: <strong><?= count($allIds) ?></strong>
                    <?php if ($currentRecord): ?>
                        | Source: <strong><?= htmlspecialchars($currentRecord['order_source'] ?? 'POS') ?></strong>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pos-grid">
                <div class="pos-actions-col">
                    <button type="submit" onclick="document.getElementById('formAction').value='save';" class="pos-btn">Save</button>
                    <a href="pos.php?new=1" class="pos-btn">New Sales</a>
                    <?php if ($nextId !== null): ?>
                        <a href="pos.php?id=<?= $nextId ?>" class="pos-btn">Next Record</a>
                    <?php else: ?>
                        <button type="button" class="pos-btn" disabled style="opacity:0.45; cursor:not-allowed;">Next Record</button>
                    <?php endif; ?>

                    <?php if ($prevId !== null): ?>
                        <a href="pos.php?id=<?= $prevId ?>" class="pos-btn">Previous Record</a>
                    <?php else: ?>
                        <button type="button" class="pos-btn" disabled style="opacity:0.45; cursor:not-allowed;">Previous Record</button>
                    <?php endif; ?>

                    <?php if ($customerIdHidden > 0 && $canDelete): ?>
                        <button type="submit" class="pos-btn"
                                onclick="if(!confirm('Delete this saved sales record?')) return false; document.getElementById('formAction').value='delete';">Delete</button>
                    <?php elseif ($customerIdHidden > 0): ?>
                        <button type="button" class="pos-btn" disabled title="Admin/Manager only" style="opacity:0.45; cursor:not-allowed;">Delete (Admin)</button>
                    <?php else: ?>
                        <button type="button" class="pos-btn" disabled style="opacity:0.45; cursor:not-allowed;">Delete</button>
                    <?php endif; ?>

                    <button type="button" id="btnUndo" class="pos-btn">Undo</button>
                    <button type="button" id="btnEnableRibbon" class="pos-btn pos-btn-secondary">Enable Ribbon</button>
                    <button type="button" id="btnDisableRibbon" class="pos-btn pos-btn-secondary">Disable Ribbon</button>
                    <a href="customers.php" class="pos-btn">CUSTOMER DETAIL</a>
                    <?php if ($customerIdHidden > 0): ?>
                        <a href="receipt.php?id=<?= $customerIdHidden ?>" target="_blank" class="pos-btn pos-btn-secondary">Print Receipt</a>
                    <?php endif; ?>
                </div>

                <div>
                    <h2 class="pos-section-title">Food Menu (<?= count($foodProducts) ?>)</h2>
                    <?php foreach ($foodProducts as $item): ?>
                        <?php $pid = (int)$item['product_id']; $qty = $itemValues[$pid] ?? 0; ?>
                        <div class="pos-item-row">
                            <label class="pos-item-label" for="qty_<?= $pid ?>">
                                <span><?= htmlspecialchars($item['name']) ?></span>
                                <span class="pos-item-price">₹<?= number_format((float)$item['unit_price'], 0) ?> · <?= (int)$item['stock_qty'] ?> stk</span>
                            </label>
                            <input type="text" inputmode="numeric" id="qty_<?= $pid ?>" name="qty[<?= $pid ?>]"
                                   class="pos-qty-input item-qty" data-group="meals" data-price="<?= (float)$item['unit_price'] ?>"
                                   value="<?= $qty > 0 ? $qty : '' ?>" placeholder="0">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div>
                    <h2 class="pos-section-title">Drinks Menu (<?= count($drinkProducts) ?>)</h2>
                    <?php foreach ($drinkProducts as $item): ?>
                        <?php $pid = (int)$item['product_id']; $qty = $itemValues[$pid] ?? 0; ?>
                        <div class="pos-item-row">
                            <label class="pos-item-label" for="qty_<?= $pid ?>">
                                <span><?= htmlspecialchars($item['name']) ?></span>
                                <span class="pos-item-price">₹<?= number_format((float)$item['unit_price'], 0) ?> · <?= (int)$item['stock_qty'] ?> stk</span>
                            </label>
                            <input type="text" inputmode="numeric" id="qty_<?= $pid ?>" name="qty[<?= $pid ?>]"
                                   class="pos-qty-input item-qty" data-group="drinks" data-price="<?= (float)$item['unit_price'] ?>"
                                   value="<?= $qty > 0 ? $qty : '' ?>" placeholder="0">
                        </div>
                    <?php endforeach; ?>

                    <div class="pos-summary-box">
                        <div class="pos-summary-row">
                            <div class="pos-item-label">COST OF DRINKS</div>
                            <div id="outDrinks" class="pos-readonly-val"><?= format_inr($billDrinks) ?></div>
                        </div>
                        <div class="pos-summary-row">
                            <div class="pos-item-label">COST OF MEAL</div>
                            <div id="outMeal" class="pos-readonly-val"><?= format_inr($billMeal) ?></div>
                        </div>
                        <div class="pos-summary-row">
                            <div class="pos-item-label">SUB TOTAL</div>
                            <div id="outSubtotal" class="pos-readonly-val"><?= format_inr($billSubTotal) ?></div>
                        </div>
                        <div class="pos-summary-row">
                            <div class="pos-item-label">TAX (<?= number_format($displayTaxPercent, 2) ?>%)</div>
                            <div id="outTax" class="pos-readonly-val"><?= format_inr($billTax) ?></div>
                        </div>
                        <div class="pos-summary-row">
                            <div class="pos-item-label">TOTAL</div>
                            <div id="outTotal" class="pos-readonly-val" style="color:#ffd43b; font-size:15px;"><?= format_inr($billTotal) ?></div>
                        </div>
                        <div class="pos-summary-row">
                            <div class="pos-item-label">DATE</div>
                            <div class="pos-readonly-val" style="color:#e9ecef; font-size:12px;"><?= htmlspecialchars($saleDateVal) ?></div>
                        </div>
                    </div>

                    <div class="pos-footer-actions">
                        <a href="calculator.php" class="pos-btn" style="width:auto; padding:10px 22px;">Calculator</a>
                        <button type="button" id="btnCalcAll" class="pos-btn" style="width:auto; padding:10px 22px;">COST OF ALL ITEMS</button>
                        <button type="button" id="btnExit" class="pos-btn pos-btn-danger" style="width:auto; padding:10px 26px;">Exit</button>
                    </div>
                </div>
            </div>
        </form>
    </main>

    <script>
        (function () {
            const taxPercent = <?= json_encode($activeTaxPercent) ?>;
            const qtyInputs = Array.from(document.querySelectorAll('.item-qty'));
            const customerNameInput = document.getElementById('customer_name');
            const initialSnapshot = {
                customer_name: customerNameInput.value,
                quantities: qtyInputs.map(el => el.value)
            };

            function formatINR(paise) {
                const rupees = paise / 100;
                return '₹ ' + rupees.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            // Integer paise arithmetic matching PHP calculate_dynamic_bill()
            function computeTotals() {
                let drinksPaise = 0;
                let mealsPaise = 0;
                qtyInputs.forEach(el => {
                    const qty = Math.min(9999, Math.max(0, parseInt(el.value, 10) || 0));
                    const unitPaise = Math.round((parseFloat(el.dataset.price) || 0) * 100);
                    if (el.dataset.group === 'drinks') {
                        drinksPaise += qty * unitPaise;
                    } else {
                        mealsPaise += qty * unitPaise;
                    }
                });
                const subTotalPaise = drinksPaise + mealsPaise;
                const taxPaise = Math.round((subTotalPaise * taxPercent) / 100);
                const totalPaise = subTotalPaise + taxPaise;

                document.getElementById('outDrinks').textContent = formatINR(drinksPaise);
                document.getElementById('outMeal').textContent = formatINR(mealsPaise);
                document.getElementById('outSubtotal').textContent = formatINR(subTotalPaise);
                document.getElementById('outTax').textContent = formatINR(taxPaise);
                document.getElementById('outTotal').textContent = formatINR(totalPaise);
            }

            qtyInputs.forEach(el => {
                el.addEventListener('input', function () {
                    if (this.value !== '' && !/^\d+$/.test(this.value)) {
                        this.value = this.value.replace(/[^\d]/g, '');
                    }
                    if (parseInt(this.value, 10) > 9999) {
                        this.value = '9999';
                    }
                });
            });

            document.getElementById('btnCalcAll').addEventListener('click', computeTotals);

            document.getElementById('btnUndo').addEventListener('click', function () {
                customerNameInput.value = initialSnapshot.customer_name;
                qtyInputs.forEach((el, idx) => {
                    el.value = initialSnapshot.quantities[idx];
                });
                computeTotals();
            });

            const ribbon = document.getElementById('topRibbon');
            document.getElementById('btnDisableRibbon').addEventListener('click', () => {
                if (ribbon) ribbon.classList.add('hidden');
                sessionStorage.setItem('rms_ribbon_hidden', '1');
            });
            document.getElementById('btnEnableRibbon').addEventListener('click', () => {
                if (ribbon) ribbon.classList.remove('hidden');
                sessionStorage.removeItem('rms_ribbon_hidden');
            });

            document.getElementById('btnExit').addEventListener('click', function () {
                if (confirm('Confirm if you want to exit?')) {
                    window.location.href = 'logout.php';
                }
            });
        })();
    </script>
</body>
</html>
