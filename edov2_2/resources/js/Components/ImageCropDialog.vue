<script setup>
import { computed, onBeforeUnmount, ref, shallowRef, useId } from 'vue';
import { showToast } from '@/composables/useToast';
import { asImageDataUrl, centeredCrop, imageMime, moveCrop, renderCropFile, resizeCrop, resizeLimits, rotateCrop } from '@/utils/imageCrop';

const props = defineProps({
    title: { type: String, default: 'Atur Gambar' },
    aspectRatio: { type: Number, default: null },
    maxInputMb: { type: Number, default: 10 },
    maxOutputMb: { type: Number, default: 2 },
    maxDimension: { type: Number, default: 1024 },
    dataUrl: { type: Boolean, default: false },
    outputMime: { type: String, default: '' },
    allowOriginal: { type: Boolean, default: false },
});
const prefix = useId();
const dialog = ref(null);
const scene = ref(null);
const source = ref('');
const image = shallowRef(null);
const crop = shallowRef(null);
const angle = ref(0);
const ratio = ref(null);
const error = ref('');
const saving = ref(false);
const canUseOriginal = ref(false);
const controlsOpen = ref(false);
const dragging = ref(false);
let session = null;
let drag = null;
let dragFrame = 0;
let pendingCrop = null;

const corners = [
    { key: 'nw', className: 'left-0 top-0 items-start justify-start cursor-nwse-resize' },
    { key: 'ne', className: 'right-0 top-0 items-start justify-end cursor-nesw-resize' },
    { key: 'sw', className: 'bottom-0 left-0 items-end justify-start cursor-nesw-resize' },
    { key: 'se', className: 'bottom-0 right-0 items-end justify-end cursor-nwse-resize' },
];
const bounds = computed(() => {
    const { naturalWidth = 1, naturalHeight = 1 } = image.value ?? {};
    return angle.value % 180 === 0 ? { width: naturalWidth, height: naturalHeight } : { width: naturalHeight, height: naturalWidth };
});
const percent = (value, total) => `${100 * value / total}%`;
const sceneStyle = computed(() => {
    const { width, height } = bounds.value;
    const aspect = width / height;
    return { width: `min(100%, ${42 * aspect}dvh, ${360 * aspect}px)`, aspectRatio: `${width} / ${height}` };
});
const imageStyle = computed(() => ({
    width: percent(image.value?.naturalWidth ?? 1, bounds.value.width),
    height: percent(image.value?.naturalHeight ?? 1, bounds.value.height),
    transform: `translate(-50%, -50%) rotate(${angle.value}deg)`,
}));
const selectionStyle = computed(() => crop.value && ({
    left: percent(crop.value.x, bounds.value.width), top: percent(crop.value.y, bounds.value.height),
    width: percent(crop.value.width, bounds.value.width), height: percent(crop.value.height, bounds.value.height),
}));
const dimStyles = computed(() => {
    if (!crop.value) return null;

    const left = percent(crop.value.x, bounds.value.width);
    const right = percent(bounds.value.width - crop.value.x - crop.value.width, bounds.value.width);
    const top = percent(crop.value.y, bounds.value.height);
    const bottom = percent(bounds.value.height - crop.value.y - crop.value.height, bounds.value.height);

    return {
        top: { left: '0%', right: '0%', top: '0%', height: top },
        bottom: { left: '0%', right: '0%', top: percent(crop.value.y + crop.value.height, bounds.value.height), bottom: '0%' },
        left: { left: '0%', top, width: left, height: percent(crop.value.height, bounds.value.height) },
        right: { left: percent(crop.value.x + crop.value.width, bounds.value.width), right: '0%', top, height: percent(crop.value.height, bounds.value.height) },
    };
});
const controls = computed(() => {
    const rect = crop.value;
    if (!rect) return [];
    const { minWidth, maxWidth, minHeight, maxHeight } = resizeLimits(rect, bounds.value, 'se', ratio.value);
    return [
        { key: 'width', label: ratio.value ? 'Ukuran potongan' : 'Lebar potongan', min: minWidth, max: maxWidth },
        ...(!ratio.value ? [{ key: 'height', label: 'Tinggi potongan', min: minHeight, max: maxHeight }] : []),
        { key: 'x', label: 'Posisi horizontal', min: 0, max: Math.max(0, bounds.value.width - rect.width) },
        { key: 'y', label: 'Posisi vertikal', min: 0, max: Math.max(0, bounds.value.height - rect.height) },
    ];
});

function flushDrag() {
    cancelAnimationFrame(dragFrame);
    dragFrame = 0;

    if (pendingCrop !== null) {
        crop.value = pendingCrop;
        pendingCrop = null;
    }
}

function finish(result = null) {
    if (!session) return;
    flushDrag();
    dragging.value = false;
    const task = session;
    session = null;
    drag = null;
    dialog.value?.close();
    if (task.objectUrl) URL.revokeObjectURL(task.objectUrl);
    source.value = '';
    image.value = crop.value = null;
    saving.value = canUseOriginal.value = false;
    task.resolve(result);
}

function fullCrop() {
    crop.value = centeredCrop({ x: 0, y: 0, ...bounds.value }, ratio.value);
}

function edit(input) {
    const mime = imageMime(input);
    const file = typeof input === 'string' ? null : input;
    if (!mime || (file && (!file.size || file.size > props.maxInputMb * 1024 ** 2))) {
        showToast(`Pilih gambar JPG, PNG, atau WebP berukuran maksimal ${props.maxInputMb} MB.`, 'error');
        return Promise.resolve(null);
    }
    if (!dialog.value?.showModal) {
        showToast('Editor gambar tidak tersedia di browser ini.', 'error');
        return Promise.resolve(null);
    }

    finish();
    return new Promise((resolve) => {
        const task = { resolve, mime, file, objectUrl: '' };
        session = task;
        angle.value = 0;
        ratio.value = props.aspectRatio;
        error.value = '';
        try {
            if (file) task.objectUrl = URL.createObjectURL(file);
            source.value = task.objectUrl || input;
            dialog.value.showModal();
            const decoded = new Image();
            decoded.onload = () => {
                if (session !== task) return;
                canUseOriginal.value = props.allowOriginal && !!file && file.size <= props.maxOutputMb * 1024 ** 2;
                if (!decoded.naturalWidth || !decoded.naturalHeight || decoded.naturalWidth * decoded.naturalHeight > 48_000_000) {
                    error.value = 'Resolusi gambar terlalu besar untuk editor. Pilih gambar yang lebih kecil.';
                    return;
                }
                image.value = decoded;
                fullCrop();
            };
            decoded.onerror = () => { if (session === task) error.value = 'Gambar tidak bisa dibuka. Pilih berkas lain.'; };
            decoded.src = source.value;
        } catch {
            showToast('Editor gambar tidak dapat dibuka.', 'error');
            finish();
        }
    });
}

defineExpose({ edit });
onBeforeUnmount(() => finish());

function turn(direction) {
    if (!crop.value || saving.value) return;
    flushDrag();
    drag = null;
    const rotated = rotateCrop(crop.value, bounds.value, direction);
    angle.value = (angle.value + direction * 90 + 360) % 360;
    crop.value = moveCrop(centeredCrop(rotated, ratio.value), bounds.value, 0, 0);
    error.value = '';
}

function reset() {
    flushDrag();
    drag = null;
    angle.value = 0;
    ratio.value = props.aspectRatio;
    fullCrop();
    error.value = '';
}

function startDrag(event, mode) {
    if (!crop.value || saving.value || !event.isPrimary || event.button !== 0 || !scene.value) return;
    const frame = scene.value.getBoundingClientRect();
    if (!frame.width || !frame.height) return;
    event.preventDefault();
    scene.value.focus({ preventScroll: true });
    scene.value.setPointerCapture(event.pointerId);
    dragging.value = true;
    drag = { mode, id: event.pointerId, x: event.clientX, y: event.clientY, rect: crop.value, scaleX: bounds.value.width / frame.width, scaleY: bounds.value.height / frame.height };
}

function pointerMove(event) {
    if (!drag || drag.id !== event.pointerId || saving.value) return;
    const dx = (event.clientX - drag.x) * drag.scaleX;
    const dy = (event.clientY - drag.y) * drag.scaleY;
    pendingCrop = drag.mode === 'move' ? moveCrop(drag.rect, bounds.value, dx, dy) : resizeCrop(drag.rect, bounds.value, drag.mode, dx, dy, ratio.value);

    if (!dragFrame) {
        dragFrame = requestAnimationFrame(() => {
            dragFrame = 0;

            if (pendingCrop !== null) {
                crop.value = pendingCrop;
                pendingCrop = null;
            }
        });
    }
}

function stopDrag(event) {
    if (drag?.id !== event.pointerId) return;

    flushDrag();
    drag = null;
    dragging.value = false;
}

function nudge(dx, dy, resize) {
    if (!crop.value || saving.value) return;
    const step = Math.max(1, Math.min(bounds.value.width, bounds.value.height) / 100);
    crop.value = resize ? resizeCrop(crop.value, bounds.value, 'se', dx * step, dy * step, ratio.value)
        : moveCrop(crop.value, bounds.value, dx * step, dy * step);
}

function adjust(key, value) {
    if (!crop.value || !Number.isFinite(value)) return;
    const rect = crop.value;
    if (key === 'width' || key === 'height') {
        crop.value = resizeCrop(rect, bounds.value, 'se', key === 'width' ? value - rect.width : 0, key === 'height' ? value - rect.height : 0, ratio.value);
    } else {
        crop.value = moveCrop(rect, bounds.value, key === 'x' ? value - rect.x : 0, key === 'y' ? value - rect.y : 0);
    }
}

function useOriginal() {
    if (canUseOriginal.value && session?.file) finish(session.file);
}

async function apply() {
    const task = session;
    if (!task || !image.value || !crop.value || saving.value) return;
    saving.value = true;
    error.value = '';
    try {
        const file = await renderCropFile({
            image: image.value, bounds: bounds.value, rect: crop.value, angle: angle.value,
            mime: props.outputMime || task.mime, name: task.file?.name, maxSize: props.maxDimension, maxBytes: props.maxOutputMb * 1024 ** 2,
        });
        if (session !== task) return;
        const result = props.dataUrl ? await asImageDataUrl(file) : file;
        if (session === task) finish(result);
    } catch {
        if (session === task) {
            error.value = 'Gambar gagal disiapkan. Coba potongan yang lebih kecil atau pilih gambar lain.';
            saving.value = false;
        }
    }
}
</script>

<template>
    <Teleport to="body">
        <dialog ref="dialog" :aria-labelledby="`${prefix}-title`" class="image-crop-dialog card fixed inset-0 m-auto overscroll-contain overflow-y-auto p-0 text-ink" :class="{ 'is-dragging': dragging }" @cancel.prevent="finish()">
            <header class="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-line bg-surface px-4 py-3 sm:px-5">
                <div>
                    <h2 :id="`${prefix}-title`" class="text-base font-bold">{{ title }}</h2>
                    <p class="mt-1 text-xs text-muted">Potong dan putar gambar sebelum dipakai.<template v-if="allowOriginal"> Pilih Gunakan Asli jika tidak perlu diubah.</template></p>
                </div>
                <button type="button" class="icon-btn-sm h-11 w-11 shrink-0" aria-label="Tutup editor gambar" autofocus @click="finish()"><i class="ph-light ph-x text-lg" aria-hidden="true"></i></button>
            </header>

            <div class="space-y-3 p-4 sm:p-5">
                <p v-if="error" role="alert" class="rounded-xl bg-danger-soft p-3 text-xs text-danger">{{ error }}</p>
                <p v-if="!crop && !error" role="status" class="rounded-xl bg-elevated p-6 text-center text-sm text-muted">Memuat gambar…</p>
                <template v-if="crop">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="btn-secondary btn-sm min-h-11" :disabled="saving" @click="turn(-1)"><i class="ph-light ph-arrow-counter-clockwise" aria-hidden="true"></i> Putar kiri 90°</button>
                        <button type="button" class="btn-secondary btn-sm min-h-11" :disabled="saving" @click="turn(1)"><i class="ph-light ph-arrow-clockwise" aria-hidden="true"></i> Putar kanan 90°</button>
                        <button type="button" class="btn-ghost btn-sm min-h-11" :disabled="saving" @click="reset">Reset</button>
                        <label v-if="!aspectRatio" class="flex min-h-11 items-center gap-2 text-xs font-semibold sm:ml-auto">
                            Rasio
                            <select v-model="ratio" class="select h-11 w-28" :disabled="saving" @change="fullCrop">
                                <option :value="null">Bebas</option>
                                <option :value="1">1:1</option>
                                <option :value="4 / 3">4:3</option>
                                <option :value="3 / 4">3:4</option>
                                <option :value="16 / 9">16:9</option>
                            </select>
                        </label>
                        <span v-else class="badge border border-line bg-elevated text-muted sm:ml-auto">{{ aspectRatio === 1 ? 'Rasio 1:1' : 'Rasio tetap' }}</span>
                    </div>

                    <div class="grid place-items-center rounded-xl border border-line bg-elevated p-2 sm:p-3">
                        <div
                            ref="scene"
                            role="group"
                            aria-label="Area potong gambar"
                            :aria-describedby="`${prefix}-hint`"
                            tabindex="0"
                            class="crop-scene relative overflow-hidden bg-surface select-none"
                            :style="sceneStyle"
                            @pointermove="pointerMove"
                            @pointerup="stopDrag"
                            @pointercancel="stopDrag"
                            @lostpointercapture="stopDrag"
                            @keydown.left.prevent="nudge(-1, 0, $event.shiftKey)"
                            @keydown.right.prevent="nudge(1, 0, $event.shiftKey)"
                            @keydown.up.prevent="nudge(0, -1, $event.shiftKey)"
                            @keydown.down.prevent="nudge(0, 1, $event.shiftKey)"
                        >
                            <img :src="source" :style="imageStyle" class="pointer-events-none absolute left-1/2 top-1/2 max-w-none" alt="" draggable="false" />
                            <template v-if="dimStyles">
                                <span class="pointer-events-none absolute bg-slate-950/60" :style="dimStyles.top" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute bg-slate-950/60" :style="dimStyles.bottom" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute bg-slate-950/60" :style="dimStyles.left" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute bg-slate-950/60" :style="dimStyles.right" aria-hidden="true"></span>
                            </template>
                            <div class="crop-selection absolute cursor-move border border-white ring-1 ring-black/40" :style="selectionStyle" aria-hidden="true" @pointerdown="startDrag($event, 'move')">
                                <span class="pointer-events-none absolute inset-y-0 left-1/3 right-1/3 border-x border-white/45"></span>
                                <span class="pointer-events-none absolute inset-x-0 top-1/3 bottom-1/3 border-y border-white/45"></span>
                                <span v-for="corner in corners" :key="corner.key" :class="['absolute flex h-8 w-8', corner.className]" @pointerdown.stop="startDrag($event, corner.key)">
                                    <span class="h-2.5 w-2.5 rounded-sm bg-white ring-1 ring-black/40"></span>
                                </span>
                            </div>
                        </div>
                    </div>
                    <p :id="`${prefix}-hint`" class="text-[11px] text-muted">Geser kotak untuk memindahkan, atau tarik sudut untuk mengubah ukuran. Dengan papan ketik, gunakan tombol panah; tahan Shift untuk mengubah ukuran.</p>
                    <details class="rounded-xl border border-line px-3 py-2" @toggle="controlsOpen = $event.target.open">
                        <summary class="cursor-pointer py-2 text-xs font-semibold">Atur posisi dan ukuran</summary>
                        <div v-if="controlsOpen" class="grid gap-2 pb-2 sm:grid-cols-2">
                            <label v-for="control in controls" :key="control.key" class="grid min-w-0 gap-1 text-xs text-muted">
                                {{ control.label }}
                                <input type="range" class="h-8 w-full accent-[rgb(var(--brand))]" :min="control.min" :max="control.max" step="any" :value="crop[control.key]" :disabled="saving || control.max - control.min < 0.01" @input="adjust(control.key, $event.target.valueAsNumber)" />
                            </label>
                        </div>
                    </details>
                </template>
            </div>

            <footer class="sticky bottom-0 z-10 flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface px-4 py-3 sm:px-5">
                <button type="button" class="btn-ghost min-h-11" @click="finish()">Batal</button>
                <button v-if="canUseOriginal" type="button" class="btn-secondary min-h-11" :disabled="saving" @click="useOriginal">Gunakan Asli</button>
                <button type="button" class="btn-primary min-h-11" :disabled="!crop || saving" @click="apply">
                    <i class="ph-light ph-crop" aria-hidden="true"></i>{{ saving ? 'Menyiapkan…' : 'Gunakan Hasil Edit' }}
                </button>
            </footer>
        </dialog>
    </Teleport>
</template>

<style scoped>
.image-crop-dialog {
    width: min(40rem, calc(100% - 1.5rem));
    max-height: calc(100dvh - 1.5rem);
}

.image-crop-dialog::backdrop {
    background: rgb(2 6 23 / 0.62);
}

.crop-scene {
    touch-action: none;
    contain: paint;
}

.crop-selection {
    box-shadow: 0 0 0 1px rgb(255 255 255 / 0.35);
}

.image-crop-dialog.is-dragging {
    will-change: contents;
}
</style>
