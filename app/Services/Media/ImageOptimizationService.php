<?php

namespace App\Services\Media;

use App\Models\CardMedia;
use App\Models\CardService;
use App\Models\DigitalCard;
use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageOptimizationService
{
    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public const MAX_FILE_BYTES = 8 * 1024 * 1024; // 8 MB ceiling
    public const MAX_DIMENSION = 6000;

    public const COLLECTION_PRESETS = [
        'profile' => ['w' => 720, 'h' => 960, 'q' => 82, 'thumb' => false],
        'cover' => ['w' => 1200, 'h' => 640, 'q' => 80, 'thumb' => false],
        'logo' => ['w' => 480, 'h' => 480, 'q' => 86, 'thumb' => false],
        'about' => ['w' => 800, 'h' => 560, 'q' => 80, 'thumb' => false],
        'service' => ['w' => 960, 'h' => 720, 'q' => 84, 'thumb' => false],
        'product' => ['w' => 960, 'h' => 720, 'q' => 84, 'thumb' => false],
        'gallery' => ['w' => 960, 'h' => 760, 'q' => 80, 'thumb' => true],
    ];

    public static function serverMaxUploadBytes(): int
    {
        $limits = [
            self::parseIniBytes((string) ini_get('upload_max_filesize')),
            self::parseIniBytes((string) ini_get('post_max_size')),
            self::MAX_FILE_BYTES,
        ];
        $positive = array_filter($limits, fn ($v) => $v > 0);
        return $positive ? min($positive) : self::MAX_FILE_BYTES;
    }

    public static function serverMaxUploadLabel(): string
    {
        $bytes = self::serverMaxUploadBytes();
        return round($bytes / 1048576, 1) . ' MB';
    }

    public static function parseIniBytes(string $val): int
    {
        $val = trim($val);
        if ($val === '') {
            return 0;
        }
        $unit = strtolower(substr($val, -1));
        $num = (float) $val;
        return match ($unit) {
            'g' => (int) ($num * 1073741824),
            'm' => (int) ($num * 1048576),
            'k' => (int) ($num * 1024),
            default => (int) $num,
        };
    }

    public static function uploadErrorMessage(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Image exceeds the server upload limit (' . self::serverMaxUploadLabel() . '). Please choose a smaller JPG, PNG, or WebP photo.',
            UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No image file was selected.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server temporary upload directory is missing.',
            UPLOAD_ERR_CANT_WRITE => 'Server could not write the uploaded image to disk.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension blocked the image upload.',
            default => 'The uploaded file is invalid or incomplete.',
        };
    }

    /**
     * Validate, re-encode (stripping EXIF/metadata), resize and save as WebP.
     *
     * @return array{path:string,thumb_path:?string,width:int,height:int,file_size:int,mime_type:string}
     */
    public function storeOptimized(
        UploadedFile $file,
        Tenant $tenant,
        string $collection = 'gallery',
        ?int $maxWidth = null,
        ?int $maxHeight = null,
        ?int $quality = null,
        ?bool $makeThumb = null
    ): array {
        if (!$file->isValid()) {
            throw new RuntimeException(self::uploadErrorMessage($file->getError()));
        }

        if ($file->getSize() > self::MAX_FILE_BYTES) {
            throw new RuntimeException('Image must be 8 MB or smaller.');
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            throw new RuntimeException('Temporary uploaded file could not be read.');
        }

        $realMime = $file->getMimeType() ?: '';
        if (!in_array($realMime, self::ALLOWED_MIMES, true)) {
            throw new RuntimeException('Only JPG, PNG, and WebP images are allowed (SVG and other files are blocked for security).');
        }

        $info = @getimagesize($realPath);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('The uploaded file is not a valid JPG, PNG, or WebP image.');
        }

        [$srcW, $srcH] = $info;
        if ($srcW < 10 || $srcH < 10 || $srcW > self::MAX_DIMENSION || $srcH > self::MAX_DIMENSION) {
            throw new RuntimeException('Image dimensions must be between 10px and 6000px.');
        }

        $preset = self::COLLECTION_PRESETS[$collection] ?? self::COLLECTION_PRESETS['gallery'];
        $maxWidth = $maxWidth ?? $preset['w'];
        $maxHeight = $maxHeight ?? $preset['h'];
        $quality = $quality ?? $preset['q'];
        $makeThumb = $makeThumb ?? $preset['thumb'];

        $srcImg = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (!$srcImg) {
            throw new RuntimeException('Unable to decode the uploaded image. Try exporting it again as JPG or PNG.');
        }

        // Fix mobile camera EXIF orientation for JPEG uploads automatically
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($realPath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $rotated = match ($orientation) {
                3 => imagerotate($srcImg, 180, 0),
                6 => imagerotate($srcImg, -90, 0),
                8 => imagerotate($srcImg, 90, 0),
                default => false,
            };
            if ($rotated instanceof \GdImage) {
                imagedestroy($srcImg);
                $srcImg = $rotated;
                $srcW = imagesx($srcImg);
                $srcH = imagesy($srcImg);
            }
        }

        [$dstW, $dstH] = $this->fitDimensions($srcW, $srcH, $maxWidth, $maxHeight);
        $webpBytes = $this->encodeWebp($srcImg, $srcW, $srcH, $dstW, $dstH, $quality);

        $thumbBytes = null;
        if ($makeThumb) {
            [$tW, $tH] = $this->fitDimensions($srcW, $srcH, 480, 480);
            $thumbBytes = $this->encodeWebp($srcImg, $srcW, $srcH, $tW, $tH, 76);
        }

        imagedestroy($srcImg);

        $totalNewBytes = strlen($webpBytes) + ($thumbBytes ? strlen($thumbBytes) : 0);
        if ($tenant->storage_used_bytes + $totalNewBytes > $tenant->storageLimitBytes()) {
            throw new RuntimeException('Storage quota exceeded for this client (' . $tenant->storage_limit_mb . ' MB). Remove unused gallery images or increase storage.');
        }

        $folder = "tenants/{$tenant->id}/{$collection}";
        $token = Str::lower(Str::random(24));
        $path = "{$folder}/{$token}.webp";
        $saved = Storage::disk('public')->put($path, $webpBytes);

        if (!$saved) {
            throw new RuntimeException('Could not save optimized image to public storage. Check storage folder permissions.');
        }

        $thumbPath = null;
        if ($thumbBytes !== null) {
            $thumbPath = "{$folder}/{$token}_thumb.webp";
            Storage::disk('public')->put($thumbPath, $thumbBytes);
        }

        $tenant->increment('storage_used_bytes', $totalNewBytes);

        return [
            'path' => '/storage/' . $path,
            'thumb_path' => $thumbPath ? '/storage/' . $thumbPath : null,
            'width' => $dstW,
            'height' => $dstH,
            'file_size' => $totalNewBytes,
            'mime_type' => 'image/webp',
        ];
    }

    /**
     * Delete a stored file ONLY when no card, service, or gallery record still references it.
     */
    public function deleteStoredPath(?string $publicPath, ?Tenant $tenant = null): void
    {
        if (!$publicPath || !str_starts_with($publicPath, '/storage/')) {
            return;
        }

        $rel = substr($publicPath, strlen('/storage/'));
        if (str_contains($rel, '..')) {
            return;
        }

        // Guard against deleting a file still referenced elsewhere
        $stillUsed = DigitalCard::withTrashed()
            ->where(function ($q) use ($publicPath) {
                $q->where('profile_photo_path', $publicPath)
                    ->orWhere('cover_photo_path', $publicPath)
                    ->orWhere('company_logo_path', $publicPath)
                    ->orWhere('about_photo_path', $publicPath);
            })->exists()
            || CardService::where('image_path', $publicPath)->exists()
            || CardMedia::where('path', $publicPath)->orWhere('thumb_path', $publicPath)->exists();

        if ($stillUsed) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($rel)) {
            $size = $disk->size($rel);
            $disk->delete($rel);
            if ($tenant && $size > 0) {
                $tenant->storage_used_bytes = max(0, $tenant->storage_used_bytes - $size);
                $tenant->save();
            }
        }
    }

    private function fitDimensions(int $srcW, int $srcH, int $maxW, int $maxH): array
    {
        if ($srcW <= $maxW && $srcH <= $maxH) {
            return [$srcW, $srcH];
        }
        $ratio = min($maxW / $srcW, $maxH / $srcH);
        return [max(1, (int) round($srcW * $ratio)), max(1, (int) round($srcH * $ratio))];
    }

    private function encodeWebp(\GdImage $src, int $srcW, int $srcH, int $dstW, int $dstH, int $quality): string
    {
        $dst = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $dstW, $dstH, $transparent);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        ob_start();
        $ok = imagewebp($dst, null, $quality);
        $bytes = ob_get_clean();
        imagedestroy($dst);

        if (!$ok || !$bytes) {
            throw new RuntimeException('Failed to encode WebP image.');
        }

        return $bytes;
    }
}
