<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\MemberEducationRecord;
use App\Models\User;
use App\Support\TextNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TextNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pascal_and_rt_rw_normalizer(): void
    {
        $this->assertSame('Ahmad Fauzan', TextNormalizer::pascal('  ahmad   fauzan '));
        $this->assertSame('PC IPNU Trenggalek', TextNormalizer::pascal('pc ipnu trenggalek'));
        $this->assertSame('SMKN 1 Trenggalek', TextNormalizer::pascal('smkn 1 trenggalek'));
        $this->assertSame("Ma'ruf", TextNormalizer::pascal("ma'ruf"));
        $this->assertSame('01', TextNormalizer::rtRw('1'));
        $this->assertSame('02', TextNormalizer::rtRw('02'));
        $this->assertNull(TextNormalizer::rtRw(''));
    }

    public function test_biodata_and_education_inputs_are_normalized_before_saved(): void
    {
        $user = User::factory()->create();
        Member::factory()->forUser($user)->create(['gender' => 'L']);
        $this->actingAs($user);

        $this->patch(route('pribadi.profil.update'), [
            'name' => 'ahmad fauzan',
            'gender' => 'L',
            'birth_place' => 'kota trenggalek',
            'neighborhood_unit_code' => '1',
            'community_unit_code' => '2',
            'hamlet' => 'krajan',
            'occupation' => 'wiraswasta',
            'hobbies' => 'membaca buku',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $member = $user->member()->sole();
        $this->assertSame('Ahmad Fauzan', $member->name);
        $this->assertSame('Kota Trenggalek', $member->birth_place);
        $this->assertSame('01', $member->neighborhood_unit_code);
        $this->assertSame('02', $member->community_unit_code);
        $this->assertSame('Krajan', $member->hamlet);
        $this->assertSame('Wiraswasta', $member->occupation);
        $this->assertSame('Membaca Buku', $member->hobbies);

        $this->post(route('pribadi.pendidikan.store'), [
            'level' => 'S1',
            'institution_name' => 'universitas brawijaya',
            'field_of_study' => 'teknik informatika',
            'status' => 'lulus',
            'start_year' => 2017,
            'end_year' => 2021,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $education = MemberEducationRecord::query()->sole();
        $this->assertSame('Universitas Brawijaya', $education->institution_name);
        $this->assertSame('Teknik Informatika', $education->field_of_study);
        $this->assertSame('Lulus', $education->status);
    }

    public function test_rt_rw_rejects_more_than_two_digits(): void
    {
        $user = User::factory()->create();
        Member::factory()->forUser($user)->create(['gender' => 'L']);

        $this->actingAs($user)->patch(route('pribadi.profil.update'), [
            'name' => 'ahmad fauzan',
            'gender' => 'L',
            'neighborhood_unit_code' => '001',
            'community_unit_code' => '02',
        ])->assertSessionHasErrors('neighborhood_unit_code');
    }

    public function test_rt_rw_is_preserved_when_omitted(): void
    {
        $user = User::factory()->create();
        Member::factory()->forUser($user)->create([
            'gender' => 'L',
            'neighborhood_unit_code' => '05',
            'community_unit_code' => '07',
        ]);

        $this->actingAs($user)->patch(route('pribadi.profil.update'), [
            'name' => 'ahmad fauzan',
            'gender' => 'L',
            'hamlet' => 'krajan',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $member = $user->member()->sole();
        $this->assertSame('05', $member->neighborhood_unit_code);
        $this->assertSame('07', $member->community_unit_code);
        $this->assertSame('Krajan', $member->hamlet);
    }
}
