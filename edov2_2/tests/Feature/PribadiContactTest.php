<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberContact;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PribadiContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_is_saved_per_channel_after_verification(): void
    {
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create();
        $this->actingAs($user);

        $this->patch(route('pribadi.kontak.update'), [
            'email' => 'User@Example.com',
            'whatsapp' => '08123456789',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('member_contacts', [
            'member_id' => $member->id,
            'channel' => 'email',
            'normalized_value' => 'user@example.com',
        ]);
        $this->assertDatabaseHas('member_contacts', [
            'member_id' => $member->id,
            'channel' => 'whatsapp',
            'normalized_value' => '+628123456789',
        ]);
        $this->assertNotNull(MemberContact::query()->where('member_id', $member->id)->where('channel', 'email')->sole()->verified_at);
        $this->assertNotNull(MemberContact::query()->where('member_id', $member->id)->where('channel', 'whatsapp')->sole()->verified_at);

        $this->patch(route('pribadi.kontak.update'), [
            'email' => 'new@example.com',
            'verified' => true,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $email = MemberContact::query()
            ->where('member_id', $member->id)
            ->where('channel', 'email')
            ->sole();
        $this->assertSame('new@example.com', $email->normalized_value);
        $this->assertNotNull($email->verified_at);
        $this->assertDatabaseHas('member_contacts', [
            'member_id' => $member->id,
            'channel' => 'whatsapp',
            'normalized_value' => '+628123456789',
        ]);

        $this->patch(route('pribadi.kontak.update'), [
            'email' => '',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseMissing('member_contacts', [
            'member_id' => $member->id,
            'channel' => 'email',
        ]);
        $this->assertDatabaseHas('member_contacts', [
            'member_id' => $member->id,
            'channel' => 'whatsapp',
            'normalized_value' => '+628123456789',
        ]);
    }

    public function test_contact_added_by_manager_for_other_member_requires_verified_flag(): void
    {
        Organization::factory()->create(['code' => 'IPNU']);
        $unit = OrganizationalUnit::factory()->create(['organization_code' => 'IPNU']);
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $member = Member::factory()->create();
        $this->actingAs($admin)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $this->patch(route('anggota.kontak.update', $member), [
            'email' => 'member@example.com',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertNull(MemberContact::query()
            ->where('member_id', $member->id)
            ->where('channel', 'email')
            ->sole()->verified_at);

        $this->patch(route('anggota.kontak.update', $member), [
            'email' => 'member@example.com',
            'verified' => true,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertNotNull(MemberContact::query()
            ->where('member_id', $member->id)
            ->where('channel', 'email')
            ->sole()->verified_at);
    }
}
