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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LetterArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_pages_load_the_form_for_each_direction(): void
    {
        $unit = OrganizationalUnit::factory()->create();
        $user = $this->correspondenceUser($unit);
        $this->withoutVite()->actingAs($user)->withSession(['active_organizational_unit_id' => $unit->id]);

        foreach (['masuk', 'keluar'] as $direction) {
            $this->get(route("persuratan.{$direction}.catat"))->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/PersuratanCatat', false)
                ->where('jenis', $direction)
                ->where('activeUnitId', $unit->id)
                ->where('units.0.id', $unit->id)
                ->where('storeUrl', route('persuratan.arsip.store')));
        }

        $viewer = User::factory()->create();
        $role = Role::query()->create(['code' => 'database_admin', 'name' => 'Admin Database']);
        OrganizationalUnitUser::assign($viewer->id, $unit->id, $role->id);
        $this->actingAs($viewer)->get(route('persuratan.masuk.catat'))->assertForbidden();
    }

    public function test_recorded_outgoing_letter_appears_in_each_internal_party_mailbox(): void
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
            ->post(route('persuratan.arsip.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('persuratan.keluar'));

        $letter = Letter::query()->sole();
        $archive = $letter->archiveEntries()->where('direction', 'OUTGOING')->sole();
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
        $this->actingAs($otherUser)->withSession(['active_organizational_unit_id' => $recipient->id]);
        $this->get(route('persuratan.masuk'))->assertInertia(fn (Assert $page) => $page
            ->where('entries.total', 1)->where('entries.data.0.letter.id', $letter->id)->where('entries.data.0.status', 'PENDING'));
        $this->get($download)->assertDownload('surat.pdf');
        $this->assertDatabaseCount('letter_archive_entries', 2);
    }

    public function test_incoming_archive_keeps_the_recording_unit_as_recipient(): void
    {
        Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);
        $owner = OrganizationalUnit::factory()->create();
        $payload = $this->outgoingPayload($owner);
        $payload['direction'] = 'INCOMING';
        $sender = OrganizationalUnit::factory()->create();
        $payload['senders'] = [['organizational_unit_id' => $sender->id], ['name' => 'Pengirim luar']];
        unset($payload['recipients']);

        $this->actingAs($this->correspondenceUser($owner))->withSession(['active_organizational_unit_id' => $owner->id])
            ->post(route('persuratan.arsip.store'), $payload)->assertSessionHasNoErrors()->assertRedirect(route('persuratan.masuk'));

        $this->assertDatabaseHas('letter_parties', ['organizational_unit_id' => $owner->id, 'party_role' => 'RECIPIENT']);
        $this->assertDatabaseHas('letter_attachments', ['role' => 'SCAN']);
        $letter = Letter::query()->sole();
        $this->withoutVite()->actingAs($this->correspondenceUser($sender))->withSession(['active_organizational_unit_id' => $sender->id]);
        $this->get(route('persuratan.keluar'))->assertInertia(fn (Assert $page) => $page
            ->where('entries.total', 1)->where('entries.data.0.letter.id', $letter->id));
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
        $this->assertSame(2, $letter->archiveEntries()->where('direction', 'OUTGOING')->count());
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

    public function test_issuing_a_letter_delivers_the_same_pdf_to_each_internal_recipient(): void
    {
        Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);
        $publisher = OrganizationalUnit::factory()->create();
        $firstRecipient = OrganizationalUnit::factory()->create();
        $secondRecipient = OrganizationalUnit::factory()->create();
        $publisherUser = $this->correspondenceUser($publisher);
        $firstRecipientUser = $this->correspondenceUser($firstRecipient);
        $secondRecipientUser = $this->correspondenceUser($secondRecipient);
        $code = LetterIndexCode::factory()->create(['scope' => $publisher->organization_code, 'is_active' => true]);
        $letter = Letter::factory()->forUnit($publisher)->create([
            'created_by_user_id' => $publisherUser->id,
            'index_code_id' => $code->id,
            'subject' => 'Undangan Rapat',
            'letter_date' => now()->toDateString(),
            'number_override' => '001/UND/2026',
        ]);
        $payload = ['organizational_unit_id' => $publisher->id, 'recipient_ids' => [$firstRecipient->id, $secondRecipient->id]];
        $editorUrl = route('persuratan.tulis-baru', ['draft' => $letter->id]);

        $this->withoutVite()->actingAs($publisherUser)->withSession(['active_organizational_unit_id' => $publisher->id]);
        $this->get($editorUrl)->assertInertia(fn (Assert $page) => $page
            ->where('recipientOptions', fn ($options) => $options->pluck('value')->contains($firstRecipient->id)
                && $options->pluck('value')->contains($secondRecipient->id)
                && ! $options->pluck('value')->contains($publisher->id)));
        $this->from($editorUrl)->post(route('persuratan.terbitkan', $letter), $payload)->assertSessionHasErrors('letter');
        $this->assertSame('DRAFT', $letter->fresh()->status);
        $this->assertDatabaseCount('letter_archive_entries', 0);

        $this->post(route('persuratan.berkas.store', $letter), [
            'file' => UploadedFile::fake()->createWithContent('undangan.pdf', "%PDF-1.4\n%%EOF\n"),
        ])->assertSessionHasNoErrors();
        $this->post(route('persuratan.terbitkan', $letter), $payload)->assertSessionHasNoErrors()->assertRedirect(route('persuratan.keluar'));
        $this->post(route('persuratan.terbitkan', $letter), $payload)->assertForbidden();
        $this->assertDatabaseCount('letters', 1);
        $this->assertDatabaseCount('letter_attachments', 1);
        $this->assertDatabaseCount('letter_archive_entries', 3);
        $this->assertSame('ISSUED', $letter->archiveEntries()->where('direction', 'OUTGOING')->sole()->status);

        foreach ([[$firstRecipient, $firstRecipientUser], [$secondRecipient, $secondRecipientUser]] as [$recipient, $user]) {
            $this->actingAs($user)->withSession(['active_organizational_unit_id' => $recipient->id]);
            $this->get(route('persuratan.masuk'))->assertInertia(fn (Assert $page) => $page
                ->where('entries.total', 1)
                ->where('entries.data.0.letter.id', $letter->id)
                ->where('entries.data.0.status', 'PENDING')
                ->where('entries.data.0.unit.id', $recipient->id)
                ->has('entries.data.0.letter.recipient_names', 2));
            $this->get(route('persuratan.berkas.download', [$letter, $letter->attachments()->sole()]))->assertDownload('undangan.pdf');
        }

        $firstInbox = $letter->archiveEntries()->where('direction', 'INCOMING')->where('organizational_unit_id', $firstRecipient->id)->sole();
        $secondInbox = $letter->archiveEntries()->where('direction', 'INCOMING')->where('organizational_unit_id', $secondRecipient->id)->sole();
        $this->actingAs($firstRecipientUser)->withSession(['active_organizational_unit_id' => $firstRecipient->id]);
        $this->patch(route('persuratan.arsip.status', $secondInbox), ['status' => 'PROCESSING'])->assertForbidden();
        $this->patch(route('persuratan.arsip.status', $firstInbox), ['status' => 'PROCESSING'])->assertSessionHasNoErrors();
        $this->assertSame('PENDING', $secondInbox->fresh()->status);
    }

    public function test_letter_detail_and_revision_respect_the_first_recipient_response(): void
    {
        Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);
        $sender = OrganizationalUnit::factory()->create();
        $recipient = OrganizationalUnit::factory()->create();
        $senderUser = $this->correspondenceUser($sender);
        $recipientUser = $this->correspondenceUser($recipient);
        $letter = Letter::factory()->forUnit($sender)->issued()->create();
        $outgoing = $letter->archiveEntries()->create([
            'organizational_unit_id' => $sender->id, 'direction' => 'OUTGOING', 'status' => 'ISSUED',
        ]);
        $incoming = $letter->archiveEntries()->create([
            'organizational_unit_id' => $recipient->id, 'direction' => 'INCOMING', 'status' => 'PENDING',
        ]);
        $payload = ['subject' => 'undangan rapat', 'letter_date' => '2026-12-26'];

        $this->withoutVite()->actingAs($senderUser)->withSession(['active_organizational_unit_id' => $sender->id]);
        $this->get(route('persuratan.surat.show', $outgoing))->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/PersuratanSurat', false)->where('editing', false)->where('canEdit', true));
        $this->get(route('persuratan.surat.edit', $outgoing))->assertInertia(fn (Assert $page) => $page->where('editing', true));
        $this->patch(route('persuratan.surat.update', $outgoing), $payload + [
            'file' => UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF\n"),
        ])->assertSessionHasNoErrors()->assertRedirect(route('persuratan.surat.show', $outgoing));
        $this->assertSame('Undangan Rapat', $letter->fresh()->subject);

        $this->actingAs($recipientUser)->withSession(['active_organizational_unit_id' => $recipient->id]);
        $this->get(route('persuratan.surat.show', $outgoing))->assertForbidden();
        $this->get(route('persuratan.surat.show', $incoming))->assertInertia(fn (Assert $page) => $page
            ->where('canEdit', false)->where('entry.berkas.name', 'revisi.pdf'));
        $this->patch(route('persuratan.surat.update', $incoming), $payload)->assertForbidden();
        $this->patch(route('persuratan.arsip.status', $incoming), ['status' => 'PROCESSING'])->assertSessionHasNoErrors();
        $this->patch(route('persuratan.arsip.status', $incoming), ['status' => 'PENDING'])->assertSessionHasNoErrors();

        $this->actingAs($senderUser)->withSession(['active_organizational_unit_id' => $sender->id]);
        $this->get(route('persuratan.surat.edit', $outgoing))->assertForbidden();
        $this->patch(route('persuratan.surat.update', $outgoing), $payload)->assertForbidden();

        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $this->actingAs($admin)->patch(route('persuratan.surat.update', $outgoing), [...$payload, 'subject' => 'undangan revisi'])
            ->assertSessionHasNoErrors()->assertRedirect(route('persuratan.surat.show', $outgoing));
        $this->assertSame('Undangan Revisi', $letter->fresh()->subject);
    }

    public function test_admin_can_correct_number_and_parties_without_resetting_mailbox_statuses(): void
    {
        $sender = OrganizationalUnit::factory()->create();
        $retained = OrganizationalUnit::factory()->create();
        $removed = OrganizationalUnit::factory()->create();
        $added = OrganizationalUnit::factory()->create();
        $removedUser = $this->correspondenceUser($removed);
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $letter = Letter::factory()->forUnit($sender)->issued('001/OLD')->create(['number_source' => 'AUTO']);
        foreach ([[$sender, 'SENDER'], [$retained, 'RECIPIENT'], [$removed, 'RECIPIENT']] as [$unit, $role]) {
            $letter->parties()->create(['organizational_unit_id' => $unit->id, 'party_role' => $role, 'name_snapshot' => $unit->legacy_name]);
        }
        $letter->fillPartyMailboxes('2026-12-25');
        $outgoing = $letter->archiveEntries()->where('direction', 'OUTGOING')->sole();
        $retainedEntry = $letter->archiveEntries()->where('organizational_unit_id', $retained->id)->sole();
        $retainedEntry->update(['status' => 'PROCESSING']);
        $removedEntry = $letter->archiveEntries()->where('organizational_unit_id', $removed->id)->sole();
        $letter->registeredNumbers()->create(['organizational_unit_id' => $sender->id, 'direction' => 'OUTGOING', 'normalized_number' => '001/old']);
        $other = Letter::factory()->forUnit($sender)->issued('003/USED')->create();
        $other->registeredNumbers()->create(['organizational_unit_id' => $sender->id, 'direction' => 'OUTGOING', 'normalized_number' => '003/used']);
        $payload = [
            'subject' => 'undangan revisi', 'letter_date' => '2026-12-26', 'number' => '002/NEW',
            'notes' => 'Catatan pengirim', 'sent_or_received_date' => '2026-12-27',
            'senders' => [['organizational_unit_id' => $sender->id]],
            'recipients' => [['organizational_unit_id' => $retained->id], ['organizational_unit_id' => $added->id]],
        ];

        $this->actingAs($admin)->withSession(['active_organizational_unit_id' => $sender->id]);
        $this->patch(route('persuratan.surat.update', $outgoing), [...$payload, 'number' => '003/USED'])->assertSessionHasErrors('number');
        $this->assertNull($removedEntry->fresh()->archived_at);
        $this->assertDatabaseMissing('letter_archive_entries', ['letter_id' => $letter->id, 'organizational_unit_id' => $added->id]);
        $this->assertDatabaseCount('letter_revisions', 0);

        $this->patch(route('persuratan.surat.update', $outgoing), $payload)->assertSessionHasNoErrors()->assertRedirect(route('persuratan.surat.show', $outgoing));
        $this->assertSame('002/NEW', $letter->fresh()->full_number);
        $this->assertSame('MANUAL', $letter->fresh()->number_source);
        $this->assertSame('Catatan pengirim', $outgoing->fresh()->notes);
        $this->assertSame('2026-12-27', $outgoing->fresh()->sent_or_received_date->toDateString());
        $this->assertSame('PROCESSING', $retainedEntry->fresh()->status);
        $this->assertNotNull($removedEntry->fresh()->archived_at);
        $this->assertDatabaseHas('letter_archive_entries', ['letter_id' => $letter->id, 'organizational_unit_id' => $added->id, 'direction' => 'INCOMING', 'status' => 'PENDING']);
        $this->assertSame(['001/old', '002/new'], $letter->registeredNumbers()->orderBy('normalized_number')->pluck('normalized_number')->all());
        $audit = DB::table('letter_revisions')->where('letter_id', $letter->id)->sole();
        $this->assertEquals($admin->id, $audit->edited_by_user_id);
        $this->assertSame('001/OLD', json_decode($audit->before, true)['full_number']);
        $this->assertSame('002/NEW', json_decode($audit->after, true)['full_number']);
        $this->actingAs($removedUser)->withSession(['active_organizational_unit_id' => $removed->id])
            ->get(route('persuratan.surat.show', $removedEntry))->assertNotFound();
    }

    public function test_sender_cannot_add_another_sender_it_does_not_manage(): void
    {
        $sender = OrganizationalUnit::factory()->create();
        $otherSender = OrganizationalUnit::factory()->create();
        $user = $this->correspondenceUser($sender);
        $letter = Letter::factory()->forUnit($sender)->issued()->create();
        $entry = $letter->archiveEntries()->create(['organizational_unit_id' => $sender->id, 'direction' => 'OUTGOING', 'status' => 'ISSUED']);

        $this->actingAs($user)->withSession(['active_organizational_unit_id' => $sender->id]);
        $this->patch(route('persuratan.surat.update', $entry), [
            'subject' => 'Surat revisi', 'letter_date' => '2026-12-26', 'replace_parties' => true,
            'senders' => [['organizational_unit_id' => $sender->id], ['organizational_unit_id' => $otherSender->id]],
        ])->assertForbidden();
        $this->assertDatabaseMissing('letter_archive_entries', ['letter_id' => $letter->id, 'organizational_unit_id' => $otherSender->id]);
    }

    public function test_mailbox_backfill_adds_missing_entries_without_changing_existing_statuses(): void
    {
        $sender = OrganizationalUnit::factory()->create();
        $recipient = OrganizationalUnit::factory()->create();
        $letter = Letter::factory()->forUnit($sender)->issued()->create();
        $letter->parties()->createMany([
            ['organizational_unit_id' => $sender->id, 'party_role' => 'SENDER', 'name_snapshot' => 'Pengirim'],
            ['organizational_unit_id' => $recipient->id, 'party_role' => 'RECIPIENT', 'name_snapshot' => 'Penerima'],
            ['party_role' => 'RECIPIENT', 'name_snapshot' => 'Penerima Luar'],
        ]);
        $letter->archiveEntries()->create([
            'organizational_unit_id' => $sender->id, 'direction' => 'OUTGOING', 'status' => 'PROCESSING',
        ]);

        $migration = require database_path('migrations/2026_12_26_000001_backfill_letter_party_mailboxes.php');
        $migration->up();
        $migration->up();

        $this->assertDatabaseCount('letter_archive_entries', 2);
        $this->assertDatabaseHas('letter_archive_entries', ['letter_id' => $letter->id, 'organizational_unit_id' => $sender->id, 'direction' => 'OUTGOING', 'status' => 'PROCESSING']);
        $this->assertDatabaseHas('letter_archive_entries', ['letter_id' => $letter->id, 'organizational_unit_id' => $recipient->id, 'direction' => 'INCOMING', 'status' => 'PENDING']);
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
