<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use PDO;

final class AuthController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function registerForm(
        Request $request,
        array $params,
        View $view
    ): Response {
        if (Session::check()) {
            return Response::redirect('/');
        }

        return Response::html($view->render('auth/register', [
            'appName' => Config::get('name', 'SecureSlot'),
            'errors' => Session::getFlash('errors') ?? [],
            'old' => Session::getFlash('old') ?? [],
            'csrfToken' => Csrf::token(),
        ]));
    }

    public function register(
        Request $request,
        array $params,
        View $view
    ): Response {
        if ($response = CsrfMiddleware::handle(
            $request->input('_token')
        )) {
            return $response;
        }

        $name = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = $request->input('password', '');
        $confirmation = $request->input('password_confirmation', '');

        $validator = new Validator();

        $validator
            ->required('name', $name)
            ->min('name', $name, 2)
            ->max('name', $name, 120)
            ->required('email', $email)
            ->email('email', $email)
            ->required('password', $password)
            ->min('password', $password, 8)
            ->matches('password_confirmation', $password, $confirmation);

        $errors = $validator->errors();

        if ($validator->passes()) {
            $check = $this->db->prepare(
                'SELECT id FROM users WHERE email = :email LIMIT 1'
            );

            $check->execute(['email' => $email]);

            if ($check->fetch()) {
                $errors['email'] = 'This email is already registered.';
            }
        }

        if ($errors !== []) {
            Session::flash('errors', $errors);
            Session::flash('old', [
                'name' => $name,
                'email' => $email,
            ]);

            return Response::redirect('/register');
        }

        $insert = $this->db->prepare(
            "INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, 'patient')"
        );

        try {
            $insert->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
            ]);
        } catch (\PDOException $exception) {
            if ($exception->getCode() === '23000') {
                Session::flash('error', 'This email is already registered.');

                return Response::redirect('/register');
            }

            throw $exception;
        }

        Session::flash('success', 'Registration successful. Please login.');

        return Response::redirect('/login');
    }

    public function loginForm(
        Request $request,
        array $params,
        View $view
    ): Response {
        if (Session::check()) {
            return Response::redirect('/');
        }

        return Response::html($view->render('auth/login', [
            'appName' => Config::get('name', 'SecureSlot'),
            'errors' => Session::getFlash('errors') ?? [],
            'old' => Session::getFlash('old') ?? [],
            'csrfToken' => Csrf::token(),
        ]));
    }

    public function login(
        Request $request,
        array $params,
        View $view
    ): Response {
        if ($response = CsrfMiddleware::handle(
            $request->input('_token')
        )) {
            return $response;
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        $password = $request->input('password', '');

        $validator = new Validator();

        $validator
            ->required('email', $email)
            ->email('email', $email)
            ->required('password', $password);

        if (!$validator->passes()) {
            Session::flash('error', 'Invalid email or password.');

            return Response::redirect('/login');
        }

        $ip = substr(
            (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
            0,
            45
        );

        // Remove attempts older than 10 minutes.
        $cleanup = $this->db->prepare(
            'DELETE FROM login_attempts
             WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)'
        );

        $cleanup->execute();

        // Check failed attempts for this email and IP.
        $attemptCheck = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = :email
             AND ip = :ip
             AND attempted_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)'
        );

        $attemptCheck->execute([
            'email' => $email,
            'ip' => $ip,
        ]);

        $attempts = (int) $attemptCheck->fetchColumn();

        if ($attempts >= 5) {
            Session::flash(
                'error',
                'Too many failed login attempts. Try again after 10 minutes.'
            );

            return Response::redirect('/login');
        }

        $statement = $this->db->prepare(
            'SELECT id, name, email, password_hash, role
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $statement->execute(['email' => $email]);

        $user = $statement->fetch();

        if (
            !$user
            || !password_verify($password, $user['password_hash'])
        ) {
            $record = $this->db->prepare(
                'INSERT INTO login_attempts (email, ip)
                 VALUES (:email, :ip)'
            );

            $record->execute([
                'email' => $email,
                'ip' => $ip,
            ]);

            Session::flash('error', 'Invalid email or password.');

            return Response::redirect('/login');
        }

        // Clear failed attempts after successful authentication.
        $clear = $this->db->prepare(
            'DELETE FROM login_attempts
             WHERE email = :email AND ip = :ip'
        );

        $clear->execute([
            'email' => $email,
            'ip' => $ip,
        ]);

        Session::login($user);
        Csrf::regenerate();

        Session::flash('success', 'Welcome back, ' . $user['name'] . '!');

        return Response::redirect($user['role'] === 'admin' ? '/admin' : '/my-bookings');
    }

    public function logout(
        Request $request,
        array $params,
        View $view
    ): Response {
        if ($response = AuthMiddleware::handle()) {
            return $response;
        }

        if ($response = CsrfMiddleware::handle(
            $request->input('_token')
        )) {
            return $response;
        }

        Session::logout();

        Session::start();
        Session::flash('success', 'You have been logged out.');

        return Response::redirect('/login');
    }
}