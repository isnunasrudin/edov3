<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu eksekusi sinkronisasi.
 */
#[Fillable(['provider_id', 'actor_user_id', 'direction', 'status', 'started_at', 'finished_at'])]
class SyncBatch extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(SyncProvider::class, 'provider_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SyncItem::class, 'batch_id');
    }
}
