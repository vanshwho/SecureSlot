<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class ErrorHandler
{
    private static bool $debug = false;
    private static string $environment = 'production';

    public static function register(bool $debug, string $environment): void
    {
        self::$debug = $debug;
        self::$environment = $environment;

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $exception): void {
            self::report($exception);

            $message = self::$debug
                ? htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8')
                : 'An unexpected error occurred. Please try again later.';

            Response::html('<h1>Application error</h1><p>' . $message . '</p>', 500)->send();
        });
    }

    public static function report(Throwable $exception): void
    {
        $entry = sprintf(
            "[%s] %s in %s:%d\n%s\n",
            date(DATE_ATOM),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );

        error_log($entry);
    }
}
