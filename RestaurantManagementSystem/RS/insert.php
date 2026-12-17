<?php
include("connection/connect.php");
error_reporting(0);
session_start();

if (empty($_SESSION['user_id'])) {
	header("location:login.php");
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$customerId = (int)$_SESSION['user_id'];
	$tablenumber = isset($_POST['tablenumber']) ? (int)$_POST['tablenumber'] : 0;
	$bookingdate = isset($_POST['bookingdate']) ? trim($_POST['bookingdate']) : '';
	$expecteddate = isset($_POST['expecteddate']) ? trim($_POST['expecteddate']) : '';

	if ($tablenumber > 0 && $bookingdate !== '' && $expecteddate !== '') {
		$stmt = $db->prepare("INSERT INTO reservation (customer_id, tablenumber, bookingdate, expecteddate) VALUES (?, ?, ?, ?)");
		$stmt->bind_param('iiss', $customerId, $tablenumber, $bookingdate, $expecteddate);
		if ($stmt->execute()) {
			echo "<script>alert('New Table Booking Added Successfully.'); window.location.href='your_reservation.php';</script>";
			exit;
		}
	}

	echo "<script>alert('Please fill in valid table number and dates.'); window.history.back();</script>";
	exit;
}

header("location:index.php");
exit;
?>