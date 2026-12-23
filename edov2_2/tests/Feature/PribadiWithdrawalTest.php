<?php

namespace Tests\Feature;

use App\Models\CertificateNumber;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipCardRequest;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Models\TrainingOrganizer;
use App\Models\TrainingType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PribadiWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_cancel_only_their_own_pending_enrollment(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create();
        $pending = TrainingEnrollment::factory()->create(['member_id' => $member->id]);
        $accepted = TrainingEnrollment::factory()->accepted()->create(['member_id' => $member->id]);
        $other = TrainingEnrollment::factory()->create();
        $this->actingAs($user)->withoutVite();

        $this->get(route('pribadi.pengkaderan'))->assertInertia(fn (Assert $page) => $page
            ->where('profile.trainings', fn ($rows) => collect($rows)->pluck('can_cancel', 'id')->all() == [$pending->id => true, $accepted->id => false]));
        $this->delete(route('pribadi.pengkaderan.pendaftaran.destroy', $other))->assertNotFound();
        $this->delete(route('pribadi.pengkaderan.pendaftaran.destroy', $accepted))->assertSessionHasErrors('event');
        $this->delete(route('pribadi.pengkaderan.pendaftaran.destroy', $pending))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSoftDeleted('training_enrollments', ['id' => $pending->id]);
        $this->assertModelExists($accepted);
        $this->assertModelExists($other);
    }

    public function test_member_can_add_training_even_when_registration_is_closed(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create();
        $event = TrainingEvent::factory()->create([
            'start_date' => now()->subDays(10)->toDateString(),
            'registration_start_date' => now()->subDays(30)->toDateString(),
            'registration_end_date' => now()->subDays(20)->toDateString(),
            'force_registration_open' => false,
            'internal_capacity' => 20,
            'location' => 'Lokasi Uji',
        ]);

        $this->actingAs($user);

        $this->getJson(route('pribadi.pengkaderan.search', ['q' => 'lokasi uji']))
            ->assertOk()
            ->assertJsonPath('items.0.id', $event->id);

        $this->getJson(route('pribadi.pengkaderan.search', ['q' => '']))
            ->assertOk()
            ->assertJsonPath('items', []);

        $this->post(route('pribadi.pengkaderan.daftar', $event))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('training_enrollments', [
            'training_event_id' => $event->id,
            'member_id' => $member->id,
            'status' => 'SUBMITTED',
        ]);

        $this->post(route('pribadi.pengkaderan.daftar', $event))->assertSessionHasErrors('event');
        $this->assertDatabaseCount('training_enrollments', 1);
    }

    public function test_training_search_matches_type_organizer_location_and_year(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create();
        $type = TrainingType::factory()->create([
            'code' => 'MAKESTA',
            'name' => 'Masa Kesetiaan Anggota',
            'type' => TrainingType::TYPE_FORMAL,
        ]);
        Organization::factory()->create(['code' => 'IPNU']);
        $event = TrainingEvent::factory()->create([
            'training_type_id' => $type->id,
            'start_date' => '2026-12-12',
            'location' => 'SMKN 1 Trenggalek',
        ]);
        $unit = OrganizationalUnit::factory()->create([
            'legacy_name' => 'PC IPNU Trenggalek',
            'organization_code' => 'IPNU',
        ]);
        TrainingOrganizer::assign($event->id, $unit->id);

        $this->actingAs($user);

        foreach (['makesta', 'pc ipnu', 'smkn', '2026'] as $term) {
            $this->getJson(route('pribadi.pengkaderan.search', ['q' => $term]))
                ->assertOk()
                ->assertJsonPath('items.0.id', $event->id);
        }
    }

    public function test_member_can_create_training_event_and_enrollment(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create();
        $type = TrainingType::factory()->create([
            'code' => 'MAKESTA',
            'name' => 'Masa Kesetiaan Anggota',
            'type' => TrainingType::TYPE_FORMAL,
        ]);
        Organization::factory()->create(['code' => 'IPNU']);
        $unit = OrganizationalUnit::factory()->create([
            'legacy_name' => 'PC IPNU Trenggalek',
            'organization_code' => 'IPNU',
        ]);
        $payload = [
            'type' => 'formal',
            'training_type_code' => 'MAKESTA',
            'name' => null,
            'start_date' => '2026-12-20',
            'start_time' => '08:00',
            'duration_days' => 2,
            'location' => 'smkn 1 trenggalek',
            'is_external' => false,
            'external_organizer_name' => null,
            'organizer_ids' => [$unit->id],
        ];

        $this->actingAs($user);

        $this->post(route('pribadi.pengkaderan.store'), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $event = TrainingEvent::query()->where('training_type_id', $type->id)->sole();

        $this->assertSame('SMKN 1 Trenggalek', $event->location);
        $this->assertNull($event->registration_start_date);
        $this->assertNull($event->registration_end_date);
        $this->assertFalse($event->force_registration_open);
        $this->assertNull($event->internal_capacity);
        $this->assertNull($event->external_capacity);
        $this->assertDatabaseHas('training_organizers', [
            'training_event_id' => $event->id,
            'organizational_unit_id' => $unit->id,
        ]);
        $this->assertDatabaseHas('training_enrollments', [
            'training_event_id' => $event->id,
            'member_id' => $member->id,
            'status' => 'SUBMITTED',
        ]);

        $this->post(route('pribadi.pengkaderan.store'), $payload)->assertSessionHasErrors('event');
        $this->assertDatabaseCount('training_events', 1);
        $this->assertDatabaseCount('training_enrollments', 1);
    }

    public function test_member_can_upload_optional_certificate_when_adding_training(): void
    {
        config(['filesystems.attachments_disk' => 'local']);
        Storage::fake('local');

        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create();
        $event = TrainingEvent::factory()->create(['internal_capacity' => 20]);

        $this->actingAs($user)->post(route('pribadi.pengkaderan.daftar', $event), [
            'certificate' => UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $enrollment = TrainingEnrollment::query()
            ->where('training_event_id', $event->id)
            ->where('member_id', $member->id)
            ->sole();

        $this->assertNotNull($enrollment->certificate_file_id);
        $this->assertDatabaseHas('files', [
            'id' => $enrollment->certificate_file_id,
            'original_name' => 'sertifikat.pdf',
            'uploader_user_id' => $user->id,
        ]);

        $this->get(route('pribadi.pengkaderan.certificate.download', $enrollment))
            ->assertOk()
            ->assertDownload('sertifikat.pdf');

        $this->get(route('pribadi.pengkaderan'))->assertInertia(fn (Assert $page) => $page
            ->where('profile.trainings.0.certificate_file.name', 'sertifikat.pdf')
            ->where('profile.trainings.0.can_cancel', false));

        $otherUser = User::factory()->create();
        Member::factory()->forUser($otherUser)->create();
        $this->actingAs($otherUser)
            ->get(route('pribadi.pengkaderan.certificate.download', $enrollment))
            ->assertNotFound();
    }

    public function test_certificate_history_blocks_cancellation_even_if_enrollment_is_pending(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create();
        $enrollment = TrainingEnrollment::factory()->create(['member_id' => $member->id]);
        Organization::factory()->create(['code' => 'IPNU']);
        CertificateNumber::factory()->create(['enrollment_id' => $enrollment->id, 'voided_at' => now()]);

        $this->actingAs($user)->withoutVite()->get(route('pribadi.pengkaderan'))
            ->assertInertia(fn (Assert $page) => $page->where('profile.trainings.0.can_cancel', false));
        $this->delete(route('pribadi.pengkaderan.pendaftaran.destroy', $enrollment))->assertSessionHasErrors('event');
        $this->assertModelExists($enrollment);
    }

    public function test_member_can_withdraw_only_their_own_pending_membership_request(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create();
        $pending = Membership::factory()->create(['member_id' => $member->id, 'status' => 'SUBMITTED']);
        $active = Membership::factory()->create(['member_id' => $member->id, 'status' => 'OK']);
        $other = Membership::factory()->create(['status' => 'SUBMITTED']);
        $this->actingAs($user);

        $this->delete(route('pribadi.keanggotaan.destroy', $other))->assertNotFound();
        $this->delete(route('pribadi.keanggotaan.destroy', $active))->assertSessionHasErrors('membership');
        $this->delete(route('pribadi.keanggotaan.destroy', $pending))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSoftDeleted('memberships', ['id' => $pending->id]);
        $this->assertModelExists($active);
        $this->assertModelExists($other);
    }

    public function test_member_can_withdraw_only_their_own_pending_card_request(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create();
        $pending = MembershipCardRequest::factory()->create(['member_id' => $member->id]);
        $processed = MembershipCardRequest::factory()->create([
            'member_id' => $member->id,
            'status' => MembershipCardRequest::STATUS_REJECTED,
            'processed_at' => now(),
        ]);
        $other = MembershipCardRequest::factory()->create();

        $this->actingAs($user)->withoutVite();

        $this->get(route('pribadi.kta'))->assertInertia(fn (Assert $page) => $page
            ->where('profile.card_request.id', $pending->id));
        $this->delete(route('pribadi.kta.pengajuan.destroy', $other))->assertNotFound();
        $this->delete(route('pribadi.kta.pengajuan.destroy', $processed))->assertSessionHasErrors('request');
        $this->delete(route('pribadi.kta.pengajuan.destroy', $pending))->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSoftDeleted('membership_card_requests', ['id' => $pending->id]);
        $this->assertModelExists($processed);
        $this->assertModelExists($other);
    }
}
