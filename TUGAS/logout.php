<?php
require_once 'config.php';
require_once 'AuthHelper.php';

AuthHelper::logout($koneksi);
header("Location: login.php");
exit;
