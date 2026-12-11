<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Product;
use App\Services\ProductImageStorage;
use InvalidArgumentException;
use Throwable;

final class ProductController
{
    public function __construct(
        private Product $products = new Product(),
        private ProductImageStorage $imageStorage = new ProductImageStorage()
    ) {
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
        $data = $this->validated(Request::body());
        $storedImages = [];

        try {
            $data['image_url'] = $this->imageStorage->storeRequired($_FILES['mainImage'] ?? null);
            $storedImages[] = $data['image_url'];
            $data['gallery_images'] = $this->imageStorage->storeMany($_FILES['subImages'] ?? null, true);
            $storedImages = array_merge($storedImages, $data['gallery_images']);
            $product = $this->products->create($data);
        } catch (InvalidArgumentException $exception) {
            $this->imageStorage->deleteMany($storedImages);
            Response::json(['error' => $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            $this->imageStorage->deleteMany($storedImages);
            throw $exception;
        }

        Response::json(['product' => $product], 201);
    }

    public function update(int $id): never
    {
        $existing = $this->products->find((string) $id);
        if ($existing === null) {
            Response::json(['error' => 'المنتج غير موجود.'], 404);
        }

        $data = $this->validated(Request::body());
        $storedImages = [];
        $newMainImage = null;
        $newGalleryImages = [];

        try {
            $newMainImage = $this->imageStorage->storeOptional($_FILES['mainImage'] ?? null);
            if ($newMainImage !== null) {
                $storedImages[] = $newMainImage;
            }
            $newGalleryImages = $this->imageStorage->storeMany($_FILES['subImages'] ?? null, false);
            $storedImages = array_merge($storedImages, $newGalleryImages);
            $data['image_url'] = $newMainImage ?? $existing['image_url'];
            $data['gallery_images'] = $newGalleryImages !== []
                ? $newGalleryImages
                : $existing['gallery_images'];
            $product = $this->products->update($id, $data);
        } catch (InvalidArgumentException $exception) {
            $this->imageStorage->deleteMany($storedImages);
            Response::json(['error' => $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            $this->imageStorage->deleteMany($storedImages);
            throw $exception;
        }

        if ($product === null) {
            $this->imageStorage->deleteMany($storedImages);
            Response::json(['error' => 'المنتج غير موجود.'], 404);
        }

        if ($newMainImage !== null) {
            $this->imageStorage->deleteMany([$existing['image_url']]);
        }
        if ($newGalleryImages !== []) {
            $this->imageStorage->deleteMany($existing['gallery_images']);
        }

        Response::json(['product' => $product]);
    }

    public function delete(int $id): never
    {
        $product = $this->products->find((string) $id);
        if ($product === null) {
            Response::json(['error' => 'المنتج غير موجود.'], 404);
        }
        if (!$this->products->delete($id)) {
            Response::json(['error' => 'المنتج غير موجود.'], 404);
        }

        $this->imageStorage->deleteMany(array_merge([$product['image_url']], $product['gallery_images']));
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

        if (\is_string($specifications)) {
            $specifications = json_decode($specifications, true);
        }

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
