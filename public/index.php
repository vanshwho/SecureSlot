<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;
use App\Core\ErrorHandler;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\View;
use App\Core\Session;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$dotenvPath = $root . '/.env';

if (!is_file($dotenvPath)) {
    http_response_code(500);
    echo 'Missing .env file. Copy .env.example to .env and configure it.';
    exit;
}

Dotenv\Dotenv::createImmutable($root)->load();
Session::start();
$config = require $root . '/config/app.php';
Config::load($config);
date_default_timezone_set((string) Config::get('timezone', 'Asia/Kolkata'));

ErrorHandler::register(
    (bool) Config::get('debug', false),
    (string) Config::get('environment', 'production')
);

Database::configure((array) Config::get('database', []));

$router = new Router();
$view = new View($root . '/app/Views');

require $root . '/config/routes.php';

try {
    $router->dispatch(Request::capture(), $view);
} catch (Throwable $exception) {
    ErrorHandler::report($exception);
    Response::html(
        (bool) Config::get('debug', false)
            ? '<h1>Application error</h1><pre>' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>'
            : '<h1>Something went wrong</h1>',
        500
    )->send();
}
