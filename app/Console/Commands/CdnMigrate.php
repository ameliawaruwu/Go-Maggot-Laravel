<?php

namespace App\Console\Commands;

use App\Support\Cdn;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Memindahkan file lokal ke CDNKroombox.
 *
 *   php artisan cdn:migrate --dry-run      # lihat daftar file tanpa upload
 *   php artisan cdn:migrate                # upload semua yang belum ada di CDN
 *   php artisan cdn:migrate --rewrite-css  # + ganti url(../images/..) di CSS ke URL CDN
 *
 * Aman dijalankan ulang: file yang sudah tercatat di cdn_assets dilewati.
 * File lokal TIDAK dihapus (tetap jadi cadangan).
 */
class CdnMigrate extends Command
{
    protected $signature = 'cdn:migrate
        {--dry-run : Tampilkan file yang akan diupload tanpa mengupload}
        {--rewrite-css : Ganti url() gambar di public/css ke URL CDN setelah upload}
        {--only= : Hanya folder tertentu, pisahkan koma (photo,images,uploads,storage)}';

    protected $description = 'Upload semua gambar/file web ke CDNKroombox dan catat pemetaannya';

    /** Ekstensi yang jelas bukan aset (file unduhan setengah jadi, dll). */
    private const SKIP_EXT = ['crdownload', 'part', 'tmp', 'ds_store', 'gitignore', 'php', 'htaccess'];

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');

        if (!$dry && !Cdn::enabled()) {
            $this->error('CDN_API_KEY belum diisi di .env (atau CDN_ENABLED=false).');
            return self::FAILURE;
        }

        $files = $this->collect();
        $private = $this->privatePaths();
        $done = Cdn::map();

        // semua file di folder bukti_bayar mana pun juga privat
        foreach (array_keys($files) as $rel) {
            if (str_contains($rel, 'bukti_bayar/')) {
                $private[$rel] = true;
            }
        }

        $todo = array_filter($files, fn ($abs, $rel) => !isset($done[$rel]), ARRAY_FILTER_USE_BOTH);

        $this->info(sprintf('Total file: %d | sudah di CDN: %d | akan diupload: %d (privat: %d)',
            count($files), count($files) - count($todo), count($todo),
            count(array_intersect_key($todo, $private))));

        if ($dry) {
            foreach ($todo as $rel => $abs) {
                $this->line(($private[$rel] ?? false ? '[privat] ' : '         ') . $rel);
            }
            return self::SUCCESS;
        }

        $ok = 0;
        $failed = [];
        $bar = $this->output->createProgressBar(count($todo));
        foreach ($todo as $rel => $abs) {
            try {
                Cdn::uploadPath($abs, $rel, isset($private[$rel]));
                $ok++;
            } catch (\Throwable $e) {
                $failed[$rel] = $e->getMessage();
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine(2);

        $this->info("Berhasil: {$ok}");
        if ($failed) {
            $this->warn('Gagal: ' . count($failed));
            foreach ($failed as $rel => $msg) {
                $this->line("  - {$rel}: {$msg}");
            }
        }

        if ($this->option('rewrite-css')) {
            $this->rewriteCss();
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<string,string> local_path => absolute path */
    private function collect(): array
    {
        $roots = [
            'photo'   => public_path('photo'),
            'images'  => public_path('images'),
            'uploads' => public_path('uploads'),
            'storage' => storage_path('app/public'), // disajikan sebagai /storage/...
        ];

        if ($only = $this->option('only')) {
            $roots = array_intersect_key($roots, array_flip(array_map('trim', explode(',', $only))));
        }

        $out = [];
        foreach ($roots as $prefix => $dir) {
            if (!File::isDirectory($dir)) {
                continue;
            }
            /** @var SplFileInfo $f */
            foreach (File::allFiles($dir) as $f) {
                $ext = strtolower($f->getExtension());
                if ($ext === '' || in_array($ext, self::SKIP_EXT, true) || str_starts_with($f->getFilename(), '.')) {
                    continue;
                }
                $rel = $prefix . '/' . str_replace('\\', '/', $f->getRelativePathname());
                $out[$rel] = $f->getRealPath();
            }
        }
        ksort($out);

        return $out;
    }

    /** Bukti pembayaran = privat (hanya ditampilkan lewat signed URL). */
    private function privatePaths(): array
    {
        $paths = [];
        foreach (File::isDirectory(public_path('uploads/bukti_bayar')) ? File::allFiles(public_path('uploads/bukti_bayar')) : [] as $f) {
            $paths['uploads/bukti_bayar/' . $f->getFilename()] = true;
        }
        try {
            DB::table('pembayaran')->whereNotNull('bukti_bayar')->where('bukti_bayar', '!=', '')
                ->pluck('bukti_bayar')
                ->each(function ($b) use (&$paths) {
                    $paths['photo/' . $b] = true;
                    $paths['uploads/bukti_bayar/' . $b] = true;
                });
        } catch (\Throwable $e) {
            // tabel tidak ada -> abaikan
        }

        return $paths;
    }

    /** Ganti url(../images/x.jpg) di public/css menjadi URL CDN untuk gambar yang sudah dimigrasi. */
    private function rewriteCss(): void
    {
        $changed = 0;
        foreach (File::allFiles(public_path('css')) as $css) {
            if (strtolower($css->getExtension()) !== 'css') {
                continue;
            }
            $dir = dirname($css->getRealPath());
            $src = File::get($css->getRealPath());

            $new = preg_replace_callback('/url\(\s*([\'"]?)([^\'")]+)\1\s*\)/i', function ($m) use ($dir) {
                $ref = trim($m[2]);
                if (preg_match('#^(https?:|data:|//|\#)#i', $ref)) {
                    return $m[0];
                }
                $clean = str_replace('\\ ', ' ', preg_replace('/[?#].*$/', '', $ref));
                $abs = realpath($dir . DIRECTORY_SEPARATOR . $clean);
                $public = realpath(public_path());
                if (!$abs || !str_starts_with($abs, $public)) {
                    return $m[0];
                }
                $rel = str_replace('\\', '/', ltrim(substr($abs, strlen($public)), '\\/'));
                return Cdn::has($rel) ? "url('" . Cdn::url($rel) . "')" : $m[0];
            }, $src);

            if ($new !== $src) {
                File::put($css->getRealPath(), $new);
                $changed++;
            }
        }
        $this->info("CSS diperbarui: {$changed} file");
    }
}
