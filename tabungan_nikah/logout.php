<?php
session_start();
session_unset();
session_destroy(); // Menghapus semua session aktif

header("Location: login.php"); // Kembalikan ke halaman login
exit;
?>