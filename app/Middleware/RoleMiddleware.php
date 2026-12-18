<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Core\Session;

final class RoleMiddleware
{
    public static function handle(string $role): ?Response
    {
        $user = Session::user();

        if ($user === null) {
            Session::flash('error', 'Please login first.');

            return Response::redirect('/login');
        }

        if ($user['role'] !== $role) {
            return Response::html(
                '<h1>403 Forbidden</h1><p>You are not authorized.</p>',
                403
            );
        }

        return null;
    }
}