<?php
declare(strict_types=1);

use App\Controllers\{AuthController, CategoryController, DashboardController, TransactionController};

/** @var \App\Core\Router $router */

// مهمان
$router->get('/login',     [AuthController::class, 'showLogin'],    ['guest']);
$router->post('/login',    [AuthController::class, 'login'],        ['guest']);
$router->get('/register',  [AuthController::class, 'showRegister'], ['guest']);
$router->post('/register', [AuthController::class, 'register'],     ['guest']);

// کاربر واردشده (همهٔ POST ها CSRF دارند)
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);
$router->get('/',        [DashboardController::class, 'index'], ['auth']);

$router->get('/transactions',                [TransactionController::class, 'index'],   ['auth']);
$router->get('/transactions/create',         [TransactionController::class, 'create'],  ['auth']);
$router->post('/transactions',               [TransactionController::class, 'store'],   ['auth']);
$router->get('/transactions/{id}/edit',      [TransactionController::class, 'edit'],    ['auth']);
$router->post('/transactions/{id}/update',   [TransactionController::class, 'update'],  ['auth']);
$router->post('/transactions/{id}/delete',   [TransactionController::class, 'destroy'], ['auth']);

$router->get('/categories',               [CategoryController::class, 'index'],   ['auth']);
$router->post('/categories',              [CategoryController::class, 'store'],   ['auth']);
$router->post('/categories/{id}/delete',  [CategoryController::class, 'destroy'], ['auth']);
