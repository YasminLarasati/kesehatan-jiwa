<?php

namespace App\Support;

/**
 * Mencegah "CSV injection": teks yang diawali = + - @ akan dianggap RUMUS saat file dibuka di Excel.
 * Nama dan alamat diketik warga, jadi harus dibersihkan sebelum diekspor.
 */
class CsvAman
{
    public static function bersih(mixed $nilai): mixed
    {
        if ($nilai === null) {
            return '';
        }
        if (is_string($nilai) && preg_match('/^[=+\-@\t\r]/', $nilai)) {
            return "'" . $nilai;
        }

        return $nilai;
    }
}
