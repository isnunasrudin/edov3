<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('letter_parties as party')
            ->join('letters as letter', 'letter.id', '=', 'party.letter_id')
            ->join('organizational_units as unit', 'unit.id', '=', 'party.organizational_unit_id')
            ->where('letter.status', 'ISSUED')
            ->whereNull('letter.deleted_at')
            ->whereNull('unit.archived_at')
            ->whereIn('party.party_role', ['SENDER', 'RECIPIENT'])
            ->select('party.id as party_id', 'party.letter_id', 'party.organizational_unit_id', 'party.party_role', 'letter.letter_date', 'letter.issued_at')
            ->chunkById(100, function (Collection $parties): void {
                $timestamp = now();
                DB::table('letter_archive_entries')->insertOrIgnore($parties->map(function (object $party) use ($timestamp): array {
                    $isSender = $party->party_role === 'SENDER';

                    return [
                        'id' => (string) Str::ulid(),
                        'letter_id' => $party->letter_id,
                        'organizational_unit_id' => $party->organizational_unit_id,
                        'direction' => $isSender ? 'OUTGOING' : 'INCOMING',
                        'status' => $isSender ? 'ISSUED' : 'PENDING',
                        'sent_or_received_date' => $party->letter_date ?? substr((string) ($party->issued_at ?? $timestamp), 0, 10),
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                })->all());
            }, 'party.id', 'party_id');
    }

    public function down(): void
    {
        // Keep mailbox entries because their statuses may have changed since backfill.
    }
};
