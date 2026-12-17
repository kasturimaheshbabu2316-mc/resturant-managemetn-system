<?php
require_once("auth_check.php");

mysqli_query($db,"DELETE FROM restaurant WHERE rs_id = '".(int)$_GET['res_del']."'");
header("location:all_restaurant.php");
exit;
?>