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
