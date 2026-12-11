<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\ProductController;
use App\Core\Response;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST' && strtoupper((string) ($_POST['_method'] ?? '')) === 'PUT') {
    $method = 'PUT';
}
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = preg_replace('#^/api#', '', $path);
$admin = new AdminController();
$products = new ProductController();

if ($method === 'GET' && $path === '/config') {
    Response::json([
        'storeName' => getenv('STORE_NAME') ?: 'متجر الحواسيب المحمولة',
        'whatsapp' => preg_replace('/\D+/', '', getenv('OWNER_WHATSAPP') ?: ''),
    ]);
}

if ($method === 'GET' && $path === '/products') {
    $products->index();
}
if ($method === 'GET' && preg_match('#^/products/([a-zA-Z0-9-]+)$#', $path, $matches)) {
    $products->show($matches[1]);
}
if ($method === 'POST' && $path === '/admin/login') {
    $admin->login();
}
if ($method === 'GET' && $path === '/admin/session') {
    $admin->status();
}
if ($method === 'POST' && $path === '/admin/password') {
    requireAuthenticated();
    requireCsrf();
    $admin->changePassword();
}
if ($method === 'POST' && $path === '/admin/logout') {
    requireAuthenticated();
    requireCsrf();
    $admin->logout();
}
if (preg_match('#^/admin/products(?:/(\d+))?$#', $path, $matches)) {
    requireAdmin();
    if ($method === 'POST' && !isset($matches[1])) {
        requireCsrf();
        $products->create();
    }
    if ($method === 'PUT' && isset($matches[1])) {
        requireCsrf();
        $products->update((int) $matches[1]);
    }
    if ($method === 'DELETE' && isset($matches[1])) {
        requireCsrf();
        $products->delete((int) $matches[1]);
    }
}

Response::json(['error' => 'المسار المطلوب غير موجود.'], 404);

function requireAdmin(): void
{
    requireAuthenticated();
    if (AdminController::mustChangePassword()) {
        Response::json(['error' => 'غيّر كلمة المرور أولًا للمتابعة.'], 403);
    }
}

function requireAuthenticated(): void
{
    if (!AdminController::authenticated()) {
        Response::json(['error' => 'يلزم تسجيل الدخول بصلاحيات الإدارة.'], 401);
    }
}

function requireCsrf(): void
{
    if (!AdminController::verifyCsrf()) {
        Response::json(['error' => 'رمز الأمان مفقود أو غير صالح.'], 403);
    }
}
