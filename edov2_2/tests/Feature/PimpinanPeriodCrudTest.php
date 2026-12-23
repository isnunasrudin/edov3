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
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PimpinanPeriodCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_pimpinan_periods(): void
    {
        Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);

        Organization::factory()->create(['code' => 'IPNU']);
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $address = Address::factory()->create(['level' => 'kabupaten']);
        $unit = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPNU',
            'level' => 'pc',
            'address_id' => $address->id,
            'legacy_name' => 'PC IPNU Trenggalek',
        ]);
        $this->actingAs($admin)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $this->post(route('pimpinan.periode.store', $unit), [
            'start_date' => '2025-01-01',
            'end_date' => '2027-12-31',
            'term_number' => 1,
            'approval_letter_number' => 'SK/01/PC/IPNU/TGL/2025',
            'approval_letter' => UploadedFile::fake()->create('sk-1.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $first = LeadershipTerm::query()->where('organizational_unit_id', $unit->id)->sole();
        $this->assertSame('2025-01-01', $first->start_date->toDateString());
        $this->assertSame('2027-12-31', $first->end_date->toDateString());
        $this->assertSame(1, $first->term_number);
        $this->assertSame('SK/01/PC/IPNU/TGL/2025', $first->approval_letter_number);
        $this->assertNotNull($first->approval_letter_file_id);
        $this->get(route('pimpinan.periode.letter', [$unit, $first]))
            ->assertOk()
            ->assertDownload('sk-1.pdf');

        $this->post(route('pimpinan.periode.store', $unit), [
            'start_date' => '2027-01-01',
            'end_date' => '2029-12-31',
            'term_number' => 2,
        ])->assertSessionHasErrors('start_date');

        $this->post(route('pimpinan.periode.store', $unit), [
            'start_date' => '2028-01-01',
            'end_date' => '2030-12-31',
            'term_number' => 1,
        ])->assertSessionHasErrors('term_number');

        $oldFileId = $first->approval_letter_file_id;
        $this->patch(route('pimpinan.periode.update', [$unit, $first]), [
            'start_date' => '2025-02-01',
            'end_date' => '2028-01-31',
            'term_number' => 3,
            'approval_letter_number' => 'SK/03/PC/IPNU/TGL/2025',
            'approval_letter' => UploadedFile::fake()->create('sk-3.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $first->refresh();
        $this->assertSame('2025-02-01', $first->start_date->toDateString());
        $this->assertSame(3, $first->term_number);
        $this->assertNotSame($oldFileId, $first->approval_letter_file_id);
        $this->assertDatabaseMissing('files', ['id' => $oldFileId]);

        $second = LeadershipTerm::factory()->create([
            'organizational_unit_id' => $unit->id,
            'start_date' => '2029-01-01',
            'end_date' => '2031-12-31',
            'term_number' => 2,
            'is_active' => false,
        ]);

        $member = Member::factory()->create(['gender' => 'L']);
        $position = PositionType::factory()->create(['organization_code' => 'IPNU']);
        $firstMembership = Membership::factory()->create([
            'member_id' => $member->id,
            'leadership_term_id' => $first->id,
            'position_type_id' => $position->id,
            'status' => 'OK',
        ]);
        $secondMembership = Membership::factory()->create([
            'member_id' => Member::factory()->create(['gender' => 'L'])->id,
            'leadership_term_id' => $second->id,
            'position_type_id' => $position->id,
            'status' => 'ALUMNI',
        ]);

        $this->post(route('pimpinan.periode.activate', [$unit, $second]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertTrue($second->fresh()->is_active);
        $this->assertFalse($first->fresh()->is_active);
        $this->assertSame('ALUMNI', $firstMembership->fresh()->status);
        $this->assertSame('OK', $secondMembership->fresh()->status);

        $this->put(route('pimpinan.periode.update', [$unit, $first]), ['set_active' => true])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertTrue($first->fresh()->is_active);
        $this->assertFalse($second->fresh()->is_active);
        $this->assertSame(3, $first->fresh()->term_number);
        $this->assertSame('SK/03/PC/IPNU/TGL/2025', $first->fresh()->approval_letter_number);
        $this->assertSame('OK', $firstMembership->fresh()->status);

        $this->delete(route('pimpinan.periode.destroy', [$unit, $first]))
            ->assertSessionHasErrors('periode');
        $this->assertModelExists($first);

        $third = LeadershipTerm::factory()->create([
            'organizational_unit_id' => $unit->id,
            'start_date' => '2032-01-01',
            'end_date' => '2034-12-31',
            'term_number' => 1,
            'is_active' => false,
        ]);
        $thirdFile = StoredFile::factory()->create();
        $third->update(['approval_letter_file_id' => $thirdFile->id]);

        $this->delete(route('pimpinan.periode.destroy', [$unit, $third]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertModelMissing($third);
        $this->assertModelMissing($thirdFile);
    }

    public function test_period_crud_requires_unit_manage_in_address_tree(): void
    {
        Organization::factory()->create(['code' => 'IPPNU']);
        $kabupaten = Address::factory()->create(['level' => 'kabupaten']);
        $kecamatan = Address::factory()->create([
            'level' => 'kecamatan',
            'parent_id' => $kabupaten->id,
        ]);
        $parent = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pc',
            'address_id' => $kabupaten->id,
            'legacy_name' => 'PC IPPNU Trenggalek',
        ]);
        $child = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pac',
            'address_id' => $kecamatan->id,
            'legacy_name' => 'PAC IPPNU Pogalan',
        ]);
        $role = Role::factory()->create(['code' => 'organization_admin']);
        $staff = User::factory()->create();
        OrganizationalUnitUser::factory()->create([
            'user_id' => $staff->id,
            'organizational_unit_id' => $parent->id,
            'role_id' => $role->id,
        ]);

        $this->actingAs($staff)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $parent->id,
        ]);

        $this->post(route('pimpinan.periode.store', $child), [
            'start_date' => '2025-01-01',
            'end_date' => '2027-12-31',
            'term_number' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $term = LeadershipTerm::query()->where('organizational_unit_id', $child->id)->sole();

        $outsider = User::factory()->create();
        $viewerRole = Role::factory()->create(['code' => 'correspondence_admin']);
        OrganizationalUnitUser::factory()->create([
            'user_id' => $outsider->id,
            'organizational_unit_id' => $child->id,
            'role_id' => $viewerRole->id,
        ]);
        $this->actingAs($outsider)
            ->withSession([
                'dashboard_mode' => 'ORGANIZATION',
                'active_organizational_unit_id' => $child->id,
            ])
            ->patch(route('pimpinan.periode.update', [$child, $term]), [
                'start_date' => '2025-02-01',
                'end_date' => '2028-01-31',
            ])->assertForbidden();
    }
}
