<?php
require_once 'auth.php';
$rbac->logout();
header('Location: login.php');
exit();