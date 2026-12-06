<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $staff;

    protected User $user;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->staff = User::factory()->create(['role' => User::ROLE_STAFF]);
        $this->user = User::factory()->create(['role' => User::ROLE_USER]);
        $this->category = Category::create(['name' => 'Laptop', 'slug' => 'laptop']);
    }

    protected function assetData(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'name' => 'Laptop Lenovo ThinkPad',
            'brand' => 'Lenovo',
            'model' => 'T14',
            'serial_number' => 'SN-TEST-001',
            'location' => 'Ruang IT',
            'purchase_date' => '2024-01-15',
            'purchase_price' => 10000000,
            'condition' => 'baik',
            'status' => 'tersedia',
            'quantity' => 2,
        ], $overrides);
    }

    public function test_asset_code_is_auto_generated_on_create(): void
    {
        $asset = Asset::create($this->assetData());

        $this->assertSame('AST-0001', $asset->asset_code);

        $second = Asset::create($this->assetData(['serial_number' => 'SN-TEST-002']));

        $this->assertSame('AST-0002', $second->asset_code);
    }

    public function test_staff_can_create_asset_and_admin_can_update_it(): void
    {
        $response = $this->actingAs($this->staff)->post('/assets', $this->assetData());
        $response->assertRedirect();

        $asset = Asset::first();
        $this->assertNotNull($asset);
        $this->assertSame('AST-0001', $asset->asset_code);
        $this->assertDatabaseHas('asset_histories', [
            'asset_id' => $asset->id,
            'action' => 'created',
        ]);

        $response = $this->actingAs($this->admin)
            ->put("/assets/{$asset->id}", $this->assetData(['name' => 'Laptop Lenovo ThinkPad T14', 'serial_number' => 'SN-TEST-001']));
        $response->assertRedirect();

        $this->assertSame('Laptop Lenovo ThinkPad T14', $asset->fresh()->name);
    }

    public function test_plain_user_cannot_create_asset(): void
    {
        $response = $this->actingAs($this->user)->post('/assets', $this->assetData());

        $response->assertForbidden();
        $this->assertDatabaseCount('assets', 0);
    }

    public function test_staff_cannot_delete_asset_but_admin_can(): void
    {
        $asset = Asset::create($this->assetData());

        $this->actingAs($this->staff)->delete("/assets/{$asset->id}")->assertForbidden();
        $this->assertSame('tersedia', $asset->fresh()->status);

        $this->actingAs($this->admin)->delete("/assets/{$asset->id}")->assertRedirect();
        $this->assertSame('dihapus', $asset->fresh()->status);
    }

    public function test_loan_create_sets_asset_to_dipinjam_when_stock_exhausted_and_return_restores_it(): void
    {
        $asset = Asset::create($this->assetData(['quantity' => 1]));

        $response = $this->actingAs($this->staff)->post('/loans', [
            'asset_id' => $asset->id,
            'borrower_id' => $this->user->id,
            'loan_date' => now()->format('Y-m-d'),
            'expected_return_date' => now()->addDays(7)->format('Y-m-d'),
            'notes' => 'Dipinjam untuk kerja lapangan.',
        ]);
        $response->assertRedirect();

        $loan = Loan::first();
        $this->assertNotNull($loan);
        $this->assertSame('dipinjam', $loan->status);
        $this->assertSame('dipinjam', $asset->fresh()->status);
        $this->assertSame(0, $asset->fresh()->availableQuantity());
        $this->assertDatabaseHas('asset_histories', [
            'asset_id' => $asset->id,
            'action' => 'borrowed',
        ]);

        // Tidak bisa dipinjam lagi saat stok habis.
        $this->actingAs($this->staff)->post('/loans', [
            'asset_id' => $asset->id,
            'borrower_id' => $this->user->id,
            'loan_date' => now()->format('Y-m-d'),
            'expected_return_date' => now()->addDays(7)->format('Y-m-d'),
        ])->assertSessionHasErrors('asset_id');

        // Pengembalian dalam kondisi baik mengembalikan status ke tersedia.
        $response = $this->actingAs($this->staff)->post("/loans/{$loan->id}/return", [
            'actual_return_date' => now()->format('Y-m-d'),
            'condition_on_return' => 'baik',
            'return_notes' => 'Dikembalikan tepat waktu.',
        ]);
        $response->assertRedirect();

        $this->assertSame('dikembalikan', $loan->fresh()->status);
        $this->assertSame('tersedia', $asset->fresh()->status);
        $this->assertDatabaseHas('asset_histories', [
            'asset_id' => $asset->id,
            'action' => 'returned',
        ]);
    }

    public function test_return_in_damaged_condition_sets_asset_to_rusak(): void
    {
        $asset = Asset::create($this->assetData(['quantity' => 1]));

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'borrower_id' => $this->user->id,
            'approved_by' => $this->staff->id,
            'loan_date' => now()->subDays(2),
            'expected_return_date' => now()->addDays(5),
            'status' => 'dipinjam',
        ]);

        $this->actingAs($this->staff)->post("/loans/{$loan->id}/return", [
            'actual_return_date' => now()->format('Y-m-d'),
            'condition_on_return' => 'rusak_berat',
        ])->assertRedirect();

        $this->assertSame('rusak', $asset->fresh()->status);
        $this->assertSame('rusak_berat', $asset->fresh()->condition);
    }

    public function test_overdue_loan_is_flagged(): void
    {
        $asset = Asset::create($this->assetData());

        $overdue = Loan::create([
            'asset_id' => $asset->id,
            'borrower_id' => $this->user->id,
            'approved_by' => $this->staff->id,
            'loan_date' => now()->subDays(10),
            'expected_return_date' => now()->subDay(),
            'status' => 'dipinjam',
        ]);

        $onTime = Loan::create([
            'asset_id' => $asset->id,
            'borrower_id' => $this->user->id,
            'approved_by' => $this->staff->id,
            'loan_date' => now()->subDay(),
            'expected_return_date' => now()->addDays(5),
            'status' => 'dipinjam',
        ]);

        $this->assertTrue($overdue->isOverdue());
        $this->assertFalse($onTime->isOverdue());
        $this->assertSame('Terlambat', $overdue->statusLabel());

        $returned = Loan::create([
            'asset_id' => $asset->id,
            'borrower_id' => $this->user->id,
            'approved_by' => $this->staff->id,
            'loan_date' => now()->subDays(10),
            'expected_return_date' => now()->subDay(),
            'actual_return_date' => now()->subDay(),
            'status' => 'dikembalikan',
        ]);

        $this->assertFalse($returned->isOverdue());
    }

    public function test_plain_user_gets_403_on_admin_users_page(): void
    {
        $this->actingAs($this->user)->get('/admin/users')->assertForbidden();
        $this->actingAs($this->staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/users')->assertOk();
    }

    public function test_admin_can_change_user_role(): void
    {
        $response = $this->actingAs($this->admin)
            ->patch("/admin/users/{$this->user->id}/role", ['role' => 'staff']);

        $response->assertRedirect();
        $this->assertSame('staff', $this->user->fresh()->role);
    }

    public function test_export_csv_returns_200_with_csv_content(): void
    {
        Asset::create($this->assetData());

        $response = $this->actingAs($this->staff)->get('/assets/export?format=csv');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('AST-0001', $response->streamedContent());
        $this->assertStringContainsString('Laptop Lenovo ThinkPad', $response->streamedContent());
    }

    public function test_export_xlsx_returns_200_for_admin(): void
    {
        Asset::create($this->assetData());

        $response = $this->actingAs($this->admin)->get('/assets/export?format=xlsx');

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('Content-Type'));
    }

    public function test_plain_user_cannot_export(): void
    {
        $this->actingAs($this->user)->get('/assets/export?format=csv')->assertForbidden();
        $this->actingAs($this->user)->get('/assets/export?format=xlsx')->assertForbidden();
    }

    public function test_dashboard_shows_totals_and_low_stock(): void
    {
        Asset::create($this->assetData(['quantity' => 1, 'purchase_price' => 5000000]));
        Asset::create($this->assetData(['serial_number' => 'SN-TEST-002', 'quantity' => 5, 'purchase_price' => 1000000]));

        $response = $this->actingAs($this->admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Total Aset');
        $response->assertSee('Rp 10.000.000'); // 5.000.000 x 1 + 1.000.000 x 5
        $response->assertSee('Stok Menipis');
    }

    public function test_assets_index_search_and_filter(): void
    {
        Asset::create($this->assetData());
        Asset::create($this->assetData([
            'name' => 'Monitor Samsung 24 inci',
            'serial_number' => 'SN-TEST-002',
            'status' => 'perawatan',
        ]));

        $response = $this->actingAs($this->admin)->get('/assets?q=Monitor');
        $response->assertOk();
        $response->assertSee('Monitor Samsung 24 inci');
        $response->assertDontSee('Laptop Lenovo ThinkPad');

        $response = $this->actingAs($this->admin)->get('/assets?status=perawatan');
        $response->assertOk();
        $response->assertSee('Monitor Samsung 24 inci');
        $response->assertDontSee('Laptop Lenovo ThinkPad');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/assets')->assertRedirect('/login');
        $this->get('/loans')->assertRedirect('/login');
    }
}
