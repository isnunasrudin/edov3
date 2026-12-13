<script setup>
import { computed, reactive, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import OrgBadge from './OrgBadge.vue';
import StatusBadge from './StatusBadge.vue';
import KtaPreview from './KtaPreview.vue';
import BaseModal from './BaseModal.vue';
import { showToast } from '@/composables/useToast';
import { formatDate, initials } from '@/utils/format';
import { labelStatusPeserta } from '@/utils/kaderisasi';

const props = defineProps({ profile: { type: Object, required: true } });

const tab = ref('biodata');
const tabs = [
    { key: 'biodata', label: 'Biodata' },
    { key: 'pendidikan', label: 'Pendidikan' },
    { key: 'keanggotaan', label: 'Keanggotaan' },
    { key: 'pengkaderan', label: 'Pengkaderan' },
    { key: 'kta', label: 'KTA' },
];

const canEdit = computed(() => props.profile.can_manage || props.profile.is_self);
const member = computed(() => ({ nama: props.profile.name, nia: props.profile.nia, banom: props.profile.banom, kecamatan: null }));

const biodata = computed(() => [
    ['Nama lengkap', props.profile.name],
    ['Jenis kelamin', props.profile.gender === 'P' ? 'Perempuan' : 'Laki-laki'],
    ['Tempat lahir', props.profile.birth_place ?? '—'],
    ['Tanggal lahir', props.profile.birth_date ? formatDate(props.profile.birth_date) : '—'],
    ['Tahun masuk', props.profile.joined_year ?? '—'],
    ['Domisili', props.profile.address ?? '—'],
    ['Pekerjaan', props.profile.occupation ?? '—'],
    ['Hobi', props.profile.hobbies ?? '—'],
    ['Status pernikahan', props.profile.marital_status ?? '—'],
    ['NIA', props.profile.nia ?? 'Belum ada'],
]);

const profileOpen = ref(false);
const contactOpen = ref(false);
const profileError = ref('');
const contactError = ref('');
const profileForm = reactive({});
const contactForm = reactive({ email: '', telepon: '', whatsapp: '' });

function openProfile() {
    Object.assign(profileForm, {
        name: props.profile.name,
        gender: props.profile.gender,
        birth_place: props.profile.birth_place ?? '',
        birth_date: props.profile.birth_date ?? '',
        joined_year: props.profile.joined_year ?? '',
        occupation: props.profile.occupation ?? '',
        hobbies: props.profile.hobbies ?? '',
        marital_status: props.profile.marital_status ?? '',
    });
    profileError.value = '';
    profileOpen.value = true;
}

function saveProfile() {
    router.patch(`/dashboard/anggota/${props.profile.id}/biodata`, profileForm, {
        preserveScroll: true,
        onSuccess: () => { profileOpen.value = false; showToast('Biodata disimpan.'); },
        onError: (errors) => { profileError.value = errors.name ?? errors.gender ?? 'Biodata gagal disimpan.'; },
    });
}

function openContact() {
    Object.assign(contactForm, props.profile.contacts ?? { email: '', telepon: '', whatsapp: '' });
    contactError.value = '';
    contactOpen.value = true;
}

function saveContact() {
    router.patch(`/dashboard/anggota/${props.profile.id}/kontak`, contactForm, {
        preserveScroll: true,
        onSuccess: () => { contactOpen.value = false; showToast('Kontak disimpan.'); },
        onError: (errors) => { contactError.value = errors.email ?? errors.telepon ?? errors.whatsapp ?? 'Kontak gagal disimpan.'; },
    });
}

const educationOpen = ref(false);
const educationEditing = ref(null);
const educationError = ref('');
const educationForm = reactive({ level: 'S1', institution_name: '', field_of_study: '', start_year: '', end_year: '', status: 'Lulus' });
const LEVELS = ['SD', 'SLTP', 'SLTA', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3', 'Pesantren'];

function openEducation(row = null) {
    educationEditing.value = row;
    Object.assign(educationForm, {
        level: row?.level ?? 'S1',
        institution_name: row?.institution_name ?? '',
        field_of_study: row?.field_of_study ?? '',
        start_year: row?.start_year ?? '',
        end_year: row?.end_year ?? '',
        status: row?.status ?? 'Lulus',
    });
    educationError.value = '';
    educationOpen.value = true;
}

function saveEducation() {
    const url = educationEditing.value
        ? `/dashboard/anggota/${props.profile.id}/pendidikan/${educationEditing.value.id}`
        : `/dashboard/anggota/${props.profile.id}/pendidikan`;
    const options = {
        preserveScroll: true,
        onSuccess: () => { educationOpen.value = false; showToast('Riwayat pendidikan disimpan.'); },
        onError: (errors) => { educationError.value = errors.level ?? errors.institution_name ?? 'Pendidikan gagal disimpan.'; },
    };

    educationEditing.value ? router.patch(url, educationForm, options) : router.post(url, educationForm, options);
}

function deleteEducation(row) {
    router.delete(`/dashboard/anggota/${props.profile.id}/pendidikan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Riwayat pendidikan dihapus.'),
        onError: () => showToast('Pendidikan gagal dihapus.', 'error'),
    });
}

const membershipOpen = ref(false);
const membershipEditing = ref(null);
const membershipError = ref('');
const membershipForm = reactive({ leadership_term_id: '', position_type_id: '', status: 'OK' });

function openMembership(row = null) {
    membershipEditing.value = row;
    Object.assign(membershipForm, {
        leadership_term_id: row?.leadership_term_id ?? (props.profile.options.terms[0]?.id ?? ''),
        position_type_id: row?.position_type_id ?? (props.profile.options.positions[0]?.id ?? ''),
        status: row?.status ?? 'OK',
    });
    membershipError.value = '';
    membershipOpen.value = true;
}

function saveMembership() {
    const url = membershipEditing.value
        ? `/dashboard/anggota/${props.profile.id}/keanggotaan/${membershipEditing.value.id}`
        : `/dashboard/anggota/${props.profile.id}/keanggotaan`;
    const options = {
        preserveScroll: true,
        onSuccess: () => { membershipOpen.value = false; showToast('Keanggotaan disimpan.'); },
        onError: (errors) => { membershipError.value = errors.leadership_term_id ?? errors.position_type_id ?? 'Keanggotaan gagal disimpan.'; },
    };

    membershipEditing.value ? router.patch(url, membershipForm, options) : router.post(url, membershipForm, options);
}

function deleteMembership(row) {
    router.delete(`/dashboard/anggota/${props.profile.id}/keanggotaan/${row.id}`, {
        preserveScroll: true,
        onSuccess: () => showToast('Keanggotaan dihapus.'),
        onError: () => showToast('Keanggotaan gagal dihapus.', 'error'),
    });
}

function issueNia() {
    router.post(`/dashboard/anggota/${props.profile.id}/nia`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('NIA diterbitkan.'),
        onError: (errors) => showToast(errors.number ?? 'NIA gagal diterbitkan.', 'error'),
    });
}

function revokeNia() {
    router.delete(`/dashboard/anggota/${props.profile.id}/nia`, {
        preserveScroll: true,
        onSuccess: () => showToast('NIA dicabut.'),
        onError: (errors) => showToast(errors.number ?? 'NIA gagal dicabut.', 'error'),
    });
}

function issueCard() {
    router.post(`/dashboard/kta/${props.profile.id}/kartu`, {}, {
        preserveScroll: true,
        onSuccess: () => showToast('Kartu anggota diterbitkan.'),
        onError: (errors) => showToast(errors.card ?? 'Kartu gagal diterbitkan.', 'error'),
    });
}
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center gap-2">
            <Link href="/dashboard/anggota" class="btn-ghost btn-sm min-h-11"><i class="ph-light ph-arrow-left text-base" aria-hidden="true"></i> Kembali</Link>
            <span class="text-xs text-muted">Detail anggota</span>
        </div>

        <section class="card cover-gradient mt-4 overflow-hidden p-6 text-white sm:p-8">
            <div class="flex flex-wrap items-center gap-4">
                <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-white/10 text-xl font-bold ring-1 ring-white/15" aria-hidden="true">{{ initials(profile.name) }}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <OrgBadge :org="profile.banom" />
                        <span v-if="profile.nia" class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-semibold">NIA {{ profile.nia }}</span>
                        <span v-else class="rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-semibold">Belum ada NIA</span>
                    </div>
                    <h1 class="mt-2 break-words text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ profile.name }}</h1>
                    <p class="mt-1 text-xs text-white/75">{{ profile.address ?? 'Domisili belum diisi' }}{{ profile.joined_year ? ` · Bergabung ${profile.joined_year}` : '' }}</p>
                </div>
            </div>
        </section>

        <div class="mt-4 flex flex-wrap gap-2">
            <template v-if="profile.can_manage">
                <button v-if="!profile.nia" type="button" class="btn-primary min-h-11" @click="issueNia"><i class="ph-light ph-plus" aria-hidden="true"></i> Terbitkan NIA</button>
                <button v-else type="button" class="btn-secondary min-h-11" @click="revokeNia"><i class="ph-light ph-x-circle" aria-hidden="true"></i> Cabut NIA</button>
                <button v-if="profile.nia" type="button" class="btn-secondary min-h-11" @click="issueCard"><i class="ph-light ph-identification-card" aria-hidden="true"></i> Terbitkan Kartu</button>
            </template>
            <Link :href="`/dashboard/kta?anggota=${profile.id}`" class="btn-secondary min-h-11"><i class="ph-light ph-identification-badge" aria-hidden="true"></i> Layanan KTA</Link>
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="flex flex-wrap gap-1 border-b border-line px-3 py-2">
                <button v-for="item in tabs" :key="item.key" :class="['rounded-lg px-3 py-2 text-xs font-semibold transition', tab === item.key ? 'bg-brand-soft text-brand' : 'text-muted hover:bg-elevated']" :aria-pressed="tab === item.key" @click="tab = item.key">{{ item.label }}</button>
            </div>
            <div class="p-4 sm:p-6">
                <div v-if="tab === 'biodata'">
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
                    <dl class="mt-5 grid gap-4 border-t border-line pt-4 sm:grid-cols-3">
                        <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Email</dt><dd class="mt-1 text-sm">{{ profile.contacts.email || '—' }}</dd></div>
                        <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">Telepon</dt><dd class="mt-1 text-sm">{{ profile.contacts.telepon || '—' }}</dd></div>
                        <div><dt class="text-[10px] font-semibold uppercase tracking-wider text-muted">WhatsApp</dt><dd class="mt-1 text-sm">{{ profile.contacts.whatsapp || '—' }}</dd></div>
                    </dl>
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
                    <div v-if="profile.can_manage" class="mb-3 flex justify-end"><button type="button" class="btn-secondary min-h-10" @click="openMembership()">Tambah Keanggotaan</button></div>
                    <div v-if="profile.memberships.length" class="overflow-x-auto">
                        <table class="tbl min-w-[620px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Pimpinan</th><th class="th">Jabatan</th><th class="th">Periode</th><th class="th">Status</th><th v-if="profile.can_manage" class="th text-right">Aksi</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in profile.memberships" :key="row.id">
                                    <td class="td text-xs">{{ row.unit ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.position ?? '—' }}</td>
                                    <td class="td text-xs">{{ row.start_date ? `${formatDate(row.start_date)} – ${formatDate(row.end_date)}` : '—' }}</td>
                                    <td class="td"><StatusBadge :status="row.status === 'OK' ? 'Aktif' : (row.status === 'ALUMNI' ? 'Alumni' : 'Menunggu')" /></td>
                                    <td v-if="profile.can_manage" class="td">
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
                    <div v-if="profile.trainings.length" class="overflow-x-auto">
                        <table class="tbl min-w-[520px]">
                            <thead class="bg-elevated/70"><tr><th class="th">Kegiatan</th><th class="th">Tanggal</th><th class="th">Status</th><th class="th">Sertifikat</th></tr></thead>
                            <tbody class="divide-y divide-line">
                                <tr v-for="row in profile.trainings" :key="row.id">
                                    <td class="td text-sm font-semibold">{{ row.event_name ?? row.event }}</td>
                                    <td class="td text-xs">{{ row.start_date ? formatDate(row.start_date) : '—' }}</td>
                                    <td class="td text-xs">{{ labelStatusPeserta(row.status) }}</td>
                                    <td class="td font-mono text-xs">{{ row.certificate_number ?? '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-muted">Belum ada riwayat pengkaderan.</p>
                </div>

                <div v-else-if="tab === 'kta'">
                    <template v-if="profile.nia">
                        <KtaPreview class="max-w-lg" :member="member" />
                        <p v-if="profile.card" class="mt-2 text-xs text-muted">Kartu versi {{ profile.card.version }} terbit {{ profile.card.issued_at }} · {{ profile.card.verification_code }}</p>
                    </template>
                    <p v-else class="text-xs text-muted">KTA tersedia setelah NIA diterbitkan.</p>
                </div>
            </div>
        </div>

        <BaseModal :open="profileOpen" title="Edit Biodata" subtitle="Perubahan disimpan ke profil anggota." size="lg" @close="profileOpen = false">
            <form class="space-y-4 p-5" @submit.prevent="saveProfile">
                <p v-if="profileError" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ profileError }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label for="biodata-nama" class="label">Nama <span class="text-danger">*</span></label><input id="biodata-nama" v-model="profileForm.name" class="input min-h-11" maxlength="100" required /></div>
                    <div><label for="biodata-gender" class="label">Jenis kelamin <span class="text-danger">*</span></label><select id="biodata-gender" v-model="profileForm.gender" class="select min-h-11"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
                    <div><label for="biodata-lahir" class="label">Tempat lahir</label><input id="biodata-lahir" v-model="profileForm.birth_place" class="input min-h-11" /></div>
                    <div><label for="biodata-tanggal" class="label">Tanggal lahir</label><input id="biodata-tanggal" v-model="profileForm.birth_date" type="date" class="input min-h-11" /></div>
                    <div><label for="biodata-tahun" class="label">Tahun masuk</label><input id="biodata-tahun" v-model="profileForm.joined_year" type="number" min="1954" class="input min-h-11" /></div>
                    <div><label for="biodata-pekerjaan" class="label">Pekerjaan</label><input id="biodata-pekerjaan" v-model="profileForm.occupation" class="input min-h-11" /></div>
                    <div><label for="biodata-hobi" class="label">Hobi</label><input id="biodata-hobi" v-model="profileForm.hobbies" class="input min-h-11" /></div>
                    <div><label for="biodata-nikah" class="label">Status pernikahan</label><select id="biodata-nikah" v-model="profileForm.marital_status" class="select min-h-11"><option value="">—</option><option value="belum_menikah">Belum menikah</option><option value="menikah">Menikah</option></select></div>
                </div>
                <div class="flex justify-end gap-2 border-t border-line pt-4"><button type="button" class="btn-secondary min-h-11" @click="profileOpen = false">Batal</button><button type="submit" class="btn-primary min-h-11">Simpan Biodata</button></div>
            </form>
        </BaseModal>

        <BaseModal :open="contactOpen" title="Edit Kontak" @close="contactOpen = false">
            <form class="space-y-4 p-5" @submit.prevent="saveContact">
                <p v-if="contactError" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ contactError }}</p>
                <div><label for="kontak-email" class="label">Email</label><input id="kontak-email" v-model="contactForm.email" type="email" class="input min-h-11" /></div>
                <div><label for="kontak-telepon" class="label">Telepon</label><input id="kontak-telepon" v-model="contactForm.telepon" class="input min-h-11" /></div>
                <div><label for="kontak-wa" class="label">WhatsApp</label><input id="kontak-wa" v-model="contactForm.whatsapp" class="input min-h-11" /></div>
                <div class="flex justify-end gap-2 border-t border-line pt-4"><button type="button" class="btn-secondary min-h-11" @click="contactOpen = false">Batal</button><button type="submit" class="btn-primary min-h-11">Simpan Kontak</button></div>
            </form>
        </BaseModal>

        <BaseModal :open="educationOpen" :title="educationEditing ? 'Ubah Pendidikan' : 'Tambah Pendidikan'" @close="educationOpen = false">
            <form class="space-y-4 p-5" @submit.prevent="saveEducation">
                <p v-if="educationError" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ educationError }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label for="edu-level" class="label">Jenjang</label><select id="edu-level" v-model="educationForm.level" class="select min-h-11"><option v-for="level in LEVELS" :key="level" :value="level">{{ level }}</option></select></div>
                    <div><label for="edu-nama" class="label">Institusi <span class="text-danger">*</span></label><input id="edu-nama" v-model="educationForm.institution_name" class="input min-h-11" maxlength="150" required /></div>
                    <div><label for="edu-jurusan" class="label">Jurusan</label><input id="edu-jurusan" v-model="educationForm.field_of_study" class="input min-h-11" /></div>
                    <div><label for="edu-status" class="label">Status</label><input id="edu-status" v-model="educationForm.status" class="input min-h-11" /></div>
                    <div><label for="edu-mulai" class="label">Tahun mulai</label><input id="edu-mulai" v-model="educationForm.start_year" type="number" class="input min-h-11" /></div>
                    <div><label for="edu-selesai" class="label">Tahun selesai</label><input id="edu-selesai" v-model="educationForm.end_year" type="number" class="input min-h-11" /></div>
                </div>
                <div class="flex justify-end gap-2 border-t border-line pt-4"><button type="button" class="btn-secondary min-h-11" @click="educationOpen = false">Batal</button><button type="submit" class="btn-primary min-h-11">Simpan</button></div>
            </form>
        </BaseModal>

        <BaseModal :open="membershipOpen" :title="membershipEditing ? 'Ubah Keanggotaan' : 'Tambah Keanggotaan'" @close="membershipOpen = false">
            <form class="space-y-4 p-5" @submit.prevent="saveMembership">
                <p v-if="membershipError" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ membershipError }}</p>
                <div><label for="anggota-periode" class="label">Periode</label><select id="anggota-periode" v-model="membershipForm.leadership_term_id" class="select min-h-11"><option v-for="row in profile.options.terms" :key="row.id" :value="row.id">{{ row.label }}</option></select></div>
                <div><label for="anggota-jabatan" class="label">Jabatan</label><select id="anggota-jabatan" v-model="membershipForm.position_type_id" class="select min-h-11"><option v-for="row in profile.options.positions" :key="row.id" :value="row.id">{{ row.name }} · {{ row.organization_code }}</option></select></div>
                <div><label for="anggota-status" class="label">Status</label><select id="anggota-status" v-model="membershipForm.status" class="select min-h-11"><option value="OK">Aktif</option><option value="SUBMITTED">Menunggu</option><option value="ALUMNI">Alumni</option></select></div>
                <div class="flex justify-end gap-2 border-t border-line pt-4"><button type="button" class="btn-secondary min-h-11" @click="membershipOpen = false">Batal</button><button type="submit" class="btn-primary min-h-11">Simpan</button></div>
            </form>
        </BaseModal>
    </div>
</template>
