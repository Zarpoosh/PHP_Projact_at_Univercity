<?php
declare(strict_types=1);

session_start();

const AUTH_USER = 'admin';
const AUTH_PASS = '123456';

function verifyCredentials(string $user, string $pass): bool
{
    return hash_equals(AUTH_USER, $user) && hash_equals(AUTH_PASS, $pass);
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user']);
}

function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}