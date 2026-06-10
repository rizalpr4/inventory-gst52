<?php
session_start();
require_once 'includes/koneksi.php';
requireLogin();
// Staf Gudang tidak boleh mengubah password sendiri
// Password hanya bisa direset oleh Admin melalui menu Manajemen Pengguna
redirect('index.php?err=akses');
?>
