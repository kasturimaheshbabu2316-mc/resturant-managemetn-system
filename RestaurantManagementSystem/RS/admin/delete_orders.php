<?php
require_once("auth_check.php");

mysqli_query($db,"DELETE FROM customer_orders WHERE o_id = '".(int)$_GET['order_del']."'");
header("location:all_orders.php");
exit;
?>