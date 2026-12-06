<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Catatan: trait WithoutModelEvents mematikan semua model event saat
     * seeding — termasuk hook `creating` di model Asset yang membuat kode
     * aset otomatis. Karena itu AssetSeeder mengisi `asset_code` secara
     * eksplisit (AST-0001 ... AST-0014). Di pemakaian normal (form / tinker /
     * test) hook itu tetap jalan.
     */
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            UserSeeder::class,
            AssetSeeder::class,
            LoanSeeder::class,
        ]);
    }
}
