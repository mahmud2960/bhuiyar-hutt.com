<?php

namespace App\Services;

use App\Models\NittozSetting;
use App\Models\Product;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class NittozImporter
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    private const MAX_BYTES = 5 * 1024 * 1024;

    public static function media(array $remote): array
    {
        $images = array_merge([$remote['thumbnail'] ?? null], $remote['images'] ?? []);
        foreach ($remote['variants'] ?? [] as $group) {
            foreach ($group['values'] ?? [] as $value) {
                $images[] = $value['image'] ?? null;
            }
        }
        return array_values(array_unique(array_filter($images, fn ($url) => is_string($url) && $url !== '')));
    }

    public static function trustedImage(string $url): bool
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        return filter_var($url, FILTER_VALIDATE_URL) && ($parts['scheme'] ?? '') === 'https'
            && ($host === 'nittoz.com' || NittozSetting::validHost($host))
            && !isset($parts['user']) && !isset($parts['port'])
            && str_starts_with($parts['path'] ?? '', '/uploads/');
    }

    public static function defaults(array $remote): array
    {
        $video = $remote['yt_video_id'] ?? '';
        return [
            'name' => Str::limit((string) ($remote['name'] ?? ''), 150, ''),
            'regular_price' => $remote['regular_price'] ?? null, 'buy_price' => $remote['wholesale_price'] ?? null,
            'qty' => max(0, (int) data_get($remote, 'inventory.stock', 0)),
            'product_code' => Str::limit((string) data_get($remote, 'inventory.sku', ''), 150, ''),
            'short_description' => strip_tags((string) ($remote['short_description'] ?? '')),
            'long_description' => nl2br(e(strip_tags((string) ($remote['description'] ?? '')))),
            'product_type' => 'feature', 'priority' => 1000,
            'rating' => max(0, min(5, (int) data_get($remote, 'review.rating', 0))) ?: null,
            'video_link' => is_string($video) && preg_match('/\A[\w-]{11}\z/', $video) ? 'https://www.youtube.com/embed/'.$video : null,
        ];
    }

    public function save(string $host, int $id, array $remote, array $fields, array $variants, $cover = null, array $gallery = [], array $colors = [], array $sizes = [], array $related = []): Product
    {
        $fields += self::defaults($remote);
        if (trim($fields['name']) === '' || !is_numeric($fields['regular_price']) || $fields['regular_price'] <= 0 || $fields['regular_price'] > 999999.99) {
            throw new DomainException('The product needs a valid name and selling price. Open View / Import to review it.');
        }
        $urls = self::media($remote);
        if (!$cover && !$urls) {
            throw new DomainException('Nittoz did not provide an image. Open View / Import and upload one.');
        }
        $files = [];
        $deadline = microtime(true) + 17;
        try {
            $main = $cover ? $this->write($cover->getContent(), 'product/images', $files)
                : $this->write($this->download(array_shift($urls), $deadline), 'product/images', $files);
            $galleryNames = [];
            foreach ($urls as $url) {
                $galleryNames[] = $this->write($this->download($url, $deadline), 'galleryImage', $files);
            }
            foreach ($gallery as $image) {
                $galleryNames[] = $this->write($image->getContent(), 'galleryImage', $files);
            }
            return DB::transaction(function () use ($host, $id, $fields, $variants, $main, $galleryNames, $colors, $sizes, $related) {
                $product = new Product();
                $product->forceFill($fields + [
                    'b_product_id' => $id, 'slug' => (Str::slug($fields['name']) ?: 'product').'-nittoz-'.Str::lower(Str::random(8)),
                    'is_variable' => $variants !== [], 'status' => 0, 'image' => $main,
                ])->save();
                DB::table('nittoz_products')->insert(['product_id' => $product->id, 'host' => $host, 'external_id' => $id, 'variants' => json_encode($variants, JSON_THROW_ON_ERROR)]);
                foreach ($variants ? array_keys($variants) : array_unique(array_filter($sizes)) as $size) {
                    $product->sizes()->create(['size' => $size]);
                }
                foreach (array_unique(array_filter($colors)) as $color) {
                    $product->colors()->create(['color' => $color]);
                }
                foreach (array_unique($related) as $relatedId) {
                    DB::table('related_products')->insert(['product_id' => $product->id, 'related_product_id' => $relatedId]);
                }
                foreach ($galleryNames as $name) {
                    $product->productImages()->create(['gallery_image' => $name]);
                }
                return $product;
            });
        } catch (\Throwable $e) {
            File::delete($files);
            throw $e;
        }
    }

    private function download(string $url, float $deadline): string
    {
        $remaining = $deadline - microtime(true);
        if (!self::trustedImage($url) || $remaining <= 0) {
            throw new DomainException('A supplier image URL is unsupported or the image download timed out. No partial draft was saved.');
        }
        $timeout = min(5, $remaining);
        $response = Http::withOptions(['stream' => true, 'connect_timeout' => min(3, $timeout), 'read_timeout' => $timeout])
            ->timeout($timeout)->withoutRedirecting()->get($url);
        $stream = $response->toPsrResponse()->getBody();
        try {
            if (!$response->successful() || (int) $response->header('Content-Length') > self::MAX_BYTES) {
                throw new DomainException('A supplier image could not be downloaded or exceeded 5 MB. No partial draft was saved.');
            }
            $bytes = '';
            while (!$stream->eof()) {
                if (microtime(true) > $deadline || strlen($bytes) > self::MAX_BYTES) {
                    throw new DomainException('A supplier image exceeded the size or download limit. No partial draft was saved.');
                }
                $chunk = $stream->read(65536);
                if ($chunk === '' && !$stream->eof()) {
                    throw new DomainException('A supplier image download was incomplete. No partial draft was saved.');
                }
                $bytes .= $chunk;
            }
            return $bytes;
        } finally {
            $stream->close();
        }
    }

    private function write(string $bytes, string $directory, array &$files): string
    {
        $info = strlen($bytes) <= self::MAX_BYTES ? @getimagesizefromstring($bytes) : false;
        $ext = self::TYPES[$info['mime'] ?? ''] ?? null;
        if (!$ext || $info[0] * $info[1] > 40000000) {
            throw new DomainException('A product image is invalid or exceeds the supported size.');
        }
        $path = public_path($directory);
        File::ensureDirectoryExists($path);
        $name = 'nittoz-'.Str::uuid().'.'.$ext;
        $files[] = $path.'/'.$name;
        if (File::put($path.'/'.$name, $bytes) !== strlen($bytes)) {
            throw new DomainException('Product image could not be saved. Check upload directory permissions.');
        }
        return $name;
    }
}
