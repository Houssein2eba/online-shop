<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class AdminController
{
    public function login(): never
    {
        $configuredEmail = getenv('ADMIN_EMAIL') ?: '';
        $configuredPassword = getenv('ADMIN_PASSWORD') ?: '';
        $data = Request::body();
        $email = (string) ($data['email'] ?? '');
        $password = (string) ($data['password'] ?? '');

        if ($configuredEmail === '' || $configuredPassword === '') {
            Response::json(['error' => 'بيانات دخول الإدارة غير مُعدّة.'], 503);
        }
        if (!hash_equals($configuredEmail, $email) || !hash_equals($configuredPassword, $password)) {
            Response::json(['error' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.'], 401);
        }

        $this->startSession();
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        Response::json(['admin' => true, 'csrfToken' => $_SESSION['csrf']]);
    }

    public function status(): never
    {
        $this->startSession();
        if (empty($_SESSION['admin'])) {
            Response::json(['admin' => false], 401);
        }

        Response::json(['admin' => true, 'csrfToken' => $_SESSION['csrf']]);
    }

    public function logout(): never
    {
        $this->startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

        Response::json(['message' => 'تم تسجيل الخروج.']);
    }

    public static function authenticated(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::configureSession();
            session_start();
        }

        return !empty($_SESSION['admin']);
    }

    public static function verifyCsrf(): bool
    {
        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

        return $token !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::configureSession();
            session_start();
        }
    }

    private static function configureSession(): void
    {
        session_set_cookie_params([
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Strict',
            'path' => '/',
        ]);
    }
}
