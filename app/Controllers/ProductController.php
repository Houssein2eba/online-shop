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
        $adminView = ($_GET['all'] ?? '') === '1' && AdminController::authenticated();

        if ($adminView) {
            Response::json(['products' => $this->products->all('', '', 'newest', true)]);
        }
        if ($ram !== '' && (!ctype_digit($ram) || (int) $ram < 1)) {
            Response::json(['error' => 'RAM filter must be a positive number of gigabytes.'], 422);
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
        if ($product === null || ($product['stock'] < 1 && !AdminController::authenticated())) {
            Response::json(['error' => 'Product not found.'], 404);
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
            Response::json(['error' => 'Product not found.'], 404);
        }

        Response::json(['product' => $product]);
    }

    public function delete(int $id): never
    {
        if (!$this->products->delete($id)) {
            Response::json(['error' => 'Product not found.'], 404);
        }

        Response::json(['message' => 'Product deleted.']);
    }

    private function validated(array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($data['stock'] ?? 0, FILTER_VALIDATE_INT);
        $specifications = $data['specifications'] ?? [];
        $currency = strtoupper(trim((string) ($data['currency'] ?? 'USD')));
        $brand = trim((string) ($data['brand'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        $imageUrl = trim((string) ($data['image_url'] ?? ''));

        if ($name === '' || strlen($name) > 160 || $price === false || $price < 0 || $stock === false || $stock < 0) {
            Response::json(['error' => 'Name, non-negative price, and non-negative stock are required.'], 422);
        }
        if (!preg_match('/^[A-Z]{3}$/', $currency) || strlen($brand) > 100 || strlen($category) > 100 || strlen($imageUrl) > 2048) {
            Response::json(['error' => 'Currency must be a three-letter code; brand, category, or image URL is too long.'], 422);
        }
        if (!is_array($specifications)) {
            Response::json(['error' => 'Specifications must be a list or object.'], 422);
        }

        return [
            'name' => $name,
            'brand' => $brand,
            'category' => $category,
            'price' => $price,
            'currency' => $currency,
            'description' => trim((string) ($data['description'] ?? '')),
            'specifications' => $specifications,
            'image_url' => $imageUrl,
            'stock' => $stock,
        ];
    }

}
