<?php

namespace App\Http\Controllers;

use App\Models\SyncBatch;
use App\Models\SyncProvider;
use Inertia\Inertia;
use Inertia\Response;

class SyncController extends Controller
{
    /**
     * Status sinkronisasi: provider dan riwayat batch.
     *
     * Eksekusi belum tersedia sampai kredensial API tersedia.
     */
    public function index(): Response
    {
        $providers = SyncProvider::query()->orderBy('code')->get();
        $batches = SyncBatch::query()
            ->with('provider:id,code')
            ->withCount('items')
            ->orderByDesc('created_at')
            ->paginate(8)
            ->withQueryString();

        return Inertia::render('Dashboard/Sinkronisasi', [
            'providers' => $providers->map(fn (SyncProvider $provider): array => [
                'id' => $provider->getKey(),
                'code' => $provider->code,
                'active' => (bool) $provider->is_active,
            ])->all(),
            'batches' => $batches->through(fn (SyncBatch $batch): array => [
                'id' => $batch->getKey(),
                'provider' => $batch->provider?->code,
                'direction' => $batch->direction,
                'status' => $batch->status,
                'items' => $batch->items_count,
                'started_at' => $batch->started_at?->toIso8601String(),
                'finished_at' => $batch->finished_at?->toIso8601String(),
            ]),
            'configured' => false,
        ]);
    }
}
