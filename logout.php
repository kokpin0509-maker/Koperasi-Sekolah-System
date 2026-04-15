<?php
/**
 * Logout Page
 * Koperasi Sekolah System
 */

session_start();
session_unset();
session_destroy();

header('Location: login.php');
exit;
?>
