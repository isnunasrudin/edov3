<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberContact;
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
            'verified_at' => null,
        ]);
        $this->assertDatabaseHas('member_contacts', [
            'member_id' => $member->id,
            'channel' => 'whatsapp',
            'normalized_value' => '+628123456789',
            'verified_at' => null,
        ]);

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
}
