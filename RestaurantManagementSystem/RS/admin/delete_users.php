<?php
require_once("auth_check.php");

mysqli_query($db,"DELETE FROM customer WHERE customer_id = '".(int)$_GET['user_del']."'");
header("location:all_users.php");
exit;
?>