<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\User;

final class AdminController
{
    public function __construct(private User $users = new User())
    {
    }

    public function login(): never
    {
        $data = Request::body();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $user = $this->users->findByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            Response::json(['error' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.'], 401);
        }

        $this->startSession();
        session_regenerate_id(true);
        $_SESSION['admin_user_id'] = $user['id'];
        $_SESSION['admin_email'] = $user['email'];
        $_SESSION['must_change_password'] = $user['must_change_password'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        Response::json($this->sessionData());
    }

    public function status(): never
    {
        $this->startSession();
        if (!self::authenticated()) {
            Response::json(['admin' => false], 401);
        }

        Response::json($this->sessionData());
    }

    public function changePassword(): never
    {
        $this->startSession();
        $data = Request::body();
        $newPassword = (string) ($data['newPassword'] ?? '');
        $confirmPassword = (string) ($data['confirmPassword'] ?? '');
        $passwordLength = preg_match_all('/./us', $newPassword);

        if ($passwordLength === false || $passwordLength < 12) {
            Response::json(['error' => 'يجب أن تتكون كلمة المرور الجديدة من 12 حرفًا على الأقل.'], 422);
        }
        if (!hash_equals($newPassword, $confirmPassword)) {
            Response::json(['error' => 'تأكيد كلمة المرور غير مطابق.'], 422);
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->users->updatePassword((int) $_SESSION['admin_user_id'], $passwordHash);
        $_SESSION['must_change_password'] = false;
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));

        Response::json($this->sessionData());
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

        return !empty($_SESSION['admin_user_id']);
    }

    public static function mustChangePassword(): bool
    {
        return !empty($_SESSION['must_change_password']);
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

    private function sessionData(): array
    {
        return [
            'admin' => true,
            'email' => $_SESSION['admin_email'],
            'mustChangePassword' => self::mustChangePassword(),
            'csrfToken' => $_SESSION['csrf'],
        ];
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
