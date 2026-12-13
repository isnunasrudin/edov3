<?php

namespace App\Http\Controllers;

use App\Models\MembershipCard;
use App\Models\MembershipCardBatch;
use App\Models\MembershipCardBatchItem;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MembershipCardBatchController extends Controller
{
    /**
     * Buat batch cetak baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorizeBatch($request);

        $sequence = MembershipCardBatch::query()->whereDate('created_at', today())->count() + 1;

        do {
            $code = 'BATCH-'.now()->format('Ymd').'-'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $sequence++;
        } while (MembershipCardBatch::query()->where('code', $code)->exists());

        MembershipCardBatch::query()->create([
            'code' => $code,
            'status' => MembershipCardBatch::STATUS_DRAFT,
        ]);

        return back();
    }

    /**
     * Tambahkan satu kartu terbit ke batch (slot berikutnya).
     */
    public function storeItem(Request $request, MembershipCardBatch $batch): RedirectResponse
    {
        $this->authorizeBatch($request);

        $data = $request->validate([
            'membership_card_id' => ['required', 'string', 'max:26', 'exists:membership_cards,id'],
        ]);

        if ($batch->status !== MembershipCardBatch::STATUS_DRAFT) {
            throw ValidationException::withMessages(['batch' => 'Batch yang sudah dicetak tidak dapat diubah.']);
        }

        $card = MembershipCard::query()->with('memberNumber.member')->findOrFail($data['membership_card_id']);

        if ($card->status !== MembershipCard::STATUS_ISSUED) {
            throw ValidationException::withMessages(['membership_card_id' => 'Hanya kartu terbit yang dapat dicetak.']);
        }

        if (MembershipCardBatchItem::query()->where('batch_id', $batch->getKey())->where('membership_card_id', $card->getKey())->exists()) {
            throw ValidationException::withMessages(['membership_card_id' => 'Kartu ini sudah ada di batch.']);
        }

        $member = $card->memberNumber?->member;

        if ($member === null || ! app(Access::class)->canManageMember($request->user(), $member)) {
            abort(403);
        }

        $slot = (int) MembershipCardBatchItem::query()->where('batch_id', $batch->getKey())->max('slot') + 1;

        MembershipCardBatchItem::query()->create([
            'batch_id' => $batch->getKey(),
            'membership_card_id' => $card->getKey(),
            'slot' => $slot,
        ]);

        return back();
    }

    /**
     * Tandai batch selesai dicetak.
     */
    public function print(Request $request, MembershipCardBatch $batch): RedirectResponse
    {
        $this->authorizeBatch($request);

        if ($batch->status !== MembershipCardBatch::STATUS_DRAFT) {
            throw ValidationException::withMessages(['batch' => 'Batch ini sudah dicetak.']);
        }

        $hasItems = MembershipCardBatchItem::query()->where('batch_id', $batch->getKey())->exists();

        if (! $hasItems) {
            throw ValidationException::withMessages(['batch' => 'Tambahkan minimal satu kartu sebelum mencetak.']);
        }

        DB::transaction(function () use ($batch): void {
            $batch->update([
                'status' => MembershipCardBatch::STATUS_PRINTED,
                'printed_at' => now(),
            ]);
        });

        return back();
    }

    /**
     * Batch hanya untuk akun dengan kapabilitas keanggotaan.
     */
    private function authorizeBatch(Request $request): void
    {
        abort_unless(app(Access::class)->hasAnyCapability($request->user(), 'member.manage'), 403);
    }
}
