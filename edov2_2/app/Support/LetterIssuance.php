<?php

namespace App\Support;

use App\Models\Letter;
use App\Models\LetterIndexCode;
use App\Models\LetterNumberAllocation;
use App\Models\OrganizationalUnit;
use App\Models\RegisteredLetterNumber;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Issues and delivers a letter in a single transaction.
 */
final class LetterIssuance
{
    public function __construct(private LetterNumbering $numbering) {}

    /**
     * @param  list<string>  $recipientIds
     */
    public function issue(
        Letter $letter,
        OrganizationalUnit $publisher,
        ?OrganizationalUnit $jointPartner = null,
        ?string $idempotencyKey = null,
        array $recipientIds = [],
    ): Letter {
        return DB::transaction(function () use ($letter, $publisher, $jointPartner, $idempotencyKey, $recipientIds): Letter {
            $letter = Letter::query()->whereKey($letter->getKey())->lockForUpdate()->firstOrFail();

            if ($letter->status === 'ISSUED') {
                if ($idempotencyKey !== null && $letter->issuance_idempotency_key === $idempotencyKey) {
                    return $letter;
                }

                throw new DomainException('This letter has already been issued.');
            }

            if ($idempotencyKey !== null) {
                $existing = Letter::query()->where('issuance_idempotency_key', $idempotencyKey)->first();

                if ($existing !== null) {
                    return $existing;
                }
            }

            $this->assertIssuable($letter, $publisher);

            $recipients = OrganizationalUnit::query()->active()->whereKey($recipientIds)->with('address:id,name')->get();
            if ($recipients->count() !== count($recipientIds)) {
                throw new DomainException('A selected recipient is no longer available.');
            }
            if ($recipients->isNotEmpty() && ! $letter->attachments()->where('role', 'FINAL_PDF')->exists()) {
                throw new DomainException('Upload the final PDF before sending the letter.');
            }

            $indexCode = LetterIndexCode::query()->findOrFail($letter->index_code_id);

            if (! $indexCode->is_active) {
                throw new DomainException('The index code is not active.');
            }

            $date = $letter->letter_date->toDateString();
            $manualNumber = trim((string) $letter->number_override);
            $unitIds = [];
            $allocations = [];
            $number = $manualNumber;

            if ($manualNumber !== '') {
                $unitIds[] = $publisher->getKey();

                if ($jointPartner !== null) {
                    $unitIds[] = $jointPartner->getKey();
                }
            } else {
                $result = $this->numbering->allocate(
                    $publisher,
                    $indexCode,
                    $date,
                    $letter->sequence_number_override,
                    $jointPartner,
                );

                $number = $result['number'];
                $allocations = $result['allocations'];

                foreach ($allocations as $allocation) {
                    LetterNumberAllocation::query()->create([
                        'letter_id' => $letter->getKey(),
                        'number_sequence_id' => $allocation['sequence_id'],
                        'numbering_rule_id' => $result['rule']->getKey(),
                        'sequence_number' => $allocation['sequence_number'],
                        'full_number_snapshot' => $number,
                    ]);
                    $unitIds[] = $allocation['organizational_unit_id'];
                }
            }

            $this->registerNumber($letter, $number, $unitIds);
            foreach (array_unique($unitIds) as $unitId) {
                $sender = $unitId === $publisher->getKey() ? $publisher : $jointPartner;
                if ($sender !== null) {
                    $this->recordParty($letter, $sender, 'SENDER');
                }
            }
            foreach ($recipients as $recipient) {
                $this->recordParty($letter, $recipient, 'RECIPIENT');
            }
            $letter->fillPartyMailboxes(now()->toDateString());

            $letter->forceFill([
                'status' => 'ISSUED',
                'full_number' => $number,
                'number_source' => $manualNumber !== '' ? 'MANUAL' : 'AUTO',
                'issued_at' => now(),
                'issuance_idempotency_key' => $idempotencyKey,
                'index_code_snapshot' => [
                    'id' => $indexCode->getKey(),
                    'code' => $indexCode->code,
                    'name' => $indexCode->name,
                    'scope' => $indexCode->scope,
                    'category' => $indexCode->category,
                ],
                'draft_form_data' => null,
                'number_override' => null,
                'sequence_number_override' => null,
            ])->save();

            return $letter->refresh();
        });
    }

    private function assertIssuable(Letter $letter, OrganizationalUnit $publisher): void
    {
        if ($letter->draft_organizational_unit_id !== null && $letter->draft_organizational_unit_id !== $publisher->getKey()) {
            throw new DomainException('The publisher does not match the draft owner unit.');
        }

        if ($letter->index_code_id === null) {
            throw new DomainException('A draft needs an index code before it can be issued.');
        }

        if (trim((string) $letter->subject) === '') {
            throw new DomainException('A letter needs a subject before it can be issued.');
        }

        if ($letter->letter_date === null) {
            throw new DomainException('A letter needs a letter date before it can be issued.');
        }
    }

    /**
     * Catat nomor resmi per pimpinan agar duplikat terdeteksi.
     *
     * @param  list<string>  $unitIds
     */
    private function registerNumber(Letter $letter, string $number, array $unitIds): void
    {
        $normalized = Str::of($number)->lower()->squish()->value();

        foreach (array_unique($unitIds) as $unitId) {
            try {
                RegisteredLetterNumber::query()->create([
                    'letter_id' => $letter->getKey(),
                    'organizational_unit_id' => $unitId,
                    'direction' => 'OUTGOING',
                    'normalized_number' => $normalized,
                ]);
            } catch (QueryException $exception) {
                throw new DomainException('This letter number is already registered for the unit.', previous: $exception);
            }
        }
    }

    private function recordParty(Letter $letter, OrganizationalUnit $unit, string $role): void
    {
        $letter->parties()->firstOrCreate([
            'organizational_unit_id' => $unit->getKey(),
            'party_role' => $role,
        ], [
            'name_snapshot' => $unit->legacy_name ?: trim(strtoupper($unit->level).' '.$unit->organization_code.' '.$unit->address?->name),
        ]);
    }
}
