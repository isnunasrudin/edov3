<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    page: { type: Object, required: true },
    pageNumber: { type: Number, required: true },
    pageStyle: { type: Object, required: true },
    bodyStyle: { type: Object, required: true },
    margins: { type: Object, required: true },
    showGuides: { type: Boolean, default: true },
    ready: { type: Boolean, default: false },
    selectedImage: { type: Object, default: null },
    zoom: { type: Number, default: 1 },
    headerHtml: { type: String, default: '' },
    footerHtml: { type: String, default: '' },
    activeBand: { type: String, default: '' },
});

const emit = defineEmits([
    'body-input',
    'body-before-input',
    'body-composition',
    'header-input',
    'footer-input',
    'activate-band',
    'deactivate-band',
    'focus-body',
    'selection-change',
    'editor-click',
    'editor-pointerdown',
    'editor-pointermove',
    'editor-pointerleave',
    'image-resize',
    'editor-keydown',
    'paste',
    'contextmenu',
]);

const pageEl = ref(null);
const bodyEl = ref(null);
const headerEl = ref(null);
const footerEl = ref(null);
const imageBox = ref({ left: 0, top: 0, width: 0, height: 0 });
const selectedImageIsInPage = ref(false);
let imageBoxFrame = null;

function setHtml(element, html) {
    if (!element) return;
    element.innerHTML = html || '';
}

function syncInitialContent() {
    setHtml(bodyEl.value, props.page.html || '<p><br></p>');
    setHtml(headerEl.value, props.headerHtml);
    setHtml(footerEl.value, props.footerHtml);
}

function updateImageBox() {
    imageBoxFrame = null;
    const belongs = Boolean(props.selectedImage && pageEl.value?.contains(props.selectedImage));
    selectedImageIsInPage.value = belongs;
    if (!belongs) return;
    const pageRect = pageEl.value.getBoundingClientRect();
    const imageRect = props.selectedImage.getBoundingClientRect();
    const scale = Math.max(.1, props.zoom);
    const nextBox = {
        left: (imageRect.left-pageRect.left)/scale,
        top: (imageRect.top-pageRect.top)/scale,
        width: imageRect.width/scale,
        height: imageRect.height/scale,
    };
    if (Object.keys(nextBox).some((key) => Math.abs(nextBox[key] - imageBox.value[key]) > .05)) imageBox.value = nextBox;
}

function scheduleImageBox() {
    if (imageBoxFrame === null) imageBoxFrame = requestAnimationFrame(updateImageBox);
}

watch(() => props.selectedImage, (image, previous, onCleanup) => {
    scheduleImageBox();
    if (!image || !pageEl.value) return;
    const observer = new MutationObserver(scheduleImageBox);
    // A move can change position without changing dimensions; a resize can do the reverse.
    observer.observe(image, { attributes: true, attributeFilter: ['style', 'class'] });
    for (const surface of [bodyEl.value, headerEl.value, footerEl.value]) {
        if (surface) observer.observe(surface, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'class'] });
    }
    const resize = new ResizeObserver(scheduleImageBox);
    resize.observe(image);
    onCleanup(() => { observer.disconnect(); resize.disconnect(); });
}, { flush: 'post' });

watch(() => [props.zoom, props.page.html, props.headerHtml, props.footerHtml], scheduleImageBox);
onBeforeUnmount(() => { if (imageBoxFrame !== null) cancelAnimationFrame(imageBoxFrame); });

onMounted(() => {
    syncInitialContent();
    scheduleImageBox();
});

watch(
    () => props.page.html,
    (html) => {
        if (!bodyEl.value || document.activeElement === bodyEl.value) return;
        if (bodyEl.value.innerHTML !== (html || '<p><br></p>')) setHtml(bodyEl.value, html || '<p><br></p>');
    },
);

watch(() => props.activeBand, (kind, previous) => {
    if (!previous || kind === previous) return;
    const band = getBandElement(previous);
    const html = previous === 'header' ? props.headerHtml : props.footerHtml;
    if (band && band.innerHTML !== html) setHtml(band, html);
});

watch(
    () => props.headerHtml,
    (html) => {
        if (!headerEl.value || document.activeElement === headerEl.value) return;
        if (headerEl.value.innerHTML !== (html || '')) setHtml(headerEl.value, html);
    },
);

watch(
    () => props.footerHtml,
    (html) => {
        if (!footerEl.value || document.activeElement === footerEl.value) return;
        if (footerEl.value.innerHTML !== (html || '')) setHtml(footerEl.value, html);
    },
);

function onBodyInput(event) {
    emit('body-input', { pageId: props.page.id, element: event.currentTarget, inputType: event.inputType });
}

function onBandInput(kind, event) {
    emit(`${kind}-input`, { pageNumber: props.pageNumber, element: event.currentTarget });
}

function onPageDoubleClick(event) {
    if (!props.ready) return;
    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    const band = target?.closest('[data-document-band]')?.dataset.documentBand;
    if (band === 'header' || band === 'footer') {
        if (band !== props.activeBand) emit('activate-band', band, props.page.id);
        return;
    }
    if (props.activeBand) {
        emit('deactivate-band');
        return;
    }
    const sheet = pageEl.value;
    if (!sheet) return;
    const rect = sheet.getBoundingClientRect();
    const { paddingTop, paddingBottom } = getComputedStyle(sheet);
    const scale = props.zoom;
    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) return;
    if (event.clientY < rect.top + parseFloat(paddingTop) * scale) emit('activate-band', 'header', props.page.id);
    else if (event.clientY > rect.bottom - parseFloat(paddingBottom) * scale) emit('activate-band', 'footer', props.page.id);
}

function focusBody(options = {}) {
    bodyEl.value?.focus(options);
}

function getBodyElement() {
    return bodyEl.value;
}

function getPageElement() {
    return pageEl.value;
}

function setBodyHtml(html) {
    setHtml(bodyEl.value, html);
}

function setBodyFocusAtEnd() {
    const body = bodyEl.value;
    if (!body) return;
    body.focus({ preventScroll: true });
    const block = [...body.querySelectorAll('p,div,h1,h2,h3,h4,h5,h6,blockquote,li')].at(-1) ?? body;
    const walker = document.createTreeWalker(block, NodeFilter.SHOW_TEXT);
    let lastText = walker.nextNode();
    let current = lastText;
    while (current) { lastText = current; current = walker.nextNode(); }
    const range = document.createRange();
    if (lastText) range.setStart(lastText, lastText.textContent.length);
    else { range.selectNodeContents(block); range.collapse(false); }
    range.collapse(true);
    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(range);
}

function getBandElement(kind) {
    return kind === 'header' ? headerEl.value : kind === 'footer' ? footerEl.value : null;
}

defineExpose({
    focusBody,
    getBodyElement,
    getPageElement,
    setBodyHtml,
    setBodyFocusAtEnd,
    getBandElement,
});
</script>

<template>
    <article
        ref="pageEl"
        class="document-sheet relative mx-auto flex shrink-0 flex-col"
        :style="[pageStyle, { '--band-label-gutter': margins.left >= 1.9 ? '4.25rem' : '0px' }]"
        :data-page-number="pageNumber"
        @dblclick="onPageDoubleClick"
        @contextmenu.prevent="emit('contextmenu', $event)"
    >
        <div v-if="showGuides" class="margin-guides pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <span class="margin-guide top" :style="{ top: `${margins.top}cm`, left: `${margins.left}cm`, right: `${margins.right}cm` }"></span>
            <span class="margin-guide bottom" :style="{ bottom: `${margins.bottom}cm`, left: `${margins.left}cm`, right: `${margins.right}cm` }"></span>
            <span class="margin-guide left" :style="{ top: `${margins.top}cm`, bottom: `${margins.bottom}cm`, left: `${margins.left}cm` }"></span>
            <span class="margin-guide right" :style="{ top: `${margins.top}cm`, bottom: `${margins.bottom}cm`, right: `${margins.right}cm` }"></span>
        </div>
        <div
            class="document-band document-header"
            data-document-band="header"
            :contenteditable="ready && activeBand === 'header'"
            :class="{ 'is-band-active': activeBand === 'header', 'is-band-empty': !headerHtml && activeBand !== 'header', 'is-band-narrow': margins.left < 1.9 }"
            role="textbox"
            aria-label="Header halaman surat"
            aria-multiline="true"
            data-placeholder="Header"
            :style="bodyStyle"
            ref="headerEl"
            spellcheck="false"
            @beforeinput="emit('body-before-input', $event)"
            @input="onBandInput('header', $event)"
            @click="emit('editor-click', $event)"
            @pointerdown="emit('editor-pointerdown', $event)"
            @pointermove="emit('editor-pointermove', $event)"
            @pointerleave="emit('editor-pointerleave', $event)"
            @keydown="emit('editor-keydown', $event)"
            @paste="emit('paste', $event)"
            @focus="emit('selection-change')"
        ></div>

        <div
            ref="bodyEl"
            class="document-body"
            :class="{ 'is-body-inactive': activeBand }"
            :contenteditable="ready && !activeBand"
            role="textbox"
            aria-multiline="true"
            :aria-label="`Isi surat, halaman ${pageNumber}`"
            :style="bodyStyle"
            spellcheck="true"
            @beforeinput="emit('body-before-input', $event)"
            @input="onBodyInput"
            @compositionstart="emit('body-composition', true, page.id)"
            @compositionend="emit('body-composition', false, page.id)"
            @focus="emit('focus-body', page.id)"
            @click="emit('editor-click', $event)"
            @pointerdown="emit('editor-pointerdown', $event)"
            @pointermove="emit('editor-pointermove', $event)"
            @pointerleave="emit('editor-pointerleave', $event)"
            @keyup="emit('selection-change')"
            @mouseup="emit('selection-change')"
            @keydown="emit('editor-keydown', $event)"
            @paste="emit('paste', $event)"
            @contextmenu.prevent.stop="emit('contextmenu', $event)"
        ></div>

        <div
            v-if="selectedImageIsInPage"
            class="image-resize-overlay"
            :style="{ left:`${imageBox.left}px`, top:`${imageBox.top}px`, width:`${imageBox.width}px`, height:`${imageBox.height}px` }"
            aria-label="Ukuran gambar terpilih"
        >
            <button v-for="handle in ['nw','n','ne','e','se','s','sw','w']" :key="handle" type="button" class="image-resize-handle" :class="handle" :aria-label="`Ubah ukuran gambar dari ${handle}`" :title="`Tarik untuk ubah ukuran (${handle})`" @pointerdown.stop="emit('image-resize',{ image:selectedImage, handle, event:$event })"></button>
        </div>

        <div
            class="document-band document-footer"
            data-document-band="footer"
            :contenteditable="ready && activeBand === 'footer'"
            :class="{ 'is-band-active': activeBand === 'footer', 'is-band-empty': !footerHtml && activeBand !== 'footer', 'is-band-narrow': margins.left < 1.9 }"
            role="textbox"
            aria-label="Footer halaman surat"
            aria-multiline="true"
            data-placeholder="Footer"
            :style="bodyStyle"
            ref="footerEl"
            spellcheck="false"
            @beforeinput="emit('body-before-input', $event)"
            @input="onBandInput('footer', $event)"
            @click="emit('editor-click', $event)"
            @pointerdown="emit('editor-pointerdown', $event)"
            @pointermove="emit('editor-pointermove', $event)"
            @pointerleave="emit('editor-pointerleave', $event)"
            @keydown="emit('editor-keydown', $event)"
            @paste="emit('paste', $event)"
            @focus="emit('selection-change')"
        ></div>
    </article>
</template>

<style src="../../css/surat-document.css"></style>
<style scoped>
.document-sheet {
    color: rgb(var(--ink));
    box-shadow:
        0 0 0 1px rgb(var(--line) / 0.8),
        0 26px 56px -38px rgb(15 23 42 / 0.45);
}

.margin-guide {
    position: absolute;
    border-color: rgb(71 85 105 / .75);
    border-style: dashed;
    border-width: 0;
}
.margin-guide.top { border-top-width: 1px; }
.margin-guide.bottom { border-bottom-width: 1px; }
.margin-guide.left { border-left-width: 1px; }
.margin-guide.right { border-right-width: 1px; }

.document-band,
.document-body {
    outline: none;
}

.document-band:not(.is-band-active) { user-select: none; }
.document-band:not(.is-band-active),
.document-body.is-body-inactive { opacity: .6; }
.document-body :deep(::highlight(surat-body-selection)) { background-color: Highlight; color: HighlightText; }

.document-band.is-band-empty {
    display: none;
}

.document-band:empty::before {
    content: attr(data-placeholder);
    color: rgb(148 163 184);
    font-style: italic;
    pointer-events: none;
}

.document-band.is-band-active {
    min-height: 1.25em;
    z-index: 2;
    color: rgb(15 23 42);
}

/* A single divider and a small label, outside the editable text flow. */
.document-band.is-band-active::after {
    content: attr(data-placeholder);
    position: absolute;
    inset-inline: calc(-1 * var(--band-label-gutter)) 0;
    text-indent: .5rem;
    color: #1e293b;
    background: linear-gradient(to right, #e2e8f0 var(--band-label-gutter), transparent var(--band-label-gutter));
    font: 600 10px / 1.125rem system-ui, sans-serif;
    pointer-events: none;
}
.document-band.is-band-narrow::after { content: ''; }
.document-header.is-band-active::after {
    top: 100%;
    border-top: 1px solid #64748b;
    border-top-style: dashed;
}
.document-footer.is-band-active::after {
    bottom: 100%;
    border-bottom: 1px solid #64748b;
    border-bottom-style: dashed;
}

.document-sheet :deep(img) { cursor:grab; touch-action:none; }
.document-sheet :deep(img.is-dragging) { opacity:.45; cursor:grabbing; }
.image-resize-overlay { position:absolute; z-index:20; border:1px solid rgb(var(--brand)); pointer-events:none; }
.image-resize-handle { position:absolute; width:12px; height:12px; padding:0; border:2px solid white; border-radius:3px; background:rgb(var(--brand)); box-shadow:0 1px 3px rgb(15 23 42 / .35); cursor:pointer; pointer-events:auto; touch-action:none; }
.image-resize-handle.nw { left:-7px; top:-7px; cursor:nwse-resize; }
.image-resize-handle.n { left:50%; top:-7px; transform:translateX(-50%); cursor:ns-resize; }
.image-resize-handle.ne { right:-7px; top:-7px; cursor:nesw-resize; }
.image-resize-handle.e { right:-7px; top:50%; transform:translateY(-50%); cursor:ew-resize; }
.image-resize-handle.se { right:-7px; bottom:-7px; cursor:nwse-resize; }
.image-resize-handle.s { left:50%; bottom:-7px; transform:translateX(-50%); cursor:ns-resize; }
.image-resize-handle.sw { left:-7px; bottom:-7px; cursor:nesw-resize; }
.image-resize-handle.w { left:-7px; top:50%; transform:translateY(-50%); cursor:ew-resize; }
.document-sheet :deep(td.is-selected-cell),
.document-sheet :deep(th.is-selected-cell) { background-color: rgb(var(--brand) / .14) !important; box-shadow: inset 0 0 0 2px rgb(var(--brand) / .7); }

</style>
