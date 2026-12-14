<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pembuat ID acak yang aman (random_int) dan dipastikan belum dipakai di tabel.
 * Menggantikan rand(1, 999) yang mudah ditebak dan sering bentrok.
 *
 * Contoh: UniqueId::make('pesanan', 'id_pesanan', 'PSN-')  => "PSN-482915"
 */
class UniqueId
{
    public static function make(string $table, string $column, string $prefix, int $digits = 6): string
    {
        $min = 10 ** ($digits - 1);
        $max = (10 ** $digits) - 1;

        for ($i = 0; $i < 20; $i++) {
            $id = $prefix . random_int($min, $max);
            if (!DB::table($table)->where($column, $id)->exists()) {
                return $id;
            }
        }

        throw new RuntimeException("Gagal membuat ID unik untuk {$table}.{$column}");
    }
}
