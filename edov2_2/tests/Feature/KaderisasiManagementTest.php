<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AssessmentSchema;
use App\Models\Member;
use App\Models\MemberNumber;
use App\Models\Organization;
use App\Models\OrganizationalUnit;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use App\Models\TrainingMaterial;
use App\Models\TrainingMaterialAssignment;
use App\Models\TrainingType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KaderisasiManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_materials_have_required_and_additional_types_and_events_manage_additional_manually(): void
    {
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        Organization::factory()->create(['code' => 'IPNU', 'name' => 'IPNU']);
        Organization::factory()->create(['code' => 'IPPNU', 'name' => 'IPPNU']);
        $unit = OrganizationalUnit::factory()->create(['organization_code' => 'IPNU']);
        $this->actingAs($admin)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $type = TrainingType::factory()->create(['code' => 'MAKESTA', 'type' => TrainingType::TYPE_FORMAL]);
        AssessmentSchema::query()->create([
            'training_type_id' => $type->getKey(),
            'training_material_id' => null,
            'components' => [
                ['key' => 'nilai', 'label' => 'Nilai', 'weight' => 100, 'maxScore' => 100],
            ],
        ]);

        $this->post(route('kaderisasi.settings.materi.store'), [
            'code' => 'MAT-W',
            'name' => 'Materi Wajib',
            'names_by_gender' => ['L' => 'Materi Wajib', 'P' => 'Materi Wajib'],
            'is_active' => true,
            'is_required' => true,
            'training_type_codes' => ['MAKESTA'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->post(route('kaderisasi.settings.materi.store'), [
            'code' => 'MAT-T',
            'name' => 'Materi Tambahan',
            'names_by_gender' => ['L' => 'Materi Tambahan', 'P' => 'Materi Tambahan'],
            'is_active' => true,
            'is_required' => false,
            'training_type_codes' => [],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $required = TrainingMaterial::query()->where('code', 'MAT-W')->sole();
        $additional = TrainingMaterial::query()->where('code', 'MAT-T')->sole();
        $this->assertTrue($required->is_required);
        $this->assertFalse($additional->is_required);
        $this->assertDatabaseHas('training_type_materials', [
            'training_type_id' => $type->id,
            'training_material_id' => $required->id,
        ]);

        $this->withoutVite()->get(route('kaderisasi.settings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('materials', fn ($rows) => collect($rows)->firstWhere('code', 'MAT-W')['is_required'] === true)
                ->where('materials', fn ($rows) => collect($rows)->firstWhere('code', 'MAT-T')['is_required'] === false));

        $this->post(route('kaderisasi.store'), [
            'type' => 'formal',
            'training_type_code' => 'MAKESTA',
            'start_date' => '2026-12-20',
            'duration_days' => 2,
            'location' => 'Aula',
            'is_external' => true,
            'external_organizer_name' => 'PW IPNU Jawa Timur',
            'organizer_ids' => [],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $event = TrainingEvent::query()->sole();
        $requiredAssignment = TrainingMaterialAssignment::query()
            ->where('training_event_id', $event->id)
            ->where('training_material_id', $required->id)
            ->sole();
        $this->assertTrue($requiredAssignment->is_required);
        $this->assertTrue((bool) $requiredAssignment->material_snapshot['is_required']);
        $this->assertDatabaseMissing('training_material_assignments', [
            'training_event_id' => $event->id,
            'training_material_id' => $additional->id,
        ]);

        $this->put(route('kaderisasi.materi.update', $event), [
            'additional_material_ids' => [$additional->id],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $additionalAssignment = TrainingMaterialAssignment::query()
            ->where('training_event_id', $event->id)
            ->where('training_material_id', $additional->id)
            ->sole();
        $this->assertFalse($additionalAssignment->is_required);
        $this->assertFalse((bool) $additionalAssignment->material_snapshot['is_required']);
        $this->assertDatabaseHas('training_material_assignments', [
            'training_event_id' => $event->id,
            'training_material_id' => $required->id,
            'is_required' => true,
        ]);

        $this->withoutVite()->get(route('kaderisasi.detail', $event))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('assignments', fn ($rows) => collect($rows)->firstWhere('material_id', $required->id)['is_required'] === true)
                ->where('assignments', fn ($rows) => collect($rows)->firstWhere('material_id', $additional->id)['is_required'] === false)
                ->where('requiredMaterialIds', [$required->id])
                ->where('additionalMaterialIds', [$additional->id])
                ->where('additionalMaterialOptions.0.id', $additional->id));

        $this->delete(route('kaderisasi.materi.tambahan.destroy', [$event, $requiredAssignment]))
            ->assertSessionHasErrors('material');
        $this->assertModelExists($requiredAssignment);

        $this->delete(route('kaderisasi.materi.tambahan.destroy', [$event, $additionalAssignment]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertModelMissing($additionalAssignment);

        $this->post(route('kaderisasi.materi.tambahan.store', $event), [
            'training_material_id' => $additional->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('training_material_assignments', [
            'training_event_id' => $event->id,
            'training_material_id' => $additional->id,
            'is_required' => false,
        ]);
    }

    public function test_participant_search_is_ajax_and_excludes_enrolled_members(): void
    {
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        Organization::factory()->create(['code' => 'IPNU', 'name' => 'IPNU']);
        Organization::factory()->create(['code' => 'IPPNU', 'name' => 'IPPNU']);
        $unit = OrganizationalUnit::factory()->create(['organization_code' => 'IPNU']);
        $this->actingAs($admin)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $unit->id,
        ]);

        $event = TrainingEvent::factory()->create();
        $enrolled = Member::factory()->create(['name' => 'Ahmad Terdaftar', 'gender' => 'L']);
        $candidate = Member::factory()->create(['name' => 'Ahmad Calon', 'gender' => 'L']);
        $other = Member::factory()->create(['name' => 'Budi Lain', 'gender' => 'L']);
        $archived = Member::factory()->create(['name' => 'Ahmad Arsip', 'gender' => 'L', 'archived_at' => now()]);
        $withNia = Member::factory()->create(['name' => 'Siti Nia', 'gender' => 'P']);
        MemberNumber::query()->create([
            'member_id' => $withNia->id,
            'organization_code' => 'IPPNU',
            'number' => 'NIA-778899',
            'source' => MemberNumber::SOURCE_MANUAL,
            'issued_at' => now(),
        ]);
        TrainingEnrollment::factory()->create([
            'training_event_id' => $event->id,
            'member_id' => $enrolled->id,
        ]);

        $this->getJson(route('kaderisasi.peserta.search', $event))
            ->assertOk()
            ->assertExactJson(['items' => []]);

        $response = $this->getJson(route('kaderisasi.peserta.search', [$event, 'q' => 'Ahmad']))
            ->assertOk();

        $ids = collect($response->json('items'))->pluck('id');
        $this->assertTrue($ids->contains($candidate->id));
        $this->assertFalse($ids->contains($enrolled->id));
        $this->assertFalse($ids->contains($archived->id));
        $this->assertFalse($ids->contains($other->id));

        $mia = $this->getJson(route('kaderisasi.peserta.search', [$event, 'q' => '778899']))
            ->assertOk();
        $this->assertSame([$withNia->id], collect($mia->json('items'))->pluck('id')->all());
    }

    public function test_first_organizer_auto_pairs_counterpart_with_same_address_and_can_be_edited(): void
    {
        $admin = User::factory()->create();
        config(['access.admin_ulids' => [$admin->ulid]]);
        Organization::factory()->create(['code' => 'IPNU', 'name' => 'IPNU']);
        Organization::factory()->create(['code' => 'IPPNU', 'name' => 'IPPNU']);
        $address = Address::factory()->create(['level' => 'kabupaten', 'name' => 'Kab. Trenggalek']);
        $otherAddress = Address::factory()->create(['level' => 'kabupaten', 'name' => 'Kab. Ponorogo']);
        $ipnu = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPNU',
            'level' => 'pc',
            'address_id' => $address->id,
            'legacy_name' => 'PC IPNU Trenggalek',
        ]);
        $ippnu = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pc',
            'address_id' => $address->id,
            'legacy_name' => 'PC IPPNU Trenggalek',
        ]);
        $oppositeAtOtherAddress = OrganizationalUnit::factory()->create([
            'organization_code' => 'IPPNU',
            'level' => 'pc',
            'address_id' => $otherAddress->id,
            'legacy_name' => 'PC IPPNU Ponorogo',
        ]);
        TrainingType::factory()->create(['code' => 'MAKESTA', 'type' => TrainingType::TYPE_FORMAL]);

        $this->actingAs($admin)->withSession([
            'dashboard_mode' => 'ORGANIZATION',
            'active_organizational_unit_id' => $ipnu->id,
        ]);

        $payload = [
            'type' => 'formal',
            'training_type_code' => 'MAKESTA',
            'start_date' => '2026-12-20',
            'duration_days' => 2,
            'location' => 'Aula',
            'is_external' => false,
            'external_organizer_name' => null,
            'organizer_ids' => [$ipnu->id],
        ];

        $this->post(route('kaderisasi.store'), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $event = TrainingEvent::query()->sole();
        $this->assertDatabaseHas('training_organizers', [
            'training_event_id' => $event->id,
            'organizational_unit_id' => $ipnu->id,
        ]);
        $this->assertDatabaseHas('training_organizers', [
            'training_event_id' => $event->id,
            'organizational_unit_id' => $ippnu->id,
        ]);
        $this->assertDatabaseMissing('training_organizers', [
            'training_event_id' => $event->id,
            'organizational_unit_id' => $oppositeAtOtherAddress->id,
        ]);

        $this->patch(route('kaderisasi.update', $event), [
            ...$payload,
            'organizer_ids' => [$ipnu->id],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('training_organizers', [
            'training_event_id' => $event->id,
            'organizational_unit_id' => $ipnu->id,
        ]);
        $this->assertDatabaseMissing('training_organizers', [
            'training_event_id' => $event->id,
            'organizational_unit_id' => $ippnu->id,
        ]);

        $this->patch(route('kaderisasi.update', $event), [
            ...$payload,
            'organizer_ids' => [$ipnu->id, $ippnu->id],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('training_organizers', [
            'training_event_id' => $event->id,
            'organizational_unit_id' => $ippnu->id,
        ]);

        $externalPayload = [
            ...$payload,
            'is_external' => true,
            'external_organizer_name' => 'PW IPNU Jawa Timur',
            'organizer_ids' => [],
        ];
        $this->post(route('kaderisasi.store'), $externalPayload)->assertSessionHasNoErrors()->assertRedirect();
        $externalEvent = TrainingEvent::query()->whereKeyNot($event->id)->sole();
        $this->assertDatabaseMissing('training_organizers', ['training_event_id' => $externalEvent->id]);

        $this->patch(route('kaderisasi.update', $externalEvent), [
            ...$payload,
            'is_external' => false,
            'external_organizer_name' => null,
            'organizer_ids' => [$ipnu->id],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('training_organizers', [
            'training_event_id' => $externalEvent->id,
            'organizational_unit_id' => $ippnu->id,
        ]);
    }
}
