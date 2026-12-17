<?php
require_once("auth_check.php");

mysqli_query($db,"DELETE FROM reservation WHERE reservation_id = '".(int)$_GET['order_del']."'");
header("location:all_reservations.php");
exit;
?>
