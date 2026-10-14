<?php

declare(strict_types=1);

namespace App\Core;

final class Uploader
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const ALLOWED = [
        'image/jpeg' => ['jpg', IMAGETYPE_JPEG],
        'image/png' => ['png', IMAGETYPE_PNG],
    ];

    /** @return array{ok:true, path:string, mime:string}|array{ok:false, error:string} */
    public static function storeLogo(array $file, int $organizationId): array
    {
        return self::store($file, $organizationId, 'logos', 'logo');
    }

    /** @return array{ok:true, path:string, mime:string}|array{ok:false, error:string} */
    public static function storeStamp(array $file, int $organizationId): array
    {
        return self::store($file, $organizationId, 'stamps', 'stamp');
    }

    public static function deleteLogo(?string $relativePath): void
    {
        self::delete($relativePath, 'logos');
    }

    public static function deleteStamp(?string $relativePath): void
    {
        self::delete($relativePath, 'stamps');
    }

    /** @return array{ok:true, path:string, mime:string}|array{ok:false, error:string} */
    private static function store(array $file, int $organizationId, string $folder, string $label): array
    {
        $name = ucfirst($label);

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'No file was uploaded.'];
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => "The $label could not be uploaded. Try a smaller PNG or JPG file."];
        }

        $tmp = $file['tmp_name'] ?? '';
        if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Invalid upload.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return ['ok' => false, 'error' => "$name must be a PNG or JPG image up to 5 MB."];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp) ?: '';
        if (!isset(self::ALLOWED[$mime])) {
            return ['ok' => false, 'error' => "$name must be a PNG or JPG image."];
        }

        $info = @getimagesize($tmp);
        if ($info === false || $info[2] !== self::ALLOWED[$mime][1]) {
            return ['ok' => false, 'error' => 'The file is not a valid image.'];
        }

        $ext = self::ALLOWED[$mime][0];
        $relative = $organizationId . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        $dir = STORAGE_PATH . '/uploads/' . $folder . '/' . $organizationId;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => "Unable to store the $label."];
        }
        $dest = STORAGE_PATH . '/uploads/' . $folder . '/' . $relative;

        $saved = $mime === 'image/png'
            ? self::reencodePng($tmp, $dest)
            : self::reencodeJpeg($tmp, $dest);

        if (!$saved) {
            return ['ok' => false, 'error' => 'The image could not be processed.'];
        }

        return ['ok' => true, 'path' => $relative, 'mime' => $mime];
    }

    private static function delete(?string $relativePath, string $folder): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }
        if (str_contains($relativePath, '..') || str_contains($relativePath, '\\')) {
            return;
        }
        $full = STORAGE_PATH . '/uploads/' . $folder . '/' . $relativePath;
        if (is_file($full)) {
            @unlink($full);
        }
    }

    private static function reencodeJpeg(string $src, string $dest): bool
    {
        $im = @imagecreatefromjpeg($src);
        if ($im === false) {
            return false;
        }
        $ok = imagejpeg($im, $dest, 90);
        imagedestroy($im);
        return $ok;
    }

    private static function reencodePng(string $src, string $dest): bool
    {
        $im = @imagecreatefrompng($src);
        if ($im === false) {
            return false;
        }
        imagealphablending($im, false);
        imagesavealpha($im, true);
        $ok = imagepng($im, $dest, 6);
        imagedestroy($im);
        return $ok;
    }
}