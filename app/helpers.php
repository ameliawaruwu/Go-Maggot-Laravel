<?php

use App\Support\Cdn;

if (!function_exists('cdn_url')) {
    /**
     * URL aset dari CDNKroombox jika sudah dimigrasi, atau asset() lokal jika belum.
     * Contoh: cdn_url('photo/' . $produk->gambar), cdn_url('images/Kandang.png')
     */
    function cdn_url(?string $path): string
    {
        return Cdn::url($path);
    }
}

if (!function_exists('cdn_signed_url')) {
    /** Signed URL berbatas waktu, untuk file privat seperti bukti pembayaran. */
    function cdn_signed_url(?string $path, ?int $ttl = null): string
    {
        return Cdn::signedUrl($path, $ttl);
    }
}

if (!function_exists('safe_html')) {
    /**
     * Bersihkan HTML (mis. konten artikel) dari skrip & atribut berbahaya,
     * tetapi pertahankan format dasar (paragraf, judul, list, link, gambar).
     * Gunakan di Blade: {!! safe_html($article->konten) !!}
     */
    function safe_html(?string $html): string
    {
        static $purifier = null;

        if ($purifier === null) {
            $cacheDir = storage_path('framework/cache/htmlpurifier');
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0755, true);
            }

            $config = \HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', $cacheDir);
            $config->set('HTML.Allowed',
                'div[class],span[class],p[class],br,hr,'
                . 'h1[class],h2[class],h3[class],h4[class],h5[class],h6[class],'
                . 'strong,b,em,i,u,s,blockquote,code,pre,'
                . 'ul[class],ol[class],li[class],'
                . 'a[href|title|target|rel],img[src|alt|width|height|class],'
                . 'table[class],thead,tbody,tr,th,td'
            );
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('HTML.TargetNoopener', true);

            $purifier = new \HTMLPurifier($config);
        }

        return $purifier->purify((string) $html);
    }
}
