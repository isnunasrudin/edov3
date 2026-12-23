<?php

namespace Tests\Feature;

use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\PositionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipBanomTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_gender_maps_to_ipnu_or_ippnu(): void
    {
        $this->assertSame('IPNU', Member::banomForGender('L'));
        $this->assertSame('IPPNU', Member::banomForGender('P'));
        $this->assertNull(Member::banomForGender('X'));
        $this->assertSame('L', Member::genderForBanom('IPNU'));
        $this->assertSame('P', Member::genderForBanom('IPPNU'));
        $this->assertNull(Member::genderForBanom('LAIN'));
    }

    public function test_own_membership_request_requires_matching_member_and_pimpinan_banom(): void
    {
        $ipnu = $this->createBanom('IPNU', 'Ketua');
        $ippnu = $this->createBanom('IPPNU', 'Ketua');
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create(['gender' => 'L']);

        $this->actingAs($user)->post(route('pribadi.keanggotaan.store'), [
            'leadership_term_id' => $ippnu['term']->id,
            'position_type_id' => $ippnu['position']->id,
        ])->assertSessionHasErrors('leadership_term_id');
        $this->assertDatabaseCount('memberships', 0);

        $this->post(route('pribadi.keanggotaan.store'), [
            'leadership_term_id' => $ipnu['term']->id,
            'position_type_id' => $ippnu['position']->id,
        ])->assertSessionHasErrors('position_type_id');
        $this->assertDatabaseCount('memberships', 0);

        $this->post(route('pribadi.keanggotaan.store'), [
            'leadership_term_id' => $ipnu['term']->id,
            'position_type_id' => $ipnu['position']->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('memberships', [
            'member_id' => $member->id,
            'leadership_term_id' => $ipnu['term']->id,
            'position_type_id' => $ipnu['position']->id,
            'status' => 'SUBMITTED',
        ]);
    }

    public function test_own_membership_request_can_be_updated_while_pending(): void
    {
        $ipnu = $this->createBanom('IPNU', 'Ketua');
        $ippnu = $this->createBanom('IPPNU', 'Ketua');
        $secretary = PositionType::factory()->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.Sekretaris',
            'name' => 'Sekretaris',
        ]);
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create(['gender' => 'L']);
        $pending = Membership::factory()->create([
            'member_id' => $member->getKey(),
            'leadership_term_id' => $ipnu['term']->getKey(),
            'position_type_id' => $ipnu['position']->getKey(),
            'status' => 'SUBMITTED',
        ]);
        $active = Membership::factory()->create(['member_id' => $member->getKey(), 'status' => 'OK']);
        $other = Membership::factory()->create(['status' => 'SUBMITTED']);

        $this->actingAs($user);

        $this->patch(route('pribadi.keanggotaan.update', $other), [
            'leadership_term_id' => $ipnu['term']->getKey(),
            'position_type_id' => $ipnu['position']->getKey(),
        ])->assertNotFound();

        $this->patch(route('pribadi.keanggotaan.update', $active), [
            'leadership_term_id' => $ipnu['term']->getKey(),
            'position_type_id' => $secretary->getKey(),
        ])->assertSessionHasErrors('membership');

        $this->patch(route('pribadi.keanggotaan.update', $pending), [
            'leadership_term_id' => $ipnu['term']->getKey(),
            'position_type_id' => $secretary->getKey(),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('memberships', [
            'id' => $pending->getKey(),
            'position_type_id' => $secretary->getKey(),
            'status' => 'SUBMITTED',
        ]);

        $this->patch(route('pribadi.keanggotaan.update', $pending), [
            'leadership_term_id' => $ippnu['term']->getKey(),
            'position_type_id' => $ippnu['position']->getKey(),
        ])->assertSessionHasErrors('leadership_term_id');

        $this->assertDatabaseHas('memberships', [
            'id' => $pending->getKey(),
            'leadership_term_id' => $ipnu['term']->getKey(),
            'position_type_id' => $secretary->getKey(),
        ]);
    }

    public function test_member_position_is_restricted_to_pk_and_pr_units(): void
    {
        $ipnu = $this->createBanom('IPNU', 'Ketua');
        $anggota = PositionType::factory()->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.anggota',
            'name' => 'Anggota',
            'category' => 'Anggota',
            'type' => 'Anggota',
            'allows_multiple_holders' => true,
            'restricted_to_village_or_institution_units' => true,
            'is_default' => true,
        ]);
        $user = User::factory()->create();
        $member = Member::factory()->forUser($user)->create(['gender' => 'L']);

        $this->actingAs($user)->post(route('pribadi.keanggotaan.store'), [
            'leadership_term_id' => $ipnu['term']->id,
            'position_type_id' => $anggota->id,
        ])->assertSessionHasErrors('position_type_id');
        $this->assertDatabaseCount('memberships', 0);

        $ipnu['unit']->update(['level' => 'pk']);

        $this->post(route('pribadi.keanggotaan.store'), [
            'leadership_term_id' => $ipnu['term']->id,
            'position_type_id' => $anggota->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('memberships', [
            'member_id' => $member->id,
            'leadership_term_id' => $ipnu['term']->id,
            'position_type_id' => $anggota->id,
            'status' => 'SUBMITTED',
        ]);
    }

    public function test_admin_membership_crud_rejects_mismatched_banom(): void
    {
        $ipnu = $this->createBanom('IPNU', 'Ketua');
        $ippnu = $this->createBanom('IPPNU', 'Ketua');
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $member = Member::factory()->create(['gender' => 'P']);

        $this->actingAs($admin)
            ->withSession([
                'dashboard_mode' => 'ORGANIZATION',
                'active_organizational_unit_id' => $ipnu['unit']->id,
            ])
            ->post(route('anggota.keanggotaan.store', $member), [
                'leadership_term_id' => $ipnu['term']->id,
                'position_type_id' => $ipnu['position']->id,
                'status' => 'OK',
            ])->assertSessionHasErrors('leadership_term_id');
        $this->assertDatabaseCount('memberships', 0);

        $this->post(route('anggota.keanggotaan.store', $member), [
            'leadership_term_id' => $ippnu['term']->id,
            'position_type_id' => $ippnu['position']->id,
            'status' => 'OK',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('memberships', [
            'member_id' => $member->id,
            'leadership_term_id' => $ippnu['term']->id,
            'position_type_id' => $ippnu['position']->id,
            'status' => 'OK',
        ]);
    }

    /**
     * @return array{unit: OrganizationalUnit, term: LeadershipTerm, position: PositionType}
     */
    private function createBanom(string $code, string $positionName): array
    {
        Organization::factory()->create(['code' => $code, 'name' => $code]);
        $unit = OrganizationalUnit::factory()->create([
            'organization_code' => $code,
            'legacy_name' => 'PC '.$code,
        ]);
        $term = LeadershipTerm::factory()->active()->create(['organizational_unit_id' => $unit->id]);
        $position = PositionType::factory()->create([
            'organization_code' => $code,
            'code' => strtolower($code).'.'.$positionName,
            'name' => $positionName,
        ]);

        return compact('unit', 'term', 'position');
    }
}
