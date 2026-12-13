<?php

namespace Database\Seeders;

use App\Models\CertificateNumberingRule;
use Illuminate\Database\Seeder;

class CertificateNumberingRuleSeeder extends Seeder
{
    /**
     * Aturan nomor sertifikat bawaan untuk kedua banom.
     *
     * Format mengikuti `TEMPLATE_SERTIFIKAT_DEFAULT` di frontend:
     * `{urut}/SERT/{kegiatan}/{banom}/{bulan_romawi}/{tahun}`.
     */
    public function run(): void
    {
        foreach (['IPNU', 'IPPNU'] as $organizationCode) {
            CertificateNumberingRule::query()->updateOrCreate(
                ['organization_code' => $organizationCode, 'version' => 1],
                [
                    'number_format' => '{urut}/SERT/{kegiatan}/{banom}/{bulan_romawi}/{tahun}',
                    'reset_policy' => CertificateNumberingRule::RESET_YEAR,
                    'minimum_digits' => 3,
                ],
            );
        }
    }
}
