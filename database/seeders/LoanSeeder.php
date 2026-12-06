<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetHistory;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Seeder;

class LoanSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@demo.local')->first();
        $staff = User::where('email', 'staff@demo.local')->first();
        $user = User::where('email', 'user@demo.local')->first();

        $asset = fn (string $code) => Asset::where('asset_code', $code)->firstOrFail();

        $loans = [
            // 1. Peminjaman aktif yang sudah TERLAMBAT (jatuh tempo kemarin).
            [
                'asset_id' => $asset('AST-0001')->id,
                'borrower_id' => $user->id,
                'approved_by' => $staff->id,
                'loan_date' => now()->subDays(10)->toDateString(),
                'expected_return_date' => now()->subDay()->toDateString(),
                'status' => Loan::STATUS_DIPINJAM,
                'notes' => 'Dipinjam untuk kerja lapangan.',
            ],
            // 2. Peminjaman aktif, masih dalam tenggat.
            [
                'asset_id' => $asset('AST-0004')->id,
                'borrower_id' => $user->id,
                'approved_by' => $staff->id,
                'loan_date' => now()->subDays(2)->toDateString(),
                'expected_return_date' => now()->addDays(5)->toDateString(),
                'status' => Loan::STATUS_DIPINJAM,
                'notes' => 'Monitor tambahan untuk staf baru.',
            ],
            // 3. Peminjaman aktif lain.
            [
                'asset_id' => $asset('AST-0008')->id,
                'borrower_id' => $staff->id,
                'approved_by' => $admin->id,
                'loan_date' => now()->subDay()->toDateString(),
                'expected_return_date' => now()->addDays(6)->toDateString(),
                'status' => Loan::STATUS_DIPINJAM,
                'notes' => 'Router cadangan untuk pengujian jaringan.',
            ],
            // 4. Sudah dikembalikan dalam kondisi baik.
            [
                'asset_id' => $asset('AST-0002')->id,
                'borrower_id' => $user->id,
                'approved_by' => $staff->id,
                'loan_date' => now()->subDays(14)->toDateString(),
                'expected_return_date' => now()->subDays(7)->toDateString(),
                'actual_return_date' => now()->subDays(8)->toDateString(),
                'condition_on_return' => 'baik',
                'status' => Loan::STATUS_DIKEMBALIKAN,
                'notes' => 'Dipinjam untuk presentasi.',
                'return_notes' => 'Dikembalikan tepat waktu, kondisi baik.',
            ],
            // 5. Sudah dikembalikan, kondisi rusak ringan.
            [
                'asset_id' => $asset('AST-0006')->id,
                'borrower_id' => $staff->id,
                'approved_by' => $admin->id,
                'loan_date' => now()->subDays(20)->toDateString(),
                'expected_return_date' => now()->subDays(13)->toDateString(),
                'actual_return_date' => now()->subDays(13)->toDateString(),
                'condition_on_return' => 'rusak_ringan',
                'status' => Loan::STATUS_DIKEMBALIKAN,
                'notes' => 'Printer untuk acara kantor.',
                'return_notes' => 'Kertas sering macet, perlu dibersihkan.',
            ],
            // 6. Sudah dikembalikan, kondisi baik.
            [
                'asset_id' => $asset('AST-0013')->id,
                'borrower_id' => $user->id,
                'approved_by' => $staff->id,
                'loan_date' => now()->subDays(30)->toDateString(),
                'expected_return_date' => now()->subDays(23)->toDateString(),
                'actual_return_date' => now()->subDays(24)->toDateString(),
                'condition_on_return' => 'baik',
                'status' => Loan::STATUS_DIKEMBALIKAN,
                'notes' => 'Proyektor untuk rapat bulanan.',
            ],
        ];

        foreach ($loans as $data) {
            $loan = Loan::firstOrCreate(
                ['asset_id' => $data['asset_id'], 'borrower_id' => $data['borrower_id'], 'loan_date' => $data['loan_date']],
                $data
            );

            if (! $loan->wasRecentlyCreated) {
                continue;
            }

            $loanAsset = $loan->asset;

            if ($loan->status === Loan::STATUS_DIPINJAM) {
                // Sinkronkan status aset: stok habis -> dipinjam.
                if ($loanAsset->availableQuantity() === 0) {
                    $loanAsset->update(['status' => Asset::STATUS_DIPINJAM]);
                }

                $loanAsset->logHistory($staff, AssetHistory::ACTION_BORROWED, 'tersedia', $loanAsset->fresh()->status, "Dipinjam oleh {$loan->borrower->name} (data demo).");
            } else {
                $loanAsset->logHistory($staff, AssetHistory::ACTION_RETURNED, 'dipinjam', $loanAsset->status, "Dikembalikan oleh {$loan->borrower->name} (data demo).");
            }
        }
    }
}
