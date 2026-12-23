<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\LeadershipTerm;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\OrganizationalUnitUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PimpinanCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_pimpinan_by_address_tree(): void
    {
        Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);

        foreach (['IPNU', 'IPPNU'] as $code) {
            Organization::factory()->create(['code' => $code]);
        }

        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $province = Address::factory()->create(['level' => 'provinsi', 'name' => 'Jawa Timur']);
        $kabupaten = Address::factory()->create([
            'level' => 'kabupaten',
            'name' => 'Kab. Trenggalek',
            'parent_id' => $province->id,
        ]);
        $kecamatan = Address::factory()->create([
            'level' => 'kecamatan',
            'name' => 'Kec. Watulimo',
            'parent_id' => $kabupaten->id,
        ]);
        $contextUnit = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPNU',
            'level' => 'pw',
            'address_id' => $province->id,
            'legacy_name' => 'PW IPNU Jawa Timur',
        ]);
        $this->actingAs($admin)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $contextUnit->id,
        ]);

        $this->post(route('pimpinan.store'), [
            'address_id' => $kabupaten->id,
            'organizations' => ['IPNU', 'IPPNU'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $pcIpnU = OrganizationalUnit::query()
            ->where('address_id', $kabupaten->id)
            ->where('organization_code', 'IPNU')
            ->sole();
        $this->assertSame('pc', $pcIpnU->level);
        $this->assertSame('PC IPNU Trenggalek', $pcIpnU->legacy_name);

        $this->post(route('pimpinan.store'), [
            'address_id' => $kabupaten->id,
            'organizations' => ['IPNU'],
        ])->assertSessionHasErrors('organizations');
        $this->assertDatabaseCount('organizational_units', 3);

        $this->post(route('pimpinan.store'), [
            'address_id' => $kabupaten->id,
            'organizations' => ['IPNU'],
            'is_komisariat' => true,
            'komisariat_name' => 'SMAN 1 Trenggalek',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $komisariatAddress = Address::query()
            ->where('parent_id', $kabupaten->id)
            ->where('level', 'komisariat')
            ->where('name', 'SMAN 1 Trenggalek')
            ->first();
        $this->assertNotNull($komisariatAddress);
        $this->assertDatabaseHas('organizational_units', [
            'address_id' => $komisariatAddress->id,
            'organization_code' => 'IPNU',
            'level' => 'pk',
        ]);

        $this->patch(route('pimpinan.update', $pcIpnU), [
            'secretariat_address' => 'Sekretariat Baru',
            'official_channels' => [
                'website' => 'https://example.com',
                'email' => 'sekretariat@example.com',
                'facebook' => 'pc ipnu trenggalek',
            ],
            'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $pcIpnU->refresh();
        $this->assertSame('Sekretariat Baru', $pcIpnU->secretariat_address);
        $this->assertSame('https://example.com', $pcIpnU->official_channels['website'] ?? null);
        $this->assertSame('PC IPNU Trenggalek', $pcIpnU->official_channels['facebook'] ?? null);
        $this->assertNotNull($pcIpnU->logo_file_id);
        $this->get(route('pimpinan.logo', $pcIpnU))->assertOk();

        $unused = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPNU',
            'level' => 'pac',
            'address_id' => $kecamatan->id,
            'legacy_name' => 'PAC IPNU Watulimo',
        ]);
        $this->delete(route('pimpinan.destroy', $unused))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pimpinan'));
        $this->assertModelMissing($unused);

        LeadershipTerm::factory()->active()->create([
            'organizational_unit_id' => $pcIpnU->id,
        ]);
        $this->delete(route('pimpinan.destroy', $pcIpnU))->assertSessionHasErrors('pimpinan');
        $this->assertModelExists($pcIpnU);
    }

    public function test_organization_admin_can_manage_pimpinan_in_descendant_address_across_banom(): void
    {
        foreach (['IPNU', 'IPPNU'] as $code) {
            Organization::factory()->create(['code' => $code]);
        }

        $kabupaten = Address::factory()->create(['level' => 'kabupaten', 'name' => 'Kab. Trenggalek']);
        $kecamatan = Address::factory()->create([
            'level' => 'kecamatan',
            'name' => 'Kec. Pogalan',
            'parent_id' => $kabupaten->id,
        ]);
        $otherDistrict = Address::factory()->create(['level' => 'kecamatan', 'name' => 'Kec. Lain']);

        $source = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pc',
            'address_id' => $kabupaten->id,
            'legacy_name' => 'PC IPPNU Trenggalek',
        ]);
        $role = Role::factory()->create(['code' => 'organization_admin']);
        $staff = User::factory()->create();
        OrganizationalUnitUser::factory()->create([
            'user_id' => $staff->id,
            'organizational_unit_id' => $source->id,
            'role_id' => $role->id,
        ]);

        $this->actingAs($staff)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $source->id,
        ]);

        $this->post(route('pimpinan.store'), [
            'address_id' => $kecamatan->id,
            'organizations' => ['IPNU'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $child = OrganizationalUnit::query()
            ->where('address_id', $kecamatan->id)
            ->where('organization_code', 'IPNU')
            ->sole();
        $this->assertSame('PAC IPNU Pogalan', $child->legacy_name);

        $this->post(route('pimpinan.store'), [
            'address_id' => $otherDistrict->id,
            'organizations' => ['IPNU'],
        ])->assertForbidden();

        $this->patch(route('pimpinan.update', $child), [
            'secretariat_address' => 'Kantor Kecamatan Pogalan',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Kantor Kecamatan Pogalan', $child->fresh()->secretariat_address);

        $this->delete(route('pimpinan.destroy', $child))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('pimpinan'));
        $this->assertModelMissing($child);
    }
}
