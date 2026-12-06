<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetHistory extends Model
{
    use HasFactory;

    public const ACTION_CREATED = 'created';
    public const ACTION_UPDATED = 'updated';
    public const ACTION_BORROWED = 'borrowed';
    public const ACTION_RETURNED = 'returned';
    public const ACTION_MAINTENANCE = 'maintenance';

    public const ACTIONS = [
        self::ACTION_CREATED => 'Dibuat',
        self::ACTION_UPDATED => 'Diubah',
        self::ACTION_BORROWED => 'Dipinjam',
        self::ACTION_RETURNED => 'Dikembalikan',
        self::ACTION_MAINTENANCE => 'Perawatan',
    ];

    protected $fillable = [
        'asset_id',
        'user_id',
        'action',
        'old_value',
        'new_value',
        'note',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
