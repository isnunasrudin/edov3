<?php

namespace App\Http\Controllers;

use App\Models\AssessmentSchema;
use App\Models\GradeBand;
use App\Models\TrainingChecklistItem;
use App\Models\TrainingMaterial;
use App\Models\TrainingMaterialAssignment;
use App\Models\TrainingType;
use App\Support\Access;
use App\Support\TextNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KaderisasiSettingsController extends Controller
{
    /**
     * Pengaturan global kaderisasi: katalog materi, skema, dan predikat.
     */
    public function index(Request $request): Response
    {
        $types = TrainingType::query()->orderBy('code')->get(['id', 'code', 'name', 'type']);

        $materials = TrainingMaterial::query()
            ->with('trainingTypes:id,code')
            ->withCount([
                'assignments as assignments_count',
            ])
            ->orderBy('code')
            ->get();

        $schemas = AssessmentSchema::query()
            ->whereNull('training_material_id')
            ->get()
            ->keyBy('training_type_id');

        $bands = GradeBand::query()->orderBy('minimum_score')->get()->groupBy('training_type_id');
        $checklists = TrainingChecklistItem::query()->orderBy('sort_order')->get()->groupBy('training_type_id');

        return Inertia::render('Dashboard/KaderisasiPengaturan', [
            'materials' => $materials->map(fn (TrainingMaterial $material): array => [
                'id' => $material->getKey(),
                'code' => $material->code,
                'name' => $material->name,
                'names_by_gender' => $material->names_by_gender ?? [],
                'is_active' => (bool) $material->is_active,
                'is_required' => (bool) $material->is_required,
                'training_type_codes' => $material->trainingTypes->pluck('code')->values()->all(),
                'assignments_count' => (int) $material->assignments_count,
            ])->all(),
            'trainingTypes' => $types->map(fn (TrainingType $type): array => [
                'id' => $type->getKey(),
                'code' => $type->code,
                'name' => $type->name,
                'type' => $type->type,
                'components' => $schemas->get($type->getKey())?->components ?? [],
                'checklist' => ($checklists->get($type->getKey()) ?? collect())->map(fn (TrainingChecklistItem $item): array => [
                    'id' => $item->getKey(),
                    'attachment_type' => $item->attachment_type,
                    'item_name' => $item->item_name,
                    'is_required' => (bool) $item->is_required,
                ])->values()->all(),
                'bands' => ($bands->get($type->getKey()) ?? collect())->map(fn (GradeBand $band): array => [
                    'minimum_score' => (float) $band->minimum_score,
                    'maximum_score' => (float) $band->maximum_score,
                    'name' => $band->name,
                ])->values()->all(),
            ])->all(),
            'canManage' => app(Access::class)->hasAnyCapability($request->user(), 'setting.manage'),
        ]);
    }

    /**
     * Tambah materi katalog.
     */
    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $this->validatedMaterial($request);

        DB::transaction(function () use ($data): void {
            $material = TrainingMaterial::query()->create([
                'code' => $data['code'],
                'name' => $data['name'],
                'names_by_gender' => $data['names_by_gender'],
                'is_active' => $data['is_active'],
                'is_required' => $data['is_required'],
            ]);

            $this->syncMaterialTypes($material, $data['training_type_codes']);
        });

        return back();
    }

    /**
     * Ubah materi katalog dan pemetaan jenisnya.
     */
    public function updateMaterial(Request $request, TrainingMaterial $material): RedirectResponse
    {
        $data = $this->validatedMaterial($request, $material);

        DB::transaction(function () use ($material, $data): void {
            $material->update([
                'code' => $data['code'],
                'name' => $data['name'],
                'names_by_gender' => $data['names_by_gender'],
                'is_active' => $data['is_active'],
                'is_required' => $data['is_required'],
            ]);

            $this->syncMaterialTypes($material, $data['training_type_codes']);
        });

        return back();
    }

    /**
     * Hapus materi katalog bila belum pernah ditugaskan pada event.
     */
    public function destroyMaterial(TrainingMaterial $material): RedirectResponse
    {
        if (TrainingMaterialAssignment::query()->where('training_material_id', $material->getKey())->exists()) {
            throw ValidationException::withMessages([
                'material' => 'Materi sudah ditugaskan pada event dan tidak dapat dihapus.',
            ]);
        }

        DB::transaction(function () use ($material): void {
            AssessmentSchema::query()->where('training_material_id', $material->getKey())->delete();
            $material->trainingTypes()->detach();
            $material->delete();
        });

        return back();
    }

    /**
     * Ganti template checklist administrasi satu jenis pengkaderan.
     */
    public function updateChecklist(Request $request, string $trainingType): RedirectResponse
    {
        $type = $this->typeOrFail($trainingType);
        $data = $request->validate([
            'items' => ['array'],
            'items.*.attachment_type' => ['required', Rule::in(TrainingChecklistItem::TYPES)],
            'items.*.item_name' => ['required', 'string', 'max:150'],
            'items.*.is_required' => ['boolean'],
        ]);

        $names = [];
        $rows = [];

        foreach ((array) ($data['items'] ?? []) as $index => $item) {
            $name = TextNormalizer::pascal((string) $item['item_name']) ?? '';

            if (isset($names[$name])) {
                throw ValidationException::withMessages(['items' => 'Nama item checklist tidak boleh duplikat untuk jenis yang sama.']);
            }

            $names[$name] = true;
            $rows[] = [
                'attachment_type' => $item['attachment_type'],
                'item_name' => $name,
                'is_required' => (bool) ($item['is_required'] ?? true),
                'sort_order' => $index + 1,
            ];
        }

        DB::transaction(function () use ($type, $rows): void {
            TrainingChecklistItem::query()->where('training_type_id', $type->getKey())->delete();

            foreach ($rows as $row) {
                TrainingChecklistItem::query()->create(['training_type_id' => $type->getKey(), ...$row]);
            }
        });

        return back();
    }

    /**
     * Simpan skema penilaian bawaan satu jenis pengkaderan.    /**
     * Simpan skema penilaian bawaan satu jenis pengkaderan.
     */
    public function updateSchema(Request $request, string $trainingType): RedirectResponse
    {
        $type = $this->typeOrFail($trainingType);
        $data = $request->validate([
            'components' => ['required', 'array', 'min:1'],
        ]);

        $components = $this->normalizedComponents((array) $data['components']);

        AssessmentSchema::query()->updateOrCreate(
            ['training_type_id' => $type->getKey(), 'training_material_id' => null],
            ['components' => $components],
        );

        return back();
    }

    /**
     * Ganti rentang predikat satu jenis pengkaderan.
     */
    public function updateBands(Request $request, string $trainingType): RedirectResponse
    {
        $type = $this->typeOrFail($trainingType);
        $data = $request->validate([
            'bands' => ['array'],
        ]);

        $bands = $this->normalizedBands((array) ($data['bands'] ?? []));

        DB::transaction(function () use ($type, $bands): void {
            GradeBand::query()->where('training_type_id', $type->getKey())->delete();

            foreach ($bands as $band) {
                GradeBand::query()->create([
                    'training_type_id' => $type->getKey(),
                    'minimum_score' => $band['minimum_score'],
                    'maximum_score' => $band['maximum_score'],
                    'name' => $band['name'],
                ]);
            }
        });

        return back();
    }

    /**
     * @return array{code: string, name: string, names_by_gender: array<string, string>, is_active: bool, is_required: bool, training_type_codes: list<string>}
     */
    private function validatedMaterial(Request $request, ?TrainingMaterial $material = null): array
    {
        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:64',
                Rule::unique(TrainingMaterial::class, 'code')->ignore($material?->getKey()),
            ],
            'name' => ['required', 'string', 'max:255'],
            'names_by_gender' => ['array'],
            'names_by_gender.L' => ['nullable', 'string', 'max:255'],
            'names_by_gender.P' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'is_required' => ['sometimes', 'boolean'],
            'training_type_codes' => ['array'],
            'training_type_codes.*' => ['string', 'exists:training_types,code'],
        ]);

        $codes = array_values(array_unique(array_map('strval', $data['training_type_codes'] ?? [])));
        $isRequired = array_key_exists('is_required', $data)
            ? (bool) $data['is_required']
            : (bool) ($material?->is_required ?? false);

        if ($isRequired && $codes === []) {
            throw ValidationException::withMessages([
                'training_type_codes' => 'Pilih minimal satu jenis pengkaderan untuk materi wajib.',
            ]);
        }

        $name = TextNormalizer::pascal($data['name']) ?? '';

        return [
            'code' => $data['code'],
            'name' => $name,
            'names_by_gender' => [
                'L' => TextNormalizer::pascal((string) ($data['names_by_gender']['L'] ?? $name)) ?? '',
                'P' => TextNormalizer::pascal((string) ($data['names_by_gender']['P'] ?? $name)) ?? '',
            ],
            'is_active' => (bool) ($data['is_active'] ?? true),
            'is_required' => $isRequired,
            'training_type_codes' => $codes,
        ];
    }

    /**
     * @param  list<string>  $codes
     */
    private function syncMaterialTypes(TrainingMaterial $material, array $codes): void
    {
        $ids = TrainingType::query()->whereIn('code', $codes)->pluck('id')->all();
        $material->trainingTypes()->sync($ids);
    }

    private function typeOrFail(string $code): TrainingType
    {
        $type = TrainingType::query()->where('code', $code)->first();

        abort_if($type === null, 404);

        return $type;
    }

    /**
     * @param  array<int, mixed>  $input
     * @return list<array{key: string, label: string, weight: float, maxScore: float}>
     */
    private function normalizedComponents(array $input): array
    {
        $keys = [];
        $rows = [];

        foreach ($input as $row) {
            $key = trim((string) ($row['key'] ?? ''));
            $label = TextNormalizer::pascal((string) ($row['label'] ?? '')) ?? '';
            $weight = round((float) ($row['weight'] ?? 0), 2);
            $maxScore = round((float) ($row['maxScore'] ?? 0), 2);

            if ($key === '' || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $key) || isset($keys[$key])) {
                throw ValidationException::withMessages(['components' => 'Key komponen harus unik dengan huruf kecil, angka, dan tanda hubung.']);
            }

            if ($label === '' || $weight <= 0 || $maxScore <= 0) {
                throw ValidationException::withMessages(['components' => 'Nama, bobot, dan nilai maksimum komponen wajib valid.']);
            }

            $keys[$key] = true;
            $rows[] = ['key' => $key, 'label' => $label, 'weight' => $weight, 'maxScore' => $maxScore];
        }

        $total = array_sum(array_column($rows, 'weight'));

        if (abs($total - 100) > 0.01) {
            throw ValidationException::withMessages(['components' => 'Total bobot komponen harus 100%.']);
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $input
     * @return list<array{minimum_score: float, maximum_score: float, name: string}>
     */
    private function normalizedBands(array $input): array
    {
        $rows = [];

        foreach ($input as $row) {
            $minimum = round((float) ($row['minimum_score'] ?? -1), 2);
            $maximum = round((float) ($row['maximum_score'] ?? -1), 2);
            $name = TextNormalizer::pascal((string) ($row['name'] ?? '')) ?? '';

            if ($name === '' || $minimum < 0 || $maximum > 100 || $minimum > $maximum) {
                throw ValidationException::withMessages(['bands' => 'Isi nama dan rentang predikat yang valid antara 0 dan 100.']);
            }

            $rows[] = ['minimum_score' => $minimum, 'maximum_score' => $maximum, 'name' => $name];
        }

        usort($rows, fn (array $a, array $b): int => $a['minimum_score'] <=> $b['minimum_score']);

        foreach ($rows as $index => $row) {
            if ($index > 0 && $row['minimum_score'] <= $rows[$index - 1]['maximum_score']) {
                throw ValidationException::withMessages(['bands' => 'Rentang predikat tidak boleh tumpang tindih.']);
            }
        }

        return $rows;
    }
}
