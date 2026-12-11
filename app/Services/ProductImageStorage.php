<?php
declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class ProductImageStorage
{
    private const PUBLIC_DIRECTORY = '/uploads/products/';
    private const MAX_IMAGE_SIZE = 5 * 1024 * 1024;
    private const MAX_GALLERY_IMAGES = 6;

    public function storeRequired(?array $file): string
    {
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException('الصورة الرئيسية مطلوبة.');
        }

        return $this->store($file);
    }

    public function storeOptional(?array $file): ?string
    {
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $this->store($file);
    }

    public function storeMany(?array $files, bool $required): array
    {
        $entries = $this->multipleFiles($files);
        if ($required && $entries === []) {
            throw new InvalidArgumentException('أضف صورة إضافية واحدة على الأقل.');
        }
        if (\count($entries) > self::MAX_GALLERY_IMAGES) {
            throw new InvalidArgumentException('الحد الأقصى للصور الإضافية هو 6 صور.');
        }

        $stored = [];
        try {
            foreach ($entries as $entry) {
                $stored[] = $this->store($entry);
            }
        } catch (Throwable $exception) {
            $this->deleteMany($stored);
            throw $exception;
        }

        return $stored;
    }

    public function deleteMany(array $paths): void
    {
        foreach ($paths as $path) {
            if (!\is_string($path) || !str_starts_with($path, self::PUBLIC_DIRECTORY)) {
                continue;
            }

            $filename = substr($path, \strlen(self::PUBLIC_DIRECTORY));
            if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/', $filename)) {
                continue;
            }

            $filePath = $this->directory() . DIRECTORY_SEPARATOR . $filename;
            if (is_file($filePath) && !unlink($filePath)) {
                error_log('Unable to remove product image: ' . $filePath);
            }
        }
    }

    private function store(array $file): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $message = \in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'يجب ألا يتجاوز حجم الصورة 5 ميجابايت.'
                : 'تعذر رفع الصورة، حاول مرة أخرى.';
            throw new InvalidArgumentException($message);
        }

        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($temporaryPath === '' || !is_uploaded_file($temporaryPath) || $size < 1 || $size > self::MAX_IMAGE_SIZE) {
            throw new InvalidArgumentException('ملف الصورة غير صالح أو يتجاوز 5 ميجابايت.');
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extensions[$mimeType]) || @getimagesize($temporaryPath) === false) {
            throw new InvalidArgumentException('صيغة الصورة غير مدعومة. استخدم JPG أو PNG أو WebP.');
        }

        $directory = $this->directory();
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create the product image directory.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
        if (!move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $filename)) {
            throw new RuntimeException('Could not store the uploaded product image.');
        }

        return self::PUBLIC_DIRECTORY . $filename;
    }

    private function multipleFiles(?array $files): array
    {
        if ($files === null || !isset($files['name'])) {
            return [];
        }
        if (!\is_array($files['name'])) {
            return (int) ($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$files];
        }

        $entries = [];
        foreach (array_keys($files['name']) as $index) {
            $entry = [];
            foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $key) {
                $entry[$key] = $files[$key][$index] ?? null;
            }
            if ((int) ($entry['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    private function directory(): string
    {
        return dirname(__DIR__, 2) . '/public/uploads/products';
    }
}
