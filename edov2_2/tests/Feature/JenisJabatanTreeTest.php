<?php

namespace Tests\Feature;

use App\Models\LeadershipTerm;
use App\Models\Member;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\PositionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JenisJabatanTreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_jenis_jabatan_index_returns_grouped_tree_and_filters(): void
    {
        $admin = $this->actingAsAdmin();
        $ipnu = Organization::factory()->create(['code' => 'IPNU', 'name' => 'IPNU']);
        $ippnu = Organization::factory()->create(['code' => 'IPPNU', 'name' => 'IPPNU']);
        $unit = OrganizationalUnit::factory()->create(['organization_code' => $ipnu->code]);
        $this->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        PositionType::factory()->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.ph.ketua',
            'name' => 'Ketua',
            'category' => 'Pengurus Harian',
            'type' => 'Pengurus',
            'sort_order' => 1,
        ]);
        PositionType::factory()->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.departemen.koordinator',
            'name' => 'Koordinator Departemen',
            'category' => 'Departemen',
            'type' => 'Pengurus',
            'sort_order' => 7,
        ]);
        PositionType::factory()->create([
            'organization_code' => 'IPPNU',
            'code' => 'ippnu.ph.ketua',
            'name' => 'Ketua',
            'category' => 'Pengurus Harian',
            'type' => 'Pengurus',
            'sort_order' => 1,
        ]);

        $this->withoutVite()->get(route('jenis-jabatan'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/JenisJabatan', false)
                ->has('tree', 2)
                ->where('tree.0.name', 'IPNU')
                ->where('tree.0.count', 2)
                ->has('tree.0.children', 5)
                ->where('tree.0.children.0.name', 'Pengurus Harian')
                ->where('tree.0.children.0.children.0.name', 'Ketua')
                ->where('tree.0.children.1.name', 'Departemen')
                ->where('tree.0.children.1.children.0.name', 'Koordinator Departemen')
                ->where('tree.1.name', 'IPPNU')
                ->where('tree.1.count', 1)
                ->where('positions.total', 3));

        $this->withoutVite()->get(route('jenis-jabatan', ['q' => 'Ketua']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tree', 2)
                ->has('tree.0.children', 1)
                ->where('tree.0.children.0.name', 'Pengurus Harian')
                ->where('tree.0.children.0.count', 1)
                ->where('tree.1.children.0.children.0.name', 'Ketua'));

        $this->withoutVite()->get(route('jenis-jabatan', ['org' => 'IPPNU']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tree', 1)
                ->where('tree.0.name', 'IPPNU'));
    }

    public function test_jenis_jabatan_crud_updates_tree_nodes(): void
    {
        $this->actingAsAdmin();
        $ipnu = Organization::factory()->create(['code' => 'IPNU', 'name' => 'IPNU']);
        $ippnu = Organization::factory()->create(['code' => 'IPPNU', 'name' => 'IPPNU']);
        $unit = OrganizationalUnit::factory()->create(['organization_code' => $ipnu->code]);
        $this->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $this->post(route('jenis-jabatan.store'), [
            'organization_code' => 'IPNU',
            'code' => 'ipnu.badan.ketua',
            'name' => 'ketua badan',
            'category' => 'Badan',
            'type' => 'Pengurus',
            'allows_multiple_holders' => false,
            'restricted_to_village_or_institution_units' => false,
            'is_active' => true,
            'sort_order' => 12,
            'is_default' => false,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $position = PositionType::query()->where('code', 'ipnu.badan.ketua')->sole();
        $this->assertSame('Ketua Badan', $position->name);

        $this->patch(route('jenis-jabatan.update', $position), [
            'organization_code' => 'IPNU',
            'code' => 'ipnu.badan.ketua',
            'name' => 'Ketua Badan Urusan',
            'category' => 'Badan',
            'type' => 'Pengurus',
            'allows_multiple_holders' => true,
            'restricted_to_village_or_institution_units' => false,
            'is_active' => true,
            'sort_order' => 13,
            'is_default' => false,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('Ketua Badan Urusan', $position->fresh()->name);

        $this->withoutVite()->get(route('jenis-jabatan'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tree.0.children.3.name', 'Badan')
                ->where('tree.0.children.3.count', 1)
                ->where('tree.0.children.3.children.0.id', $position->id));

        $this->delete(route('jenis-jabatan.destroy', $position))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertModelMissing($position);
    }

    public function test_position_hierarchy_supports_multiple_levels_and_level_restrictions(): void
    {
        $this->actingAsAdmin();
        $ipnu = Organization::factory()->create(['code' => 'IPNU', 'name' => 'IPNU']);
        $ippnu = Organization::factory()->create(['code' => 'IPPNU', 'name' => 'IPPNU']);
        $unit = OrganizationalUnit::factory()->create(['organization_code' => $ipnu->code]);
        $this->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $payload = [
            'organization_code' => 'IPNU',
            'code' => 'ipnu.departemen.organisasi',
            'name' => 'Departemen Organisasi',
            'category' => 'Departemen',
            'type' => 'Pengurus',
            'allows_multiple_holders' => false,
            'allowed_levels' => ['pac', 'pk', 'pr'],
            'is_active' => true,
            'sort_order' => 10,
            'is_default' => false,
        ];

        $this->post(route('jenis-jabatan.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $parent = PositionType::query()->where('code', 'ipnu.departemen.organisasi')->sole();
        $this->assertSame(['pac', 'pk', 'pr'], $parent->allowed_levels);

        $this->post(route('jenis-jabatan.store'), [
            ...$payload,
            'parent_id' => $parent->id,
            'code' => 'ipnu.departemen.organisasi.koordinator',
            'name' => 'Koordinator Organisasi',
            'allowed_levels' => ['pac'],
            'sort_order' => 11,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $child = PositionType::query()->where('code', 'ipnu.departemen.organisasi.koordinator')->sole();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame(['pac'], $child->allowed_levels);

        $this->post(route('jenis-jabatan.store'), [
            ...$payload,
            'parent_id' => $child->id,
            'code' => 'ipnu.departemen.organisasi.koordinator.wakil',
            'name' => 'Wakil Koordinator Organisasi',
            'allowed_levels' => [],
            'sort_order' => 12,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $grandchild = PositionType::query()->where('code', 'ipnu.departemen.organisasi.koordinator.wakil')->sole();

        $this->withoutVite()->get(route('jenis-jabatan'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tree.0.children.1.name', 'Departemen')
                ->where('tree.0.children.1.children.0.id', $parent->id)
                ->where('tree.0.children.1.children.0.allowed_levels', ['pac', 'pk', 'pr'])
                ->where('tree.0.children.1.children.0.children.0.id', $child->id)
                ->where('tree.0.children.1.children.0.children.0.allowed_levels', ['pac'])
                ->where('tree.0.children.1.children.0.children.0.children.0.id', $grandchild->id)
                ->where('tree.0.children.1.children.0.children.0.children.0.allowed_levels', ['pac'])
                ->where('tree.0.children.1.children.0.children.0.children.0.own_allowed_levels', [])
                ->where('parentOptions', fn ($rows) => collect($rows)->contains('id', $grandchild->id)));

        $this->post(route('jenis-jabatan.store'), [
            ...$payload,
            'parent_id' => $child->id,
            'code' => 'ipnu.departemen.organisasi.koordinator.salah.level',
            'name' => 'Salah Level',
            'allowed_levels' => ['pp'],
        ])->assertSessionHasErrors('allowed_levels');

        $otherParent = PositionType::factory()->create([
            'organization_code' => 'IPPNU',
            'code' => 'ippnu.induk',
            'name' => 'Induk IPPNU',
            'category' => 'Pengurus Harian',
            'type' => 'Pengurus',
        ]);
        $this->post(route('jenis-jabatan.store'), [
            ...$payload,
            'parent_id' => $otherParent->id,
            'code' => 'ipnu.anak.beda.banom',
            'name' => 'Anak Beda Banom',
        ])->assertSessionHasErrors('parent_id');

        $this->patch(route('jenis-jabatan.update', $parent), [
            ...$payload,
            'parent_id' => $grandchild->id,
        ])->assertSessionHasErrors('parent_id');

        $this->delete(route('jenis-jabatan.destroy', $parent))->assertSessionHasErrors('position');
        $this->assertModelExists($parent);

        $this->delete(route('jenis-jabatan.destroy', $grandchild))->assertSessionHasNoErrors();
        $this->assertModelMissing($grandchild);
    }

    public function test_membership_rejects_position_outside_allowed_unit_level_and_accepts_matching_level(): void
    {
        $this->actingAsAdmin();
        $ipnu = Organization::factory()->create(['code' => 'IPNU', 'name' => 'IPNU']);
        $ippnu = Organization::factory()->create(['code' => 'IPPNU', 'name' => 'IPPNU']);
        $pc = OrganizationalUnit::factory()->create(['organization_code' => 'IPNU', 'level' => 'pc']);
        $pac = OrganizationalUnit::factory()->create(['organization_code' => 'IPNU', 'level' => 'pac']);
        $this->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $pc->id,
        ]);

        $pcTerm = LeadershipTerm::factory()->active()->create(['organizational_unit_id' => $pc->id]);
        $pacTerm = LeadershipTerm::factory()->active()->create(['organizational_unit_id' => $pac->id]);
        $position = PositionType::factory()->forLevels(['pac'])->create([
            'organization_code' => 'IPNU',
            'code' => 'ipnu.khusus.pac',
            'name' => 'Jabatan Khusus PAC',
            'type' => 'Pengurus',
        ]);
        $member = Member::factory()->create(['gender' => 'L']);

        $this->post(route('pimpinan.keanggotaan.store', $pc), [
            'leadership_term_id' => $pcTerm->id,
            'member_id' => $member->id,
            'position_type_id' => $position->id,
        ])->assertSessionHasErrors('position_type_id');

        $this->post(route('pimpinan.keanggotaan.store', $pac), [
            'leadership_term_id' => $pacTerm->id,
            'member_id' => $member->id,
            'position_type_id' => $position->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('memberships', [
            'leadership_term_id' => $pacTerm->id,
            'member_id' => $member->id,
            'position_type_id' => $position->id,
        ]);
    }

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $this->actingAs($admin);

        return $admin;
    }
}
