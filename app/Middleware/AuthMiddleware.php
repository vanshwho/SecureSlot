<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware
{
    public static function handle(): ?Response
    {
        if (!Session::check()) {
            Session::flash('error', 'Please login to continue.');

            return Response::redirect('/login');
        }

        return null;
    }
}