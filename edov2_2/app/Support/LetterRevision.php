<?php

namespace App\Support;

use App\Models\Letter;
use App\Models\LetterArchiveEntry;
use App\Models\OrganizationalUnit;
use App\Models\RegisteredLetterNumber;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LetterRevision
{
    /** @return list<array{organizational_unit_id: ?string, party_role: string, name_snapshot: string}> */
    public function parties(Letter $letter): array
    {
        $parties = $letter->parties()->orderBy('id')->get()->map->only(['organizational_unit_id', 'party_role', 'name_snapshot']);
        foreach ($letter->archiveEntries()->unarchived()->with('organizationalUnit')->orderBy('id')->get() as $entry) {
            $role = $entry->isOutgoing() ? 'SENDER' : 'RECIPIENT';
            if (! $parties->contains(fn (array $party): bool => $party['party_role'] === $role && $party['organizational_unit_id'] === $entry->organizational_unit_id)) {
                $parties->push([
                    'organizational_unit_id' => $entry->organizational_unit_id,
                    'party_role' => $role,
                    'name_snapshot' => $entry->organizationalUnit->legacy_name ?: strtoupper($entry->organizationalUnit->level).' '.$entry->organizationalUnit->organization_code,
                ]);
            }
        }

        return $parties->all();
    }

    /** @param list<array{organizational_unit_id: ?string, party_role: string, name_snapshot: string}> $parties */
    public function replaceParties(Letter $letter, User $editor, array $parties): void
    {
        $oldSenders = $this->senderIds($this->parties($letter));
        $newSenders = $this->senderIds($parties);
        $access = app(Access::class);
        if (! $access->isAdmin($editor)) {
            $changed = array_merge(array_diff($oldSenders, $newSenders), array_diff($newSenders, $oldSenders));
            foreach (OrganizationalUnit::query()->whereKey(array_unique($changed))->get() as $unit) {
                abort_unless($access->can($editor, $unit, 'letter.manage'), 403);
            }
            if ($newSenders === []) {
                throw ValidationException::withMessages(['senders' => 'Pertahankan setidaknya satu pimpinan pengirim.']);
            }
        }

        $letter->parties()->delete();
        $letter->parties()->createMany($parties);
        $entries = $letter->archiveEntries()->get();
        foreach (['SENDER' => 'OUTGOING', 'RECIPIENT' => 'INCOMING'] as $role => $direction) {
            $unitIds = collect($parties)->where('party_role', $role)->pluck('organizational_unit_id')->filter()->all();
            foreach ($entries->where('direction', $direction) as $entry) {
                $listed = in_array($entry->organizational_unit_id, $unitIds, true);
                if (! $listed && $entry->archived_at === null) {
                    $entry->update(['archived_at' => now()]);
                } elseif ($listed && $entry->archived_at !== null) {
                    $entry->update(['archived_at' => null]);
                }
            }
        }
        $letter->fillPartyMailboxes(now()->toDateString());
    }

    /** @param list<array{organizational_unit_id: ?string, party_role: string, name_snapshot: string}> $parties */
    public function reserveNumber(Letter $letter, array $parties, string $number): void
    {
        $normalized = Str::of($number)->lower()->squish()->value();
        foreach ($this->senderIds($parties) as $unitId) {
            try {
                $reservation = RegisteredLetterNumber::query()->firstOrCreate([
                    'organizational_unit_id' => $unitId,
                    'direction' => 'OUTGOING',
                    'normalized_number' => $normalized,
                ], ['letter_id' => $letter->getKey()]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['number' => 'Nomor ini sudah terdaftar untuk salah satu pimpinan pengirim.']);
            }
            if ($reservation->letter_id !== $letter->getKey()) {
                throw ValidationException::withMessages(['number' => 'Nomor ini sudah terdaftar untuk salah satu pimpinan pengirim.']);
            }
        }
    }

    public function snapshot(Letter $letter, LetterArchiveEntry $entry): array
    {
        return [
            'subject' => $letter->subject,
            'letter_date' => $letter->letter_date?->toDateString(),
            'full_number' => $letter->full_number,
            'number_source' => $letter->number_source,
            'index_code_id' => $letter->index_code_id,
            'index_code_snapshot' => $letter->index_code_snapshot,
            'parties' => $this->parties($letter),
            'mailbox_entry_id' => $entry->getKey(),
            'sent_or_received_date' => $entry->sent_or_received_date?->toDateString(),
            'notes' => $entry->notes,
            'files' => $letter->attachments()->orderBy('id')->get(['file_id', 'role'])->toArray(),
        ];
    }

    public function audit(Letter $letter, User $editor, array $before, array $after): void
    {
        if ($before === $after) {
            return;
        }

        DB::table('letter_revisions')->insert([
            'id' => (string) Str::ulid(),
            'letter_id' => $letter->getKey(),
            'edited_by_user_id' => $editor->getKey(),
            'before' => json_encode($before, JSON_THROW_ON_ERROR),
            'after' => json_encode($after, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    /** @return list<string> */
    private function senderIds(array $parties): array
    {
        return collect($parties)->where('party_role', 'SENDER')->pluck('organizational_unit_id')->filter()->unique()->values()->all();
    }
}
