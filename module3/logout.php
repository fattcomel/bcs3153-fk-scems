<?php
// logout.php
session_start();
session_unset(); // clear kan semua variable session dulu
session_destroy(); // buang terus payload session dari system

// tendang balik user gi page login utama
header('Location: ../module1/login.php');
exit();
?>