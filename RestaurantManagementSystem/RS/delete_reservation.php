<?php
include("connection/connect.php");
error_reporting(0);
session_start();

if (empty($_SESSION['user_id'])) {
	header("location:login.php");
	exit;
}

if (isset($_GET['res_del'])) {
	$resId = (int)$_GET['res_del'];
	$userId = (int)$_SESSION['user_id'];
	$stmt = $db->prepare("DELETE FROM reservation WHERE reservation_id = ? AND customer_id = ?");
	$stmt->bind_param('ii', $resId, $userId);
	$stmt->execute();
}

header("location:your_reservation.php");
exit;
?>