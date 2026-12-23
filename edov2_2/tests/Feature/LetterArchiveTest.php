<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Letter;
use App\Models\LetterArchiveEntry;
use App\Models\LetterIndexCode;
use App\Models\LetterNumberingRule;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\OrganizationalUnitUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LetterArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_archive_keeps_all_parties_and_the_original_pdf(): void
    {
        Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);
        $owner = OrganizationalUnit::factory()->create();
        $recipient = OrganizationalUnit::factory()->create();
        $user = $this->correspondenceUser($owner);
        $otherUser = $this->correspondenceUser($recipient);
        $payload = $this->outgoingPayload($owner);
        $payload['senders'] = [['name' => 'Sekretariat bersama']];
        $payload['recipients'][] = ['organizational_unit_id' => $recipient->id];

        $this->actingAs($user)->withSession(['active_organizational_unit_id' => $owner->id])
            ->post(route('persuratan.arsip.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();

        $letter = Letter::query()->sole();
        $archive = $letter->archiveEntries()->sole();
        $attachment = $letter->attachments()->sole();
        $this->assertSame($payload['number'], $letter->full_number);
        $this->assertSame('MANUAL', $letter->number_source);
        $this->assertSame('2026-12-10', $letter->letter_date->toDateString());
        $this->assertSame('2026-12-12', $archive->sent_or_received_date->toDateString());
        $this->assertSame($owner->id, $archive->organizational_unit_id);
        $this->assertSame('FINAL_PDF', $attachment->role);
        Storage::disk('local')->assertExists($attachment->file->storage_key);
        $this->assertDatabaseCount('letter_number_allocations', 0);
        $this->assertDatabaseHas('letter_parties', ['letter_id' => $letter->id, 'organizational_unit_id' => $owner->id, 'party_role' => 'SENDER']);

        $this->withoutVite()->get(route('persuratan.keluar'))->assertInertia(fn (Assert $page) => $page
            ->has('entries.data.0.letter.sender_names', 2)
            ->has('entries.data.0.letter.recipient_names', 2));
        $download = route('persuratan.berkas.download', [$letter, $attachment]);
        $this->get($download)->assertDownload('surat.pdf');
        $viewer = User::factory()->create();
        $viewRole = Role::query()->create(['code' => 'database_admin', 'name' => 'Admin Database']);
        OrganizationalUnitUser::assign($viewer->id, $owner->id, $viewRole->id);
        $this->actingAs($viewer)->get($download)->assertDownload('surat.pdf');
        $this->actingAs($otherUser)->withSession(['active_organizational_unit_id' => $recipient->id])->get($download)->assertForbidden();
    }

    public function test_incoming_archive_keeps_the_recording_unit_as_recipient(): void
    {
        Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);
        $owner = OrganizationalUnit::factory()->create();
        $payload = $this->outgoingPayload($owner);
        $payload['direction'] = 'INCOMING';
        $payload['senders'] = [['name' => 'Pengirim satu'], ['name' => 'Pengirim dua']];
        unset($payload['recipients']);

        $this->actingAs($this->correspondenceUser($owner))->withSession(['active_organizational_unit_id' => $owner->id])
            ->post(route('persuratan.arsip.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('letter_parties', ['organizational_unit_id' => $owner->id, 'party_role' => 'RECIPIENT']);
        $this->assertDatabaseHas('letter_attachments', ['role' => 'SCAN']);
        $this->assertDatabaseCount('registered_letter_numbers', 0);
    }

    public function test_invalid_manual_archive_leaves_no_letter_or_upload(): void
    {
        $disk = Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);
        $owner = OrganizationalUnit::factory()->create();
        $this->actingAs($this->correspondenceUser($owner))->withSession(['active_organizational_unit_id' => $owner->id]);
        $payload = $this->outgoingPayload($owner);
        $this->post(route('persuratan.arsip.store'), [...$payload, 'file' => null, 'number' => '', 'recipients' => []])
            ->assertSessionHasErrors(['file', 'number', 'recipients']);
        $this->post(route('persuratan.arsip.store'), [...$payload, 'senders' => [['organizational_unit_id' => $owner->id]]])
            ->assertSessionHasErrors('senders.0');
        $textFile = tmpfile();
        fwrite($textFile, 'Teks biasa');
        try {
            $this->post(route('persuratan.arsip.store'), [
                ...$payload,
                'file' => new UploadedFile(stream_get_meta_data($textFile)['uri'], 'bukan.pdf', test: true),
            ])->assertSessionHasErrors('file');
        } finally {
            fclose($textFile);
        }
        $this->assertDatabaseCount('letters', 0);
        $this->assertSame([], $disk->allFiles());

        $this->post(route('persuratan.arsip.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('persuratan.arsip.store'), $payload)->assertSessionHasErrors('number');
        $this->assertDatabaseCount('letters', 1);
        $this->assertCount(1, $disk->allFiles());
    }

    public function test_outgoing_number_preview_does_not_allocate_and_stale_preview_cannot_save(): void
    {
        $disk = Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);
        Organization::factory()->create(['code' => 'IPNU']);
        $owner = OrganizationalUnit::factory()->create(['organization_code' => 'IPNU']);
        $code = LetterIndexCode::factory()->create(['scope' => 'IPNU', 'code' => 'A']);
        LetterNumberingRule::factory()->create([
            'scope' => 'IPNU', 'number_format' => '{urut}/{tingkat}/{kode}/{bulan_romawi}/{tahun}', 'reset_policy' => 'YEAR',
        ]);
        $this->actingAs($this->correspondenceUser($owner))->withSession(['active_organizational_unit_id' => $owner->id]);
        $payload = $this->outgoingPayload($owner);
        $params = ['organizational_unit_id' => $owner->id, 'letter_index_code_id' => $code->id, 'letter_date' => $payload['letter_date']];
        $preview = route('persuratan.arsip.nomor.preview', $params);
        $first = '001/PC/A/XII/2026';
        $second = '002/PC/A/XII/2026';
        $this->getJson($preview)->assertOk()->assertJson(['number' => $first]);
        $this->assertDatabaseCount('letter_number_sequences', 0);
        $this->assertDatabaseCount('letter_number_allocations', 0);

        $this->post(route('persuratan.arsip.store'), [...$payload, 'number' => $first])->assertSessionHasNoErrors();
        $this->getJson($preview)->assertOk()->assertJson(['number' => $second]);
        $this->post(route('persuratan.arsip.store'), [...$payload, ...$params, 'number_mode' => 'AUTO', 'number' => $first])
            ->assertSessionHasErrors('number');
        $this->assertDatabaseCount('letter_number_sequences', 0);
        $this->assertCount(1, $disk->allFiles());

        $this->post(route('persuratan.arsip.store'), [...$payload, ...$params, 'number_mode' => 'AUTO', 'number' => $second])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('letters', ['full_number' => $second, 'number_source' => 'AUTO']);
        $this->assertDatabaseHas('letter_number_allocations', ['sequence_number' => 2]);
        $this->getJson($preview)->assertOk()->assertJson(['number' => '003/PC/A/XII/2026']);
    }

    public function test_joint_number_uses_both_authorized_senders_and_their_own_sequences(): void
    {
        Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);
        foreach (['IPNU', 'IPPNU'] as $banom) {
            Organization::factory()->create(['code' => $banom]);
            LetterNumberingRule::factory()->create([
                'scope' => $banom, 'number_format' => '{urut}/{kode}/{tahun}', 'reset_policy' => 'YEAR',
            ]);
        }
        $address = Address::factory()->create();
        $owner = OrganizationalUnit::factory()->withAddress($address)->create(['organization_code' => 'IPNU']);
        $partner = OrganizationalUnit::factory()->withAddress($address)->create(['organization_code' => 'IPPNU']);
        $code = LetterIndexCode::factory()->joint()->create(['code' => 'SB']);
        LetterNumberingRule::factory()->joint($code)->create(['number_format' => '{urut_bersama}/{tingkat}/{kode}/{tahun}']);
        $user = $this->correspondenceUser($owner);
        $this->actingAs($user)->withSession(['active_organizational_unit_id' => $owner->id]);
        $payload = $this->outgoingPayload($owner);
        $params = ['organizational_unit_id' => $owner->id, 'letter_index_code_id' => $code->id, 'letter_date' => $payload['letter_date']];
        $this->getJson(route('persuratan.arsip.nomor.preview', $params))->assertUnprocessable()->assertJsonValidationErrors('joint_partner_id');
        $params['joint_partner_id'] = $partner->id;
        $preview = route('persuratan.arsip.nomor.preview', $params);
        $this->getJson($preview)->assertOk();

        OrganizationalUnitUser::assign($user->id, $partner->id, Role::query()->where('code', 'correspondence_admin')->sole()->id);
        $ordinaryCode = LetterIndexCode::factory()->create(['scope' => 'IPNU', 'code' => 'A']);
        $this->post(route('persuratan.arsip.store'), [...$payload, 'letter_index_code_id' => $ordinaryCode->id, 'number_mode' => 'AUTO', 'number' => '001/A/2026'])
            ->assertSessionHasNoErrors();
        $number = '002-001/PAC/SB/2026';
        $this->getJson($preview)->assertOk()->assertJson(['number' => $number]);
        $this->assertDatabaseCount('letter_number_sequences', 1);
        $this->post(route('persuratan.arsip.store'), [...$payload, ...$params, 'number_mode' => 'AUTO', 'number' => $number])
            ->assertSessionHasNoErrors();
        $letter = Letter::query()->where('full_number', $number)->sole();
        $this->assertSame([1, 2], $letter->numberAllocations()->orderBy('sequence_number')->pluck('sequence_number')->all());
        $this->assertDatabaseHas('letter_parties', ['letter_id' => $letter->id, 'organizational_unit_id' => $partner->id, 'party_role' => 'SENDER']);
        $this->assertSame(1, $letter->archiveEntries()->count());
    }

    public function test_archive_status_changes_only_for_the_entry_the_account_can_manage(): void
    {
        $sender = OrganizationalUnit::factory()->create();
        $recipient = OrganizationalUnit::factory()->create();
        $user = $this->correspondenceUser($recipient);
        $letter = Letter::factory()->forUnit($sender)->issued()->create();
        $outgoing = LetterArchiveEntry::factory()->create([
            'letter_id' => $letter->id, 'organizational_unit_id' => $sender->id,
            'direction' => 'OUTGOING', 'status' => 'ISSUED', 'archived_at' => null,
        ]);
        $incoming = LetterArchiveEntry::factory()->create([
            'letter_id' => $letter->id, 'organizational_unit_id' => $recipient->id,
            'direction' => 'INCOMING', 'status' => 'PENDING', 'archived_at' => null,
        ]);
        $this->actingAs($user)->withSession(['active_organizational_unit_id' => $recipient->id]);

        $this->patch(route('persuratan.arsip.status', $outgoing), ['status' => 'PROCESSING'])->assertForbidden();
        $this->patch(route('persuratan.arsip.status', $incoming), ['status' => 'DRAFT'])->assertSessionHasErrors('status');
        $this->patch(route('persuratan.arsip.status', $incoming), ['status' => 'PROCESSING'])->assertSessionHasNoErrors();
        $this->assertSame('PROCESSING', $incoming->fresh()->status);
        $this->assertSame('ISSUED', $outgoing->fresh()->status);
        $this->assertSame('ISSUED', $letter->fresh()->status);

        $this->withoutVite()->get(route('persuratan.masuk', ['status' => 'PROCESSING']))
            ->assertInertia(fn (Assert $page) => $page->where('entries.total', 1)
                ->where('entries.data.0.id', $incoming->id)->where('entries.data.0.status', 'PROCESSING'));
        $this->get(route('persuratan.masuk', ['status' => 'PENDING']))
            ->assertInertia(fn (Assert $page) => $page->where('entries.total', 0));
    }

    public function test_correspondence_lists_only_archives_and_drafts_for_the_active_unit(): void
    {
        $firstUnit = OrganizationalUnit::factory()->create();
        $secondUnit = OrganizationalUnit::factory()->create();
        $user = $this->correspondenceUser($firstUnit);
        $role = Role::query()->where('code', 'correspondence_admin')->sole();
        OrganizationalUnitUser::assign($user->id, $secondUnit->id, $role->id);

        $this->withoutVite()->actingAs($user);

        foreach ([$firstUnit, $secondUnit] as $unit) {
            $letter = Letter::factory()->forUnit($unit)->issued()->create();
            foreach (['INCOMING', 'OUTGOING'] as $direction) {
                $archives[$unit->id][$direction] = LetterArchiveEntry::factory()->create([
                    'letter_id' => $letter->id,
                    'organizational_unit_id' => $unit->id,
                    'direction' => $direction,
                    'archived_at' => null,
                ]);
            }
            $drafts[$unit->id] = Letter::factory()->forUnit($unit)->create();
        }

        foreach ([$firstUnit, $secondUnit] as $unit) {
            $this->post(route('konteks.update'), ['organizational_unit_id' => $unit->id])->assertRedirect(route('dashboard'));

            $this->get(route('persuratan.masuk'))->assertInertia(fn (Assert $page) => $page
                ->where('entries.total', 1)
                ->where('entries.data.0.id', $archives[$unit->id]['INCOMING']->id));
            $this->get(route('persuratan.keluar'))->assertInertia(fn (Assert $page) => $page
                ->where('entries.total', 2)
                ->where('entries.data', fn ($entries) => $entries->pluck('id')->sort()->values()->all() === collect([
                    $archives[$unit->id]['OUTGOING']->id,
                    $drafts[$unit->id]->id,
                ])->sort()->values()->all()));
            $this->get(route('persuratan.keluar', ['status' => 'DRAFT']))->assertInertia(fn (Assert $page) => $page
                ->where('entries.total', 1)
                ->where('entries.data.0.id', $drafts[$unit->id]->id));
        }
    }

    public function test_all_units_scope_only_includes_accessible_archives_and_manageable_drafts(): void
    {
        $activeUnit = OrganizationalUnit::factory()->create();
        $readOnlyUnit = OrganizationalUnit::factory()->create();
        $unrelatedUnit = OrganizationalUnit::factory()->create();
        $user = $this->correspondenceUser($activeUnit);
        $role = Role::query()->create(['code' => 'database_admin', 'name' => 'Admin Database']);
        OrganizationalUnitUser::assign($user->id, $readOnlyUnit->id, $role->id);

        foreach ([$activeUnit, $readOnlyUnit, $unrelatedUnit] as $unit) {
            $letter = Letter::factory()->forUnit($unit)->issued()->create();
            foreach (['INCOMING', 'OUTGOING'] as $direction) {
                LetterArchiveEntry::factory()->create([
                    'letter_id' => $letter->id,
                    'organizational_unit_id' => $unit->id,
                    'direction' => $direction,
                    'archived_at' => null,
                ]);
            }
            $drafts[$unit->id] = Letter::factory()->forUnit($unit)->create();
        }

        $this->withoutVite()->actingAs($user)->withSession(['active_organizational_unit_id' => $activeUnit->id]);
        $expectedIds = collect([$activeUnit->id, $readOnlyUnit->id])->sort()->values()->all();

        $this->get(route('persuratan.masuk', ['scope' => 'all']))->assertInertia(fn (Assert $page) => $page
            ->where('filters.scope', 'all')
            ->where('entries.total', 2)
            ->where('entries.data', fn ($entries) => $entries->pluck('unit.id')->sort()->values()->all() === $expectedIds));
        $this->get(route('persuratan.keluar', ['scope' => 'all']))->assertInertia(fn (Assert $page) => $page
            ->where('entries.total', 3)
            ->where('entries.data', fn ($entries) => $entries->where('status', '!=', 'DRAFT')->pluck('unit.id')->sort()->values()->all() === $expectedIds));
        $this->get(route('persuratan.keluar', ['scope' => 'all', 'status' => 'DRAFT']))->assertInertia(fn (Assert $page) => $page
            ->where('entries.total', 1)
            ->where('entries.data.0.id', $drafts[$activeUnit->id]->id));
        $this->assertSame($activeUnit->id, session('active_organizational_unit_id'));
        $this->get(route('persuratan.masuk', ['scope' => 'unknown']))->assertInertia(fn (Assert $page) => $page
            ->where('filters.scope', '')
            ->where('entries.total', 1)
            ->where('entries.data.0.unit.id', $activeUnit->id));
    }

    private function correspondenceUser(OrganizationalUnit $unit): User
    {
        $user = User::factory()->create();
        $role = Role::query()->firstOrCreate(['code' => 'correspondence_admin'], ['name' => 'Admin Persuratan']);
        OrganizationalUnitUser::assign($user->id, $unit->id, $role->id);

        return $user;
    }

    private function outgoingPayload(OrganizationalUnit $owner): array
    {
        return [
            'direction' => 'OUTGOING',
            'organizational_unit_id' => $owner->id,
            'recipients' => [['name' => 'Panitia eksternal']],
            'subject' => 'Undangan rapat',
            'number' => '001/PC/A/I/7354/XII/26',
            'letter_date' => '2026-12-10',
            'sent_or_received_date' => '2026-12-12',
            'file' => UploadedFile::fake()->createWithContent('surat.pdf', "%PDF-1.4\n%%EOF\n"),
        ];
    }
}
