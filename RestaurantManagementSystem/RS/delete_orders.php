<?php
include("connection/connect.php");
error_reporting(0);
session_start();

if (empty($_SESSION['user_id'])) {
	header("location:login.php");
	exit;
}

if (isset($_GET['order_del'])) {
	$orderId = (int)$_GET['order_del'];
	$userId = (int)$_SESSION['user_id'];
	$stmt = $db->prepare("DELETE FROM customer_orders WHERE o_id = ? AND customer_id = ?");
	$stmt->bind_param('ii', $orderId, $userId);
	$stmt->execute();
}

header("location:your_orders.php");
exit;
?>