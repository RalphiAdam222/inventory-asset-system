<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $staff = User::where('email', 'staff@demo.local')->first();
        $user = User::where('email', 'user@demo.local')->first();

        $categories = Category::pluck('id', 'slug');

        // Kode aset diisi eksplisit: DatabaseSeeder memakai WithoutModelEvents,
        // jadi hook `creating` di model Asset tidak jalan saat seeding.
        $assets = [
            ['asset_code' => 'AST-0001', 'category_id' => $categories['laptop'], 'name' => 'Laptop Lenovo ThinkPad T14', 'brand' => 'Lenovo', 'model' => 'ThinkPad T14 Gen 3', 'serial_number' => 'SN-LNV-T14-001', 'location' => 'Ruang IT', 'purchase_date' => '2024-03-15', 'purchase_price' => 14500000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 3],
            ['asset_code' => 'AST-0002', 'category_id' => $categories['laptop'], 'name' => 'Laptop HP ProBook 440', 'brand' => 'HP', 'model' => 'ProBook 440 G10', 'serial_number' => 'SN-HP-PB-002', 'location' => 'Ruang IT', 'purchase_date' => '2024-06-20', 'purchase_price' => 11200000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 2],
            ['asset_code' => 'AST-0003', 'category_id' => $categories['laptop'], 'name' => 'Laptop ASUS VivoBook 14', 'brand' => 'ASUS', 'model' => 'VivoBook 14 A1400', 'serial_number' => 'SN-ASU-VB-003', 'location' => 'Lantai 2', 'purchase_date' => '2023-11-05', 'purchase_price' => 8900000, 'condition' => 'rusak_ringan', 'status' => 'tersedia', 'quantity' => 1],
            ['asset_code' => 'AST-0004', 'category_id' => $categories['monitor'], 'name' => 'Monitor Samsung 24 inci', 'brand' => 'Samsung', 'model' => 'LS24C310', 'serial_number' => 'SN-SAM-M24-004', 'location' => 'Ruang IT', 'purchase_date' => '2024-01-10', 'purchase_price' => 1750000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 5],
            ['asset_code' => 'AST-0005', 'category_id' => $categories['monitor'], 'name' => 'Monitor LG UltraWide 29 inci', 'brand' => 'LG', 'model' => '29WP500', 'serial_number' => 'SN-LG-UW-005', 'location' => 'Lantai 2', 'purchase_date' => '2024-08-12', 'purchase_price' => 3200000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 2],
            ['asset_code' => 'AST-0006', 'category_id' => $categories['printer'], 'name' => 'Printer Epson L3210', 'brand' => 'Epson', 'model' => 'EcoTank L3210', 'serial_number' => 'SN-EPS-L32-006', 'location' => 'Ruang Administrasi', 'purchase_date' => '2023-09-18', 'purchase_price' => 2350000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 2],
            ['asset_code' => 'AST-0007', 'category_id' => $categories['printer'], 'name' => 'Printer HP LaserJet M232dw', 'brand' => 'HP', 'model' => 'LaserJet M232dw', 'serial_number' => 'SN-HP-LJ-007', 'location' => 'Ruang Administrasi', 'purchase_date' => '2024-02-25', 'purchase_price' => 3100000, 'condition' => 'perlu_perawatan', 'status' => 'perawatan', 'quantity' => 1],
            ['asset_code' => 'AST-0008', 'category_id' => $categories['network'], 'name' => 'Router MikroTik hAP ac2', 'brand' => 'MikroTik', 'model' => 'hAP ac2', 'serial_number' => 'SN-MTK-HAP-008', 'location' => 'Ruang Server', 'purchase_date' => '2023-05-30', 'purchase_price' => 950000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 4],
            ['asset_code' => 'AST-0009', 'category_id' => $categories['network'], 'name' => 'Switch TP-Link 24 Port', 'brand' => 'TP-Link', 'model' => 'TL-SG1024D', 'serial_number' => 'SN-TPL-SW-009', 'location' => 'Ruang Server', 'purchase_date' => '2023-05-30', 'purchase_price' => 1250000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 2],
            ['asset_code' => 'AST-0010', 'category_id' => $categories['network'], 'name' => 'Access Point Ubiquiti UniFi 6', 'brand' => 'Ubiquiti', 'model' => 'UniFi 6 Lite', 'serial_number' => 'SN-UBQ-U6-010', 'location' => 'Lantai 2', 'purchase_date' => '2024-04-08', 'purchase_price' => 1400000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 1],
            ['asset_code' => 'AST-0011', 'category_id' => $categories['furniture'], 'name' => 'Meja Kerja Staff', 'brand' => null, 'model' => null, 'serial_number' => null, 'location' => 'Gudang', 'purchase_date' => '2023-02-14', 'purchase_price' => 850000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 10],
            ['asset_code' => 'AST-0012', 'category_id' => $categories['furniture'], 'name' => 'Kursi Ergonomis', 'brand' => null, 'model' => null, 'serial_number' => null, 'location' => 'Gudang', 'purchase_date' => '2023-02-14', 'purchase_price' => 1200000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 8],
            ['asset_code' => 'AST-0013', 'category_id' => $categories['other'], 'name' => 'Proyektor Epson EB-X06', 'brand' => 'Epson', 'model' => 'EB-X06', 'serial_number' => 'SN-EPS-PJ-013', 'location' => 'Ruang Rapat', 'purchase_date' => '2024-07-01', 'purchase_price' => 5400000, 'condition' => 'baik', 'status' => 'tersedia', 'quantity' => 1, 'assigned_to' => $staff?->id],
            ['asset_code' => 'AST-0014', 'category_id' => $categories['other'], 'name' => 'UPS APC 1100VA', 'brand' => 'APC', 'model' => 'BX1100LI-MS', 'serial_number' => 'SN-APC-UPS-014', 'location' => 'Ruang Server', 'purchase_date' => '2023-12-02', 'purchase_price' => 2100000, 'condition' => 'rusak_berat', 'status' => 'rusak', 'quantity' => 1],
        ];

        foreach ($assets as $data) {
            $asset = Asset::firstOrCreate(['asset_code' => $data['asset_code']], $data);

            if ($asset->wasRecentlyCreated) {
                $asset->logHistory($staff, AssetHistory::ACTION_CREATED, null, $asset->asset_code, 'Aset demo dibuat oleh seeder.');

                if ($asset->status === 'perawatan') {
                    $asset->logHistory($staff, AssetHistory::ACTION_MAINTENANCE, 'tersedia', 'perawatan', 'Masuk perawatan: roller kertas aus.');
                }
            }
        }
    }
}
