<?php

namespace Tests\Feature;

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

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $this->actingAs($admin);

        return $admin;
    }
}
