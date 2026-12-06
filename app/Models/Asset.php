<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use HasFactory;

    public const CONDITION_BAIK = 'baik';
    public const CONDITION_RUSAK_RINGAN = 'rusak_ringan';
    public const CONDITION_RUSAK_BERAT = 'rusak_berat';
    public const CONDITION_PERLU_PERAWATAN = 'perlu_perawatan';

    public const STATUS_TERSEDIA = 'tersedia';
    public const STATUS_DIPINJAM = 'dipinjam';
    public const STATUS_PERAWATAN = 'perawatan';
    public const STATUS_RUSAK = 'rusak';
    public const STATUS_DIHAPUS = 'dihapus';

    public const CONDITIONS = [
        self::CONDITION_BAIK => 'Baik',
        self::CONDITION_RUSAK_RINGAN => 'Rusak Ringan',
        self::CONDITION_RUSAK_BERAT => 'Rusak Berat',
        self::CONDITION_PERLU_PERAWATAN => 'Perlu Perawatan',
    ];

    public const STATUSES = [
        self::STATUS_TERSEDIA => 'Tersedia',
        self::STATUS_DIPINJAM => 'Dipinjam',
        self::STATUS_PERAWATAN => 'Perawatan',
        self::STATUS_RUSAK => 'Rusak',
        self::STATUS_DIHAPUS => 'Dihapus',
    ];

    protected $fillable = [
        'asset_code',
        'category_id',
        'name',
        'brand',
        'model',
        'serial_number',
        'location',
        'purchase_date',
        'purchase_price',
        'condition',
        'status',
        'quantity',
        'assigned_to',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'purchase_price' => 'decimal:2',
        'quantity' => 'integer',
    ];

    protected static function booted(): void
    {
        // Auto-generate asset code AST-0001, AST-0002, ...
        static::creating(function (Asset $asset) {
            if (empty($asset->asset_code)) {
                $last = static::orderByDesc('id')->value('id') ?? 0;
                $asset->asset_code = 'AST-'.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Pengguna yang ditugaskan langsung aset ini (bukan lewat peminjaman). */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /** Peminjaman yang masih aktif (belum dikembalikan). */
    public function activeLoans(): HasMany
    {
        return $this->hasMany(Loan::class)->where('status', Loan::STATUS_DIPINJAM);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssetHistory::class)->orderByDesc('created_at');
    }

    /** Jumlah unit yang masih bisa dipinjam. */
    public function availableQuantity(): int
    {
        return max(0, $this->quantity - $this->activeLoans()->count());
    }

    /** Apakah masih ada unit yang bisa dipinjam. */
    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_TERSEDIA && $this->availableQuantity() > 0;
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->condition] ?? $this->condition;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Nilai total aset ini (harga beli x jumlah). */
    public function totalValue(): float
    {
        return (float) $this->purchase_price * $this->quantity;
    }

    /** Catat satu baris riwayat aset. */
    public function logHistory(?User $user, string $action, ?string $oldValue = null, ?string $newValue = null, ?string $note = null): AssetHistory
    {
        return $this->histories()->create([
            'user_id' => $user?->id,
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'note' => $note,
        ]);
    }
}
