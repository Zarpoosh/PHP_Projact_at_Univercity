<?php
require __DIR__ . '/config.php';

if (!isLoggedIn()) {
    jsonResponse(['loggedIn' => false], 401);
}

jsonResponse(['loggedIn' => true, 'user' => $_SESSION['user']]);