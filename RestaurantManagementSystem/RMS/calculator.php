<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/nav.php';
$pdo = get_db();
require_auth();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calculator — Restaurant Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="pos-wrapper">
    <?php render_pos_ribbon($pdo, 'calculator'); ?>

    <div class="calc-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h1 class="calc-title" style="margin:0;">CALCULATOR</h1>
            <button type="button" id="btnAngleMode" class="calc-btn calc-btn-op" style="padding:6px 12px; font-size:12px;">RAD</button>
        </div>
        <div id="calcDisplay" class="calc-display">0</div>

        <div class="calc-grid">
            <button type="button" class="calc-btn calc-btn-op" data-act="back">&lt;X</button>
            <button type="button" class="calc-btn calc-btn-op" data-act="clear">C</button>
            <button type="button" class="calc-btn calc-btn-op" data-act="sign">&plusmn;</button>
            <button type="button" class="calc-btn calc-btn-op" data-op="+">+</button>
            <button type="button" class="calc-btn calc-btn-op" data-fn="sin">Sin</button>

            <button type="button" class="calc-btn" data-num="7">7</button>
            <button type="button" class="calc-btn" data-num="8">8</button>
            <button type="button" class="calc-btn" data-num="9">9</button>
            <button type="button" class="calc-btn calc-btn-op" data-op="-">-</button>
            <button type="button" class="calc-btn calc-btn-op" data-fn="cos">Cos</button>

            <button type="button" class="calc-btn" data-num="4">4</button>
            <button type="button" class="calc-btn" data-num="5">5</button>
            <button type="button" class="calc-btn" data-num="6">6</button>
            <button type="button" class="calc-btn calc-btn-op" data-op="*">*</button>
            <button type="button" class="calc-btn calc-btn-op" data-fn="tan">Tan</button>

            <button type="button" class="calc-btn" data-num="1">1</button>
            <button type="button" class="calc-btn" data-num="2">2</button>
            <button type="button" class="calc-btn" data-num="3">3</button>
            <button type="button" class="calc-btn calc-btn-op" data-op="/">/</button>
            <button type="button" class="calc-btn calc-btn-eq" data-act="eq">=</button>

            <button type="button" class="calc-btn" data-act="dot">.</button>
            <button type="button" class="calc-btn" data-num="0">0</button>
            <button type="button" class="calc-btn calc-btn-op" data-op="mod">Mod</button>
            <button type="button" class="calc-btn calc-btn-op" data-fn="sqr">Sqr</button>
            <a href="pos.php" class="calc-btn" style="text-decoration:none; display:flex; align-items:center; justify-content:center; background:#b51f1f;">Back</a>
        </div>
    </div>

    <script>
        (function () {
            const display = document.getElementById('calcDisplay');
            const angleBtn = document.getElementById('btnAngleMode');
            let firstNum = null;
            let operator = null;
            let resetNext = false;
            let useDegrees = false;

            function isErrorState() {
                return display.textContent === 'Cannot divide by 0' || display.textContent === 'Overflow';
            }

            function currentVal() {
                if (isErrorState()) return 0;
                const val = parseFloat(display.textContent);
                return Number.isFinite(val) ? val : 0;
            }

            function showResult(num) {
                if (!Number.isFinite(num)) {
                    display.textContent = 'Overflow';
                    firstNum = null;
                    operator = null;
                    resetNext = true;
                    return;
                }
                display.textContent = String(Number(num.toFixed(10)));
                resetNext = true;
            }

            function inputDigit(digit) {
                if (display.textContent === '0' || resetNext || isErrorState()) {
                    display.textContent = digit;
                    resetNext = false;
                } else {
                    display.textContent += digit;
                }
            }

            function inputDot() {
                if (resetNext || isErrorState()) {
                    display.textContent = '0.';
                    resetNext = false;
                    return;
                }
                if (!display.textContent.includes('.')) {
                    display.textContent += '.';
                }
            }

            function clearAll() {
                display.textContent = '0';
                firstNum = null;
                operator = null;
                resetNext = false;
            }

            function backspace() {
                if (isErrorState() || resetNext) {
                    display.textContent = '0';
                    resetNext = false;
                    return;
                }
                const next = display.textContent.slice(0, -1);
                display.textContent = (next === '' || next === '-') ? '0' : next;
            }

            function applyOp(op) {
                firstNum = currentVal();
                operator = op;
                resetNext = true;
            }

            function computeEquals() {
                if (firstNum === null || operator === null) return;
                const secondNum = currentVal();
                if ((operator === '/' || operator === 'mod') && secondNum === 0) {
                    display.textContent = 'Cannot divide by 0';
                    firstNum = null;
                    operator = null;
                    resetNext = true;
                    return;
                }
                let ans = 0;
                if (operator === '+') ans = firstNum + secondNum;
                else if (operator === '-') ans = firstNum - secondNum;
                else if (operator === '*') ans = firstNum * secondNum;
                else if (operator === '/') ans = firstNum / secondNum;
                else if (operator === 'mod') ans = firstNum % secondNum;

                firstNum = null;
                operator = null;
                showResult(ans);
            }

            angleBtn.addEventListener('click', () => {
                useDegrees = !useDegrees;
                angleBtn.textContent = useDegrees ? 'DEG' : 'RAD';
            });

            document.querySelectorAll('[data-num]').forEach(btn => btn.addEventListener('click', () => inputDigit(btn.dataset.num)));
            document.querySelector('[data-act="dot"]').addEventListener('click', inputDot);
            document.querySelector('[data-act="clear"]').addEventListener('click', clearAll);
            document.querySelector('[data-act="back"]').addEventListener('click', backspace);
            document.querySelector('[data-act="sign"]').addEventListener('click', () => {
                if (isErrorState()) return;
                display.textContent = String(-1 * currentVal());
            });
            document.querySelectorAll('[data-op]').forEach(btn => btn.addEventListener('click', () => applyOp(btn.dataset.op)));
            document.querySelector('[data-act="eq"]').addEventListener('click', computeEquals);

            document.querySelectorAll('[data-fn]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const v = currentVal();
                    const rad = useDegrees ? (v * Math.PI) / 180 : v;
                    let res = v;
                    if (btn.dataset.fn === 'sin') res = Math.sin(rad);
                    else if (btn.dataset.fn === 'cos') res = Math.cos(rad);
                    else if (btn.dataset.fn === 'tan') res = Math.tan(rad);
                    else if (btn.dataset.fn === 'sqr') res = v * v;
                    showResult(res);
                });
            });

            document.addEventListener('keydown', (e) => {
                if (e.key >= '0' && e.key <= '9') inputDigit(e.key);
                else if (e.key === '.') inputDot();
                else if (e.key === '+' || e.key === '-' || e.key === '*' || e.key === '/') applyOp(e.key);
                else if (e.key === '%') applyOp('mod');
                else if (e.key === 'Enter' || e.key === '=') { e.preventDefault(); computeEquals(); }
                else if (e.key === 'Backspace') backspace();
                else if (e.key === 'Escape') clearAll();
            });
        })();
    </script>
</body>
</html>
