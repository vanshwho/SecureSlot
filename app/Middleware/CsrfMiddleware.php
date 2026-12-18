<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Response;

final class CsrfMiddleware
{
    public static function handle(?string $token): ?Response
    {
        if (!Csrf::verify($token)) {
            return Response::html(
                '<h1>403 Forbidden</h1><p>Invalid or expired CSRF token.</p>',
                403
            );
        }

        return null;
    }
}