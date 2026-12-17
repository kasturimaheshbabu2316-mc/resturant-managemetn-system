<?php
require_once("auth_check.php");

mysqli_query($db,"DELETE FROM res_category WHERE c_id = '".(int)$_GET['cat_del']."'");
header("location:add_category.php");
exit;
?>