<?php
require_once("auth_check.php");

mysqli_query($db,"DELETE FROM products WHERE product_id = '".(int)$_GET['menu_del']."'");
header("location:all_menu.php");
exit;
?>