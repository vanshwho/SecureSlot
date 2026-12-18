<?php

declare(strict_types=1);

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\View;

/** @var Router $router */
/** @var View $view */

$router->get('/', static function (Request $request, array $params, View $view): Response {
    return Response::html($view->render('home', [
        'appName' => \App\Core\Config::get('name', 'SecureSlot'),
    ]));
});

$router->get('/health', static function (): Response {
    return Response::json([
        'status' => 'ok',
        'service' => 'secureslot-php',
    ]);
});
