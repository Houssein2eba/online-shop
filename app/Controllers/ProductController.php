<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Product;

final class ProductController
{
    public function __construct(private Product $products = new Product())
    {
    }

    public function index(): never
    {
        $brand = trim((string) ($_GET['brand'] ?? ''));
        $ram = trim((string) ($_GET['ram'] ?? ''));
        $core = trim((string) ($_GET['core'] ?? ''));
        if (($_GET['all'] ?? '') === '1') {
            if (!AdminController::authenticated()) {
                Response::json(['error' => 'يلزم تسجيل الدخول بصلاحيات الإدارة.'], 401);
            }
            if (AdminController::mustChangePassword()) {
                Response::json(['error' => 'غيّر كلمة المرور أولًا للمتابعة.'], 403);
            }

            Response::json(['products' => $this->products->all('', '', 'newest', true)]);
        }
        if ($ram !== '' && (!ctype_digit($ram) || (int) $ram < 1)) {
            Response::json(['error' => 'يجب أن تكون سعة الذاكرة رقمًا موجبًا بالجيجابايت.'], 422);
        }

        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = max(1, $requestedPage === false ? 1 : $requestedPage);
        $catalog = $this->products->catalogPage($brand, $ram, $core, $page, 10);

        Response::json([
            'products' => $catalog['products'],
            'filters' => $this->products->filterOptions(),
            'pagination' => [
                'page' => $catalog['page'],
                'perPage' => $catalog['perPage'],
                'total' => $catalog['total'],
                'totalPages' => $catalog['totalPages'],
            ],
        ]);
    }

    public function show(string $identifier): never
    {
        $product = $this->products->find($identifier);
        $adminCanViewUnavailable = AdminController::authenticated() && !AdminController::mustChangePassword();
        if ($product === null || ($product['stock'] < 1 && !$adminCanViewUnavailable)) {
            Response::json(['error' => 'المنتج غير موجود.'], 404);
        }

        Response::json(['product' => $product]);
    }

    public function create(): never
    {
        Response::json(['product' => $this->products->create($this->validated(Request::body()))], 201);
    }

    public function update(int $id): never
    {
        $product = $this->products->update($id, $this->validated(Request::body()));
        if ($product === null) {
            Response::json(['error' => 'المنتج غير موجود.'], 404);
        }

        Response::json(['product' => $product]);
    }

    public function delete(int $id): never
    {
        if (!$this->products->delete($id)) {
            Response::json(['error' => 'المنتج غير موجود.'], 404);
        }

        Response::json(['message' => 'تم حذف المنتج.']);
    }

    private function validated(array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($data['stock'] ?? 0, FILTER_VALIDATE_INT);
        $specifications = $data['specifications'] ?? [];
        $brand = trim((string) ($data['brand'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        $imageUrl = trim((string) ($data['image_url'] ?? ''));

        if ($name === '' || strlen($name) > 160 || $price === false || $price < 0 || $stock === false || $stock < 0) {
            Response::json(['error' => 'أدخل اسم المنتج وسعرًا وكمية غير سالبين.'], 422);
        }
        if (strlen($brand) > 100 || strlen($category) > 100 || strlen($imageUrl) > 2048) {
            Response::json(['error' => 'العلامة التجارية أو الفئة أو رابط الصورة أطول من المسموح.'], 422);
        }
        if (!is_array($specifications)) {
            Response::json(['error' => 'يجب أن تكون المواصفات قائمة أو مجموعة قيم.'], 422);
        }

        return [
            'name' => $name,
            'brand' => $brand,
            'category' => $category,
            'price' => $price,
            'currency' => 'MRU',
            'description' => trim((string) ($data['description'] ?? '')),
            'specifications' => $specifications,
            'image_url' => $imageUrl,
            'stock' => $stock,
        ];
    }

}
