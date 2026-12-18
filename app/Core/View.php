<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    public function __construct(private readonly string $viewsPath)
    {
    }

    /** @param array<string, mixed> $data */
    public function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $viewFile = $this->resolve($view);
        $content = $this->evaluate($viewFile, $data);

        if ($layout === null) {
            return $content;
        }

        return $this->evaluate($this->resolve($layout), array_merge($data, [
            'content' => $content,
        ]));
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** @param array<string, mixed> $data */
    private function evaluate(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);

        ob_start();

        try {
            require $file;
            return (string) ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }

    private function resolve(string $view): string
    {
        if (!preg_match('/^[a-zA-Z0-9_\/-]+$/', $view)) {
            throw new RuntimeException('Invalid view name.');
        }

        $file = $this->viewsPath . '/' . $view . '.php';

        if (!is_file($file)) {
            throw new RuntimeException("View not found: {$view}");
        }

        return $file;
    }
}
