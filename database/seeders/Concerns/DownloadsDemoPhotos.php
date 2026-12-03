<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\Http;
use Throwable;

/** Foto demo lokal: unduh dari Unsplash, atau placeholder GD jika offline. */
trait DownloadsDemoPhotos
{
    /** Unduh foto Unsplash 1600×1200 (JPEG) ke file sementara; null jika gagal (offline, timeout). */
    protected function downloadPhoto(string $id): ?string
    {
        try {
            $response = Http::timeout(20)->get("https://images.unsplash.com/photo-{$id}", [
                'fm' => 'jpg', 'fit' => 'crop', 'w' => 1600, 'h' => 1200, 'q' => 80,
            ]);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful() || ! str_starts_with((string) $response->header('Content-Type'), 'image/')) {
            return null;
        }

        $path = sys_get_temp_dir().'/pasaraset-'.uniqid().'.jpg';
        file_put_contents($path, $response->body());

        return $path;
    }

    /** Gambar placeholder 1600×1200 (langit, tanah, siluet bangunan) dibuat dengan GD. */
    protected function placeholderImage(int $listing, int $photo): string
    {
        $width = 1600;
        $height = 1200;
        $image = imagecreatetruecolor($width, $height);

        // Variasi warna per listing & foto agar tiap gambar terlihat berbeda.
        $hue = ($listing * 47 + $photo * 13) % 360;
        [$skyR, $skyG, $skyB] = $this->hsl($hue, 0.35, 0.78);
        [$groundR, $groundG, $groundB] = $this->hsl(($hue + 90) % 360, 0.30, 0.40);

        $horizon = (int) ($height * (0.55 + ($photo % 3) * 0.05));
        for ($y = 0; $y < $horizon; $y++) {
            $shade = 1 - $y / $horizon * 0.25;
            imageline($image, 0, $y, $width, $y, imagecolorallocate($image, (int) ($skyR * $shade), (int) ($skyG * $shade), (int) ($skyB * $shade)));
        }
        imagefilledrectangle($image, 0, $horizon, $width, $height, imagecolorallocate($image, $groundR, $groundG, $groundB));

        // Siluet bangunan sederhana (atap + badan).
        $body = imagecolorallocate($image, 245, 240, 232);
        $roof = imagecolorallocate($image, 120, 72, 48);
        $x = 300 + ($photo * 137) % 700;
        imagefilledrectangle($image, $x, $horizon - 260, $x + 420, $horizon + 40, $body);
        imagefilledpolygon($image, [$x - 40, $horizon - 260, $x + 210, $horizon - 420, $x + 460, $horizon - 260], $roof);

        $text = imagecolorallocate($image, 40, 40, 40);
        imagestring($image, 5, 40, $height - 50, "PasarAset - foto contoh {$photo}", $text);

        $path = sys_get_temp_dir().'/pasaraset-'.uniqid().'.jpg';
        imagejpeg($image, $path, 85);
        imagedestroy($image);

        return $path;
    }

    /** @return array{int, int, int} */
    protected function hsl(int $h, float $s, float $l): array
    {
        $c = (1 - abs(2 * $l - 1)) * $s;
        $x = $c * (1 - abs(fmod($h / 60, 2) - 1));
        $m = $l - $c / 2;
        [$r, $g, $b] = match (intdiv($h, 60)) {
            0 => [$c, $x, 0], 1 => [$x, $c, 0], 2 => [0, $c, $x],
            3 => [0, $x, $c], 4 => [$x, 0, $c], default => [$c, 0, $x],
        };

        return [(int) (($r + $m) * 255), (int) (($g + $m) * 255), (int) (($b + $m) * 255)];
    }
}
