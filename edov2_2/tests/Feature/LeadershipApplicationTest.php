<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\LeadershipApplication;
use App\Models\LeadershipTerm;
use App\Models\Letter;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\OrganizationalUnitUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LeadershipApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_recommendation_can_be_revised_and_linked_to_a_ratification_in_the_mailbox(): void
    {
        Storage::fake('local');
        config(['filesystems.attachments_disk' => 'local']);
        Organization::factory()->create(['code' => 'IPNU']);
        Organization::factory()->create(['code' => 'IPPNU']);
        $district = Address::factory()->create(['level' => 'kabupaten']);
        $subdistrict = Address::factory()->childOf($district)->create(['level' => 'kecamatan']);
        $village = Address::factory()->childOf($subdistrict)->create(['level' => 'desa']);
        $pc = OrganizationalUnit::factory()->withAddress($district, 'pc')->create(['organization_code' => 'IPNU']);
        $pac = OrganizationalUnit::factory()->withAddress($subdistrict, 'pac')->create(['organization_code' => 'IPNU']);
        $pr = OrganizationalUnit::factory()->withAddress($village, 'pr')->create(['organization_code' => 'IPNU']);
        OrganizationalUnit::factory()->withAddress($subdistrict, 'pac')->create(['organization_code' => 'IPPNU']);
        $term = LeadershipTerm::factory()->create(['organizational_unit_id' => $pr->id, 'is_active' => false]);
        $role = Role::query()->create(['code' => 'correspondence_admin', 'name' => 'Admin Persuratan']);
        $users = [];
        foreach ([$pr, $pac, $pc] as $unit) {
            $users[$unit->id] = User::factory()->create();
            OrganizationalUnitUser::assign($users[$unit->id]->id, $unit->id, $role->id);
        }
        $login = fn (OrganizationalUnit $unit) => $this->withoutVite()->actingAs($users[$unit->id])->withSession(['active_organizational_unit_id' => $unit->id]);
        $login($pr);
        $this->post(route('pimpinan.periode.pengajuan', [$pr, $term]), ['kind' => 'RECOMMENDATION'])->assertRedirect();
        $recommendation = LeadershipApplication::query()->sole();
        $this->assertSame($pac->id, $recommendation->authority_id);
        $this->post(route('pimpinan.periode.pengajuan', [$pr, $term]), ['kind' => 'RECOMMENDATION'])->assertRedirect(route('persuratan.pengajuan.show', $recommendation));
        $this->assertDatabaseCount('leadership_applications', 1);
        $action = fn (LeadershipApplication $app, array $payload) => $this->post(route('persuratan.pengajuan.act', $app), $payload);
        $action($recommendation, ['action' => 'submit', 'number' => '001/PR', 'date' => '2026-12-10'])
            ->assertSessionHasErrors('files.0');
        $action($recommendation, ['action' => 'submit', 'number' => '001/PR', 'date' => '2026-12-10', 'files' => [$this->pdf('permohonan.pdf'), $this->pdf('pengurus.pdf')]])->assertSessionHasNoErrors();
        $firstVersion = $recommendation->events()->sole();

        $login($pac);
        $this->get(route('persuratan.masuk', ['document' => 'application', 'actionable' => '1']))->assertInertia(fn (Assert $page) => $page
            ->where('entries.total', 1)->where('entries.data.0.show_url', route('persuratan.pengajuan.show', $recommendation)));
        $action($recommendation, ['action' => 'revise', 'note' => 'Perbarui susunan pengurus.'])->assertSessionHasNoErrors();
        $login($pr);
        $this->get(route('persuratan.pengesahan'))->assertInertia(fn (Assert $page) => $page
            ->where('ownApplications.0.status', 'REVISION')
            ->where('ownApplications.0.latest_note', 'Perbarui susunan pengurus.')
            ->where('ownApplications.0.action_label', 'Perbaiki & Kirim Ulang'));
        $login($pc);
        $this->get(route('persuratan.pengajuan.file', [$recommendation, $firstVersion, 1]))->assertForbidden();

        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        $this->actingAs($admin)->withSession(['active_organizational_unit_id' => $pc->id]);
        $this->put(route('persuratan.checklist.update'), [
            'kind' => 'RECOMMENDATION', 'level' => 'pr', 'banom' => 'IPNU',
            'items' => [['name' => 'Syarat Baru', 'required' => true, 'source' => 'UPLOAD']],
        ])->assertSessionHasNoErrors();
        $login($pr);
        $action($recommendation, ['action' => 'submit', 'files' => [1 => $this->pdf('pengurus-baru.pdf')]])->assertSessionHasNoErrors();
        $this->assertCount(2, $recommendation->fresh()->checklist);
        $this->get(route('persuratan.pengajuan.file', [$recommendation, $firstVersion, 1]))->assertDownload('pengurus.pdf');
        $login($pac);
        $action($recommendation, ['action' => 'accept'])->assertSessionHasNoErrors();
        $action($recommendation, ['action' => 'issue', 'number' => '001/PAC', 'date' => '2026-12-11', 'pdf' => $this->pdf('rekomendasi.pdf')])->assertSessionHasNoErrors();
        $recommendation->refresh();
        $this->assertSame('ISSUED', $recommendation->status);

        $login($pr);
        $this->get(route('persuratan.pengesahan'))->assertInertia(fn (Assert $page) => $page
            ->where('ownApplications.0.kind', 'RECOMMENDATION')
            ->where('ownApplications.0.status', 'ISSUED')
            ->where('ownApplications.0.status_label', 'Rekomendasi Diterbitkan')
            ->where('ownApplications.0.result_number', '001/PAC')
            ->where('ownApplications.0.next_action.kind', 'RATIFICATION'));
        $this->get(route('persuratan.pengesahan.wizard'))->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/PersuratanPengesahanWizard', false)
            ->where('periods.0.existing.status_label', 'Rekomendasi Diterbitkan')
            ->where('periods.0.choices', fn ($choices) => $choices->pluck('kind')->all() === ['RATIFICATION']));
        $this->get(route('persuratan.pengajuan.show', $recommendation))->assertInertia(fn (Assert $page) => $page
            ->where('nextAction.kind', 'RATIFICATION')
            ->where('nextAction.url', route('pimpinan.periode.pengajuan', [$pr, $term])));
        $this->post(route('pimpinan.periode.pengajuan', [$pr, $term]), ['kind' => 'RATIFICATION'])->assertRedirect();
        $ratification = LeadershipApplication::query()->where('kind', 'RATIFICATION')->sole();
        $this->assertSame($pc->id, $ratification->authority_id);
        $this->assertSame($recommendation->id, $ratification->id);
        $this->assertSame($recommendation->result_letter_id, $ratification->recommendation_result_letter_id);
        $this->assertDatabaseCount('leadership_applications', 1);
        $this->get(route('persuratan.pengajuan.show', $ratification))->assertInertia(fn (Assert $page) => $page
            ->where('recommendation.id', $recommendation->result_letter_id)->where('application.status', 'DRAFT'));
        $payload = ['action' => 'submit', 'number' => '002/PR', 'date' => '2026-12-12', 'files' => [0 => $this->pdf('permohonan.pdf'), 1 => $this->pdf('pengurus.pdf'), 2 => $this->pdf('ranting.pdf'), 4 => $this->pdf('cv.pdf')]];
        $action($ratification, $payload + ['links' => [3 => $recommendation->request_letter_id]])->assertSessionHasErrors('links.3');
        $action($ratification, $payload + ['links' => [3 => $recommendation->result_letter_id]])->assertSessionHasNoErrors();
        $version = $ratification->events()->where('stage', 'RATIFICATION')->where('action', 'SUBMITTED')->sole();
        $login($pac);
        $this->post(route('persuratan.pengajuan.act', $ratification), [
            'action' => 'issue', 'number' => 'SALAH/PAC', 'date' => '2026-12-13', 'pdf' => $this->pdf('bukan-pengesahan.pdf'),
        ])->assertForbidden();
        $login($pc);
        $this->get(route('persuratan.pengesahan'))->assertInertia(fn (Assert $page) => $page
            ->where('incomingApplications.0.id', $ratification->id)
            ->where('incomingApplications.0.kind', 'RATIFICATION')
            ->where('incomingApplications.0.action_required', true)
            ->where('incomingApplications.0.action_label', 'Tinjau Permohonan'));
        $this->get(route('persuratan.pengajuan.file', [$ratification, $version, 3]))->assertDownload('rekomendasi.pdf');
        $action($ratification, ['action' => 'accept'])->assertSessionHasNoErrors();
        $issue = ['action' => 'issue', 'number' => '001/PC', 'date' => '2026-12-13', 'pdf' => $this->pdf('pengesahan.pdf')];
        $action($ratification, $issue)->assertSessionHasNoErrors();
        $action($ratification, $issue)->assertSessionHasErrors('action');
        $this->assertDatabaseCount('letters', 4);
        $term->refresh();
        $this->assertSame('001/PC', $term->approval_letter_number);
        $this->assertFalse($term->is_active);
        $this->assertSame($term->approval_letter_file_id, Letter::query()->findOrFail($ratification->fresh()->result_letter_id)->attachments()->sole()->file_id);
        $login($pr);
        $this->get(route('persuratan.masuk', ['document' => 'ratification']))->assertInertia(fn (Assert $page) => $page->where('entries.total', 1));
        $this->get(route('persuratan.pengesahan'))->assertInertia(fn (Assert $page) => $page
            ->where('ownApplications.0.kind', 'RATIFICATION')
            ->where('ownApplications.0.status_label', 'Pengesahan Diterbitkan'));

        $login($pac);
        $pacTerm = LeadershipTerm::factory()->create(['organizational_unit_id' => $pac->id, 'is_active' => false]);
        $this->post(route('pimpinan.periode.pengajuan', [$pac, $pacTerm]), ['kind' => 'RATIFICATION'])->assertRedirect();
        $pacApplication = LeadershipApplication::query()->where('leadership_term_id', $pacTerm->id)->sole();
        $this->assertSame($pc->id, $pacApplication->authority_id);
        $action($pacApplication, [
            'action' => 'submit', 'number' => '002/PAC', 'date' => '2026-12-12',
            'files' => [$this->pdf('permohonan.pdf'), $this->pdf('pengurus.pdf'), $this->pdf('mwc-nu.pdf'), $this->pdf('cv.pdf')],
        ])->assertSessionHasNoErrors();
        $login($pc);
        $action($pacApplication, ['action' => 'accept'])->assertSessionHasNoErrors();
        $action($pacApplication, ['action' => 'issue', 'number' => '002/PC', 'date' => '2026-12-13', 'pdf' => $this->pdf('pengesahan-pac.pdf')])->assertSessionHasNoErrors();
        $this->assertSame('002/PC', $pacTerm->fresh()->approval_letter_number);
    }

    public function test_application_workspace_lists_all_workflow_sides_for_the_active_unit(): void
    {
        Organization::factory()->create(['code' => 'IPNU']);
        Organization::factory()->create(['code' => 'IPPNU']);
        $district = Address::factory()->create(['level' => 'kabupaten']);
        $subdistrict = Address::factory()->childOf($district)->create(['level' => 'kecamatan']);
        $village = Address::factory()->childOf($subdistrict)->create(['level' => 'desa']);
        $pc = OrganizationalUnit::factory()->withAddress($district, 'pc')->create(['organization_code' => 'IPNU']);
        $pac = OrganizationalUnit::factory()->withAddress($subdistrict, 'pac')->create(['organization_code' => 'IPNU']);
        $pr = OrganizationalUnit::factory()->withAddress($village, 'pr')->create(['organization_code' => 'IPNU']);
        OrganizationalUnit::factory()->withAddress($subdistrict, 'pac')->create(['organization_code' => 'IPPNU']);
        $prTerm = LeadershipTerm::factory()->create(['organizational_unit_id' => $pr->id, 'is_active' => false, 'approval_letter_number' => 'SK/LEGACY/PR']);
        $pacTerm = LeadershipTerm::factory()->create(['organizational_unit_id' => $pac->id, 'is_active' => false]);
        $role = Role::query()->create(['code' => 'correspondence_admin', 'name' => 'Admin Persuratan']);
        $users = [];
        foreach ([$pr, $pac, $pc] as $unit) {
            $users[$unit->id] = User::factory()->create();
            OrganizationalUnitUser::assign($users[$unit->id]->id, $unit->id, $role->id);
        }
        $login = fn (OrganizationalUnit $unit) => $this->withoutVite()->actingAs($users[$unit->id])->withSession(['active_organizational_unit_id' => $unit->id]);

        $login($pr);
        $this->get(route('persuratan.pengajuan.create'))->assertRedirect(route('persuratan.pengesahan'));
        $this->get(route('persuratan.pengesahan'))->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/PersuratanPengesahan', false)
            ->where('unit.id', $pr->id)->where('canApply', true)->where('canReview', false)
            ->where('wizardUrl', route('persuratan.pengesahan.wizard'))
            ->missing('periods')
            ->where('ownApplications', [])->where('incomingApplications', []));
        $this->get(route('persuratan.pengesahan.wizard'))->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/PersuratanPengesahanWizard', false)
            ->where('unit.id', $pr->id)
            ->where('periods.0.id', $prTerm->id)
            ->where('periods.0.choices', fn ($choices) => $choices->pluck('kind')->all() === ['RATIFICATION', 'RECOMMENDATION']));

        $existing = LeadershipApplication::query()->create([
            'leadership_term_id' => $prTerm->id, 'applicant_id' => $pr->id, 'authority_id' => $pac->id,
            'kind' => 'RECOMMENDATION', 'status' => 'DRAFT', 'term_start' => $prTerm->start_date, 'term_end' => $prTerm->end_date,
        ]);
        $this->get(route('persuratan.pengesahan'))->assertInertia(fn (Assert $page) => $page
            ->where('ownApplications.0.id', $existing->id)->where('ownApplications.0.status_label', 'Draf')
            ->where('ownApplications.0.can_delete', true));
        $this->get(route('persuratan.pengesahan.wizard'))->assertInertia(fn (Assert $page) => $page
            ->where('periods.0.choices', [])
            ->where('periods.0.existing.status_label', 'Draf')
            ->where('periods.0.existing.can_delete', true)
            ->where('periods.0.existing.detail_url', route('persuratan.pengajuan.show', $existing)));

        $existing->update(['status' => 'REVISION']);
        $this->get(route('persuratan.pengesahan'))->assertInertia(fn (Assert $page) => $page
            ->where('ownApplications.0.status_label', 'Perlu Perbaikan')
            ->where('ownApplications.0.can_delete', false)
            ->where('ownApplications.0.action_label', 'Perbaiki & Kirim Ulang'));
        $this->delete(route('persuratan.pengajuan.destroy', $existing))->assertSessionHasErrors('application');
        $this->assertDatabaseHas('leadership_applications', ['id' => $existing->id]);
        $existing->update(['status' => 'SUBMITTED']);
        $login($pac);
        $this->get(route('persuratan.pengesahan'))->assertInertia(fn (Assert $page) => $page
            ->where('unit.id', $pac->id)->where('canReview', true)
            ->where('incomingApplications.0.id', $existing->id)
            ->where('incomingApplications.0.action_required', true)
            ->where('incomingApplications.0.action_label', 'Tinjau Permohonan'));
        $this->get(route('persuratan.pengesahan.wizard'))->assertInertia(fn (Assert $page) => $page
            ->where('periods.0.id', $pacTerm->id)
            ->where('periods.0.choices', fn ($choices) => $choices->pluck('kind')->all() === ['RATIFICATION']));

        $login($pc);
        $this->get(route('persuratan.pengesahan'))->assertInertia(fn (Assert $page) => $page
            ->where('unit.id', $pc->id)->where('canApply', false)->where('canReview', true)
            ->where('ownApplications', [])->where('incomingApplications', []));
        $this->get(route('persuratan.pengesahan.wizard'))->assertForbidden();
        $this->get(route('persuratan.keluar'))->assertInertia(fn (Assert $page) => $page->missing('canCreateApplication'));

        $directTerm = LeadershipTerm::factory()->create([
            'organizational_unit_id' => $pr->id, 'is_active' => false,
            'start_date' => '2028-01-01', 'end_date' => '2029-12-31',
        ]);
        $login($pr);
        $this->post(route('pimpinan.periode.pengajuan', [$pr, $directTerm]), ['kind' => 'RATIFICATION'])->assertRedirect();
        $direct = LeadershipApplication::query()->where('leadership_term_id', $directTerm->id)->sole();
        $this->assertSame('RATIFICATION', $direct->kind);
        $this->assertSame($pc->id, $direct->authority_id);
        $this->assertSame('DRAFT', $direct->status);
        $this->delete(route('persuratan.pengajuan.destroy', $direct))->assertRedirect(route('persuratan.pengesahan'));
        $this->assertDatabaseMissing('leadership_applications', ['id' => $direct->id]);

        $anotherDraft = LeadershipApplication::query()->create([
            'leadership_term_id' => $prTerm->id, 'applicant_id' => $pr->id, 'authority_id' => $pac->id,
            'kind' => 'RECOMMENDATION', 'status' => 'DRAFT', 'term_start' => $prTerm->start_date, 'term_end' => $prTerm->end_date,
        ]);
        $login($pac);
        $this->delete(route('persuratan.pengajuan.destroy', $anotherDraft))->assertForbidden();
        $login($pr);
        $this->delete(route('persuratan.pengajuan.destroy', $existing))->assertSessionHasErrors('application');
        $this->assertDatabaseHas('leadership_applications', ['id' => $existing->id]);
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF\n");
    }
}
