<?php

namespace App\Support;

use App\Models\Letter;
use App\Models\LetterArchiveEntry;
use App\Models\LetterIndexCode;
use App\Models\LetterNumberAllocation;
use App\Models\OrganizationalUnit;
use App\Models\RegisteredLetterNumber;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Penerbitan surat.
 *
 * Satu transaksi mengunci draf, mengambil nomor (atau memakai nomor manual),
 * mencatat alokasi, mencatat nomor terdaftar, dan membuat entri arsip keluar.
 * Idempotency key yang sama mengembalikan surat yang sudah terbit.
 */
final class LetterIssuance
{
    public function __construct(private LetterNumbering $numbering) {}

    /**
     * Terbitkan draf dan kembalikan baris surat yang sama.
     */
    public function issue(
        Letter $letter,
        OrganizationalUnit $publisher,
        ?OrganizationalUnit $jointPartner = null,
        ?string $idempotencyKey = null,
    ): Letter {
        return DB::transaction(function () use ($letter, $publisher, $jointPartner, $idempotencyKey): Letter {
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
            $this->archiveOutgoing($letter, $unitIds, $date);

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

    /**
     * Arsip keluar untuk setiap pimpinan penerbit.
     *
     * @param  list<string>  $unitIds
     */
    private function archiveOutgoing(Letter $letter, array $unitIds, string $date): void
    {
        foreach (array_unique($unitIds) as $unitId) {
            LetterArchiveEntry::query()->firstOrCreate(
                [
                    'letter_id' => $letter->getKey(),
                    'organizational_unit_id' => $unitId,
                    'direction' => 'OUTGOING',
                ],
                [
                    'sent_or_received_date' => $date,
                    'status' => 'ISSUED',
                    'notes' => null,
                    'archived_at' => now(),
                ],
            );
        }
    }
}
