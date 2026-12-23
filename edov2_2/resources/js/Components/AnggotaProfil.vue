<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import OrgBadge from './OrgBadge.vue';
import StatusBadge from './StatusBadge.vue';
import KtaPreview from './KtaPreview.vue';
import BaseModal from './BaseModal.vue';
import ConfirmModal from './ConfirmModal.vue';
import PendidikanFormFields from './PendidikanFormFields.vue';
import ProfilFormFields from './ProfilFormFields.vue';
import ProfilKontakForm from './ProfilKontakForm.vue';
import ProfilEditorTabs from './ProfilEditorTabs.vue';
import PhotoPickerModal from './PhotoPickerModal.vue';
import KeanggotaanRequestFormFields from './KeanggotaanRequestFormFields.vue';
import KeanggotaanAdminFormFields from './KeanggotaanAdminFormFields.vue';
import TrainingEventPickerModal from './TrainingEventPickerModal.vue';
import { showToast } from '@/composables/useToast';
import { formatDate, initials } from '@/utils/format';
import { GENDER_OPTIONS } from '@/utils/anggota';
import { labelStatusPeserta } from '@/utils/kaderisasi';

const props = defineProps({
    profile: { type: Object, required: true },
    section: { type: String, default: null },
});

const SECTION_TABS = { profil: 'biodata', pendidikan: 'pendidikan', keanggotaan: 'keanggotaan' };
const tab = ref(SECTION_TABS[props.section] ?? props.section ?? 'biodata');
const tabs = [
    { key: 'biodata', label: 'Profil', icon: 'ph-user' },
    { key: 'pendidikan', label: 'Pendidikan', icon: 'ph-student' },
    { key: 'pengkaderan', label: 'Pengkaderan', icon: 'ph-graduation-cap' },
    { key: 'keanggotaan', label: 'Keanggotaan', icon: 'ph-users-three' },
    { key: 'kta', label: 'KTA', icon: 'ph-identification-badge' },
];

const canEdit = computed(() => props.profile.can_manage || props.profile.is_self);
const personal = computed(() => Boolean(props.section) && props.profile.is_self);
const photoOpen = ref(false);

function uploadPhoto(file) {
    router.post('/me/foto', { photo: file }, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            photoOpen.value = false;
            showToast('Foto profil diperbarui.');
        },
        onError: (errors) => showToast(errors.photo ?? 'Foto gagal diunggah.', 'error'),
    });
}
const basePath = computed(() => personal.value ? '/me' : `/sh3d0w/anggota/${props.profile.id}`);
const member = computed(() => ({
    nama: props.profile.name,
    nia: props.profile.nia,
    banom: props.profile.banom,
    domisili: props.profile.address_path ?? props.profile.address,
    kecamatan: null,
}));

const biodata = computed(() => [
    ['Nama lengkap', props.profile.name],
    ['Jenis kelamin', GENDER_OPTIONS.find((option) => option.value === props.profile.gender)?.label ?? '—'],
    ['Tempat lahir', props.profile.birth_place ?? '—'],
    ['Tanggal lahir', props.profile.birth_date ? formatDate(props.profile.birth_date) : '—'],
    ['Tahun masuk', props.profile.joined_year ?? '—'],
    ['Domisili', props.profile.address_path ?? props.profile.address ?? '—'],
    ['RT / RW', [props.profile.neighborhood_unit_code, props.profile.community_unit_code].filter(Boolean).join(' / ') || '—'],
    ['Dusun', props.profile.hamlet ?? '—'],
    ['Pekerjaan', props.profile.occupation ?? '—'],
    ['Hobi', props.profile.hobbies ?? '—'],
    ['Status pernikahan', props.profile.marital_status ?? '—'],
    ['NIK', props.profile.has_national_id ? `••••••••••••${props.profile.national_id_last4 ?? ''}` : '—'],
    ['NIA', props.profile.nia ?? 'Belum ada'],
]);

const profileEditing = ref(false);
const contactOpen = ref(false);
const profileError = ref('');

function openProfile() {
    profileError.value = '';
    profileEditing.value = true;
}

function cancelProfile() {
    profileEditing.value = false;
    profileError.value = '';
}

function saveProfile(payload) {
    router.patch(personal.value ? '/me/profil' : `/sh3d0w/anggota/${props.profile.id}/biodata`, payload, {
        preserveScroll: true,
        onSuccess: () => { profileEditing.value = false; showToast('Biodata disimpan.'); },
        onError: (errors) => { profileError.value = errors.name ?? errors.gender ?? errors.national_id ?? errors.birth_place
            ?? errors.neighborhood_unit_code ?? errors.community_unit_code ?? errors.hamlet ?? errors.occupation ?? errors.hobbies
            ?? 'Biodata gagal disimpan.'; },
    });
}

function openContact() {
    contactOpen.value = true;
}

const educationOpen = ref(false);
const educationEditing = ref(null);
const educationError = ref('');

function openEducation(row = null) {
    educationEditing.value = row;
    educationError.value = '';
    educationOpen.value = true;
}

function saveEducation(payload) {
    const url = educationEditing.value
        ? `${basePath.value}/pendidikan/${educationEditing.value.id}`
        : `${basePath.value}/pendidikan`;
    const options = {
        preserveScroll: true,
        onSuccess: () => { educationOpen.value = false; showToast('Riwayat pendidikan disimpan.'); },
        onError: (errors) => { educationError.value = errors.level ?? errors.institution_name ?? 'Pendidikan gagal disimpan.'; },
    };

    educationEditing.value ? router.patch(url, payload, options) : router.post(url, payload, options);
}

function deleteEducation(row) {
    router.delete(`${basePath.value}/pendidikan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Riwayat pendidikan dihapus.'),
        onError: () => showToast('Pendidikan gagal dihapus.', 'error'),
    });
}

const trainingOpen = ref(false);

function deleteTraining(row) {
    router.delete(`/sh3d0w/anggota/${props.profile.id}/pengkaderan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Riwayat pengkaderan dihapus.'),
        onError: (errors) => showToast(errors.event ?? 'Pengkaderan gagal dihapus.', 'error'),
    });
}

const hasActiveTerms = computed(() => (props.profile.options.terms ?? []).some((term) => term.is_active
    && (!props.profile.banom || term.organization_code === props.profile.banom)));

const membershipOpen = ref(false);
const membershipEditing = ref(null);
const membershipError = ref('');

const requestOpen = ref(false);
const requestEditing = ref(null);
const requestError = ref('');
const requestToDelete = ref(null);

function deleteRequest() {
    const row = requestToDelete.value;
    if (!row) return;
    requestToDelete.value = null;

    router.delete(`/me/keanggotaan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Keanggotaan dihapus.'),
        onError: (errors) => showToast(errors.membership ?? 'Keanggotaan gagal dihapus.', 'error'),
    });
}

function openRequest(row = null) {
    requestEditing.value = row;
    requestError.value = '';
    requestOpen.value = true;
}

function saveRequest(payload) {
    const editing = requestEditing.value;
    const url = editing ? `/me/keanggotaan/${editing.id}` : '/me/keanggotaan';
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            requestOpen.value = false;
            showToast(editing ? 'Keanggotaan diperbarui.' : 'Keanggotaan ditambahkan.');
        },
        onError: (errors) => {
            requestError.value = errors.membership
                ?? errors.leadership_term_id
                ?? errors.position_type_id
                ?? 'Keanggotaan gagal disimpan.';
        },
    };

    editing ? router.patch(url, payload, options) : router.post(url, payload, options);
}

function openMembership(row = null) {
    membershipEditing.value = row;
    membershipError.value = '';
    membershipOpen.value = true;
}

function saveMembership(payload) {
    const url = membershipEditing.value
        ? `/sh3d0w/anggota/${props.profile.id}/keanggotaan/${membershipEditing.value.id}`
        : `/sh3d0w/anggota/${props.profile.id}/keanggotaan`;
    const options = {
        preserveScroll: true,
        onSuccess: () => { membershipOpen.value = false; showToast('Keanggotaan disimpan.'); },
        onError: (errors) => { membershipError.value = errors.leadership_term_id ?? errors.position_type_id ?? 'Keanggotaan gagal disimpan.'; },
    };

    membershipEditing.value ? router.patch(url, payload, options) : router.post(url, payload, options);
}

function deleteMembership(row) {
    router.delete(`/sh3d0w/anggota/${props.profile.id}/keanggotaan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Keanggotaan dihapus.'),
        onError: () => showToast('Keanggotaan gagal dihapus.', 'error'),
    });
}

function issueNia() {
    router.post(`/sh3d0w/anggota/${props.profile.id}/nia`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('NIA diterbitkan.'),
        onError: (errors) => showToast(errors.number ?? 'NIA gagal diterbitkan.', 'error'),
    });
}

function revokeNia() {
    router.delete(`/sh3d0w/anggota/${props.profile.id}/nia`, {
        preserveScroll: true,
        onSuccess: () => showToast('NIA dicabut.'),
        onError: (errors) => showToast(errors.number ?? 'NIA gagal dicabut.', 'error'),
    });
}

function issueCard() {
    router.post(`/sh3d0w/kta/${props.profile.id}/kartu`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Kartu anggota diterbitkan.'),
        onError: (errors) => showToast(errors.card ?? 'Kartu gagal diterbitkan.', 'error'),
    });
}
</script>

<template>
    <div>
        <div v-if="!section" class="flex flex-wrap items-center gap-2">
            <Link href="/sh3d0w/anggota" class="btn-ghost btn-sm min-h-11"><i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i> Kembali</Link>
            <span class="text-xs text-muted">Detail anggota</span>
        </div>

        <section class="card cover-gradient mt-4 overflow-hidden p-6 text-white sm:p-8">
            <div class="flex flex-wrap items-center gap-4">
                <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/10 text-xl font-bold ring-1 ring-white/15" aria-hidden="true">
                    <img v-if="profile.photo_url" :src="profile.photo_url" alt="" class="h-full w-full object-cover" />
                    <template v-else>{{ initials(profile.name) }}</template>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <OrgBadge :org="profile.banom" />
                        <span v-if="profile.nia" class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-semibold">NIA {{ profile.nia }}</span>
                        <span v-else class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-semibold">Belum ada NIA</span>
                    </div>
                    <h1 class="mt-2 break-words text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ profile.name }}</h1>
                    <p class="mt-1 text-xs text-white/75">{{ profile.address_path ?? profile.address ?? 'Domisili belum diisi' }}{{ profile.joined_year ? ` · Bergabung ${profile.joined_year}` : '' }}</p>
                </div>
                <button v-if="section === 'profil'" type="button" class="btn-secondary btn-sm min-h-10" @click="photoOpen = true">
                    <i class="ph-light ph-camera" aria-hidden="true"></i> Ganti Foto
                </button>
            </div>
        </section>

        <div class="mt-4 flex flex-wrap gap-2">
            <template v-if="profile.can_manage">
                <button v-if="!profile.nia" type="button" class="btn-primary min-h-11" @click="issueNia"><i class="ph-light ph-plus" aria-hidden="true"></i> Terbitkan NIA</button>
                <button v-else type="button" class="btn-secondary min-h-11" @click="revokeNia"><i class="ph-light ph-x-circle" aria-hidden="true"></i> Cabut NIA</button>
                <button v-if="profile.nia" type="button" class="btn-secondary min-h-11" @click="issueCard"><i class="ph-light ph-identification-card" aria-hidden="true"></i> Terbitkan Kartu</button>
            </template>
            <Link v-if="!section" :href="`/sh3d0w/kta?anggota=${profile.id}`" class="btn-secondary min-h-11"><i class="ph-light ph-identification-badge" aria-hidden="true"></i> Layanan KTA</Link>
        </div>

        <ProfilEditorTabs v-if="section === 'profil'" :profile="profile" class="mt-4" />

        <div v-else :class="section ? 'mt-4' : 'mt-4 grid gap-4 lg:grid-cols-[14.5rem_minmax(0,1fr)]'">
            <aside v-if="!section" class="card h-fit overflow-hidden p-2">
                <p class="px-3 pb-2 pt-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-muted">Data Anggota</p>
                <nav class="flex gap-1 overflow-x-auto lg:flex-col" aria-label="Bagian data anggota">
                    <button
                        v-for="item in tabs"
                        :key="item.key"
                        type="button"
                        :class="[
                            'flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold transition lg:w-full',
                            tab === item.key ? 'bg-brand-soft text-brand' : 'text-muted hover:bg-elevated hover:text-ink',
                        ]"
                        :aria-current="tab === item.key ? 'page' : undefined"
                        @click="tab = item.key"
                    >
                        <i :class="['ph-light text-base', item.icon]" aria-hidden="true"></i>
                        <span>{{ item.label }}</span>
                    </button>
                </nav>
            </aside>

            <div class="card min-w-0 overflow-hidden">
            <div :class="tab === 'biodata' && profileEditing ? '' : 'p-4 sm:p-6'">
                <div v-if="tab === 'biodata'">
                    <ProfilFormFields
                        v-if="profileEditing"
                        type="biodata"
                        :profile="profile"
                        :error="profileError"
                        @submit="saveProfile"
                        @cancel="cancelProfile"
                    />
                    <template v-else>
                        <div v-if="canEdit" class="mb-4 flex flex-wrap gap-2">
                            <button type="button" class="btn-secondary min-h-10" @click="openProfile">Edit Biodata</button>
                            <button type="button" class="btn-secondary min-h-10" @click="openContact">Edit Kontak</button>
                        </div>
                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div v-for="[label, value] in biodata" :key="label">
                                <dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">{{ label }}</dt>
                                <dd class="mt-1 text-sm font-semibold">{{ value }}</dd>
                            </div>
                        </dl>
                        <dl class="mt-5 grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                            <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Email</dt><dd class="mt-1 text-sm">{{ profile.contacts.email || '—' }}</dd></div>
                            <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">WhatsApp</dt><dd class="mt-1 text-sm">{{ profile.contacts.whatsapp || '—' }}</dd></div>
                        </dl>
                    </template>
                </div>

                <div v-else-if="tab === 'pendidikan'">
                    <div v-if="canEdit" class="mb-3 flex justify-end"><button type="button" class="btn-secondary min-h-10" @click="openEducation()">Tambah Pendidikan</button></div>
                    <div v-if="profile.education.length" class="overflow-x-auto">
                        <table class="tbl min-w-[620px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Jenjang</th><th class="th">Institusi</th><th class="th">Tahun</th><th class="th">Status</th><th v-if="canEdit" class="th text-right">Aksi</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in profile.education" :key="row.id">
                                    <td class="td text-xs font-semibold">{{ row.level }}</td>
                                    <td class="td text-xs">{{ row.institution_name }}<span v-if="row.field_of_study"> · {{ row.field_of_study }}</span></td>
                                    <td class="td text-xs">{{ row.start_year ?? '—' }}–{{ row.end_year ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.status ?? '—' }}</td>
                                    <td v-if="canEdit" class="td">
                                        <div class="flex justify-end gap-1">
                                            <button type="button" class="icon-btn-sm h-10 w-10" aria-label="Ubah pendidikan" @click="openEducation(row)"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></button>
                                            <button type="button" class="icon-btn-sm h-10 w-10 hover:text-danger" aria-label="Hapus pendidikan" @click="deleteEducation(row)"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-muted">Belum ada riwayat pendidikan.</p>
                </div>

                <div v-else-if="tab === 'keanggotaan'">
                    <div v-if="personal" class="mb-3 flex justify-end"><button type="button" class="btn-secondary min-h-10" :disabled="!hasActiveTerms" @click="openRequest()">Tambahkan</button></div>
                    <div v-else-if="profile.can_manage" class="mb-3 flex justify-end"><button type="button" class="btn-secondary min-h-10" @click="openMembership()">Tambah Keanggotaan</button></div>
                    <div v-if="profile.memberships.length" class="overflow-x-auto">
                        <table class="tbl min-w-[620px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Pimpinan</th><th class="th">Jabatan</th><th class="th">Periode</th><th class="th">Status</th><th v-if="personal || profile.can_manage" class="th text-right">Aksi</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in profile.memberships" :key="row.id">
                                    <td class="td text-xs">{{ row.unit ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.position ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.start_date ? `${formatDate(row.start_date)} – ${formatDate(row.end_date)}` : '—' }}</td>
                                    <td class="td"><StatusBadge :status="row.status === 'OK' ? 'Aktif' : (row.status === 'ALUMNI' ? 'Alumni' : 'Menunggu')" /></td>
                                    <td v-if="personal" class="td text-right">
                                        <div v-if="row.status === 'SUBMITTED'" class="flex justify-end gap-1">
                                            <button type="button" class="btn-ghost btn-sm min-h-10 whitespace-nowrap" @click="openRequest(row)">Ubah</button>
                                            <button type="button" class="btn-ghost btn-sm min-h-10 whitespace-nowrap text-danger" @click="requestToDelete = row">Hapus</button>
                                        </div>
                                        <span v-else class="text-xs text-muted">—</span>
                                    </td>
                                    <td v-else-if="profile.can_manage" class="td">
                                        <div class="flex justify-end gap-1">
                                            <button type="button" class="icon-btn-sm h-10 w-10" aria-label="Ubah keanggotaan" @click="openMembership(row)"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></button>
                                            <button type="button" class="icon-btn-sm h-10 w-10 hover:text-danger" aria-label="Hapus keanggotaan" @click="deleteMembership(row)"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-muted">Belum ada rekam keanggotaan.</p>
                </div>

                <div v-else-if="tab === 'pengkaderan'">
                    <div v-if="canEdit" class="mb-3 flex justify-end">
                        <button type="button" class="btn-secondary min-h-10" @click="trainingOpen = true">Tambah Pengkaderan</button>
                    </div>
                    <div v-if="profile.trainings.length" class="overflow-x-auto">
                        <table class="tbl min-w-[620px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Kegiatan</th><th class="th">Tanggal</th><th class="th">Status</th><th class="th">Sertifikat</th><th v-if="canEdit" class="th text-right">Aksi</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in profile.trainings" :key="row.id">
                                    <td class="td text-sm font-semibold">{{ row.event_name ?? row.event }}</td>
                                    <td class="td text-xs">{{ row.start_date ? formatDate(row.start_date) : '—' }}</td>
                                    <td class="td text-xs">{{ labelStatusPeserta(row.status) }}</td>
                                    <td class="td font-mono text-xs">{{ row.certificate_number ?? '—' }}</td>
                                    <td v-if="canEdit" class="td">
                                        <div class="flex justify-end gap-1">
                                            <button v-if="row.can_cancel" type="button" class="icon-btn-sm h-10 w-10 hover:text-danger" aria-label="Hapus pengkaderan" @click="deleteTraining(row)"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                                            <span v-else class="text-xs text-muted">—</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-muted">Belum ada riwayat pengkaderan.</p>
                </div>

                <div v-else-if="tab === 'kta'">
                    <template v-if="profile.nia">
                        <KtaPreview class="max-w-lg" :member="member" :card="profile.card" />
                        <p v-if="profile.card" class="mt-2 text-xs text-muted">Kartu versi {{ profile.card.version }} terbit {{ profile.card.issued_at }} · {{ profile.card.verification_code }}</p>
                    </template>
                    <p v-else class="text-xs text-muted">KTA tersedia setelah NIA diterbitkan.</p>
                </div>
            </div>
            </div>
        </div>

        <BaseModal :open="contactOpen" title="Edit Kontak" subtitle="Simpan tiap kredensial setelah verifikasi." size="xl" @close="contactOpen = false">
            <ProfilKontakForm v-if="contactOpen" :profile="profile" :endpoint="personal ? '/me/kontak' : `/sh3d0w/anggota/${props.profile.id}/kontak`" />
        </BaseModal>

        <TrainingEventPickerModal
            v-if="!section && canEdit"
            :open="trainingOpen"
            :units="profile.options.units ?? []"
            :base-path="`/sh3d0w/anggota/${profile.id}/pengkaderan`"
            @close="trainingOpen = false"
            @added="trainingOpen = false"
        />

        <BaseModal :open="educationOpen" :title="educationEditing ? 'Ubah Pendidikan' : 'Tambah Pendidikan'" @close="educationOpen = false">
            <PendidikanFormFields v-if="educationOpen" :row="educationEditing" :error="educationError" @submit="saveEducation" @cancel="educationOpen = false" />
        </BaseModal>

        <BaseModal :open="requestOpen" :title="requestEditing ? 'Ubah Keanggotaan' : 'Tambahkan Keanggotaan'" subtitle="Data keanggotaan akan disimpan pada profil Anda." @close="requestOpen = false">
            <KeanggotaanRequestFormFields v-if="requestOpen" :row="requestEditing" :terms="profile.options.terms" :positions="profile.options.positions" :banom="profile.banom" :error="requestError" @submit="saveRequest" @cancel="requestOpen = false" />
        </BaseModal>

        <BaseModal :open="membershipOpen" :title="membershipEditing ? 'Ubah Keanggotaan' : 'Tambah Keanggotaan'" @close="membershipOpen = false">
            <KeanggotaanAdminFormFields v-if="membershipOpen" :row="membershipEditing" :terms="profile.options.terms" :positions="profile.options.positions" :banom="profile.banom" :error="membershipError" @submit="saveMembership" @cancel="membershipOpen = false" />
        </BaseModal>

        <ConfirmModal v-if="personal && section === 'keanggotaan'" :open="!!requestToDelete" title="Hapus keanggotaan?"
            subtitle="Data keanggotaan yang masih menunggu akan dihapus."
            :message="`Hapus keanggotaan untuk ${requestToDelete?.unit ?? 'pimpinan ini'}?`"
            confirm-label="Hapus" @close="requestToDelete = null" @confirm="deleteRequest" />

        <PhotoPickerModal v-if="section === 'profil'" v-model:open="photoOpen" :current="profile.photo_url" :aspect-ratio="1" @selected="uploadPhoto" />
    </div>
</template>
