<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Product
{
    public function all(string $search = '', string $category = '', string $sort = 'newest', bool $includeOutOfStock = false): array
    {
        $conditions = [];
        $parameters = [];

        if (!$includeOutOfStock) {
            $conditions[] = 'stock > 0';
        }
        if ($search !== '') {
            $conditions[] = '(name LIKE :name_search OR brand LIKE :brand_search OR description LIKE :description_search)';
            $searchTerm = '%' . $search . '%';
            $parameters['name_search'] = $searchTerm;
            $parameters['brand_search'] = $searchTerm;
            $parameters['description_search'] = $searchTerm;
        }
        if ($category !== '') {
            $conditions[] = 'category = :category';
            $parameters['category'] = $category;
        }

        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $order = match ($sort) {
            'price-asc' => 'price ASC, id DESC',
            'price-desc' => 'price DESC, id DESC',
            'name' => 'name ASC',
            default => 'id DESC',
        };

        $statement = Database::connection()->prepare("SELECT * FROM products{$where} ORDER BY {$order}");
        $statement->execute($parameters);

        return array_map([$this, 'format'], $statement->fetchAll());
    }

    public function catalogPage(string $brand, string $ram, string $core, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->catalogConditions($brand, $ram, $core);
        $count = Database::connection()->prepare("SELECT COUNT(*) FROM products{$where}");
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $statement = Database::connection()->prepare(
            "SELECT * FROM products{$where} ORDER BY id DESC LIMIT :limit OFFSET :offset"
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'products' => array_map([$this, 'format'], $statement->fetchAll()),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    public function filterOptions(): array
    {
        $connection = Database::connection();
        $brands = $connection->query(
            "SELECT DISTINCT brand FROM products WHERE stock > 0 AND brand <> '' ORDER BY brand"
        )->fetchAll(PDO::FETCH_COLUMN);

        $ramExpression = $this->ramExpression();
        $ramStatement = $connection->query(
            "SELECT DISTINCT {$ramExpression} AS ram FROM products
             WHERE stock > 0 AND {$ramExpression} IS NOT NULL ORDER BY ram"
        );
        $rams = array_map('intval', $ramStatement->fetchAll(PDO::FETCH_COLUMN));

        $coreExpression = $this->coreExpression();
        $cores = $connection->query(
            "SELECT DISTINCT {$coreExpression} AS core FROM products
             WHERE stock > 0 AND {$coreExpression} IS NOT NULL AND {$coreExpression} <> ''
             ORDER BY core"
        )->fetchAll(PDO::FETCH_COLUMN);

        return ['brands' => $brands, 'rams' => $rams, 'cores' => $cores];
    }

    public function find(string $identifier): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM products WHERE slug = :slug OR id = :id LIMIT 1'
        );
        $statement->execute([
            'slug' => $identifier,
            'id' => ctype_digit($identifier) ? (int) $identifier : 0,
        ]);
        $product = $statement->fetch();

        return $product ? $this->format($product) : null;
    }

    public function create(array $data): array
    {
        $slug = $this->slug($data['name']) . '-' . bin2hex(random_bytes(3));
        $statement = Database::connection()->prepare(
            'INSERT INTO products (name, slug, brand, category, price, currency, description, specifications, image_url, gallery_images, stock)
             VALUES (:name, :slug, :brand, :category, :price, :currency, :description, :specifications, :image_url, :gallery_images, :stock)'
        );
        $statement->execute($this->values($data, $slug));

        return $this->find((string) Database::connection()->lastInsertId());
    }

    public function update(int $id, array $data): ?array
    {
        $existing = $this->find((string) $id);
        if ($existing === null) {
            return null;
        }

        $slug = $data['name'] !== $existing['name']
            ? $this->slug($data['name']) . '-' . bin2hex(random_bytes(3))
            : $existing['slug'];
        $statement = Database::connection()->prepare(
            'UPDATE products SET name = :name, slug = :slug, brand = :brand, category = :category,
             price = :price, currency = :currency, description = :description, specifications = :specifications,
             image_url = :image_url, gallery_images = :gallery_images, stock = :stock WHERE id = :id'
        );
        $values = $this->values($data, $slug);
        $values['id'] = $id;
        $statement->execute($values);

        return $this->find((string) $id);
    }

    public function delete(int $id): bool
    {
        $statement = Database::connection()->prepare('DELETE FROM products WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function categories(): array
    {
        return Database::connection()->query(
            'SELECT DISTINCT category FROM products WHERE category <> \'\' ORDER BY category'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    private function catalogConditions(string $brand, string $ram, string $core): array
    {
        $conditions = ['stock > 0'];
        $parameters = [];

        if ($brand !== '') {
            $conditions[] = 'brand = :brand';
            $parameters['brand'] = $brand;
        }
        if ($ram !== '') {
            $conditions[] = $this->ramExpression() . ' = :ram';
            $parameters['ram'] = (int) $ram;
        }
        if ($core !== '') {
            $conditions[] = $this->coreExpression() . ' = :core';
            $parameters['core'] = $core;
        }

        return [' WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    private function ramExpression(): string
    {
        return "CAST(REGEXP_SUBSTR(COALESCE(
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.RAM')),
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.Ram')),
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.Memory')),
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.\"الذاكرة\"')),
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.\"الذاكرة العشوائية\"')),
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.\"رام\"'))
        ), '[0-9]+') AS UNSIGNED)";
    }

    private function coreExpression(): string
    {
        return "COALESCE(
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.Processor')),
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.Core')),
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.CPU')),
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.\"المعالج\"')),
            JSON_UNQUOTE(JSON_EXTRACT(specifications, '$.\"النواة\"'))
        )";
    }

    private function values(array $data, string $slug): array
    {
        return [
            'name' => $data['name'],
            'slug' => $slug,
            'brand' => $data['brand'],
            'category' => $data['category'],
            'price' => $data['price'],
            'currency' => $data['currency'],
            'description' => $data['description'],
            'specifications' => json_encode($data['specifications'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'image_url' => $data['image_url'],
            'gallery_images' => json_encode($data['gallery_images'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'stock' => $data['stock'],
        ];
    }

    private function format(array $product): array
    {
        $product['id'] = (int) $product['id'];
        $product['price'] = (float) $product['price'];
        $product['currency'] = 'MRU';
        $product['stock'] = (int) $product['stock'];
        $product['specifications'] = json_decode($product['specifications'] ?: '[]', true) ?: [];
        $product['gallery_images'] = json_decode($product['gallery_images'] ?? '[]', true) ?: [];

        return $product;
    }

    private function slug(string $value): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $value), '-'));

        return $slug !== '' ? $slug : 'laptop';
    }
}
