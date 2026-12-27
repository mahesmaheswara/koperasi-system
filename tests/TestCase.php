<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tes membuat dan menghapus tabel. Bila config ter-cache atau DB_* diset di shell,
     * phpunit.xml tidak berlaku dan tes bisa mengenai database sungguhan. Hentikan di sini.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $conn = config('database.default');
        $db   = config("database.connections.{$conn}.database");
        if ($conn !== 'sqlite' || $db !== ':memory:') {
            throw new \RuntimeException("Tes dibatalkan: koneksi aktif '{$conn}' ({$db}), bukan sqlite :memory:. Jalankan `php artisan config:clear` dan kosongkan variabel DB_* di shell.");
        }
    }
}
