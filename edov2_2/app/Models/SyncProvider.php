<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Penyedia sinkronisasi eksternal (SISTA/Sirekan).
 */
#[Fillable(['code', 'is_active'])]
class SyncProvider extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(SyncBatch::class, 'provider_id');
    }
}
