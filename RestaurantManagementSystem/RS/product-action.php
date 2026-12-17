<?php
if (!empty($_GET["action"])) {
	$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
	$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;

	switch ($_GET["action"]) {
		case "add":
			if ($productId > 0 && $quantity > 0) {
				$stmt = $db->prepare("SELECT * FROM products WHERE product_id = ?");
				$stmt->bind_param('i', $productId);
				$stmt->execute();
				$productDetails = $stmt->get_result()->fetch_object();
				if ($productDetails) {
					$pid = (int)$productDetails->product_id;
					$itemArray = array(
						$pid => array(
							'title' => $productDetails->title,
							'product_id' => $pid,
							'quantity' => $quantity,
							'price' => $productDetails->price
						)
					);
					if (!empty($_SESSION["cart_item"])) {
						if (array_key_exists($pid, $_SESSION["cart_item"])) {
							if (empty($_SESSION["cart_item"][$pid]["quantity"])) {
								$_SESSION["cart_item"][$pid]["quantity"] = 0;
							}
							$_SESSION["cart_item"][$pid]["quantity"] += $quantity;
						} else {
							$_SESSION["cart_item"] = $_SESSION["cart_item"] + $itemArray;
						}
					} else {
						$_SESSION["cart_item"] = $itemArray;
					}
				}
			}
			break;

		case "remove":
			if (!empty($_SESSION["cart_item"])) {
				foreach ($_SESSION["cart_item"] as $k => $v) {
					if ($productId == (int)$v['product_id']) {
						unset($_SESSION["cart_item"][$k]);
					}
				}
			}
			break;

		case "empty":
			unset($_SESSION["cart_item"]);
			break;

		case "check":
			header("location:checkout.php");
			exit;
	}
}
?>