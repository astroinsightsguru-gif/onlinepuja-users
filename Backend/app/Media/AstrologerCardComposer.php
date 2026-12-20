<?php

namespace App\Media;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Composites a branded "astrologer card" for social posts: the batch's
 * AI-generated devotional background + the astrologer's own circular profile
 * photo, their name, and an "Online Puja" lockup burned in with GD. This is
 * what puts the astrologer's face on every post that goes out in their name.
 *
 * If the photo is missing or unreadable it falls back to the plain background
 * asset — a post without a face still ships.
 */
class AstrologerCardComposer
{
    protected const SIZE = 1080;

    protected function fontBold(): string
    {
        return base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
    }

    protected function fontRegular(): string
    {
        return base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');
    }

    /**
     * @param  string  $backgroundPath  media_assets.path of the generated background
     * @param  string|null  $photoPath  astrologers.profileImage (public/... path or URL)
     * @return array{ok:bool,asset_id:?int,path:?string,url:?string,error:string}
     */
    public function compose(string $backgroundPath, ?string $photoPath, string $astrologerName, ?int $astrologerId = null): array
    {
        if (! function_exists('imagecreatetruecolor')) {
            return $this->fail('GD is not available.');
        }

        $bgBytes = $this->readBytes($backgroundPath);

        if ($bgBytes === null) {
            return $this->fail('Could not read the background image.');
        }

        $bg = @imagecreatefromstring($bgBytes);

        if (! $bg) {
            return $this->fail('Background image is not a valid image.');
        }

        $canvas = $this->coverResize($bg, self::SIZE, self::SIZE);
        imagedestroy($bg);

        $this->drawBottomScrim($canvas);
        $this->drawAvatar($canvas, $photoPath);
        $this->drawText($canvas, $astrologerName);

        ob_start();
        imagepng($canvas);
        $out = ob_get_clean();
        imagedestroy($canvas);

        return $this->persist($out, $backgroundPath, $astrologerId);
    }

    protected function coverResize(\GdImage $src, int $w, int $h): \GdImage
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = max($w / $sw, $h / $sh);
        $nw = (int) ceil($sw * $scale);
        $nh = (int) ceil($sh * $scale);

        $dst = imagecreatetruecolor($w, $h);
        imagecopyresampled($dst, $src, (int) (($w - $nw) / 2), (int) (($h - $nh) / 2), 0, 0, $nw, $nh, $sw, $sh);

        return $dst;
    }

    /** Dark gradient across the bottom third so text and the avatar read cleanly. */
    protected function drawBottomScrim(\GdImage $img): void
    {
        $start = (int) (self::SIZE * 0.52);

        for ($y = $start; $y < self::SIZE; $y++) {
            $t = ($y - $start) / (self::SIZE - $start);
            $alpha = (int) round(110 * (1 - $t)); // 110 (transparent-ish) -> 0 (opaque)
            $col = imagecolorallocatealpha($img, 12, 8, 20, $alpha);
            imagefilledrectangle($img, 0, $y, self::SIZE, $y, $col);
        }
    }

    protected function drawAvatar(\GdImage $canvas, ?string $photoPath): void
    {
        if (! $photoPath) {
            return;
        }

        $bytes = $this->readBytes($photoPath);

        if ($bytes === null) {
            return;
        }

        $photo = @imagecreatefromstring($bytes);

        if (! $photo) {
            return;
        }

        $d = 260; // avatar diameter
        $square = $this->coverResize($photo, $d, $d);
        imagedestroy($photo);

        // Circular mask
        $mask = imagecreatetruecolor($d, $d);
        imagealphablending($mask, false);
        imagesavealpha($mask, true);
        $transparent = imagecolorallocatealpha($mask, 0, 0, 0, 127);
        imagefilledrectangle($mask, 0, 0, $d, $d, $transparent);
        $opaque = imagecolorallocatealpha($mask, 255, 255, 255, 0);
        imagefilledellipse($mask, (int) ($d / 2), (int) ($d / 2), $d, $d, $opaque);

        $circle = imagecreatetruecolor($d, $d);
        imagealphablending($circle, false);
        imagesavealpha($circle, true);

        for ($x = 0; $x < $d; $x++) {
            for ($y = 0; $y < $d; $y++) {
                $mAlpha = (imagecolorat($mask, $x, $y) >> 24) & 0xFF;
                $src = imagecolorat($square, $x, $y);
                $r = ($src >> 16) & 0xFF;
                $g = ($src >> 8) & 0xFF;
                $b = $src & 0xFF;
                imagesetpixel($circle, $x, $y, imagecolorallocatealpha($circle, $r, $g, $b, $mAlpha));
            }
        }

        imagedestroy($mask);
        imagedestroy($square);

        $cx = (int) ((self::SIZE - $d) / 2);
        $cy = (int) (self::SIZE * 0.52) - (int) ($d / 2);

        // Soft ring
        $ring = imagecolorallocatealpha($canvas, 255, 214, 150, 20);
        imagesetthickness($canvas, 6);
        imageellipse($canvas, (int) (self::SIZE / 2), $cy + (int) ($d / 2), $d + 10, $d + 10, $ring);
        imagesetthickness($canvas, 1);

        imagealphablending($canvas, true);
        imagecopy($canvas, $circle, $cx, $cy, 0, 0, $d, $d);
        imagedestroy($circle);
    }

    protected function drawText(\GdImage $canvas, string $name): void
    {
        $name = trim($name) !== '' ? trim($name) : 'Online Puja Astrologer';
        $white = imagecolorallocate($canvas, 255, 255, 255);
        $gold = imagecolorallocate($canvas, 255, 206, 128);

        $centerY = (int) (self::SIZE * 0.72);

        $this->centeredText($canvas, $name, 40, $this->fontBold(), $white, $centerY);
        $this->centeredText($canvas, 'Vedic Astrologer  ·  Online Puja', 21, $this->fontRegular(), $gold, $centerY + 52);
    }

    protected function centeredText(\GdImage $img, string $text, int $size, string $font, int $color, int $y): void
    {
        if (! is_file($font)) {
            // Bitmap fallback — coarse, but never blank.
            $w = imagefontwidth(5) * strlen($text);
            imagestring($img, 5, (int) ((self::SIZE - $w) / 2), $y, $text, $color);

            return;
        }

        $box = imagettfbbox($size, 0, $font, $text);
        $width = abs($box[2] - $box[0]);
        $x = (int) ((self::SIZE - $width) / 2);

        imagettftext($img, $size, 0, $x + 2, $y + 2, imagecolorallocatealpha($img, 0, 0, 0, 70), $font, $text);
        imagettftext($img, $size, 0, $x, $y, $color, $font, $text);
    }

    /**
     * @return array{ok:bool,asset_id:?int,path:?string,url:?string,error:string}
     */
    protected function persist(string $png, string $backgroundPath, ?int $astrologerId): array
    {
        $filename = 'astro_card_'.($astrologerId ?: 'x').'_'.Str::random(12).'.png';

        try {
            $path = \App\Helpers\StorageHelper::uploadToActiveStorage($png, $filename, 'brain_media');
        } catch (\Throwable $e) {
            return $this->fail('Composited but could not be stored: '.$e->getMessage());
        }

        if (! $path) {
            return $this->fail('Storage returned no path for the composited card.');
        }

        $id = DB::table('media_assets')->insertGetId([
            'kind' => 'image',
            'provider' => 'composed',
            'model' => 'astrologer-card',
            'prompt' => 'Astrologer card composite over '.$backgroundPath,
            'prompt_hash' => hash('sha256', $filename),
            'preset' => 'instagram_square',
            'path' => $path,
            'mime' => 'image/png',
            'width' => self::SIZE,
            'height' => self::SIZE,
            'bytes' => strlen($png),
            'meta' => json_encode(['astrologer_id' => $astrologerId, 'background' => $backgroundPath]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'ok' => true,
            'asset_id' => (int) $id,
            'path' => $path,
            'url' => (new ImageStudio(app(\App\AI\ProviderManager::class)))->publicUrl($path),
            'error' => '',
        ];
    }

    protected function readBytes(string $path): ?string
    {
        if (Str::startsWith($path, ['http://', 'https://'])) {
            try {
                $res = Http::timeout(20)->get($path);

                return $res->successful() ? $res->body() : null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        $local = Str::startsWith($path, 'public/') ? base_path($path) : $path;

        return is_file($local) ? (file_get_contents($local) ?: null) : null;
    }

    protected function fail(string $error): array
    {
        return ['ok' => false, 'asset_id' => null, 'path' => null, 'url' => null, 'error' => $error];
    }
}
