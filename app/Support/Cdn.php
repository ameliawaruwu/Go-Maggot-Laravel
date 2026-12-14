<?php

namespace App\Support;

use App\Models\CdnAsset;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Integrasi CDNKroombox Edge API (openapi.yml v2.0.0).
 *
 * Konsep: setiap file tetap punya "local_path" (format yang sama dengan asset(),
 * mis. "photo/123_x.jpg"), lalu tabel cdn_assets memetakannya ke id aset di CDN.
 * Dengan begitu kolom database (gambar, foto_profil, bukti_bayar) TIDAK perlu diubah,
 * dan jika suatu file belum ada di CDN, URL otomatis jatuh kembali ke file lokal.
 */
class Cdn
{
    private const CACHE_KEY = 'cdn_assets_map';

    /** @var array<string, array{0:string,1:bool}>|null local_path => [cdn_id, is_private] */
    protected static ?array $map = null;

    // ------------------------------------------------------------------ config

    public static function enabled(): bool
    {
        return (bool) config('services.cdn.enabled') && filled(config('services.cdn.api_key'));
    }

    public static function baseUrl(): string
    {
        return (string) config('services.cdn.base_url');
    }

    protected static function http(): PendingRequest
    {
        $ca = config('services.cdn.ca_bundle');

        return Http::baseUrl(static::baseUrl())
            ->when($ca && is_file($ca), fn ($r) => $r->withOptions(['verify' => $ca]))
            ->withHeaders(['x-api-key' => (string) config('services.cdn.api_key')])
            ->acceptJson()
            ->timeout(120)
            // ulangi saat rate limit / error edge, tanpa melempar exception
            ->retry(3, 2000, function ($e) {
                if ($e instanceof \Illuminate\Http\Client\ConnectionException) {
                    return true;
                }
                $status = $e instanceof \Illuminate\Http\Client\RequestException ? $e->response->status() : 0;
                if ($status === 429) {
                    // hormati header Retry-After dari edge
                    sleep(min(30, max(1, (int) $e->response->header('Retry-After'))));
                    return true;
                }
                return $status >= 500;
            }, false);
    }

    public static function normalize(?string $path): string
    {
        return ltrim(str_replace('\\', '/', (string) $path), '/');
    }

    // ------------------------------------------------------------------ lookup

    /** @return array<string, array{0:string,1:bool}> */
    public static function map(): array
    {
        if (static::$map === null) {
            try {
                static::$map = Cache::rememberForever(static::CACHE_KEY, fn () => CdnAsset::query()
                    ->get(['local_path', 'cdn_id', 'is_private'])
                    ->mapWithKeys(fn ($a) => [$a->local_path => [$a->cdn_id, (bool) $a->is_private]])
                    ->all());
            } catch (\Throwable $e) {
                static::$map = []; // tabel belum dimigrasi -> pakai file lokal
            }
        }

        return static::$map;
    }

    public static function forget(): void
    {
        Cache::forget(static::CACHE_KEY);
        static::$map = null;
    }

    public static function has(?string $path): bool
    {
        return isset(static::map()[static::normalize($path)]);
    }

    public static function viewUrl(string $cdnId): string
    {
        return static::baseUrl() . '/api/bridge/view/' . rawurlencode($cdnId);
    }

    /**
     * URL publik untuk dipakai di <img src>, CSS, dan respons API.
     * Aset privat (bukti bayar) selalu dikembalikan sebagai signed URL.
     */
    public static function url(?string $path): string
    {
        $p = static::normalize($path);
        $m = static::map()[$p] ?? null;

        if (!$m) {
            return asset($p);
        }

        return $m[1] ? static::signedUrl($p) : static::viewUrl($m[0]);
    }

    /** Signed URL berbatas waktu (POST /api/bridge/sign/{id}), di-cache sampai mendekati kedaluwarsa. */
    public static function signedUrl(?string $path, ?int $ttl = null): string
    {
        $p = static::normalize($path);
        $m = static::map()[$p] ?? null;
        if (!$m) {
            return asset($p);
        }

        $ttl = max(60, min(604800, $ttl ?? (int) config('services.cdn.signed_ttl', 3600)));
        $cacheFor = max(30, $ttl - 300);

        $url = Cache::get("cdn_sig:{$m[0]}:{$ttl}");
        if (!$url && static::enabled()) {
            $res = static::http()->post('/api/bridge/sign/' . rawurlencode($m[0]), ['expiresIn' => $ttl]);
            if ($res->successful() && $res->json('url')) {
                $url = $res->json('url');
                $url = str_starts_with($url, 'http') ? $url : static::baseUrl() . '/' . ltrim($url, '/');
                Cache::put("cdn_sig:{$m[0]}:{$ttl}", $url, $cacheFor);
            } else {
                Log::warning('CDN sign gagal', ['id' => $m[0], 'status' => $res->status()]);
            }
        }

        return $url ?: asset($p);
    }

    // ------------------------------------------------------------------ write

    /**
     * Upload file dari disk ke CDN dan catat pemetaannya.
     * Dipakai oleh perintah migrasi (php artisan cdn:migrate).
     */
    public static function uploadPath(string $absolutePath, string $localPath, bool $private = false): CdnAsset
    {
        $p = static::normalize($localPath);
        $name = basename($p);
        $mime = File::mimeType($absolutePath) ?: 'application/octet-stream';

        // isi file (bukan stream) agar tetap bisa dikirim ulang saat retry
        $res = static::http()
            ->attach('file', File::get($absolutePath), $name)
            ->post('/api/bridge/upload', array_filter([
                'fileName'  => $name,
                'mimeType'  => $mime,
                'projectId' => config('services.cdn.project_id'),
            ]));

        $id = $res->json('fileId') ?? $res->json('id');
        if (!$res->successful() || !$id) {
            throw new RuntimeException("Upload CDN gagal untuk {$p} (HTTP {$res->status()}): " . mb_substr($res->body(), 0, 300));
        }

        static::waitUntilReady($id);

        $asset = CdnAsset::updateOrCreate(
            ['local_path' => $p],
            ['cdn_id' => $id, 'mime_type' => $mime, 'size' => filesize($absolutePath), 'is_private' => $private]
        );
        static::forget();

        return $asset;
    }

    /** Upload diproses async: tunggu status ready (GET /api/bridge/files/{id}). */
    protected static function waitUntilReady(string $id, int $maxSeconds = 60): void
    {
        $deadline = time() + $maxSeconds;
        do {
            $res = static::http()->get('/api/bridge/files/' . rawurlencode($id), ['sign' => 0]);
            $status = strtolower((string) $res->json('status'));
            if ($res->successful() && ($status === '' || in_array($status, ['ready', 'active', 'completed', 'done', 'uploaded'], true))) {
                return;
            }
            if (in_array($status, ['failed', 'error'], true)) {
                throw new RuntimeException("CDN memproses {$id} dengan status gagal.");
            }
            usleep(1_000_000);
        } while (time() < $deadline);

        throw new RuntimeException("CDN belum selesai memproses {$id} setelah {$maxSeconds} detik.");
    }

    /**
     * Pengganti $file->move(public_path($dir), $name) untuk upload baru.
     * Jika CDN tidak aktif/gagal, file disimpan lokal seperti sebelumnya agar fitur tetap jalan.
     */
    public static function put(UploadedFile $file, string $dir, string $name, bool $private = false): void
    {
        $localPath = static::normalize(trim($dir, '/') . '/' . $name);

        if (static::enabled()) {
            try {
                static::uploadPath($file->getRealPath(), $localPath, $private);
                return;
            } catch (\Throwable $e) {
                Log::error('Upload ke CDN gagal, disimpan lokal', ['path' => $localPath, 'error' => $e->getMessage()]);
            }
        }

        $file->move(public_path(trim($dir, '/')), $name);
    }

    /**
     * Pengganti $file->store($dir, 'public'). Mengembalikan path relatif yang sama
     * (mis. "profile/abc.jpg") sehingga view tetap memakai cdn_url('storage/' . $path).
     */
    public static function store(UploadedFile $file, string $dir): string
    {
        $relative = $file->hashName(trim($dir, '/'));

        if (static::enabled()) {
            try {
                static::uploadPath($file->getRealPath(), 'storage/' . $relative);
                return $relative;
            } catch (\Throwable $e) {
                Log::error('Upload ke CDN gagal, disimpan lokal', ['path' => $relative, 'error' => $e->getMessage()]);
            }
        }

        return $file->store(trim($dir, '/'), 'public');
    }

    /** Hapus aset (CDN + file lokal jika masih ada). Aman dipanggil walau file tidak ada. */
    public static function delete(?string $path): void
    {
        $p = static::normalize($path);
        if ($p === '' || str_ends_with($p, '/')) {
            return;
        }

        $asset = CdnAsset::where('local_path', $p)->first();
        if ($asset) {
            if (static::enabled()) {
                $res = static::http()->delete('/api/bridge/files/' . rawurlencode($asset->cdn_id));
                if (!$res->successful() && $res->status() !== 404) {
                    Log::warning('Hapus aset CDN gagal', ['id' => $asset->cdn_id, 'status' => $res->status()]);
                }
            }
            $asset->delete();
            static::forget();
        }

        $local = public_path($p);
        if (File::isFile($local)) {
            File::delete($local);
        }
    }
}
