<?php
// Keluar: hapus cookie login.
require_once __DIR__ . '/config/fungsi.php';
logout();
redirect('/login.php');
