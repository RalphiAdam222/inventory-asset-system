<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    use HasFactory;

    public const STATUS_DIPINJAM = 'dipinjam';
    public const STATUS_DIKEMBALIKAN = 'dikembalikan';
    public const STATUS_TERLAMBAT = 'terlambat';

    public const STATUSES = [
        self::STATUS_DIPINJAM => 'Dipinjam',
        self::STATUS_DIKEMBALIKAN => 'Dikembalikan',
        self::STATUS_TERLAMBAT => 'Terlambat',
    ];

    protected $fillable = [
        'asset_id',
        'borrower_id',
        'approved_by',
        'loan_date',
        'expected_return_date',
        'actual_return_date',
        'condition_on_return',
        'status',
        'notes',
        'return_notes',
    ];

    protected $casts = [
        'loan_date' => 'date',
        'expected_return_date' => 'date',
        'actual_return_date' => 'date',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Peminjaman masih aktif dan sudah melewati tanggal kembali yang dijanjikan. */
    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_DIPINJAM
            && $this->expected_return_date !== null
            && $this->expected_return_date->isPast();
    }

    /** Apakah peminjaman ini sudah dikembalikan. */
    public function isReturned(): bool
    {
        return $this->status === self::STATUS_DIKEMBALIKAN;
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return self::STATUSES[self::STATUS_TERLAMBAT];
        }

        return self::STATUSES[$this->status] ?? $this->status;
    }
}
