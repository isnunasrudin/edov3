<?php

namespace Tests\Feature;

use App\Models\CertificateNumber;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipCardRequest;
use App\Models\Organization;
use App\Models\TrainingEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $this->assertModelMissing($pending);
        $this->assertModelExists($accepted);
        $this->assertModelExists($other);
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

        $this->assertModelMissing($pending);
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

        $this->assertModelMissing($pending);
        $this->assertModelExists($processed);
        $this->assertModelExists($other);
    }
}
