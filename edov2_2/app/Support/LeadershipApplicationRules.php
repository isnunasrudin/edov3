<?php

namespace App\Support;

use App\Models\Address;
use App\Models\LeadershipApplication;
use App\Models\Letter;
use App\Models\OrganizationalUnit;
use Illuminate\Support\Facades\DB;

final class LeadershipApplicationRules
{
    public function authority(OrganizationalUnit $unit, string $kind): ?OrganizationalUnit
    {
        if (! in_array($unit->level, LeadershipApplication::LEVELS[$kind] ?? [], true)) {
            return null;
        }

        $level = $kind === 'RECOMMENDATION' ? 'pac' : 'pc';
        $seen = [];
        for ($address = $unit->address_id; $address !== null && ! isset($seen[$address]); $address = Address::query()->whereKey($address)->value('parent_id')) {
            $seen[$address] = true;
            $matches = OrganizationalUnit::query()->active()->where('level', $level)->where('organization_code', $unit->organization_code)
                ->where('address_id', $address)->limit(2)->get();
            if ($matches->isNotEmpty()) {
                return $matches->count() === 1 ? $matches->first() : null;
            }
        }

        return null;
    }

    public function checklist(string $kind, string $level, string $banom): array
    {
        $saved = DB::table('leadership_application_checklists')->where(compact('kind', 'level', 'banom'))->value('items');
        if ($saved !== null) {
            return json_decode($saved, true, flags: JSON_THROW_ON_ERROR);
        }

        $items = [$this->item('Surat Permohonan'), $this->item('Susunan Pengurus')];
        if ($kind === 'RATIFICATION') {
            $items[] = $this->item(match ($level) {
                'pac' => 'Rekomendasi MWC NU', 'pr' => 'Rekomendasi Ranting NU', default => 'Rekomendasi Lembaga',
            });
            if ($level !== 'pac') {
                $items[] = $this->item('Rekomendasi PAC', 'EITHER');
            }
            $items[] = $this->item($banom === 'IPNU' ? 'Curriculum Vitae' : 'Berita Acara');
        }

        return $items;
    }

    private function item(string $name, string $source = 'UPLOAD'): array
    {
        return ['name' => $name, 'required' => true, 'source' => $source];
    }

    public function recommendation(LeadershipApplication $application): ?LeadershipApplication
    {
        if ($application->kind !== 'RATIFICATION') {
            return null;
        }

        $pac = $this->authority($application->applicant, 'RECOMMENDATION');
        if ($pac === null) {
            return null;
        }

        return LeadershipApplication::query()->whereKeyNot($application->id)
            ->where('kind', 'RECOMMENDATION')->where('status', 'ISSUED')
            ->where('applicant_id', $application->applicant_id)->where('authority_id', $pac->getKey())
            ->where('leadership_term_id', $application->leadership_term_id)
            ->whereDate('term_start', $application->term_start)->whereDate('term_end', $application->term_end)
            ->whereNotNull('result_letter_id')->latest('id')->first();
    }

    public function recommendationLetter(LeadershipApplication $application): ?Letter
    {
        if ($application->recommendation_result_letter_id !== null) {
            return Letter::query()->find($application->recommendation_result_letter_id);
        }

        return $this->recommendation($application)?->resultLetter;
    }
}
