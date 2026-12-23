<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\OrganizationalUnitUser;
use App\Models\PositionType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PimpinanMembershipAttachTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_attach_and_detach_membership_for_pimpinan(): void
    {
        foreach (['IPNU', 'IPPNU'] as $code) {
            Organization::factory()->create(['code' => $code, 'name' => $code]);
        }

        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $unit = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPNU',
            'level' => 'pc',
            'legacy_name' => 'PC IPNU Trenggalek',
        ]);
        $term = LeadershipTerm::factory()->active()->create(['organizational_unit_id' => $unit->id]);
        $otherUnit = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPNU',
            'level' => 'pc',
            'legacy_name' => 'PC IPNU Ponorogo',
        ]);
        $otherTerm = LeadershipTerm::factory()->create(['organizational_unit_id' => $otherUnit->id]);

        $chair = PositionType::factory()->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.ph.ketua',
            'name' => 'Ketua',
            'type' => 'Pengurus',
            'restricted_to_village_or_institution_units' => false,
        ]);
        $secretary = PositionType::factory()->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.ph.sekretaris',
            'name' => 'Sekretaris',
            'type' => 'Pengurus',
            'restricted_to_village_or_institution_units' => false,
        ]);
        $memberPosition = PositionType::factory()->memberPosition()->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.anggota',
            'name' => 'Anggota',
        ]);

        $male = Member::factory()->create(['gender' => 'L']);
        $female = Member::factory()->create(['gender' => 'P']);
        $archived = Member::factory()->create(['gender' => 'L', 'archived_at' => now()]);

        $this->actingAs($admin)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $this->post(route('pimpinan.keanggotaan.store', $unit), [
            'leadership_term_id' => $term->id,
            'member_id' => $male->id,
            'position_type_id' => $chair->id,
            'status' => 'OK',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $membership = Membership::query()->where([
            'leadership_term_id' => $term->id,
            'member_id' => $male->id,
        ])->sole();
        $this->assertSame($chair->id, $membership->position_type_id);
        $this->assertSame('OK', $membership->status);

        $this->withoutVite()->get(route('pimpinan.detail', $unit))->assertInertia(fn (Assert $page) => $page
            ->where('unit.options.members.0.id', $male->id)
            ->has('unit.options.positions', 3)
            ->where('unit.terms.0.organization_code', 'IPNU')
            ->where('unit.terms.0.unit_level', 'pc')
            ->where('unit.memberships.0.id', $membership->id));

        $this->post(route('pimpinan.keanggotaan.store', $unit), [
            'leadership_term_id' => $term->id,
            'member_id' => $male->id,
            'position_type_id' => $secretary->id,
        ])->assertSessionHasErrors('member_id');

        $this->post(route('pimpinan.keanggotaan.store', $unit), [
            'leadership_term_id' => $term->id,
            'member_id' => $archived->id,
            'position_type_id' => $chair->id,
        ])->assertSessionHasErrors('member_id');

        $this->post(route('pimpinan.keanggotaan.store', $unit), [
            'leadership_term_id' => $term->id,
            'member_id' => $female->id,
            'position_type_id' => $chair->id,
        ])->assertSessionHasErrors('leadership_term_id');

        $this->post(route('pimpinan.keanggotaan.store', $unit), [
            'leadership_term_id' => $otherTerm->id,
            'member_id' => $male->id,
            'position_type_id' => $secretary->id,
        ])->assertSessionHasErrors('leadership_term_id');

        $this->post(route('pimpinan.keanggotaan.store', $unit), [
            'leadership_term_id' => $term->id,
            'member_id' => $male->id,
            'position_type_id' => $memberPosition->id,
        ])->assertSessionHasErrors('position_type_id');

        $this->delete(route('pimpinan.keanggotaan.destroy', [$unit, $membership]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSoftDeleted('memberships', ['id' => $membership->id]);

        $this->post(route('pimpinan.keanggotaan.store', $unit), [
            'leadership_term_id' => $term->id,
            'member_id' => $male->id,
            'position_type_id' => $secretary->id,
            'status' => 'SUBMITTED',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseCount('memberships', 1);
        $this->assertDatabaseHas('memberships', [
            'id' => $membership->id,
            'position_type_id' => $secretary->id,
            'status' => 'SUBMITTED',
            'deleted_at' => null,
        ]);
    }

    public function test_attach_and_detach_require_unit_manage_and_matching_banom(): void
    {
        foreach (['IPNU', 'IPPNU'] as $code) {
            Organization::factory()->create(['code' => $code, 'name' => $code]);
        }

        $kabupaten = Address::factory()->create(['level' => 'kabupaten', 'name' => 'Kab. Trenggalek']);
        $kecamatan = Address::factory()->create([
            'level' => 'kecamatan',
            'name' => 'Kec. Pogalan',
            'parent_id' => $kabupaten->id,
        ]);
        $parent = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pc',
            'address_id' => $kabupaten->id,
            'legacy_name' => 'PC IPPNU Trenggalek',
        ]);
        $child = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPNU',
            'level' => 'pac',
            'address_id' => $kecamatan->id,
            'legacy_name' => 'PAC IPNU Pogalan',
        ]);
        $term = LeadershipTerm::factory()->active()->create(['organizational_unit_id' => $child->id]);
        $position = PositionType::factory()->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.ph.ketua',
            'name' => 'Ketua',
            'type' => 'Pengurus',
            'restricted_to_village_or_institution_units' => false,
        ]);
        $member = Member::factory()->create(['gender' => 'L']);

        $role = Role::factory()->create(['code' => 'organization_admin']);
        $manager = User::factory()->create();
        OrganizationalUnitUser::factory()->create([
            'user_id' => $manager->id,
            'organizational_unit_id' => $parent->id,
            'role_id' => $role->id,
        ]);

        $this->actingAs($manager)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $parent->id,
        ])->post(route('pimpinan.keanggotaan.store', $child), [
            'leadership_term_id' => $term->id,
            'member_id' => $member->id,
            'position_type_id' => $position->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $membership = Membership::query()->sole();

        $viewerRole = Role::factory()->create(['code' => 'correspondence_admin']);
        $viewer = User::factory()->create();
        OrganizationalUnitUser::factory()->create([
            'user_id' => $viewer->id,
            'organizational_unit_id' => $child->id,
            'role_id' => $viewerRole->id,
        ]);

        $this->actingAs($viewer)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $child->id,
        ])->post(route('pimpinan.keanggotaan.store', $child), [
            'leadership_term_id' => $term->id,
            'member_id' => $member->id,
            'position_type_id' => $position->id,
        ])->assertForbidden();

        $this->actingAs($viewer)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $child->id,
        ])->delete(route('pimpinan.keanggotaan.destroy', [$child, $membership]))
            ->assertForbidden();

        $this->assertDatabaseHas('memberships', ['id' => $membership->id, 'deleted_at' => null]);
    }

    public function test_detail_only_returns_memberships_for_selected_period(): void
    {
        Organization::factory()->create(['code' => 'IPNU', 'name' => 'IPNU']);
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);

        $unit = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPNU',
            'level' => 'pc',
            'legacy_name' => 'PC IPNU Trenggalek',
        ]);
        $activeTerm = LeadershipTerm::factory()->active()->create([
            'organizational_unit_id' => $unit->id,
            'start_date' => '2025-01-01',
            'end_date' => '2027-12-31',
        ]);
        $pastTerm = LeadershipTerm::factory()->create([
            'organizational_unit_id' => $unit->id,
            'start_date' => '2021-01-01',
            'end_date' => '2023-12-31',
            'is_active' => false,
        ]);
        $position = PositionType::factory()->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.ph.ketua',
            'name' => 'Ketua',
            'type' => 'Pengurus',
        ]);
        $activeMembership = Membership::factory()->create([
            'leadership_term_id' => $activeTerm->id,
            'position_type_id' => $position->id,
        ]);
        $pastMembership = Membership::factory()->create([
            'leadership_term_id' => $pastTerm->id,
            'position_type_id' => $position->id,
        ]);

        $this->actingAs($admin)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $this->withoutVite()->get(route('pimpinan.detail', $unit))->assertInertia(fn (Assert $page) => $page
            ->where('unit.selected_term_id', $activeTerm->id)
            ->where('unit.memberships.0.id', $activeMembership->id)
            ->has('unit.memberships', 1));

        $this->withoutVite()->get(route('pimpinan.detail', [$unit, 'periode' => $pastTerm->id]))->assertInertia(fn (Assert $page) => $page
            ->where('unit.selected_term_id', $pastTerm->id)
            ->where('unit.memberships.0.id', $pastMembership->id)
            ->has('unit.memberships', 1));

        $withoutActiveTerm = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPNU',
            'level' => 'pac',
            'legacy_name' => 'PAC IPNU Pogalan',
        ]);
        $draftTerm = LeadershipTerm::factory()->create([
            'organizational_unit_id' => $withoutActiveTerm->id,
            'is_active' => false,
        ]);
        Membership::factory()->create([
            'leadership_term_id' => $draftTerm->id,
            'position_type_id' => $position->id,
        ]);

        $this->withoutVite()->get(route('pimpinan.detail', $withoutActiveTerm))->assertInertia(fn (Assert $page) => $page
            ->where('unit.selected_term_id', null)
            ->has('unit.memberships', 0));
    }
}
