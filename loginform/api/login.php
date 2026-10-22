<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'درخواست نامعتبر است.'], 405);
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    jsonResponse(['success' => false, 'message' => 'نام کاربری و رمز عبور را وارد کنید.'], 422);
}

if (!verifyCredentials($username, $password)) {
    jsonResponse(['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است.'], 401);
}

session_regenerate_id(true);
$_SESSION['user'] = $username;

jsonResponse(['success' => true, 'redirect' => 'dashboard.html']);