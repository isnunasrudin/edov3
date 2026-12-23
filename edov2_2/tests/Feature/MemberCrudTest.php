<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\OrganizationalUnitUser;
use App\Models\Role;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Models\TrainingType;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MemberCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_archive_members(): void
    {
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        Organization::factory()->create(['code' => 'IPNU']);
        $unit = OrganizationalUnit::factory()->create(['organization_code' => 'IPNU']);
        $village = Address::factory()->create(['level' => 'desa']);
        $this->actingAs($admin)
            ->withSession([
                'dashboard_mode' => 'ORGANIZATION',
                'active_organizational_unit_id' => $unit->id,
            ])
            ->withoutVite();

        $this->post(route('anggota.store'), [
            'name' => '  ahmad fauzi  ',
            'gender' => 'L',
            'birth_place' => 'kota trenggalek',
            'joined_year' => 2024,
            'address_id' => $village->id,
            'neighborhood_unit_code' => '1',
            'community_unit_code' => '2',
            'hamlet' => 'krajan',
            'occupation' => 'wiraswasta',
            'hobbies' => 'membaca buku',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $member = Member::query()->where('name', 'Ahmad Fauzi')->sole();
        $this->assertSame('Kota Trenggalek', $member->birth_place);
        $this->assertSame('01', $member->neighborhood_unit_code);
        $this->assertSame('02', $member->community_unit_code);
        $this->assertSame('Krajan', $member->hamlet);
        $this->assertSame('Wiraswasta', $member->occupation);
        $this->assertSame('Membaca Buku', $member->hobbies);

        $this->get(route('anggota'))->assertInertia(fn (Assert $page) => $page
            ->where('canManage', true)
            ->where('members.data.0.can_manage', true));

        $this->patch(route('anggota.biodata.update', $member), [
            'name' => 'ahmad fauzi',
            'gender' => 'L',
            'address_id' => $village->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->delete(route('anggota.destroy', $member))->assertRedirect();
        $this->assertNotNull($member->fresh()->archived_at);

        $this->get(route('anggota'))->assertInertia(fn (Assert $page) => $page
            ->where('members.total', 0));
        $this->get(route('anggota.detail', $member->id))->assertNotFound();
    }

    public function test_staff_with_member_manage_can_create_and_archive_unassigned_member(): void
    {
        Organization::factory()->create(['code' => 'IPPNU']);
        $unit = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pc',
        ]);
        $role = Role::factory()->create(['code' => 'membership_admin']);
        $staff = User::factory()->create();
        OrganizationalUnitUser::factory()->create([
            'user_id' => $staff->id,
            'organizational_unit_id' => $unit->id,
            'role_id' => $role->id,
        ]);
        $this->actingAs($staff)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $this->post(route('anggota.store'), [
            'name' => 'anggota baru',
            'gender' => 'P',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $member = Member::query()->where('name', 'Anggota Baru')->sole();
        $this->delete(route('anggota.destroy', $member))->assertRedirect();
        $this->assertNotNull($member->fresh()->archived_at);
    }

    public function test_parent_unit_manager_can_manage_members_in_descendant_units(): void
    {
        Organization::factory()->create(['code' => 'IPPNU']);
        $parent = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pc',
        ]);
        $child = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pac',
            'parent_id' => $parent->id,
        ]);
        $role = Role::factory()->create(['code' => 'membership_admin']);
        $staff = User::factory()->create();
        OrganizationalUnitUser::factory()->create([
            'user_id' => $staff->id,
            'organizational_unit_id' => $parent->id,
            'role_id' => $role->id,
        ]);
        $term = LeadershipTerm::factory()->create([
            'organizational_unit_id' => $child->id,
            'is_active' => false,
        ]);
        $member = Member::factory()->create();
        Membership::factory()->create([
            'member_id' => $member->id,
            'leadership_term_id' => $term->id,
            'status' => 'ALUMNI',
        ]);

        $this->assertTrue(app(Access::class)->canManageMember($staff, $member));

        $this->actingAs($staff)
            ->withSession([
                'dashboard_mode' => 'ORGANIZATION',
                'active_organizational_unit_id' => $parent->id,
            ])
            ->patch(route('anggota.biodata.update', $member), [
                'name' => 'Nama Baru',
                'gender' => $member->gender,
            ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Nama Baru', $member->fresh()->name);
    }

    public function test_member_manager_can_add_and_remove_training_for_descendant_member(): void
    {
        Organization::factory()->create(['code' => 'IPPNU']);
        $parent = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pc',
        ]);
        $child = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pac',
            'parent_id' => $parent->id,
        ]);
        $role = Role::factory()->create(['code' => 'membership_admin']);
        $staff = User::factory()->create();
        OrganizationalUnitUser::factory()->create([
            'user_id' => $staff->id,
            'organizational_unit_id' => $parent->id,
            'role_id' => $role->id,
        ]);
        $term = LeadershipTerm::factory()->active()->create([
            'organizational_unit_id' => $child->id,
        ]);
        $member = Member::factory()->create();
        Membership::factory()->create([
            'member_id' => $member->id,
            'leadership_term_id' => $term->id,
            'status' => 'OK',
        ]);
        $type = TrainingType::factory()->create([
            'code' => 'MAKESTA',
            'name' => 'Masa Kesetiaan Anggota',
            'type' => TrainingType::TYPE_FORMAL,
        ]);
        $event = TrainingEvent::factory()->create(['training_type_id' => $type->id]);
        $this->actingAs($staff)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $parent->id,
        ]);

        $this->getJson(route('anggota.pengkaderan.search', ['member' => $member, 'q' => 'makesta']))
            ->assertOk()
            ->assertJsonPath('items.0.id', $event->id);

        $this->post(route('anggota.pengkaderan.daftar', [$member, $event]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $enrollment = TrainingEnrollment::query()
            ->where('member_id', $member->id)
            ->where('training_event_id', $event->id)
            ->sole();
        $this->assertSame('SUBMITTED', $enrollment->status);

        $this->delete(route('anggota.pengkaderan.destroy', [$member, $enrollment]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertModelMissing($enrollment);
    }

    public function test_member_without_permission_cannot_create_or_delete(): void
    {
        Organization::factory()->create(['code' => 'IPNU']);
        $unit = OrganizationalUnit::factory()->create(['organization_code' => 'IPNU']);
        $role = Role::factory()->create(['code' => 'correspondence_admin']);
        $user = User::factory()->create();
        OrganizationalUnitUser::factory()->create([
            'user_id' => $user->id,
            'organizational_unit_id' => $unit->id,
            'role_id' => $role->id,
        ]);
        $member = Member::factory()->create();
        $this->actingAs($user)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $this->post(route('anggota.store'), [
            'name' => 'tidak boleh',
            'gender' => 'L',
        ])->assertForbidden();

        $this->delete(route('anggota.destroy', $member))->assertForbidden();
        $this->assertNull($member->fresh()->archived_at);
    }
}
