<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris data dalam batch sinkronisasi.
 */
#[Fillable(['batch_id', 'entity_type', 'external_id', 'status', 'idempotency_key', 'member_id', 'training_event_id', 'selected_data'])]
class SyncItem extends Model
{
    use HasUlids;

    public function casts(): array
    {
        return ['selected_data' => 'array', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
    }
}
