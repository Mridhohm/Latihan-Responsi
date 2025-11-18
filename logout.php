<?php
require_once 'config.php';

session_unset();
session_destroy();

session_start();
$_SESSION['success'] = 'Anda berhasil logout!';
redirect('index.php');
?>