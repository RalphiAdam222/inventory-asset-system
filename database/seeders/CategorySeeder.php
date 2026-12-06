<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Laptop', 'description' => 'Laptop dan notebook untuk kerja.'],
            ['name' => 'Monitor', 'description' => 'Monitor, layar, dan proyektor.'],
            ['name' => 'Printer', 'description' => 'Printer, scanner, dan mesin fotokopi.'],
            ['name' => 'Network', 'description' => 'Router, switch, access point, dan kabel jaringan.'],
            ['name' => 'Furniture', 'description' => 'Meja, kursi, lemari, dan perabot kantor.'],
            ['name' => 'Other', 'description' => 'Aset lain yang tidak masuk kategori di atas.'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => Str::slug($category['name'])],
                $category
            );
        }
    }
}
