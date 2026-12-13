<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use RuntimeException;

/**
 * Upload handling with MIME sniffing, extension allow-lists, random names and
 * storage outside the public web root (except explicitly public avatars).
 */
class FileStorage
{
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private const DOCUMENT_MIMES = [
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
        'text/markdown' => 'md',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
        'application/x-rar-compressed' => 'rar',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'application/msword' => 'doc',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.ms-powerpoint' => 'ppt',
        'audio/mpeg' => 'mp3',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'audio/ogg' => 'ogg',
        'application/octet-stream' => null,
    ];

    public function __construct(private readonly Config $config)
    {
    }

    /**
     * @param array{name?: string, type?: string, tmp_name?: string, error?: int, size?: int} $file
     * @return array{original_name: string, stored_name: string, path: string, mime: string, size: int, extension: string, is_image: bool, width: ?int, height: ?int, hash: string}
     */
    public function storeUploadedFile(array $file, string $directory, array $options = []): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->uploadErrorMessage($error));
        }

        $tmp = (string) ($file['tmp_name'] ?? '');

        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Invalid upload source.');
        }

        $maxSize = (int) ($options['max_size'] ?? $this->config->get('security.upload.max_size', 10485760));
        $size = (int) ($file['size'] ?? filesize($tmp) ?: 0);

        if ($size <= 0 || $size > $maxSize) {
            throw new RuntimeException(__('uploads.too_large', ['max' => (string) round($maxSize / 1048576, 1)]));
        }

        $original = basename((string) ($file['name'] ?? 'file'));
        $original = preg_replace('/[^\pL\pN._\- ()\[\]]+/u', '_', $original) ?? 'file';
        $extension = strtolower((string) pathinfo($original, PATHINFO_EXTENSION));

        $blocked = (array) $this->config->get('security.upload.blocked_extensions', []);

        if (in_array($extension, $blocked, true)) {
            throw new RuntimeException(__('uploads.type_not_allowed'));
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);

        if ($mime === '') {
            throw new RuntimeException(__('uploads.unreadable'));
        }

        $allowedImages = $options['images_only'] ?? false;
        $isImage = isset(self::IMAGE_MIMES[$mime]);

        if ($allowedImages && !$isImage) {
            throw new RuntimeException(__('uploads.images_only'));
        }

        $mappedExtension = $isImage ? self::IMAGE_MIMES[$mime] : (self::DOCUMENT_MIMES[$mime] ?? $extension);

        if ($mappedExtension === null) {
            $mappedExtension = $extension;
        }

        if (!$isImage) {
            $allowed = array_map('trim', explode(',', (string) ($options['allowed_extensions'] ?? '')));

            if ($allowed === [] || $allowed[0] === '') {
                $allowed = (array) $this->config->get('security.upload.allowed_extensions', []);
            }

            if (!in_array($mappedExtension, $allowed, true)) {
                throw new RuntimeException(__('uploads.type_not_allowed'));
            }
        }

        $width = null;
        $height = null;

        if ($isImage) {
            $dimensions = @getimagesize($tmp);

            if ($dimensions === false) {
                throw new RuntimeException(__('uploads.invalid_image'));
            }

            $width = (int) $dimensions[0];
            $height = (int) $dimensions[1];

            $maxPixels = (int) ($options['max_pixels'] ?? 40000000);

            if ($width * $height > $maxPixels) {
                throw new RuntimeException(__('uploads.image_too_large'));
            }
        }

        $directory = trim($directory, '/\\');

        if (str_contains($directory, '..') || preg_match('/^[a-zA-Z0-9_\-\/]+$/', $directory) !== 1) {
            throw new RuntimeException('Invalid storage directory.');
        }

        $relativeDirectory = $directory . '/' . gmdate('Y/m');
        $absoluteDirectory = storage_path('uploads/' . $relativeDirectory);

        if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0775, true) && !is_dir($absoluteDirectory)) {
            throw new RuntimeException('Unable to create the upload directory.');
        }

        $storedName = bin2hex(random_bytes(24)) . '.' . preg_replace('/[^a-z0-9]/', '', $mappedExtension);
        $target = $absoluteDirectory . '/' . $storedName;

        if (!move_uploaded_file($tmp, $target)) {
            throw new RuntimeException('Unable to store the uploaded file.');
        }

        @chmod($target, 0644);

        return [
            'original_name' => mb_substr($original, 0, 200),
            'stored_name' => $storedName,
            'path' => $relativeDirectory . '/' . $storedName,
            'mime' => $mime,
            'size' => $size,
            'extension' => (string) $mappedExtension,
            'is_image' => $isImage,
            'width' => $width,
            'height' => $height,
            'hash' => hash_file('sha256', $target) ?: '',
        ];
    }

    public function storeAvatar(array $file, int $userId): string
    {
        $info = $this->storeUploadedFile($file, 'avatars', [
            'images_only' => true,
            'max_size' => (int) setting('avatar.max_size_kb', 2048) * 1024,
            'max_pixels' => 20000000,
        ]);

        $source = storage_path('uploads/avatars/' . $info['path']);
        $publicDirectory = base_path('public/media/avatars');

        if (!is_dir($publicDirectory)) {
            @mkdir($publicDirectory, 0775, true);
        }

        $finalName = 'u' . $userId . '-' . bin2hex(random_bytes(8)) . '.webp';
        $destination = $publicDirectory . '/' . $finalName;

        if (!$this->resizeSquare($source, $destination, 256)) {
            $fallback = $publicDirectory . '/u' . $userId . '-' . bin2hex(random_bytes(8)) . '.' . $info['extension'];

            if (!copy($source, $fallback)) {
                throw new RuntimeException('Unable to publish the avatar.');
            }

            $finalName = basename($fallback);
        }

        @unlink($source);

        return 'avatars/' . $finalName;
    }

    public function delete(string $relativePath): bool
    {
        if (str_contains($relativePath, '..')) {
            return false;
        }

        $path = storage_path('uploads/' . ltrim($relativePath, '/'));

        return is_file($path) ? @unlink($path) : false;
    }

    public function absolutePath(string $relativePath): ?string
    {
        if ($relativePath === '' || str_contains($relativePath, '..')) {
            return null;
        }

        $path = storage_path('uploads/' . ltrim($relativePath, '/\\'));

        return is_file($path) ? $path : null;
    }

    private function resizeSquare(string $source, string $destination, int $size): bool
    {
        if (!function_exists('imagecreatetruecolor')) {
            return false;
        }

        $info = @getimagesize($source);

        if ($info === false) {
            return false;
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $type = (int) $info[2];

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_GIF => @imagecreatefromgif($source),
            IMAGETYPE_WEBP => @imagecreatefromwebp($source),
            default => false,
        };

        if ($image === false) {
            return false;
        }

        $side = min($width, $height);
        $srcX = (int) (($width - $side) / 2);
        $srcY = (int) (($height - $side) / 2);

        $canvas = imagecreatetruecolor($size, $size);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);
        imagecopyresampled($canvas, $image, 0, 0, $srcX, $srcY, $size, $size, $side, $side);

        $stored = function_exists('imagewebp')
            ? imagewebp($canvas, $destination, 86)
            : imagejpeg($canvas, $destination, 88);

        imagedestroy($canvas);
        imagedestroy($image);

        return (bool) $stored;
    }

    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => __('uploads.too_large', ['max' => (string) round((int) $this->config->get('security.upload.max_size', 10485760) / 1048576, 1)]),
            UPLOAD_ERR_PARTIAL => __('uploads.partial'),
            UPLOAD_ERR_NO_FILE => __('uploads.no_file'),
            UPLOAD_ERR_NO_TMP_DIR => __('uploads.server_error'),
            UPLOAD_ERR_CANT_WRITE => __('uploads.server_error'),
            UPLOAD_ERR_EXTENSION => __('uploads.server_error'),
            default => __('uploads.server_error'),
        };
    }
}
