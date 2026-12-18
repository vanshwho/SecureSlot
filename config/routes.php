<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\View;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

/** @var Router $router */
/** @var View $view */

$auth = new AuthController();

$router->get('/', static function (
    Request $request,
    array $params,
    View $view
): Response {
    return Response::html($view->render('home', [
        'appName' => Config::get('name', 'SecureSlot'),
        'user' => Session::user(),
    ]));
});

$router->get('/health', static function (): Response {
    return Response::json([
        'status' => 'ok',
        'service' => 'secureslot-php',
    ]);
});

// Registration
$router->get('/register', [$auth, 'registerForm']);
$router->post('/register', [$auth, 'register']);

// Login
$router->get('/login', [$auth, 'loginForm']);
$router->post('/login', [$auth, 'login']);

// Logout
$router->post('/logout', [$auth, 'logout']);

// Protected patient route placeholder
$router->get('/my-account', static function (
    Request $request,
    array $params,
    View $view
): Response {
    if ($response = AuthMiddleware::handle()) {
        return $response;
    }

    return Response::html($view->render('home', [
    'appName' => Config::get('name', 'SecureSlot'),
    'user' => Session::user(),
]));
});

// Admin-only route placeholder
$router->get('/admin', static function (): Response {
    if ($response = RoleMiddleware::handle('admin')) {
        return $response;
    }

    return Response::html(
        '<h1>Admin Area</h1><p>Admin authorization successful.</p>'
    );
});