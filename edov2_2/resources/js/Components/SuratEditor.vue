<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import ColorPicker from './ColorPicker.vue';
import ConfirmModal from './ConfirmModal.vue';

const props = defineProps({
    modelValue: { type: String, default: '' },
    title: { type: String, default: 'Surat Baru' },
    paper: { type: Object, default: null },
    placeholder: { type: String, default: 'Mulai menulis surat…' },
    autofocus: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'update:title', 'update:paper', 'save', 'ready']);

const PAPER_SIZES = {
    A4: { label: 'A4', width: 210, height: 297, hint: '210 × 297 mm' },
    F4: { label: 'F4 / Folio', width: 215, height: 330, hint: '215 × 330 mm' },
    Letter: { label: 'Letter', width: 215.9, height: 279.4, hint: '216 × 279 mm' },
    Legal: { label: 'Legal', width: 215.9, height: 355.6, hint: '216 × 356 mm' },
};

const MARGIN_PRESETS = {
    normal: { label: 'Normal · 2,54 cm', value: { top: 2.54, right: 2.54, bottom: 2.54, left: 2.54 } },
    narrow: { label: 'Sempit · 1,27 cm', value: { top: 1.27, right: 1.27, bottom: 1.27, left: 1.27 } },
    wide: { label: 'Lebar · 5,08 cm', value: { top: 2.54, right: 5.08, bottom: 2.54, left: 5.08 } },
};

const RULER_SNAP_CM = 0.1;
const PAGE_GAP_PX = 32;

const FONT_OPTIONS = [
    { value: 'Times New Roman', label: 'Times New Roman' },
    { value: 'Arial', label: 'Arial' },
    { value: 'Georgia', label: 'Georgia' },
    { value: 'Courier New', label: 'Courier New' },
    { value: 'Plus Jakarta Sans', label: 'Plus Jakarta Sans' },
    { value: 'Averta, "Plus Jakarta Sans", sans-serif', label: 'Averta' },
    { value: '"Trajan Pro", "Cinzel", Georgia, serif', label: 'Trajan Pro' },
    { value: '"Arial Narrow", "Liberation Sans Narrow", Arial, sans-serif', label: 'Arial Narrow' },
];

const SIZE_OPTIONS = [
    { value: '1', label: '8 pt' },
    { value: '2', label: '10 pt' },
    { value: '3', label: '12 pt' },
    { value: '4', label: '14 pt' },
    { value: '5', label: '18 pt' },
    { value: '6', label: '24 pt' },
    { value: '7', label: '36 pt' },
];

const setup = reactive({
    size: 'A4',
    orientation: 'portrait',
    margins: { top: 2.54, right: 2.54, bottom: 2.54, left: 2.54 },
    marginPreset: 'normal',
    showGuides: true,
    showRuler: true,
    tabStops: [],
    font: 'Times New Roman',
    lineHeight: '1.5',
    paragraphSpacing: '0.25',
    header: '',
    footer: '',
});

const docTitle = ref(props.title);
const editor = ref(null);
const headerEl = ref(null);
const footerEl = ref(null);
const activeBand = ref('');

function bandHasContent(html) {
    if (!html) return false;
    if (typeof document === 'undefined') return Boolean(String(html).trim());

    const template = document.createElement('template');
    template.innerHTML = html;

    return Boolean(
        template.content.textContent.replace(/\u200b/g, '').trim() ||
        template.content.querySelector('img, table, hr, svg'),
    );
}

const hasHeader = computed(
    () => activeBand.value === 'header' || bandHasContent(setup.header),
);
const hasFooter = computed(
    () => activeBand.value === 'footer' || bandHasContent(setup.footer),
);
const canvasRef = ref(null);
const paperEl = ref(null);
const currentPage = ref(1);
const linkInputRef = ref(null);
const imageInputRef = ref(null);
const savedRange = ref(null);
const plainText = ref('');
const isEmpty = ref(true);
const canvasWidth = ref(0);
const zoom = ref(1);
const fitWidth = ref(true);
const settingsOpen = ref(false);
const clearConfirmOpen = ref(false);
const linkOpen = ref(false);
const linkUrl = ref('');
const linkText = ref('');
const linkError = ref('');
const spacingOpen = ref(false);
const spacingTriggerRef = ref(null);
const spacingPanelRef = ref(null);
const imageOpen = ref(false);
const imageError = ref('');
const selectedImage = ref(null);
const selectedImageWrap = ref('right');
const selectedImageSize = reactive({ width: 0, height: 0 });
const resizeBox = reactive({ left: 0, top: 0, width: 0, height: 0 });
const imageAnchorGuide = reactive({ visible: false, left: 0, top: 0, height: 0 });
const tableOpen = ref(false);
const activeTable = ref(null);
const activeTableCell = ref(null);
const tableHandles = reactive({ columns: [], rows: [] });
const tableScope = ref('cell');
const tableStyle = reactive({
    borderStyle: 'solid',
    borderWidth: '1',
    borderColor: '#cbd5e1',
    fillColor: '#ffffff',
    borderSides: {
        top: true,
        right: true,
        bottom: true,
        left: true,
    },
});
const tableCellStyle = reactive({
    textAlign: 'left',
    verticalAlign: 'top',
    padding: '6',
    lineHeight: 'default',
});
let cellSelectionAnchor = null;
let cellSelectionCells = [];
let suppressCellClick = false;
let suppressImageClick = false;
const cellSelectionCount = ref(0);
const handleMenu = reactive({
    open: false,
    x: 0,
    y: 0,
    kind: '',
    index: 0,
    side: '',
    hasImageBehind: false,
});
let suppressTabStopClick = false;
const tabGuide = ref(null);
let menuAnchor = null;
let menuAnchorX = 0;
let menuAnchorY = 0;
let menuImageBehind = null;
const sizeChoice = ref('3');
const fontChoice = ref('Times New Roman');
const blockChoice = ref('p');
const lineHeightChoice = ref('default');
const textColor = ref('#0f172a');
const highlightColor = ref('#fef08a');

const imageDraft = reactive({
    src: '',
    name: '',
    alt: '',
    wrap: 'right',
});

const tableDraft = reactive({
    rows: 3,
    cols: 3,
    header: true,
});

const IMAGE_WRAPS = [
    { value: 'inline', label: 'Dalam teks', hint: 'Gambar mengikuti alur teks.' },
    { value: 'left', label: 'Kiri teks', hint: 'Teks mengalir di kanan gambar.' },
    { value: 'right', label: 'Kanan teks', hint: 'Teks mengalir di kiri gambar.' },
    { value: 'center', label: 'Blok tengah', hint: 'Gambar berdiri sendiri di tengah.' },
    { value: 'behind', label: 'Di belakang teks', hint: 'Gambar berada di belakang teks dan tabel.' },
    { value: 'front', label: 'Di depan teks', hint: 'Gambar menutupi teks dan tabel di belakangnya.' },
];

const stats = reactive({ words: 0, chars: 0, pages: 1 });
const history = reactive({ entries: [], index: -1 });
let historyTimer = null;
let autoPaginateTimer = null;
let autoPaginating = false;
let applyingHistory = false;
const pendingHistory = ref(false);
const canUndo = computed(() => history.index > 0 || pendingHistory.value);
const canRedo = computed(
    () =>
        !pendingHistory.value &&
        history.index >= 0 &&
        history.index < history.entries.length - 1,
);
const toolbar = reactive({
    bold: false,
    italic: false,
    underline: false,
    strikeThrough: false,
    insertUnorderedList: false,
    insertOrderedList: false,
    justifyLeft: false,
    justifyCenter: false,
    justifyRight: false,
    justifyFull: false,
});

const paper = computed(() => PAPER_SIZES[setup.size] ?? PAPER_SIZES.A4);
const isLandscape = computed(() => setup.orientation === 'landscape');
const pageWidthMm = computed(() => (isLandscape.value ? paper.value.height : paper.value.width));
const pageHeightMm = computed(() => (isLandscape.value ? paper.value.width : paper.value.height));
const paperWidthPx = computed(() => mmToPx(pageWidthMm.value));
const paperHeightPx = computed(() => mmToPx(pageHeightMm.value));
const pageStridePx = computed(() => paperHeightPx.value + PAGE_GAP_PX);
const marginTopPx = computed(() => cmToPx(setup.margins.top));
const marginBottomPx = computed(() => cmToPx(setup.margins.bottom));
const headerHeightPx = ref(0);
const footerHeightPx = ref(0);
const bandTopPx = cmToPx(0.55);
const bandGapPx = cmToPx(0.25);
const headerInsetPx = computed(() =>
    headerHeightPx.value > 0
        ? Math.max(marginTopPx.value, bandTopPx + headerHeightPx.value + bandGapPx)
        : marginTopPx.value,
);
const footerInsetPx = computed(() =>
    footerHeightPx.value > 0
        ? Math.max(marginBottomPx.value, bandTopPx + footerHeightPx.value + bandGapPx)
        : marginBottomPx.value,
);
const contentHeightPx = computed(() =>
    Math.max(
        80,
        paperHeightPx.value - headerInsetPx.value - footerInsetPx.value,
    ),
);
const paperStyle = computed(() => ({
    width: `${pageWidthMm.value}mm`,
    minHeight: `${Math.max(1, stats.pages) * paperHeightPx.value + Math.max(0, Math.max(1, stats.pages) - 1) * PAGE_GAP_PX}px`,
    padding: `${setup.margins.top}cm ${setup.margins.right}cm ${setup.margins.bottom}cm ${setup.margins.left}cm`,
    '--doc-line-height': setup.lineHeight,
}));
const editorStyle = computed(() => ({
    minHeight: '0px',
    fontFamily: setup.font,
    lineHeight: setup.lineHeight,
    '--doc-paragraph-gap': `${setup.paragraphSpacing}em`,
}));
const guideStyle = computed(() => ({
    top: `${setup.margins.top}cm`,
    right: `${setup.margins.right}cm`,
    bottom: `${setup.margins.bottom}cm`,
    left: `${setup.margins.left}cm`,
}));
const effectiveZoom = computed(() => {
    if (!fitWidth.value) return zoom.value;

    const available = Math.max(240, canvasWidth.value - 64);
    return Math.min(1, Math.max(0.32, available / paperWidthPx.value));
});
const zoomPercent = computed(() => Math.round(effectiveZoom.value * 100));
const pageCount = computed(() => Math.max(1, stats.pages));
const pageSheets = computed(() =>
    Array.from({ length: pageCount.value }, (_, index) => ({
        key: index + 1,
        top: `${index * pageStridePx.value}px`,
        height: `${paperHeightPx.value}px`,
    })),
);
const orientationLabel = computed(() => (isLandscape.value ? 'Mendatar' : 'Tegak'));
const paperHint = computed(
    () => `${Math.round(pageWidthMm.value)} × ${Math.round(pageHeightMm.value)} mm`,
);
const rulerMarks = computed(() => {
    const marks = [];

    for (let mm = 0; mm <= pageWidthMm.value + 0.1; mm += 5) {
        const wholeMm = Math.round(mm);

        marks.push({
            key: wholeMm,
            left: `${wholeMm / 10}cm`,
            major: wholeMm % 10 === 0,
            label: wholeMm % 20 === 0 ? wholeMm / 10 : null,
        });
    }

    return marks;
});
const selectedImageHint = computed(() => {
    const hint = IMAGE_WRAPS.find((item) => item.value === selectedImageWrap.value)?.hint ?? '';
    const anchored = !['behind', 'front'].includes(selectedImageWrap.value);
    const move = anchored
        ? ' Tarik gambar ke titik teks untuk menentukan anchor.'
        : ' Geser gambar untuk memindahkan posisinya.';
    const pick = selectedImageWrap.value === 'behind'
        ? ' Alt+klik area gambar untuk memilihnya lagi.'
        : '';

    return `${hint}${move}${pick} Tarik handle sudut untuk menjaga rasio; tarik handle sisi untuk resize bebas. Ctrl+C salin, Ctrl+X potong, Ctrl+V tempel.`;
});
const imageDraftHint = computed(
    () => IMAGE_WRAPS.find((item) => item.value === imageDraft.wrap)?.hint ?? '',
);

function mmToPx(mm) {
    return (Number(mm) / 25.4) * 96;
}

function cmToPx(cm) {
    return mmToPx(Number(cm) * 10);
}

function snapRulerCm(value, free = false) {
    const number = Number(value) || 0;
    const snapped = free
        ? Math.round(number * 100) / 100
        : Math.round(number / RULER_SNAP_CM) * RULER_SNAP_CM;

    return Number(snapped.toFixed(2));
}

function applyMarginPreset(value = setup.marginPreset) {
    setup.marginPreset = value;
    if (value === 'custom') return;

    const preset = MARGIN_PRESETS[value];
    if (preset) Object.assign(setup.margins, preset.value);
}

function applyPaper(value) {
    if (!value) return;

    if (PAPER_SIZES[value.size]) setup.size = value.size;
    if (['portrait', 'landscape'].includes(value.orientation)) {
        setup.orientation = value.orientation;
    }

    if (value.margins) {
        for (const key of ['top', 'right', 'bottom', 'left']) {
            const margin = Number(value.margins[key]);
            if (Number.isFinite(margin) && margin > 0) setup.margins[key] = margin;
        }

        const matched = Object.entries(MARGIN_PRESETS).find(([, preset]) =>
            ['top', 'right', 'bottom', 'left'].every(
                (key) => Math.abs(Number(preset.value[key]) - Number(setup.margins[key])) < 0.01,
            ),
        );

        setup.marginPreset = matched?.[0] ?? 'custom';
    }

    if (typeof value.showGuides === 'boolean') setup.showGuides = value.showGuides;
    if (typeof value.showRuler === 'boolean') setup.showRuler = value.showRuler;
    if (Array.isArray(value.tabStops)) {
        setup.tabStops = value.tabStops
            .map((stop) => Number(stop))
            .filter((stop) => Number.isFinite(stop) && stop >= 0.5 && stop <= 40)
            .sort((a, b) => a - b);
    }
    if (value.font) setup.font = value.font;
    if (value.lineHeight) setup.lineHeight = String(value.lineHeight);
    if (value.paragraphSpacing !== undefined) {
        setup.paragraphSpacing = String(value.paragraphSpacing);
    }
    if (typeof value.header === 'string') setup.header = value.header;
    if (typeof value.footer === 'string') setup.footer = value.footer;
}

function markCustomMargin() {
    setup.marginPreset = 'custom';
}

function emitPaper() {
    emit('update:paper', {
        size: setup.size,
        orientation: setup.orientation,
        margins: { ...setup.margins },
        showGuides: setup.showGuides,
        showRuler: setup.showRuler,
        tabStops: [...setup.tabStops],
        font: setup.font,
        lineHeight: setup.lineHeight,
        paragraphSpacing: setup.paragraphSpacing,
        header: setup.header,
        footer: setup.footer,
    });
}

function bandStyle(kind) {
    return {
        fontFamily: setup.font,
        lineHeight: setup.lineHeight,
        '--doc-paragraph-gap': `${setup.paragraphSpacing}em`,
    };
}

function syncBandsFromSetup(force = false) {
    if (headerEl.value && (force || activeBand.value !== 'header')) {
        headerEl.value.innerHTML = setup.header;
    }
    if (footerEl.value && (force || activeBand.value !== 'footer')) {
        footerEl.value.innerHTML = setup.footer;
    }

    nextTick(measureBandHeights);
}

function measureBandHeights() {
    const zoom = effectiveZoom.value || 1;
    const headerVisible = headerEl.value && (setup.header.trim() || activeBand.value === 'header');
    const footerVisible = footerEl.value && (setup.footer.trim() || activeBand.value === 'footer');

    headerHeightPx.value = headerVisible
        ? Math.ceil(headerEl.value.getBoundingClientRect().height / zoom)
        : 0;
    footerHeightPx.value = footerVisible
        ? Math.ceil(footerEl.value.getBoundingClientRect().height / zoom)
        : 0;
}

function onBandInput(kind, event) {
    const surface = event.currentTarget;
    wrapLooseInlineContent(surface);
    setup[kind] = cleanBandHtml(surface.innerHTML);
    nextTick(measureBandHeights);
    scheduleHistory();
}

function bandElement(kind = activeBand.value) {
    if (kind === 'header') return headerEl.value;
    if (kind === 'footer') return footerEl.value;
    return null;
}

function activeEditable() {
    return bandElement(activeBand.value) ?? editor.value;
}

function isInsideActiveEditable(node) {
    if (!node) return false;

    const element = node.nodeType === 1 ? node : node.parentNode;
    return activeEditable()?.contains(element) ?? false;
}

function focusBandAtEnd(kind) {
    const element = bandElement(kind);
    if (!element) return;

    element.focus();
    const selection = window.getSelection();
    const range = document.createRange();
    range.selectNodeContents(element);
    range.collapse(false);
    selection.removeAllRanges();
    selection.addRange(range);
}

function activateBand(kind) {
    if (!bandElement(kind) || activeBand.value === kind) return;

    clearCellSelection();
    clearSelectedImage();
    activeTable.value = null;
    activeTableCell.value = null;
    tableHandles.columns = [];
    tableHandles.rows = [];

    activeBand.value = kind;
    nextTick(() => focusBandAtEnd(kind));
}

function onBandDblClick(kind, event) {
    if (activeBand.value === kind) return;

    event.preventDefault();
    event.stopPropagation();
    activateBand(kind);
}

function onPaperDblClick(event) {
    if (!activeBand.value) return;

    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    const band = bandElement(activeBand.value);

    if (band && band.contains(target)) return;

    deactivateBand();
}

function deactivateBand() {
    if (!activeBand.value) return;

    clearCellSelection();
    clearSelectedImage();
    activeTable.value = null;
    activeTableCell.value = null;
    tableHandles.columns = [];
    tableHandles.rows = [];
    activeBand.value = '';
    window.getSelection()?.removeAllRanges();
}

function onBandPointerDown(event) {
    if (!activeBand.value) return;

    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    const image = target?.closest('img.doc-image');

    if (image) {
        if (event.altKey) return;

        if (event.button !== undefined && event.button !== 0) return;

        event.preventDefault();
        selectImage(image);
        startImageDrag(image, event);
        return;
    }

    clearSelectedImage();

    if (target?.closest('td, th')) {
        startTableCellPointer(event);
        return;
    }

    if (!target?.closest('table.doc-table')) {
        clearCellSelection();
        activeTable.value = null;
        activeTableCell.value = null;
        tableHandles.columns = [];
        tableHandles.rows = [];
    }
}

function isInsideEditor(node) {
    if (!node || !editor.value) return false;

    const element = node.nodeType === 1 ? node : node.parentNode;
    return editor.value.contains(element);
}

function rememberSelection() {
    if (typeof window === 'undefined') return;

    const selection = window.getSelection();
    if (!selection?.rangeCount) return;

    const range = selection.getRangeAt(0);
    if (isInsideActiveEditable(range.commonAncestorContainer)) {
        savedRange.value = range.cloneRange();
    }
}

function restoreSelection() {
    const surface = activeEditable();
    if (!savedRange.value || !surface) return false;
    if (!surface.contains(savedRange.value.commonAncestorContainer)) return false;

    try {
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(savedRange.value);
        return true;
    } catch {
        return false;
    }
}

function focusEditorAtEnd() {
    if (!editor.value) return;

    editor.value.focus();
    const selection = window.getSelection();
    const range = document.createRange();
    range.selectNodeContents(editor.value);
    range.collapse(false);
    selection.removeAllRanges();
    selection.addRange(range);
}

function syncFromDom() {
    if (activeBand.value) {
        const surface = activeEditable();
        if (surface) {
            setup[activeBand.value] = cleanBandHtml(surface.innerHTML);
            nextTick(measureBandHeights);
            scheduleHistory();
        }
        return;
    }

    if (!editor.value) return;

    emit('update:modelValue', cleanEditorHtml());

    plainText.value = editor.value.innerText
        .replace(/\u00a0/g, ' ')
        .replace(/\u200b/g, '');
    isEmpty.value = !plainText.value.trim();
    stats.chars = plainText.value.length;
    stats.words = plainText.value.trim()
        ? plainText.value.trim().split(/\s+/).filter(Boolean).length
        : 0;
    measurePages();

    if (selectedImage.value) {
        nextTick(updateResizeBox);
    }

    if (activeTable.value) {
        nextTick(updateTableHandles);
    }

    scheduleHistory();
}

function measurePages() {
    if (!editor.value) return;

    const pageStride = Math.max(120, pageStridePx.value);
    const usedHeight = Math.max(0, (editor.value.scrollHeight || 0) - 4);
    stats.pages = Math.max(1, Math.ceil(usedHeight / pageStride));
}

function scheduleAutoPaginate() {
    if (autoPaginating || activeBand.value || applyingHistory) return;

    clearTimeout(autoPaginateTimer);
    autoPaginateTimer = setTimeout(() => {
        autoPaginateTimer = null;
        autoPaginate();
    }, 280);
}

function textPositionAtOffset(root, offset) {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    let remaining = Math.max(0, Number(offset) || 0);
    let node = walker.nextNode();

    while (node) {
        const length = node.textContent.length;
        if (remaining <= length) return { node, offset: remaining };
        remaining -= length;
        node = walker.nextNode();
    }

    return null;
}

function textRangeAtOffsets(root, start, end) {
    const from = textPositionAtOffset(root, start);
    const to = textPositionAtOffset(root, end);
    if (!from || !to) return null;

    const range = document.createRange();
    range.setStart(from.node, from.offset);
    range.setEnd(to.node, to.offset);
    return range;
}

function textOffsetBottom(root, offset) {
    const range = textRangeAtOffsets(root, 0, offset);
    if (!range) return null;

    const rects = [...range.getClientRects()].filter((rect) => rect.height > 0);
    const rect = rects[rects.length - 1] ?? range.getBoundingClientRect();
    return rect.height > 0 ? rect.bottom : null;
}

function textOffsetInNode(root, node, offset) {
    if (!root || !node) return null;

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    let total = 0;
    let current = walker.nextNode();

    while (current) {
        if (current === node) return total + Math.min(Math.max(0, offset), current.textContent.length);
        total += current.textContent.length;
        current = walker.nextNode();
    }

    return null;
}

function setCaretAtTextOffset(root, offset) {
    const position = textPositionAtOffset(root, offset);
    if (!position) return;

    const selection = window.getSelection();
    const range = document.createRange();
    range.setStart(position.node, position.offset);
    range.collapse(true);
    selection?.removeAllRanges();
    selection?.addRange(range);
}

function splitTallBlock(block, pageIndex) {
    if (!block?.parentNode) return false;
    if (!['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'BLOCKQUOTE'].includes(block.tagName)) return false;
    if (block.querySelector('img, table, hr, svg')) return false;

    const text = block.textContent;
    if (text.length < 2) return false;

    const paper = editor.value?.closest('.paper');
    if (!paper) return false;

    const paperRect = paper.getBoundingClientRect();
    const zoom = effectiveZoom.value || 1;
    const pageStride = Math.max(1, pageStridePx.value);
    const marginTop = cmToPx(setup.margins.top);
    const contentBottom = pageIndex * pageStride + marginTop + contentHeightPx.value;
    const limit = paperRect.top + contentBottom * zoom;

    let low = 1;
    let high = text.length;
    let splitOffset = null;

    while (low <= high) {
        const middle = Math.floor((low + high) / 2);
        const bottom = textOffsetBottom(block, middle);

        if (bottom !== null && bottom > limit) {
            splitOffset = middle;
            high = middle - 1;
        } else {
            low = middle + 1;
        }
    }

    if (!splitOffset || splitOffset >= text.length) return false;

    const position = textPositionAtOffset(block, splitOffset);
    if (!position) return false;

    const selection = window.getSelection();
    const caretOffset = selection?.rangeCount && block.contains(selection.anchorNode)
        ? textOffsetInNode(block, selection.anchorNode, selection.anchorOffset)
        : null;

    const tailRange = document.createRange();
    tailRange.setStart(position.node, position.offset);
    tailRange.setEnd(block, block.childNodes.length);
    const fragment = tailRange.extractContents();

    if (!fragment.textContent.trim() && !fragment.querySelector('img, table, hr, svg')) return false;

    const tail = block.cloneNode(false);
    tail.removeAttribute('id');
    tail.appendChild(fragment);

    const pageBreak = document.createElement('div');
    pageBreak.className = 'doc-page-break';
    pageBreak.contentEditable = 'false';
    pageBreak.dataset.pageBreak = 'true';
    pageBreak.style.height = '0px';

    const pageTop = document.createElement('div');
    pageTop.className = 'doc-page-top';
    pageTop.contentEditable = 'false';
    pageTop.dataset.pageTop = 'true';
    pageTop.style.height = `${Math.round(marginTop)}px`;

    block.parentNode.insertBefore(pageBreak, block.nextSibling);
    pageBreak.after(pageTop);
    block.parentNode.insertBefore(tail, pageTop.nextSibling);

    const breakRect = pageBreak.getBoundingClientRect();
    const breakY = Math.max(0, (breakRect.top - paperRect.top) / zoom);
    const nextPageTop = (pageIndex + 1) * pageStride;
    pageBreak.style.height = `${Math.max(24, Math.round(nextPageTop - breakY))}px`;

    if (caretOffset !== null) {
        if (caretOffset >= splitOffset) setCaretAtTextOffset(tail, caretOffset - splitOffset);
        else setCaretAtTextOffset(block, caretOffset);
    }

    return true;
}

function autoPaginate() {
    if (!editor.value || activeBand.value || applyingHistory || autoPaginating) return;

    const paper = editor.value.closest('.paper');
    if (!paper) return;

    const paperRect = paper.getBoundingClientRect();
    const zoom = effectiveZoom.value || 1;
    const pageStride = Math.max(1, pageStridePx.value);
    const contentHeight = contentHeightPx.value;
    const marginTop = cmToPx(setup.margins.top);
    const blocks = [...editor.value.children].filter(
        (element) =>
            !element.classList.contains('doc-page-break') &&
            !element.classList.contains('doc-page-top'),
    );

    let target = null;
    let targetTop = 0;
    let targetPage = 0;

    for (const block of blocks) {
        const rect = block.getBoundingClientRect();
        const top = Math.max(0, (rect.top - paperRect.top) / zoom);
        const bottom = (rect.bottom - paperRect.top) / zoom;
        const page = Math.max(0, Math.floor(top / pageStride));
        const contentTop = page * pageStride + marginTop;
        const contentBottom = contentTop + contentHeight;

        if (bottom > contentBottom + 0.5) {
            if (rect.height / zoom >= contentHeight - 2) {
                autoPaginating = true;
                const split = splitTallBlock(block, page);
                autoPaginating = false;

                if (split) {
                    syncFromDom();
                    commitHistory();
                    refreshToolbar();
                    nextTick(() => autoPaginate());
                }
                return;
            }

            target = block;
            targetTop = top;
            targetPage = page;
            break;
        }
    }

    if (!target?.parentNode) return;

    autoPaginating = true;
    const nextPageTop = (targetPage + 1) * pageStride;
    const pageBreak = document.createElement('div');
    pageBreak.className = 'doc-page-break';
    pageBreak.contentEditable = 'false';
    pageBreak.dataset.pageBreak = 'true';
    pageBreak.style.height = `${Math.max(24, Math.round(nextPageTop - targetTop))}px`;

    const pageTop = document.createElement('div');
    pageTop.className = 'doc-page-top';
    pageTop.contentEditable = 'false';
    pageTop.dataset.pageTop = 'true';
    pageTop.style.height = `${Math.round(marginTop)}px`;

    target.parentNode.insertBefore(pageBreak, target);
    pageBreak.after(pageTop);

    syncFromDom();
    commitHistory();
    refreshToolbar();
    autoPaginating = false;

    nextTick(() => autoPaginate());
}

function cleanEditorHtml(html = editor.value?.innerHTML ?? '') {
    const template = document.createElement('template');
    template.innerHTML = html;
    template.content.querySelectorAll('.is-selected, .is-cell-selected, .is-active-cell').forEach((element) => {
        element.classList.remove('is-selected', 'is-cell-selected', 'is-active-cell');
    });

    return template.innerHTML;
}

function cleanBandHtml(html = '') {
    const template = document.createElement('template');
    template.innerHTML = html;
    template.content
        .querySelectorAll('.is-selected, .is-cell-selected, .is-active-cell')
        .forEach((element) => {
            element.classList.remove('is-selected', 'is-cell-selected', 'is-active-cell');
        });

    return template.innerHTML;
}

function snapshotState() {
    return {
        html: cleanEditorHtml(),
        title: docTitle.value,
        setup: {
            size: setup.size,
            orientation: setup.orientation,
            marginPreset: setup.marginPreset,
            showGuides: setup.showGuides,
            showRuler: setup.showRuler,
            font: setup.font,
            lineHeight: setup.lineHeight,
            paragraphSpacing: setup.paragraphSpacing,
            header: cleanBandHtml(setup.header),
            footer: cleanBandHtml(setup.footer),
            margins: { ...setup.margins },
            tabStops: [...setup.tabStops],
        },
    };
}

function pushHistory() {
    pendingHistory.value = false;
    if (applyingHistory || !editor.value) return;

    const state = snapshotState();
    const signature = JSON.stringify(state);
    const current = history.entries[history.index];

    if (current?.signature === signature) return;

    if (history.index < history.entries.length - 1) {
        history.entries.splice(history.index + 1);
    }

    history.entries.push({ state, signature });

    if (history.entries.length > 40) {
        history.entries.shift();
    }

    history.index = history.entries.length - 1;
}

function scheduleHistory() {
    if (applyingHistory || !editor.value) return;

    pendingHistory.value = true;
    clearTimeout(historyTimer);
    historyTimer = setTimeout(() => {
        historyTimer = null;
        pushHistory();
    }, 550);
}

function commitHistory() {
    pendingHistory.value = false;
    if (historyTimer) {
        clearTimeout(historyTimer);
        historyTimer = null;
    }

    pushHistory();
}

function resetHistory() {
    pendingHistory.value = false;
    if (historyTimer) {
        clearTimeout(historyTimer);
        historyTimer = null;
    }

    history.entries.splice(0);
    history.index = -1;
    applyingHistory = false;
    pushHistory();
}

function applySnapshot(snapshot) {
    if (!editor.value || !snapshot) return;

    applyingHistory = true;
    clearTimeout(historyTimer);
    historyTimer = null;
    clearCellSelection();
    clearSelectedImage();
    activeTable.value = null;
    activeTableCell.value = null;
    tableHandles.columns = [];
    tableHandles.rows = [];
    savedRange.value = null;

    const nextSetup = snapshot.setup;
    setup.size = nextSetup.size;
    setup.orientation = nextSetup.orientation;
    setup.marginPreset = nextSetup.marginPreset;
    setup.showGuides = nextSetup.showGuides;
    setup.showRuler = nextSetup.showRuler;
    setup.font = nextSetup.font;
    setup.lineHeight = nextSetup.lineHeight;
    setup.paragraphSpacing = nextSetup.paragraphSpacing ?? '0.25';
    setup.header = nextSetup.header ?? '';
    setup.footer = nextSetup.footer ?? '';
    Object.assign(setup.margins, nextSetup.margins);
    setup.tabStops = [...nextSetup.tabStops];

    docTitle.value = snapshot.title ?? docTitle.value;
    emit('update:title', docTitle.value);

    editor.value.innerHTML = snapshot.html;

    if (activeBand.value) {
        const band = bandElement(activeBand.value);
        if (band) band.innerHTML = setup[activeBand.value] ?? '';
    }

    syncFromDom();

    nextTick(() => {
        applyingHistory = false;
        syncBandsFromSetup(true);
        updateResizeBox();

        if (activeBand.value) {
            const band = bandElement(activeBand.value);
            band?.focus({ preventScroll: true });
        } else if (editor.value) {
            const range = document.createRange();
            range.selectNodeContents(editor.value);
            range.collapse(false);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
            editor.value.focus({ preventScroll: true });
        }
    });
}

function undo() {
    if (!editor.value) return;

    commitHistory();
    if (history.index <= 0) return;

    history.index -= 1;
    applySnapshot(history.entries[history.index].state);
}

function redo() {
    if (history.index < 0 || history.index >= history.entries.length - 1) return;

    const current = history.entries[history.index];
    if (current && JSON.stringify(snapshotState()) !== current.signature) {
        commitHistory();
        return;
    }

    history.index += 1;
    applySnapshot(history.entries[history.index].state);
}

function refreshToolbar() {
    if (typeof window === 'undefined' || !editor.value) return;

    const selection = window.getSelection();
    if (!selection?.rangeCount || !isInsideActiveEditable(selection.anchorNode)) return;

    for (const command of Object.keys(toolbar)) {
        try {
            toolbar[command] = document.queryCommandState(command);
        } catch {
            toolbar[command] = false;
        }
    }

    const block = (document.queryCommandValue('formatBlock') || 'p')
        .toString()
        .toLowerCase()
        .replace(/[<>]/g, '');
    blockChoice.value = ['h1', 'h2', 'h3', 'blockquote'].includes(block) ? block : 'p';

    const size = document.queryCommandValue('fontSize');
    if (/^[1-7]$/.test(String(size))) sizeChoice.value = String(size);

    fontChoice.value = currentSelectionFont();

    const blockElement = blockFromNode(selection.anchorNode);
    const blockLineHeight = blockElement?.style?.lineHeight;
    const blockAlign = blockElement?.style?.textAlign;

    if (['left', 'center', 'right', 'justify'].includes(blockAlign)) {
        toolbar.justifyLeft = blockAlign === 'left';
        toolbar.justifyCenter = blockAlign === 'center';
        toolbar.justifyRight = blockAlign === 'right';
        toolbar.justifyFull = blockAlign === 'justify';
    }

    lineHeightChoice.value = ['1', '1.15', '1.5', '1.75', '2'].includes(blockLineHeight)
        ? blockLineHeight
        : 'default';
}

const BLOCK_SELECTOR = 'p,div,h1,h2,h3,h4,h5,h6,li,blockquote,td,th,pre';

function blockFromNode(node) {
    const element = node?.nodeType === 1 ? node : node?.parentElement;
    const surface = activeEditable();
    if (!element || !surface?.contains(element)) return null;

    const block = element.closest(BLOCK_SELECTOR);

    return block && surface.contains(block) ? block : null;
}

function wrapLooseInlineContent(surface = editor.value) {
    if (!surface) return;

    const blockTags = new Set([
        'P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6',
        'LI', 'BLOCKQUOTE', 'UL', 'OL', 'TABLE', 'PRE', 'HR',
    ]);
    const selection = window.getSelection();
    const originalRange = selection?.rangeCount && surface.contains(selection.anchorNode)
        ? selection.getRangeAt(0)
        : null;
    const anchor = originalRange?.startContainer ?? null;
    const anchorOffset = originalRange?.startOffset ?? 0;
    const anchorWasSurface = anchor === surface;
    const anchorWasDirectText = anchor?.nodeType === 3 && anchor.parentNode === surface;
    const childrenBefore = [...surface.childNodes];
    const previousNode = anchorWasSurface ? childrenBefore[anchorOffset - 1] ?? null : null;
    const nextNode = anchorWasSurface ? childrenBefore[anchorOffset] ?? null : null;
    let paragraph = null;
    let wrapped = false;

    childrenBefore.forEach((node) => {
        if (node.nodeType === 8) return;

        if (node.nodeType === 1 && blockTags.has(node.tagName)) {
            paragraph = null;
            return;
        }

        if (node.nodeType === 3 && !node.textContent.trim()) return;

        if (!paragraph) {
            paragraph = document.createElement('p');
            surface.insertBefore(paragraph, node);
            wrapped = true;
        }

        paragraph.appendChild(node);
    });

    if (!wrapped || !originalRange || (!anchorWasSurface && !anchorWasDirectText)) return;

    const placeCaret = (node, offset) => {
        if (!node?.isConnected || !selection) return false;

        try {
            const range = document.createRange();
            const max = node.nodeType === 3 ? node.textContent.length : node.childNodes.length;
            range.setStart(node, Math.min(Math.max(0, offset), max));
            range.collapse(true);
            selection.removeAllRanges();
            selection.addRange(range);
            return true;
        } catch {
            return false;
        }
    };

    if (anchorWasDirectText) {
        placeCaret(anchor, anchorOffset);
        return;
    }

    const previousText = previousNode?.nodeType === 3 ? previousNode : null;
    const nextText = nextNode?.nodeType === 3 ? nextNode : null;
    const movedIntoBlock = (node) => node?.parentElement && node.parentElement !== surface;

    if (movedIntoBlock(previousText) && placeCaret(previousText, previousText.textContent.length)) {
        return;
    }
    if (movedIntoBlock(nextText) && placeCaret(nextText, 0)) return;

    const lastParagraph = [...surface.children]
        .reverse()
        .find((child) => child.tagName === 'P');

    if (lastParagraph) {
        const range = document.createRange();
        range.selectNodeContents(lastParagraph);
        range.collapse(false);
        selection.removeAllRanges();
        selection.addRange(range);
    }
}

function paragraphBlocksForRange(range) {
    const surface = activeEditable();
    if (!surface) return [];

    const blocks = [...surface.querySelectorAll(BLOCK_SELECTOR)].filter((element) =>
        range.intersectsNode(element),
    );

    return blocks.filter(
        (element) =>
            !blocks.some((other) => other !== element && element.contains(other)),
    );
}

function paragraphBlocksForCurrentSelection() {
    const surface = activeEditable();
    if (!surface) return [];

    const selection = window.getSelection();
    if (!selection?.rangeCount || !isInsideActiveEditable(selection.anchorNode)) {
        if (!restoreSelection()) return [];
    }

    const range = window.getSelection()?.getRangeAt(0);
    if (!range) return [];

    const collectParagraphBlocks = () => [
        ...new Set(
            paragraphBlocksForRange(range).filter(
                (block) => !['TD', 'TH'].includes(block.tagName),
            ),
        ),
    ];

    let blocks = collectParagraphBlocks();
    if (blocks.length) return blocks;

    const selectedCells = cellSelectionCells.filter((cell) => surface.contains(cell));
    const rangeCell = cellFromRange(range) ?? cellFromSelection();
    const cells = selectedCells.length
        ? selectedCells
        : rangeCell && surface.contains(rangeCell)
          ? [rangeCell]
          : [];

    if (cells.length) {
        cells.forEach((cell) => blocks.push(...ensureCellParagraphs(cell)));
        return [...new Set(blocks)];
    }

    wrapLooseInlineContent(surface);
    return collectParagraphBlocks();
}

function setParagraphLineHeight(value) {
    const surface = activeEditable();
    if (!surface) return;

    const blocks = paragraphBlocksForCurrentSelection();
    if (!blocks.length) return;

    lineHeightChoice.value = value;

    if (value === 'default') {
        blocks.forEach((block) => block.style.removeProperty('line-height'));
    } else {
        blocks.forEach((block) => {
            block.style.lineHeight = value;
        });
    }

    rememberSelection();
    if (activeBand.value) {
        setup[activeBand.value] = cleanBandHtml(surface.innerHTML);
        nextTick(measureBandHeights);
    } else {
        syncFromDom();
    }
    commitHistory();
    refreshToolbar();
}

function spacingInEm(block, property) {
    const inline = String(block?.style?.[property] ?? '')
        .trim()
        .toLowerCase();

    if (inline.endsWith('em')) {
        const value = Number.parseFloat(inline);
        if (Number.isFinite(value)) return Math.max(0, value);
    }

    const computed = window.getComputedStyle(block);
    const px = Number.parseFloat(computed[property]);
    const fontSize = Number.parseFloat(computed.fontSize) || 16;

    return Number.isFinite(px) ? Math.max(0, px / fontSize) : 0;
}

function adjustParagraphSpacing(side, delta) {
    const surface = activeEditable();
    if (!surface) return;

    const blocks = paragraphBlocksForCurrentSelection();
    if (!blocks.length) return;

    const property = side === 'before' ? 'marginTop' : 'marginBottom';

    blocks.forEach((block) => {
        const current = spacingInEm(block, property);
        const next = Math.max(0, Math.round((current + delta) * 100) / 100);
        block.style[property] = `${next}em`;
    });

    rememberSelection();
    if (activeBand.value) {
        setup[activeBand.value] = cleanBandHtml(surface.innerHTML);
        nextTick(measureBandHeights);
    } else {
        syncFromDom();
    }
    commitHistory();
    refreshToolbar();
}

function focusActiveAtEnd() {
    if (activeBand.value) {
        focusBandAtEnd(activeBand.value);
        return;
    }

    focusEditorAtEnd();
}

function prepareSelection() {
    const selection = window.getSelection();
    if (selection?.rangeCount && isInsideActiveEditable(selection.anchorNode)) {
        savedRange.value = selection.getRangeAt(0).cloneRange();
        return;
    }

    if (restoreSelection()) return;

    focusActiveAtEnd();
}

function normalizeBandContent(surface = activeEditable()) {
    if (!surface) return;

    wrapLooseInlineContent(surface);

    surface.querySelectorAll('p').forEach((paragraph) => {
        const onlyChild = paragraph.children.length === 1 ? paragraph.firstElementChild : null;
        const directText = [...paragraph.childNodes].some(
            (node) => node.nodeType === 3 && node.textContent.trim(),
        );

        if (
            onlyChild &&
            ['UL', 'OL', 'TABLE'].includes(onlyChild.tagName) &&
            !directText
        ) {
            paragraph.replaceWith(onlyChild);
        }
    });

    surface.querySelectorAll('hr[id="null"]').forEach((rule) => {
        rule.removeAttribute('id');
    });
}

function normalizeDocument() {
    if (!editor.value) return;

    wrapLooseInlineContent();

    editor.value.querySelectorAll('p').forEach((paragraph) => {
        const list = paragraph.firstElementChild;
        const directText = [...paragraph.childNodes].some(
            (node) => node.nodeType === 3 && node.textContent.trim(),
        );
        const onlyList =
            paragraph.children.length === 1 &&
            list &&
            ['UL', 'OL', 'TABLE'].includes(list.tagName) &&
            !directText;

        if (onlyList) paragraph.replaceWith(list);
    });

    editor.value.querySelectorAll('hr[id="null"]').forEach((rule) => {
        rule.removeAttribute('id');
    });
}

function run(command, value = null, record = true, styleWithCSS = false) {
    const surface = activeEditable();
    if (!surface) return;

    if (activeBand.value) {
        surface.focus();
        restoreSelection();
    } else {
        prepareSelection();
    }

    try {
        document.execCommand('styleWithCSS', false, styleWithCSS);
        document.execCommand(command, false, value);
    } catch {
        // execCommand tidak didukung untuk kombinasi tertentu.
    }

    if (activeBand.value) {
        normalizeBandContent(surface);
        setup[activeBand.value] = cleanBandHtml(surface.innerHTML);
        nextTick(measureBandHeights);
    } else {
        normalizeDocument();
    }
    rememberSelection();
    if (!activeBand.value) syncFromDom();
    refreshToolbar();

    if (record) commitHistory();
}

function setBlock(value) {
    run('formatBlock', `<${value}>`);
    blockChoice.value = value;
}

function setFontSize(value) {
    sizeChoice.value = value;
    run('fontSize', value);
}

function normalizeFontFamily(value) {
    return String(value ?? '')
        .split(',')[0]
        .replace(/["']/g, '')
        .trim()
        .toLowerCase();
}

function fontOptionFor(value) {
    const normalized = normalizeFontFamily(value);

    return (
        FONT_OPTIONS.find((font) => normalizeFontFamily(font.value) === normalized)?.value ??
        setup.font
    );
}

function currentSelectionFont() {
    const selection = window.getSelection();
    if (!selection?.rangeCount || !isInsideActiveEditable(selection.anchorNode)) {
        return setup.font;
    }

    const node = selection.anchorNode;
    const element = node?.nodeType === 1 ? node : node?.parentElement;
    if (!element) return setup.font;

    const styled = element.closest('font[face], [style*="font-family"]') ?? element;
    const family = getComputedStyle(styled).fontFamily;

    return fontOptionFor(family);
}

function setFontFamily(font) {
    const surface = activeEditable();
    if (!surface) return;

    fontChoice.value = font;
    prepareSelection();
    surface.focus();
    restoreSelection();

    try {
        document.execCommand('styleWithCSS', false, true);
        document.execCommand('fontName', false, font);
    } catch {
        // execCommand tidak didukung untuk kombinasi tertentu.
    }

    if (activeBand.value) {
        setup[activeBand.value] = cleanBandHtml(surface.innerHTML);
        nextTick(measureBandHeights);
    } else {
        syncFromDom();
    }

    rememberSelection();
    refreshToolbar();
    commitHistory();
}

function paragraphBlocksInCell(cell) {
    if (!cell) return [];

    return [...cell.querySelectorAll(BLOCK_SELECTOR)].filter(
        (element) =>
            !['TD', 'TH'].includes(element.tagName) &&
            element.closest('td, th') === cell,
    );
}

function ensureCellParagraphs(cell) {
    if (!cell) return [];

    const blocks = paragraphBlocksInCell(cell);
    if (blocks.length) return blocks;

    const paragraph = document.createElement('p');
    while (cell.firstChild) paragraph.appendChild(cell.firstChild);
    if (!paragraph.childNodes.length) paragraph.appendChild(document.createElement('br'));
    cell.appendChild(paragraph);

    return [paragraph];
}

function setToolbarAlignment(value) {
    toolbar.justifyLeft = value === 'left';
    toolbar.justifyCenter = value === 'center';
    toolbar.justifyRight = value === 'right';
    toolbar.justifyFull = value === 'justify';
}

function setAlign(command) {
    const surface = activeEditable();
    if (!surface) return;

    const value = {
        justifyLeft: 'left',
        justifyCenter: 'center',
        justifyRight: 'right',
        justifyFull: 'justify',
    }[command] ?? 'left';

    surface.focus();
    if (!isInsideActiveEditable(window.getSelection()?.anchorNode)) {
        restoreSelection();
    }

    const range = currentEditorRange();
    if (!range) return;

    const selectedCells = cellSelectionCells.filter((cell) => surface.contains(cell));
    const rangeCell = cellFromRange(range) ?? cellFromSelection();
    const rangeTable = rangeCell?.closest('table.doc-table');
    const rangeCells = rangeTable ? tableCellsInRange(rangeTable, range) : [];
    const cells = selectedCells.length
        ? selectedCells
        : rangeCells.length
          ? rangeCells.filter((cell) => surface.contains(cell))
          : rangeCell && surface.contains(rangeCell)
            ? [rangeCell]
            : [];

    let blocks = [];

    if (cells.length) {
        cells.forEach((cell) => {
            cell.style.removeProperty('text-align');
            cell.removeAttribute('align');
        });

        if (selectedCells.length > 1) {
            cells.forEach((cell) => blocks.push(...ensureCellParagraphs(cell)));
        } else {
            blocks = paragraphBlocksForRange(range).filter(
                (block) => !['TD', 'TH'].includes(block.tagName),
            );

            if (blocks.length) {
                cells.forEach((cell) => {
                    if (!blocks.some((block) => cell.contains(block))) {
                        blocks.push(...ensureCellParagraphs(cell));
                    }
                });
            } else {
                blocks = [];
                cells.forEach((cell) => blocks.push(...ensureCellParagraphs(cell)));
            }
        }
    } else {
        blocks = paragraphBlocksForRange(range);

        if (!blocks.length) {
            wrapLooseInlineContent(surface);
            blocks = paragraphBlocksForRange(range);
        }

        if (!blocks.length) {
            const fallback = blockFromNode(range.commonAncestorContainer);
            if (fallback) blocks = [fallback];
        }
    }

    blocks = blocks.filter((block) => !['TD', 'TH'].includes(block.tagName));
    if (!blocks.length) return;

    blocks.forEach((block) => {
        block.style.textAlign = value;
        block.removeAttribute('align');
    });

    rememberSelection();
    setToolbarAlignment(value);

    if (activeBand.value) {
        setup[activeBand.value] = cleanBandHtml(surface.innerHTML);
        nextTick(measureBandHeights);
    } else {
        syncFromDom();
    }

    refreshToolbar();
    setToolbarAlignment(value);
    commitHistory();
    nextTick(updateTableHandles);
}

function setColor(command, color) {
    if (command === 'foreColor') textColor.value = color;
    if (command === 'hiliteColor') highlightColor.value = color;
    run(command, color, true, color === 'transparent');
}

function insertDate() {
    const formatted = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());

    run('insertText', formatted);
}

function insertRule() {
    run('insertHorizontalRule');
}

function insertPageBreak() {
    if (activeBand.value) return;

    prepareSelection();
    editor.value.focus();

    const beforeBreaks = new Set(editor.value.querySelectorAll('.doc-page-break'));
    document.execCommand(
        'insertHTML',
        false,
        `<div class="doc-page-break" contenteditable="false" data-page-break="true" style="height:0px"></div>${createEmptyParagraph().outerHTML}`,
    );
    normalizeDocument();

    const insertedBreak = [...editor.value.querySelectorAll('.doc-page-break')]
        .find((element) => !beforeBreaks.has(element));
    let nextParagraph = insertedBreak?.nextElementSibling ?? null;
    let newPageNumber = null;

    if (!nextParagraph || !['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'BLOCKQUOTE'].includes(nextParagraph.tagName)) {
        nextParagraph = createEmptyParagraph();
        if (insertedBreak) insertedBreak.after(nextParagraph);
        else editor.value.append(nextParagraph);
    }

    if (insertedBreak) {
        const paper = editor.value.closest('.paper');
        if (paper) {
            const paperRect = paper.getBoundingClientRect();
            const breakRect = insertedBreak.getBoundingClientRect();
            const zoom = effectiveZoom.value || 1;
            const breakY = Math.max(0, (breakRect.top - paperRect.top) / zoom);
            const pageStride = Math.max(1, pageStridePx.value);
            const marginTop = cmToPx(setup.margins.top);
            const pageIndex = Math.max(0, Math.floor(breakY / pageStride));
            const nextPageTop = (pageIndex + 1) * pageStride;
            newPageNumber = pageIndex + 2;

            insertedBreak.style.height = `${Math.max(24, Math.round(nextPageTop - breakY))}px`;

            const pageTop = document.createElement('div');
            pageTop.className = 'doc-page-top';
            pageTop.contentEditable = 'false';
            pageTop.dataset.pageTop = 'true';
            pageTop.style.height = `${Math.round(marginTop)}px`;
            insertedBreak.after(pageTop);
        }
    }

    focusParagraph(nextParagraph);
    syncFromDom();
    commitHistory();
    refreshToolbar();

    if (newPageNumber !== null) {
        nextTick(() => goToPage(Math.min(pageCount.value, newPageNumber)));
    }
}

function clearFormatting() {
    run('removeFormat', null, false);
    run('formatBlock', '<p>', false);
    run('unlink', null, false);
    commitHistory();
}

function closePanels(except = '') {
    if (except !== 'link') linkOpen.value = false;
    if (except !== 'image') imageOpen.value = false;
    if (except !== 'table') tableOpen.value = false;
    if (except !== 'spacing') spacingOpen.value = false;
}

function toggleSpacingPanel() {
    rememberSelection();
    const next = !spacingOpen.value;
    closePanels('spacing');
    spacingOpen.value = next;
}

function startMarginDrag(side, event) {
    if (event.button !== undefined && event.button !== 0) return;

    event.preventDefault();
    const startX = event.clientX;
    const startValue = Number(setup.margins[side]);
    const pxPerCm = cmToPx(1) * effectiveZoom.value;

    const onMove = (moveEvent) => {
        const delta = (moveEvent.clientX - startX) / pxPerCm;
        const next = side === 'left' ? startValue + delta : startValue - delta;

        setup.margins[side] = snapRulerCm(
            Math.min(8, Math.max(0.5, next)),
            moveEvent.ctrlKey || moveEvent.metaKey,
        );
        setup.marginPreset = 'custom';
    };

    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        commitHistory();
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
}

function removeTabStop(stop) {
    setup.tabStops = setup.tabStops.filter((item) => Math.abs(item - stop) > 0.01);
    commitHistory();
}

function onTabStopClick(stop) {
    if (suppressTabStopClick) {
        suppressTabStopClick = false;
        return;
    }

    removeTabStop(stop);
}

function startTabStopDrag(stop, event) {
    if (event.button !== undefined && event.button !== 0) return;

    const ruler = event.currentTarget?.closest('.ruler');
    if (!ruler) return;

    event.preventDefault();
    event.stopPropagation();

    const rect = ruler.getBoundingClientRect();
    const pxPerCm = cmToPx(1) * effectiveZoom.value;
    const startX = event.clientX;
    const startStop = Number(stop) || 0;
    const minimum = Number(setup.margins.left) || 0;
    const maximum = pageWidthMm.value / 10 - (Number(setup.margins.right) || 0);
    const previousUserSelect = document.body.style.userSelect;
    let currentStop = startStop;
    let moved = false;

    tabGuide.value = startStop;
    document.body.style.userSelect = 'none';

    const finish = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', finish);
        window.removeEventListener('pointercancel', finish);
        document.body.style.userSelect = previousUserSelect;
        tabGuide.value = null;

        if (moved) {
            suppressTabStopClick = true;
            setTimeout(() => {
                suppressTabStopClick = false;
            }, 0);
            commitHistory();
        }
    };

    const onMove = (moveEvent) => {
        const delta = (moveEvent.clientX - startX) / pxPerCm;
        const next = snapRulerCm(
            Math.min(maximum, Math.max(minimum, startStop + delta)),
            moveEvent.ctrlKey || moveEvent.metaKey,
        );

        if (Math.abs(delta) > 0.02) moved = true;
        if (Math.abs(next - currentStop) < 0.001) return;

        const others = setup.tabStops.filter(
            (item) => Math.abs(item - currentStop) > 0.001,
        );

        if (others.some((item) => Math.abs(item - next) < 0.01)) return;

        setup.tabStops = [...others, next].sort((a, b) => a - b);
        currentStop = next;
        tabGuide.value = next;
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', finish);
    window.addEventListener('pointercancel', finish);
}

function clearTabStops() {
    if (!setup.tabStops.length) return;
    setup.tabStops = [];
    commitHistory();
}

function onRulerClick(event) {
    if (event.target.closest('.ruler-handle, .ruler-tabstop')) return;

    const rect = event.currentTarget.getBoundingClientRect();
    const pxPerCm = cmToPx(1) * effectiveZoom.value;
    const centimeters = snapRulerCm(
        (event.clientX - rect.left) / pxPerCm,
        event.ctrlKey || event.metaKey,
    );
    const minimum = Number(setup.margins.left) || 0;
    const maximum = pageWidthMm.value / 10 - (Number(setup.margins.right) || 0);

    if (centimeters < minimum || centimeters > maximum) return;

    const existing = setup.tabStops.find((stop) => Math.abs(stop - centimeters) < 0.15);
    if (existing !== undefined) {
        removeTabStop(existing);
        return;
    }

    setup.tabStops = [...setup.tabStops, centimeters].sort((a, b) => a - b);
    commitHistory();
}

function insertTabStop() {
    if (!editor.value) return;

    prepareSelection();
    editor.value.focus();

    const selection = window.getSelection();
    if (!selection?.rangeCount) return;

    const range = selection.getRangeAt(0);
    const paperEl = editor.value.closest('.paper');
    if (!paperEl) return;

    const paperRect = paperEl.getBoundingClientRect();
    const caretRect = measureCaretRect(range);
    const pxPerCm = cmToPx(1) * effectiveZoom.value;
    const leftMargin = Number(setup.margins.left) || 0;
    const rightLimit = pageWidthMm.value / 10 - (Number(setup.margins.right) || 0);

    let caretCm = caretRect && (caretRect.width || caretRect.height)
        ? (caretRect.left - paperRect.left) / pxPerCm
        : leftMargin;

    if (!Number.isFinite(caretCm) || caretCm < 0) caretCm = leftMargin;

    const stops = [...setup.tabStops]
        .sort((a, b) => a - b)
        .filter((stop) => stop > caretCm + 0.05 && stop < rightLimit);

    let next = stops[0];
    if (next === undefined) {
        const base = Math.max(caretCm, leftMargin);
        next = Math.ceil((base + 0.01) / 1.27) * 1.27;
        if (next <= base) next = base + 1.27;
    }

    next = Math.min(next, rightLimit);
    const width = Math.max(0.2, next - caretCm);
    const tab = document.createElement('span');
    tab.className = 'doc-tab';
    tab.contentEditable = 'false';
    tab.style.display = 'inline-block';
    tab.style.width = `${width.toFixed(2)}cm`;
    tab.innerHTML = '&nbsp;';

    range.deleteContents();
    range.insertNode(tab);

    const blockNodes = [...(tab.parentElement?.childNodes ?? [])];
    const remainingContent = blockNodes.filter(
        (node) =>
            node !== tab &&
            !(node.nodeType === 3 && !node.textContent.trim()) &&
            node.nodeName !== 'BR',
    );
    const breakCount = blockNodes.filter((node) => node.nodeName === 'BR').length;

    if (
        !remainingContent.length &&
        breakCount <= 1 &&
        tab.nextSibling?.nodeName === 'BR' &&
        !tab.nextSibling.nextSibling
    ) {
        tab.nextSibling.remove();
    }

    const caretAnchor = document.createTextNode('\u200b');
    tab.after(caretAnchor);

    const after = document.createRange();
    after.setStart(caretAnchor, 1);
    after.collapse(true);
    selection.removeAllRanges();
    selection.addRange(after);

    rememberSelection();
    syncFromDom();
    commitHistory();
}

function moveTableCell(direction) {
    const cell = cellFromSelection();
    const table = activeTable.value ?? cell?.closest('table.doc-table');
    if (!cell || !table) return;

    const cells = [...table.querySelectorAll('th, td')];
    const index = cells.indexOf(cell);
    let next = cells[index + direction];

    if (!next && direction > 0) {
        addTableRow();
        next = activeTable.value?.querySelector('tbody tr:last-child td');
    }

    if (next) focusCell(next);
}

function pickImage() {
    closePanels();
    clearSelectedImage();
    rememberSelection();
    imageError.value = '';

    if (imageInputRef.value) {
        imageInputRef.value.value = '';
        imageInputRef.value.click();
    }
}

function onImageFile(event) {
    const file = event.target?.files?.[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        imageError.value = 'File harus berupa gambar.';
        return;
    }

    if (file.size > 3 * 1024 * 1024) {
        window.alert('Ukuran gambar maksimal 3 MB agar draf lokal tetap dapat disimpan.');
        return;
    }

    const reader = new FileReader();
    reader.onload = () => {
        imageDraft.src = String(reader.result ?? '');
        imageDraft.name = file.name;
        imageDraft.alt = file.name.replace(/\.[^.]+$/, '');
        imageDraft.wrap = 'right';
        imageError.value = '';
        imageOpen.value = true;
    };
    reader.readAsDataURL(file);
}

function measureCaretRect(range) {
    if (!range) return null;

    const rect = range.getBoundingClientRect();
    if (rect.width || rect.height) return rect;

    const marker = document.createElement('span');
    marker.style.cssText = 'display:inline-block;width:0;height:1em;overflow:hidden;pointer-events:none';
    marker.textContent = '\u200b';

    try {
        const probe = range.cloneRange();
        probe.collapse(false);
        probe.insertNode(marker);
        const measured = marker.getBoundingClientRect();
        marker.remove();
        return measured;
    } catch {
        marker.remove();
        return rect;
    }
}

function caretPlacement() {
    const surface = activeEditable();
    if (!surface) return { left: 8, top: 8 };

    const editorRect = surface.getBoundingClientRect();
    const rect = measureCaretRect(savedRange.value);

    if (rect && (rect.width || rect.height)) {
        return {
            left: Math.max(8, Math.round((rect.left - editorRect.left) / effectiveZoom.value)),
            top: Math.max(8, Math.round((rect.top - editorRect.top) / effectiveZoom.value)),
        };
    }

    return { left: 8, top: 8 };
}

function imageMarkup() {
    const src = escapeHtml(imageDraft.src);
    const alt = escapeHtml(imageDraft.alt.trim() || imageDraft.name || 'Gambar');
    const wrap = IMAGE_WRAPS.some((item) => item.value === imageDraft.wrap)
        ? imageDraft.wrap
        : 'right';
    const placement = ['behind', 'front'].includes(wrap) ? caretPlacement() : null;
    const style = placement
        ? `left:${placement.left}px;top:${placement.top}px;`
        : '';

    return `<img src="${src}" alt="${alt}" class="doc-image doc-image-${wrap}" data-wrap="${wrap}" style="${style}" contenteditable="false" draggable="false" />`;
}

function fitImageToPage(image) {
    const surface = activeEditable();
    if (!image || !surface) return;

    const maxWidth = Math.max(120, surface.clientWidth * 0.9);
    const naturalWidth = image.naturalWidth || 320;
    const width = Math.min(naturalWidth, maxWidth);

    image.style.width = `${Math.round(width)}px`;
    image.style.height = 'auto';
}

function insertImage() {
    if (!imageDraft.src) {
        imageError.value = 'Pilih gambar terlebih dahulu.';
        return;
    }

    prepareSelection();
    const surface = activeEditable();
    surface?.focus();
    document.execCommand('insertHTML', false, imageMarkup());
    if (!activeBand.value) normalizeDocument();
    syncFromDom();

    const images = surface?.querySelectorAll('img.doc-image') ?? [];
    const image = images[images.length - 1];

    if (image) {
        fitImageToPage(image);
        image.addEventListener('load', () => {
            fitImageToPage(image);
            syncFromDom();
        }, { once: true });
        selectImage(image);
        syncFromDom();
    }

    commitHistory();
    imageOpen.value = false;
}

function updateResizeBox() {
    const image = selectedImage.value;
    const surface = activeEditable();

    if (!image || !surface?.contains(image)) {
        resizeBox.left = 0;
        resizeBox.top = 0;
        resizeBox.width = 0;
        resizeBox.height = 0;
        return;
    }

    const editorRect = editor.value.getBoundingClientRect();
    const imageRect = image.getBoundingClientRect();
    const zoom = effectiveZoom.value || 1;

    resizeBox.left = (imageRect.left - editorRect.left) / zoom;
    resizeBox.top = (imageRect.top - editorRect.top) / zoom;
    resizeBox.width = imageRect.width / zoom;
    resizeBox.height = imageRect.height / zoom;
    selectedImageSize.width = Math.round(resizeBox.width);
    selectedImageSize.height = Math.round(resizeBox.height);
}

function selectImage(image) {
    const surface = activeEditable();
    if (!image || !surface?.contains(image)) return;

    surface.querySelectorAll('img.doc-image').forEach((item) => {
        item.classList.remove('is-selected');
    });

    image.classList.add('is-selected');
    selectedImage.value = image;
    selectedImageWrap.value = image.dataset.wrap || 'right';
    nextTick(updateResizeBox);
}

function clearSelectedImage() {
    if (selectedImage.value) selectedImage.value.classList.remove('is-selected');
    selectedImage.value = null;
    resizeBox.width = 0;
    resizeBox.height = 0;
    hideImageAnchorGuide();
}

function applySelectedImageLayout() {
    const image = selectedImage.value;
    if (!image) return;

    const wrap = selectedImageWrap.value;
    image.className = `doc-image doc-image-${wrap} is-selected`;
    image.dataset.wrap = wrap;
    image.style.position = '';
    image.style.left = '';
    image.style.top = '';
    image.style.zIndex = '';
    image.style.transform = '';
    image.style.marginLeft = '';
    image.style.marginRight = '';
    image.style.marginTop = '';
    delete image.dataset.offsetX;
    delete image.dataset.offsetY;

    if (['behind', 'front'].includes(wrap)) {
        const surface = activeEditable();
        const editorRect = surface?.getBoundingClientRect();
        const imageRect = image.getBoundingClientRect();

        if (editorRect) {
            image.style.left = `${Math.max(8, Math.round((imageRect.left - editorRect.left) / effectiveZoom.value))}px`;
            image.style.top = `${Math.max(8, Math.round((imageRect.top - editorRect.top) / effectiveZoom.value))}px`;
        }
    }

    nextTick(updateResizeBox);
    syncFromDom();
    commitHistory();
}

function setSelectedImageWrap(value) {
    selectedImageWrap.value = value;
    applySelectedImageLayout();
}

function resetSelectedImageSize() {
    const image = selectedImage.value;
    if (!image) return;

    fitImageToPage(image);
    syncFromDom();
    commitHistory();
    nextTick(updateResizeBox);
}

function startImageResize(handle, event) {
    if (event.button !== undefined && event.button !== 0) return;

    const image = selectedImage.value;
    if (!image) return;

    event.preventDefault();
    const startX = event.clientX;
    const startY = event.clientY;
    const zoom = effectiveZoom.value || 1;
    const startRect = image.getBoundingClientRect();
    const startWidth = startRect.width / zoom;
    const startHeight = startRect.height / zoom;
    const startLeft = parseFloat(image.style.left) || 0;
    const startTop = parseFloat(image.style.top) || 0;
    const ratio = startWidth / Math.max(1, startHeight);
    const absolute = ['behind', 'front'].includes(image.dataset.wrap);
    const keepRatio = handle.length === 2;

    const onMove = (moveEvent) => {
        const dx = (moveEvent.clientX - startX) / zoom;
        const dy = (moveEvent.clientY - startY) / zoom;
        let width = startWidth;
        let height = startHeight;

        if (handle.includes('e')) width = startWidth + dx;
        if (handle.includes('w')) width = startWidth - dx;
        if (handle.includes('s')) height = startHeight + dy;
        if (handle.includes('n')) height = startHeight - dy;

        width = Math.max(24, Math.min(activeEditable()?.clientWidth ?? width, width));
        height = Math.max(16, height);

        if (keepRatio) {
            if (handle.includes('e') || handle.includes('w')) {
                height = width / ratio;
            } else {
                width = height * ratio;
            }
        }

        image.style.width = `${Math.round(width)}px`;
        image.style.height = `${Math.round(height)}px`;

        if (absolute) {
            image.style.left = `${Math.round(
                handle.includes('w') ? startLeft + (startWidth - width) : startLeft,
            )}px`;
            image.style.top = `${Math.round(
                handle.includes('n') ? startTop + (startHeight - height) : startTop,
            )}px`;
        }

        updateResizeBox();
    };

    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        syncFromDom();
        commitHistory();
        nextTick(updateResizeBox);
    };

    window.addEventListener('pointermove', onMove, { passive: true });
    window.addEventListener('pointerup', onUp);
}

function deleteSelectedImage() {
    if (!selectedImage.value) return;

    selectedImage.value.remove();
    selectedImage.value = null;
    syncFromDom();
    commitHistory();
}

function imageClipboardMarkup(image) {
    const clone = image.cloneNode(true);
    clone.classList.remove('is-selected');
    clone.removeAttribute('style');
    clone.setAttribute('style', image.getAttribute('style') || '');
    clone.setAttribute('contenteditable', 'false');
    clone.setAttribute('draggable', 'false');
    return clone.outerHTML;
}

function imageToPngBlob(image) {
    return new Promise((resolve, reject) => {
        const width = image.naturalWidth || image.width || 0;
        const height = image.naturalHeight || image.height || 0;

        if (!width || !height) {
            reject(new Error('Ukuran gambar tidak tersedia.'));
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const context = canvas.getContext('2d');

        if (!context) {
            reject(new Error('Canvas tidak tersedia.'));
            return;
        }

        try {
            context.drawImage(image, 0, 0, width, height);
            canvas.toBlob((blob) => {
                if (blob) resolve(blob);
                else reject(new Error('Gagal membuat blob gambar.'));
            }, 'image/png');
        } catch (error) {
            reject(error);
        }
    });
}

function copyImageWithExecCommand(html) {
    const holder = document.createElement('div');
    holder.contentEditable = 'true';
    holder.style.cssText = 'position:fixed;left:-10000px;top:0;opacity:0;pointer-events:none;';
    holder.innerHTML = html;
    document.body.appendChild(holder);

    const selection = window.getSelection();
    const previousRange = selection?.rangeCount
        ? selection.getRangeAt(0).cloneRange()
        : savedRange.value?.cloneRange() ?? null;
    const range = document.createRange();
    range.selectNodeContents(holder);

    let copied = false;

    try {
        selection?.removeAllRanges();
        selection?.addRange(range);
        copied = document.execCommand('copy');
    } catch {
        copied = false;
    }

    holder.remove();

    if (previousRange) {
        selection?.removeAllRanges();
        selection?.addRange(previousRange);
    }

    nextTick(updateResizeBox);

    return copied;
}

async function writeImageToClipboard(image) {
    if (!image) return false;

    const html = imageClipboardMarkup(image);
    const text = image.alt || 'Gambar';
    const clipboard = navigator.clipboard;

    if (clipboard?.write && typeof window.ClipboardItem !== 'undefined') {
        try {
            await clipboard.write([
                new ClipboardItem({
                    'text/html': new Blob([html], { type: 'text/html' }),
                    'text/plain': new Blob([text], { type: 'text/plain' }),
                    'image/png': imageToPngBlob(image),
                }),
            ]);
            return true;
        } catch {
            // Coba tanpa bitmap bila browser menolak image/png (mis. gambar lintas-origin).
        }

        try {
            await clipboard.write([
                new ClipboardItem({
                    'text/html': new Blob([html], { type: 'text/html' }),
                    'text/plain': new Blob([text], { type: 'text/plain' }),
                }),
            ]);
            return true;
        } catch {
            // Lanjut ke fallback execCommand.
        }
    }

    return copyImageWithExecCommand(html);
}

async function copySelectedImage() {
    const image = selectedImage.value;
    if (!image || !activeEditable()?.contains(image)) return false;

    const copied = await writeImageToClipboard(image);
    closeHandleMenu();
    return copied;
}

async function cutSelectedImage() {
    const image = selectedImage.value;
    if (!image || !activeEditable()?.contains(image)) return false;

    const copied = await writeImageToClipboard(image);
    if (copied) {
        deleteSelectedImage();
    }
    closeHandleMenu();
    return copied;
}

function onEditorInput() {
    if (!editor.value) return;

    wrapLooseInlineContent();
    syncFromDom();
    scheduleAutoPaginate();
}

function imagesAtPoint(clientX, clientY) {
    const surface = activeEditable();
    if (!surface || typeof document === 'undefined') return [];

    return document
        .elementsFromPoint(clientX, clientY)
        .filter(
            (element) =>
                element instanceof HTMLImageElement &&
                element.classList.contains('doc-image') &&
                surface.contains(element),
        );
}

function imageAtPoint(clientX, clientY, cycle = false) {
    const images = imagesAtPoint(clientX, clientY);

    if (!images.length) return null;
    if (!cycle || images.length === 1) return images[0];

    const selectedIndex = images.indexOf(selectedImage.value);
    return selectedIndex >= 0 ? images[(selectedIndex + 1) % images.length] : images[0];
}

function onEditorClick(event) {
    if (activeBand.value) return;

    if (suppressImageClick) {
        suppressImageClick = false;
        event.preventDefault();
        return;
    }

    if (suppressCellClick) {
        suppressCellClick = false;
        event.preventDefault();
        return;
    }

    if (event.altKey) {
        const behindImage = imageAtPoint(event.clientX, event.clientY, true);

        if (behindImage) {
            event.preventDefault();
            event.stopPropagation();
            clearSelectedImage();
            activeTable.value = null;
            activeTableCell.value = null;
            tableHandles.columns = [];
            tableHandles.rows = [];
            selectImage(behindImage);
            return;
        }
    }

    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    const image = target?.closest('img.doc-image');

    if (image && editor.value?.contains(image)) {
        clearCellSelection();
        selectImage(image);
        return;
    }

    if (!target?.closest('table.doc-table')) {
        clearCellSelection();
        activeTable.value = null;
        activeTableCell.value = null;
        tableHandles.columns = [];
        tableHandles.rows = [];
    }

    clearSelectedImage();
}

function caretRangeAtPoint(clientX, clientY) {
    try {
        if (document.caretRangeFromPoint) {
            const range = document.caretRangeFromPoint(clientX, clientY);
            if (range) return range;
        }

        if (document.caretPositionFromPoint) {
            const position = document.caretPositionFromPoint(clientX, clientY);
            if (!position?.offsetNode) return null;

            const range = document.createRange();
            range.setStart(position.offsetNode, position.offset);
            range.collapse(true);
            return range;
        }
    } catch {
        // Titik di luar area teks.
    }

    return null;
}

function imageAnchorRangeAtPoint(clientX, clientY) {
    const surface = activeEditable();
    if (!surface) return null;

    const range = caretRangeAtPoint(clientX, clientY);
    if (!range || !surface.contains(range.startContainer)) return null;

    const container = range.startContainer;
    const element = container.nodeType === 1 ? container : container.parentElement;
    if (!element || element.closest('img.doc-image, .image-resizer, .doc-page-break')) {
        return null;
    }

    return range;
}

function hideImageAnchorGuide() {
    imageAnchorGuide.visible = false;
}

function updateImageAnchorGuide(range) {
    const source = editor.value;
    const paper = source?.closest('.paper');
    if (!source || !paper || !range) {
        hideImageAnchorGuide();
        return;
    }

    const rect = measureCaretRect(range);
    if (!rect || (!rect.width && !rect.height)) {
        hideImageAnchorGuide();
        return;
    }

    const paperRect = paper.getBoundingClientRect();
    const zoom = effectiveZoom.value || 1;
    imageAnchorGuide.left = (rect.left - paperRect.left) / zoom;
    imageAnchorGuide.top = (rect.top - paperRect.top) / zoom;
    imageAnchorGuide.height = Math.max(18, rect.height / zoom);
    imageAnchorGuide.visible = true;
}

function resetImagePositionStyles(image) {
    if (!image) return;

    image.style.marginLeft = '';
    image.style.marginRight = '';
    image.style.marginTop = '';
    image.style.transform = '';
    delete image.dataset.offsetX;
    delete image.dataset.offsetY;
}

function moveImageToAnchor(image, range) {
    const surface = activeEditable();
    if (!image || !range || !surface || !surface.contains(range.startContainer)) {
        return false;
    }

    const container = range.startContainer;
    const element = container.nodeType === 1 ? container : container.parentElement;
    if (!element || element === image || element.closest('img.doc-image') === image) {
        return false;
    }

    const oldParent = image.parentElement;
    const offset =
        container.nodeType === 3
            ? Math.min(Math.max(0, range.startOffset), container.textContent.length)
            : Math.min(Math.max(0, range.startOffset), container.childNodes.length);

    resetImagePositionStyles(image);

    if (container.nodeType === 3) {
        if (offset <= 0) {
            container.parentNode.insertBefore(image, container);
        } else if (offset >= container.textContent.length) {
            container.parentNode.insertBefore(image, container.nextSibling);
        } else {
            const tail = container.splitText(offset);
            container.parentNode.insertBefore(image, tail);
        }
    } else {
        container.insertBefore(image, container.childNodes[offset] ?? null);
    }

    if (
        oldParent &&
        oldParent !== image.parentElement &&
        oldParent.tagName === 'P' &&
        !oldParent.textContent.trim() &&
        !oldParent.querySelector('img, table, hr, br, svg')
    ) {
        oldParent.remove();
    }

    const selection = window.getSelection();
    if (selection) {
        const after = document.createRange();
        after.setStartAfter(image);
        after.collapse(true);
        selection.removeAllRanges();
        selection.addRange(after);
    }

    return true;
}

function startImageDrag(image, event) {
    if (!image) return;

    const surface = activeEditable();
    if (!surface?.contains(image)) return;

    const absolute = ['behind', 'front'].includes(image.dataset.wrap);
    const startX = event.clientX;
    const startY = event.clientY;
    const zoom = effectiveZoom.value || 1;
    const startLeft = parseFloat(image.style.left) || 0;
    const startTop = parseFloat(image.style.top) || 0;
    let moved = false;

    if (absolute) {
        const onMove = (moveEvent) => {
            const dx = (moveEvent.clientX - startX) / zoom;
            const dy = (moveEvent.clientY - startY) / zoom;

            if (Math.abs(dx) > 1 || Math.abs(dy) > 1) moved = true;

            const maxLeft = Math.max(0, surface.clientWidth - image.offsetWidth);
            const maxTop = Math.max(0, surface.scrollHeight - image.offsetHeight);

            image.style.left = `${Math.round(Math.min(maxLeft, Math.max(0, startLeft + dx)))}px`;
            image.style.top = `${Math.round(Math.min(maxTop, Math.max(0, startTop + dy)))}px`;
            updateResizeBox();
        };

        const onUp = () => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
            window.removeEventListener('pointercancel', onUp);

            if (moved) {
                syncFromDom();
                commitHistory();
            }
            nextTick(updateResizeBox);
        };

        window.addEventListener('pointermove', onMove, { passive: true });
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onUp);
        return;
    }

    let anchorRange = null;

    image.classList.add('is-anchor-dragging');

    const updateAnchor = (clientX, clientY) => {
        anchorRange = imageAnchorRangeAtPoint(clientX, clientY);

        if (anchorRange) updateImageAnchorGuide(anchorRange);
        else hideImageAnchorGuide();
    };

    updateAnchor(event.clientX, event.clientY);

    const onMove = (moveEvent) => {
        const dx = (moveEvent.clientX - startX) / zoom;
        const dy = (moveEvent.clientY - startY) / zoom;

        if (Math.abs(dx) > 1 || Math.abs(dy) > 1) moved = true;
        updateAnchor(moveEvent.clientX, moveEvent.clientY);
    };

    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onUp);

        image.classList.remove('is-anchor-dragging');
        hideImageAnchorGuide();
        suppressImageClick = true;
        setTimeout(() => {
            suppressImageClick = false;
        }, 0);

        if (moved && anchorRange && moveImageToAnchor(image, anchorRange)) {
            selectImage(image);
            syncFromDom();
            commitHistory();
        }

        nextTick(updateResizeBox);
    };

    window.addEventListener('pointermove', onMove, { passive: true });
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onUp);
}

function onEditorPointerDown(event) {
    if (activeBand.value) return;

    if (event.altKey) return;

    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    const image = target?.closest('img.doc-image');
    const surface = activeEditable();

    if (!image || !surface?.contains(image)) {
        startTableCellPointer(event);
        return;
    }

    if (event.button !== undefined && event.button !== 0) return;

    event.preventDefault();
    selectImage(image);
    startImageDrag(image, event);
}

function toggleTablePanel() {
    rememberSelection();
    const next = !tableOpen.value;
    closePanels('table');
    tableOpen.value = next;
}

function insertTable() {
    const rows = Math.min(12, Math.max(1, Number(tableDraft.rows) || 3));
    const cols = Math.min(8, Math.max(1, Number(tableDraft.cols) || 3));
    const emptyCell = '<br>';

    let html = '<table class="doc-table" style="width:100%">';

    if (tableDraft.header) {
        html += '<thead><tr>';
        for (let col = 0; col < cols; col += 1) html += `<th>${emptyCell}</th>`;
        html += '</tr></thead>';
    }

    html += '<tbody>';
    for (let row = 0; row < rows; row += 1) {
        html += '<tr>';
        for (let col = 0; col < cols; col += 1) html += `<td>${emptyCell}</td>`;
        html += '</tr>';
    }
    html += '</tbody></table>';
    if (!activeBand.value) html += '<p><br></p>';

    prepareSelection();
    const surface = activeEditable();
    surface?.focus();
    document.execCommand('insertHTML', false, html);
    if (!activeBand.value) normalizeDocument();
    const tables = surface?.querySelectorAll('table.doc-table') ?? [];
    const table = tables[tables.length - 1];

    if (activeBand.value && table) {
        let next = table.nextElementSibling;
        while (next?.tagName === 'P' && !next.textContent.trim()) {
            const following = next.nextElementSibling;
            next.remove();
            next = following;
        }
    }

    syncFromDom();
    tableOpen.value = false;

    const cell = table?.querySelector('th, td');
    if (cell) focusCell(cell);
    commitHistory();
}

function cellFromSelection() {
    const surface = activeEditable();
    const selection = window.getSelection();
    if (!selection?.rangeCount || !surface) return null;

    const node = selection.anchorNode;
    const element = node?.nodeType === 1 ? node : node?.parentElement;
    const cell = element?.closest('td, th');

    return cell && surface.contains(cell) ? cell : null;
}

function currentEditorRange() {
    const surface = activeEditable();
    if (!surface || typeof window === 'undefined') return null;

    const selection = window.getSelection();
    const activeElement = document.activeElement;
    const editorHasFocus =
        activeElement === surface || !!surface.contains(activeElement);
    let liveRange = null;

    if (selection?.rangeCount) {
        const range = selection.getRangeAt(0);
        if (isInsideActiveEditable(range.commonAncestorContainer)) liveRange = range;
    }

    if (liveRange && editorHasFocus) return liveRange;

    const saved = savedRange.value;
    if (saved && isInsideActiveEditable(saved.commonAncestorContainer)) return saved;

    return liveRange;
}

function cellFromRange(range) {
    if (!range) return null;

    const candidates = [range.commonAncestorContainer, range.startContainer, range.endContainer];
    for (const candidate of candidates) {
        const element = candidate?.nodeType === 1 ? candidate : candidate?.parentElement;
        const cell = element?.closest('td, th');
        if (cell) return cell;
    }

    return null;
}

function tableCellsInRange(table, range) {
    if (!table || !range) return [];

    return [...table.querySelectorAll('th, td')].filter((cell) => {
        if (cell.closest('table.doc-table') !== table) return false;

        try {
            return range.intersectsNode(cell);
        } catch {
            return false;
        }
    });
}

function cellAtPoint(clientX, clientY) {
    const surface = activeEditable();
    if (typeof document === 'undefined' || !surface) return null;

    const element = document.elementFromPoint(clientX, clientY);
    const cell = element?.closest?.('td, th');

    return cell && surface.contains(cell) ? cell : null;
}

function tableCellRange(anchor, current) {
    const table = anchor?.closest('table.doc-table');
    if (!table || !current || current.closest('table.doc-table') !== table) return [];

    const rows = [...table.rows];
    const anchorRow = anchor.parentElement;
    const currentRow = current.parentElement;
    const anchorRowIndex = rows.indexOf(anchorRow);
    const currentRowIndex = rows.indexOf(currentRow);
    const anchorColumn = [...anchorRow.cells].indexOf(anchor);
    const currentColumn = [...currentRow.cells].indexOf(current);

    if ([anchorRowIndex, currentRowIndex, anchorColumn, currentColumn].includes(-1)) {
        return [anchor, current];
    }

    const firstRow = Math.min(anchorRowIndex, currentRowIndex);
    const lastRow = Math.max(anchorRowIndex, currentRowIndex);
    const firstColumn = Math.min(anchorColumn, currentColumn);
    const lastColumn = Math.max(anchorColumn, currentColumn);
    const cells = [];

    rows.slice(firstRow, lastRow + 1).forEach((row) => {
        [...row.cells].forEach((cell, index) => {
            if (index >= firstColumn && index <= lastColumn) cells.push(cell);
        });
    });

    return cells;
}

function clearCellSelection() {
    activeEditable()
        ?.querySelectorAll('.doc-table th.is-cell-selected, .doc-table td.is-cell-selected')
        .forEach((cell) => cell.classList.remove('is-cell-selected'));
    activeEditable()
        ?.querySelectorAll('.doc-table th.is-active-cell, .doc-table td.is-active-cell')
        .forEach((cell) => cell.classList.remove('is-active-cell'));
    cellSelectionCells = [];
    cellSelectionAnchor = null;
    cellSelectionCount.value = 0;
}

function setTableCellSelection(cells, anchor) {
    clearCellSelection();
    cellSelectionAnchor = anchor;
    cellSelectionCells = cells;
    cellSelectionCount.value = cells.length;

    cells.forEach((cell) => cell.classList.add('is-cell-selected'));

    if (anchor && activeEditable()?.contains(anchor)) {
        activeTableCell.value = anchor;
        activeTable.value = anchor.closest('table.doc-table');
        highlightActiveCell(anchor);
        nextTick(updateTableHandles);
    }
}

function highlightActiveCell(cell) {
    activeEditable()
        ?.querySelectorAll('.doc-table th, .doc-table td')
        .forEach((item) => item.classList.remove('is-active-cell'));

    if (cell && activeEditable()?.contains(cell)) cell.classList.add('is-active-cell');
}

function startTableCellPointer(event) {
    if (event.button !== 0) return;

    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    const cell = target?.closest('td, th');
    if (!cell || !activeEditable()?.contains(cell)) return;

    if (event.shiftKey) {
        const anchor = cellSelectionAnchor ?? activeTableCell.value;
        if (anchor && anchor.closest('table.doc-table') === cell.closest('table.doc-table')) {
            event.preventDefault();
            event.stopPropagation();
            setTableCellSelection(tableCellRange(anchor, cell), anchor);
            suppressCellClick = true;
            setTimeout(() => {
                suppressCellClick = false;
            }, 0);
            return;
        }
    }

    clearCellSelection();
    cellSelectionAnchor = cell;

    let dragging = false;
    const onSelectStart = (selectEvent) => {
        if (dragging) selectEvent.preventDefault();
    };
    const onMove = (moveEvent) => {
        if ((moveEvent.buttons & 1) === 0) return;

        const hover = cellAtPoint(moveEvent.clientX, moveEvent.clientY);
        if (!hover || hover === cell || hover.closest('table.doc-table') !== cell.closest('table.doc-table')) {
            return;
        }

        if (!dragging) {
            dragging = true;
            window.getSelection()?.removeAllRanges();
            document.addEventListener('selectstart', onSelectStart, true);
        }

        setTableCellSelection(tableCellRange(cell, hover), cell);
    };
    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        document.removeEventListener('selectstart', onSelectStart, true);

        if (dragging) {
            suppressCellClick = true;
            setTimeout(() => {
                suppressCellClick = false;
            }, 0);
        }
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
}

function refreshTableContext() {
    const cell = cellFromSelection();
    if (cell) {
        const table = cell.closest('table.doc-table');
        const range = currentEditorRange();
        const selectedCells = tableCellsInRange(table, range);

        if (selectedCells.length > 1) {
            setTableCellSelection(selectedCells, cell);
            nextTick(updateTableHandles);
            return;
        }

        activeTableCell.value = cell;
        activeTable.value = table;
        nextTick(updateTableHandles);
        return;
    }

    if (activeTable.value && !activeEditable()?.contains(activeTable.value)) {
        activeTable.value = null;
        activeTableCell.value = null;
        tableHandles.columns = [];
        tableHandles.rows = [];
    }
}

function focusCell(cell) {
    if (!cell) return;

    const surface = cell.closest('.doc-page-band') ?? editor.value;
    const range = document.createRange();
    range.selectNodeContents(cell);
    range.collapse(false);
    const selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
    surface?.focus();
    activeTableCell.value = cell;
    activeTable.value = cell.closest('table.doc-table');
    nextTick(updateTableHandles);
}

function ensureTableColgroup(table) {
    const firstRow = table.rows[0];
    const columnCount = firstRow
        ? [...firstRow.cells].reduce((total, cell) => total + Math.max(1, cell.colSpan || 1), 0)
        : 0;
    let colgroup = [...table.children].find((child) => child.tagName === 'COLGROUP');

    if (!colgroup) {
        colgroup = document.createElement('colgroup');
        table.insertBefore(colgroup, table.firstChild);
    }

    while (colgroup.children.length < columnCount) {
        colgroup.appendChild(document.createElement('col'));
    }

    while (colgroup.children.length > columnCount) {
        colgroup.lastElementChild.remove();
    }

    return colgroup;
}

function freezeTableColumnWidths(table) {
    const firstRow = table?.rows[0];
    if (!firstRow) return;

    const existingColgroup = [...table.children].find((child) => child.tagName === 'COLGROUP');
    if (existingColgroup) return;

    const zoom = effectiveZoom.value || 1;
    const widths = [];

    [...firstRow.cells].forEach((cell) => {
        const width = cell.getBoundingClientRect().width / zoom;
        const span = Math.max(1, cell.colSpan || 1);

        for (let index = 0; index < span; index += 1) widths.push(width / span);
    });

    if (!widths.length) return;

    const colgroup = ensureTableColgroup(table);
    widths.forEach((width, index) => {
        if (colgroup.children[index]) {
            colgroup.children[index].style.width = `${Math.round(width)}px`;
        }
    });
    table.style.tableLayout = 'fixed';
    table.style.width = `${Math.round(widths.reduce((sum, width) => sum + width, 0))}px`;
}

function tableGridWidths(table) {
    const firstRow = table?.rows[0];
    if (!firstRow) return [];

    const zoom = effectiveZoom.value || 1;
    const columnCount = [...firstRow.cells].reduce(
        (total, cell) => total + Math.max(1, cell.colSpan || 1),
        0,
    );
    const colgroup = [...table.children].find((child) => child.tagName === 'COLGROUP');
    const colWidths = colgroup
        ? [...colgroup.children]
              .map((col) => {
                  const inlineWidth = col.style.width;
                  const width = inlineWidth.endsWith('px')
                      ? Number.parseFloat(inlineWidth)
                      : Number.parseFloat(getComputedStyle(col).width);

                  return Number.isFinite(width) ? width : 0;
              })
              .filter((width) => width > 0)
        : [];

    if (colWidths.length === columnCount && colWidths.length) return colWidths;

    const sampleRow =
        [...table.rows].find(
            (row) =>
                [...row.cells].length === columnCount &&
                [...row.cells].every((cell) => (cell.colSpan || 1) === 1),
        ) ?? firstRow;
    const fallback = [];

    [...sampleRow.cells].forEach((cell) => {
        const span = Math.max(1, cell.colSpan || 1);
        const width = cell.getBoundingClientRect().width / zoom;

        for (let column = 0; column < span; column += 1) fallback.push(width / span);
    });

    return fallback;
}

function updateTableHandles() {
    const table = activeTable.value;
    const surface = activeEditable();

    if (!table || !surface?.contains(table)) {
        tableHandles.columns = [];
        tableHandles.rows = [];
        return;
    }

    const editorRect = editor.value.getBoundingClientRect();
    const tableRect = table.getBoundingClientRect();
    const zoom = effectiveZoom.value || 1;
    const gridWidths = tableGridWidths(table);

    let columnLeft = (tableRect.left - editorRect.left) / zoom;
    const columnEdges = gridWidths.map((width) => {
        columnLeft += width;
        return columnLeft;
    });

    tableHandles.columns = [];
    [...table.rows].forEach((row, rowIndex) => {
        const rowRect = row.getBoundingClientRect();
        let cursor = 0;

        [...row.cells].forEach((cell) => {
            const span = Math.max(1, cell.colSpan || 1);
            const boundary = cursor + span - 1;
            const edge = columnEdges[boundary];

            if (edge !== undefined) {
                tableHandles.columns.push({
                    key: `column-${boundary}-${rowIndex}`,
                    index: boundary,
                    left: edge,
                    top: (rowRect.top - editorRect.top) / zoom,
                    height: rowRect.height / zoom,
                });
            }

            cursor += span;
        });
    });

    tableHandles.rows = [...table.rows].map((row, index) => {
        const rowRect = row.getBoundingClientRect();

        return {
            key: `row-${index}`,
            index,
            left: (tableRect.left - editorRect.left) / zoom,
            top: (rowRect.bottom - editorRect.top) / zoom,
            width: tableRect.width / zoom,
        };
    });
}

function startTableColumnResize(columnIndex, event) {
    if (event.button !== undefined && event.button !== 0) return;

    const table = activeTable.value;
    const firstRow = table?.rows[0];
    if (!table || !firstRow) return;

    event.preventDefault();

    const startX = event.clientX;
    const zoom = effectiveZoom.value || 1;
    const colgroup = ensureTableColgroup(table);
    const widths = tableGridWidths(table);

    const startColumn = columnIndex;
    if (widths[startColumn] === undefined) return;

    const startLastColumnWidth = widths[startColumn];

    table.style.tableLayout = 'fixed';
    table.style.width = `${Math.round(widths.reduce((sum, width) => sum + width, 0))}px`;
    widths.forEach((width, index) => {
        if (colgroup.children[index]) {
            colgroup.children[index].style.width = `${Math.round(width)}px`;
        }
    });

    const onMove = (moveEvent) => {
        const delta = (moveEvent.clientX - startX) / zoom;
        const minWidth = 0;
        const lastIndex = widths.length - 1;
        let nextWidth = Math.max(minWidth, startLastColumnWidth + delta);

        if (startColumn < lastIndex) {
            const maxWidth = startLastColumnWidth + widths[startColumn + 1] - minWidth;
            nextWidth = Math.min(nextWidth, maxWidth);
            colgroup.children[startColumn].style.width = `${Math.round(nextWidth)}px`;
            colgroup.children[startColumn + 1].style.width = `${Math.round(
                widths[startColumn + 1] - (nextWidth - startLastColumnWidth),
            )}px`;
        } else {
            const availableWidth = Math.max(240, activeEditable()?.clientWidth ?? 240);
            const otherWidth = widths
                .slice(0, startColumn)
                .reduce((sum, width) => sum + width, 0);
            nextWidth = Math.min(nextWidth, availableWidth - otherWidth);
            colgroup.children[startColumn].style.width = `${Math.round(nextWidth)}px`;
            table.style.width = `${Math.round(
                Math.min(availableWidth, otherWidth + nextWidth),
            )}px`;
        }

        updateTableHandles();
    };

    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        syncFromDom();
        commitHistory();
        nextTick(updateTableHandles);
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
}

function startTableRowResize(index, event) {
    if (event.button !== undefined && event.button !== 0) return;

    const table = activeTable.value;
    const row = table?.rows[index];
    if (!table || !row) return;

    event.preventDefault();

    const startY = event.clientY;
    const zoom = effectiveZoom.value || 1;
    const startHeight = row.getBoundingClientRect().height / zoom;

    const onMove = (moveEvent) => {
        const delta = (moveEvent.clientY - startY) / zoom;
        row.style.height = `${Math.round(Math.max(1, startHeight + delta))}px`;
        updateTableHandles();
    };

    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        syncFromDom();
        commitHistory();
        nextTick(updateTableHandles);
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
}

function tableTargetCells() {
    const range = currentEditorRange();
    const selectedCell = cellFromRange(range) ?? cellFromSelection() ?? activeTableCell.value;
    const table = selectedCell?.closest('table.doc-table') ?? activeTable.value;
    if (!table) return [];

    if (tableScope.value === 'table') {
        return [...table.querySelectorAll('th, td')].filter(
            (cell) => cell.closest('table.doc-table') === table,
        );
    }

    const explicitlySelected = cellSelectionCells.filter((cell) => table.contains(cell));
    if (explicitlySelected.length) return explicitlySelected;

    const cells = tableCellsInRange(table, range);
    if (cells.length) return cells;

    return selectedCell && table.contains(selectedCell) ? [selectedCell] : [];
}

function syncTableCellStyle(cell = activeTableCell.value) {
    if (!cell) return;

    const padding = parseFloat(cell.style.paddingTop || cell.style.padding || '6');
    const lineHeight = cell.style.lineHeight;
    const paragraph = paragraphBlocksInCell(cell)[0] ?? cell;

    tableCellStyle.textAlign = paragraph.style.textAlign || 'left';
    tableCellStyle.verticalAlign = cell.style.verticalAlign || 'top';
    tableCellStyle.padding = String(Number.isFinite(padding) ? padding : 6);
    tableCellStyle.lineHeight = ['1', '1.15', '1.5', '1.75', '2'].includes(lineHeight)
        ? lineHeight
        : 'default';
}

function applyTableCellPadding() {
    const cells = tableTargetCells();
    if (!cells.length) return;

    const padding = Math.max(0, Math.min(48, Number(tableCellStyle.padding) || 0));
    tableCellStyle.padding = String(padding);

    cells.forEach((cell) => {
        cell.style.padding = `${padding}px`;
    });

    syncFromDom();
    commitHistory();
    nextTick(updateTableHandles);
}

function setTableCellTextAlign(value) {
    const cells = tableTargetCells();
    if (!cells.length) return;

    const alignAll = tableScope.value === 'table' || cellSelectionCells.length > 1;
    let blocks = [];

    cells.forEach((cell) => {
        cell.style.removeProperty('text-align');
        cell.removeAttribute('align');
        if (alignAll) blocks.push(...ensureCellParagraphs(cell));
    });

    if (!alignAll) {
        const range = currentEditorRange();
        let selected = range
            ? paragraphBlocksForRange(range).filter(
                  (block) =>
                      !['TD', 'TH'].includes(block.tagName) &&
                      cells.some((cell) => cell.contains(block)),
              )
            : [];

        if (!selected.length) {
            const activeCell =
                activeTableCell.value && cells.includes(activeTableCell.value)
                    ? activeTableCell.value
                    : cells[0];
            const cellBlocks = ensureCellParagraphs(activeCell);
            const rangeBlock = range ? blockFromNode(range.commonAncestorContainer) : null;

            selected = cellBlocks.includes(rangeBlock)
                ? [rangeBlock]
                : cellBlocks.slice(0, 1);
        }

        blocks = selected;
    }

    if (!blocks.length) return;

    tableCellStyle.textAlign = value;
    blocks.forEach((block) => {
        block.style.textAlign = value;
        block.removeAttribute('align');
    });

    setToolbarAlignment(value);

    syncFromDom();
    commitHistory();
    nextTick(updateTableHandles);
}

function setTableCellVerticalAlign(value) {
    const cells = tableTargetCells();
    if (!cells.length) return;

    tableCellStyle.verticalAlign = value;
    cells.forEach((cell) => {
        cell.style.verticalAlign = value;
    });

    syncFromDom();
    commitHistory();
    nextTick(updateTableHandles);
}

function setTableCellLineHeight(value) {
    const cells = tableTargetCells();
    if (!cells.length) return;

    tableCellStyle.lineHeight = value;
    cells.forEach((cell) => {
        if (value === 'default') {
            cell.style.removeProperty('line-height');
        } else {
            cell.style.lineHeight = value;
        }
    });

    syncFromDom();
    commitHistory();
    nextTick(updateTableHandles);
}

function toggleTableBorderSide(side) {
    tableStyle.borderSides[side] = !tableStyle.borderSides[side];
    applyTableBorder();
}

function applyTableBorder() {
    const table = activeTable.value;
    if (!table) return;

    const cells = tableTargetCells();
    if (!cells.length) return;

    const sides = [
        ['top', 'Top'],
        ['right', 'Right'],
        ['bottom', 'Bottom'],
        ['left', 'Left'],
    ];
    const border = `${tableStyle.borderWidth}px ${tableStyle.borderStyle} ${tableStyle.borderColor}`;

    table.style.border = 'none';
    cells.forEach((cell) => {
        cell.style.border = '';
        sides.forEach(([key, cssSide]) => {
            const width =
                tableStyle.borderStyle === 'none' || !tableStyle.borderSides[key]
                    ? 'none'
                    : border;
            cell.style[`border${cssSide}`] = width;
        });
    });

    syncFromDom();
    commitHistory();
    nextTick(updateTableHandles);
}

function applyTableCellFill() {
    const cells = tableTargetCells();
    if (!cells.length) return;

    cells.forEach((cell) => {
        cell.style.backgroundColor = tableStyle.fillColor;
    });
    syncFromDom();
    commitHistory();
}

function setTableBorderColor(value) {
    tableStyle.borderColor = value;
    applyTableBorder();
}

function setTableFillColor(value) {
    tableStyle.fillColor = value;

    if (value === 'transparent') {
        const cells = tableTargetCells();
        cells.forEach((cell) => {
            cell.style.backgroundColor = 'transparent';
        });

        const table = activeTable.value;
        if (table && tableScope.value === 'table') {
            table.style.backgroundColor = 'transparent';
        }

        syncFromDom();
        commitHistory();
        return;
    }

    applyTableCellFill();
}

function setTableFillTransparent() {
    const table = activeTable.value ?? activeTableCell.value?.closest('table.doc-table') ?? null;
    tableStyle.fillColor = 'transparent';

    if (table) {
        table.style.backgroundColor = 'transparent';
        table.querySelectorAll('th, td').forEach((cell) => {
            cell.style.backgroundColor = 'transparent';
        });
    }

    syncFromDom();
    commitHistory();
}

function applyTableFillAll() {
    const table = activeTable.value ?? activeTableCell.value?.closest('table.doc-table') ?? null;
    if (!table) return;

    table.style.backgroundColor = tableStyle.fillColor;
    table.querySelectorAll('th, td').forEach((cell) => {
        cell.style.backgroundColor = tableStyle.fillColor;
    });
    syncFromDom();
    commitHistory();
}

function fitTableRowHeights() {
    const cells = tableTargetCells();
    let rows = [...new Set(cells.map((cell) => cell.parentElement).filter(Boolean))];

    if (!rows.length && activeTable.value) rows = [...activeTable.value.rows];

    rows.forEach((row) => {
        row.style.removeProperty('height');
        row.removeAttribute('height');
    });

    syncFromDom();
    commitHistory();
    nextTick(updateTableHandles);
}

function fitTableRowHeight(index) {
    const row = activeTable.value?.rows[index];
    if (!row) return;

    row.style.removeProperty('height');
    row.removeAttribute('height');
    syncFromDom();
    commitHistory();
    nextTick(updateTableHandles);
}

function selectedCellsForMerge() {
    const range = currentEditorRange();
    const selectedCell = cellFromRange(range) ?? cellFromSelection() ?? activeTableCell.value;
    const table = selectedCell?.closest('table.doc-table') ?? activeTable.value;
    if (!table) return [];

    const explicitlySelected = cellSelectionCells.filter((cell) => table.contains(cell));
    if (explicitlySelected.length > 1) return explicitlySelected;

    const rangeCells = tableCellsInRange(table, range);
    return rangeCells.length > 1 ? rangeCells : [];
}

function mergeSelectedTableCells() {
    const cells = selectedCellsForMerge();
    if (cells.length < 2) return;

    const table = cells[0].closest('table.doc-table');
    if (!table) return;

    const rows = [...table.rows];
    const positions = cells
        .map((cell) => ({
            cell,
            row: rows.indexOf(cell.parentElement),
            column: [...cell.parentElement.cells].indexOf(cell),
        }))
        .filter((item) => item.row >= 0 && item.column >= 0);

    if (positions.length < 2) return;

    const firstRow = Math.min(...positions.map((item) => item.row));
    const lastRow = Math.max(...positions.map((item) => item.row));
    const firstColumn = Math.min(...positions.map((item) => item.column));
    const lastColumn = Math.max(...positions.map((item) => item.column));
    const rectangle = [];

    rows.slice(firstRow, lastRow + 1).forEach((row) => {
        [...row.cells].forEach((cell, column) => {
            if (column >= firstColumn && column <= lastColumn) rectangle.push(cell);
        });
    });

    const anchor = positions.find(
        (item) => item.row === firstRow && item.column === firstColumn,
    )?.cell ?? cells[0];

    if (!anchor || rectangle.length < 2) return;

    const content = rectangle
        .map((cell) => cell.innerHTML.trim())
        .filter(Boolean)
        .join('<br>');

    freezeTableColumnWidths(table);

    anchor.colSpan = lastColumn - firstColumn + 1;
    anchor.rowSpan = lastRow - firstRow + 1;
    anchor.innerHTML = content || '<br>';

    window.getSelection()?.removeAllRanges();

    rectangle.forEach((cell) => {
        if (cell !== anchor) cell.remove();
    });

    rows.forEach((row) => {
        if (!row.cells.length) row.remove();
    });

    clearCellSelection();
    activeTableCell.value = anchor;
    activeTable.value = table;
    highlightActiveCell(anchor);
    syncFromDom();
    commitHistory();
    nextTick(() => {
        updateTableHandles();
        focusCell(anchor);
    });
}

const handleMenuTitle = computed(() => {
    if (handleMenu.kind === 'column') return `Kolom ${handleMenu.index + 1}`;
    if (handleMenu.kind === 'row') return `Baris ${handleMenu.index + 1}`;
    if (handleMenu.kind === 'cell') return 'Sel tabel';
    if (handleMenu.kind === 'selection') return 'Teks';
    if (handleMenu.kind === 'general') return 'Dokumen';
    if (handleMenu.kind === 'ruler') {
        return handleMenu.side === 'left' ? 'Margin kiri' : 'Margin kanan';
    }

    return 'Gambar';
});

function anchorMenu(event) {
    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    menuAnchor =
        target?.closest('.paper, .ruler') ??
        editor.value?.closest('.paper') ??
        null;

    if (!menuAnchor) return;

    const rect = menuAnchor.getBoundingClientRect();
    const zoom = effectiveZoom.value || 1;
    menuAnchorX = (event.clientX - rect.left) / zoom;
    menuAnchorY = (event.clientY - rect.top) / zoom;
}

function positionHandleMenu() {
    if (!menuAnchor?.isConnected) {
        if (handleMenu.open) closeHandleMenu();
        return;
    }

    const width = 224;
    const height = handleMenu.kind === 'selection' ? 320 : 240;
    const zoom = effectiveZoom.value || 1;
    const rect = menuAnchor.getBoundingClientRect();
    const anchorX = rect.left + menuAnchorX * zoom;
    const anchorY = rect.top + menuAnchorY * zoom;

    handleMenu.x = Math.max(12, Math.min(anchorX, window.innerWidth - width - 12));
    handleMenu.y = Math.max(12, Math.min(anchorY, window.innerHeight - height - 12));
    handleMenu.open = true;
}

function repositionHandleMenu() {
    if (handleMenu.open) positionHandleMenu();
}

function openHandleMenu(kind, index, event) {
    event.preventDefault();
    event.stopPropagation();

    resetMenuImageBehind();
    handleMenu.kind = kind;
    handleMenu.index = typeof index === 'number' ? index : 0;
    handleMenu.side = typeof index === 'string' ? index : '';
    anchorMenu(event);
    positionHandleMenu();
}

function resetMenuImageBehind() {
    menuImageBehind = null;
    handleMenu.hasImageBehind = false;
}

function selectImageBehindFromMenu() {
    const image = menuImageBehind;
    const surface = activeEditable();

    if (!image || !surface?.contains(image)) {
        closeHandleMenu();
        return;
    }

    clearSelectedImage();
    activeTable.value = null;
    activeTableCell.value = null;
    tableHandles.columns = [];
    tableHandles.rows = [];
    selectImage(image);
    handleMenu.kind = 'image';
    handleMenu.index = 0;
    handleMenu.side = '';
    resetMenuImageBehind();
    positionHandleMenu();
}

function onPaperContextMenu(event) {
    event.preventDefault();
    event.stopPropagation();

    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    if (!target) return;

    const surface = activeEditable();
    closePanels();
    rememberSelection();
    clearCellSelection();
    resetMenuImageBehind();
    anchorMenu(event);

    const image = target.closest('img.doc-image');
    if (image && surface?.contains(image)) {
        clearSelectedImage();
        activeTable.value = null;
        activeTableCell.value = null;
        tableHandles.columns = [];
        tableHandles.rows = [];
        selectImage(image);
        handleMenu.kind = 'image';
        handleMenu.index = 0;
        handleMenu.side = '';
        positionHandleMenu();
        return;
    }

    const behindImage = imageAtPoint(event.clientX, event.clientY);
    if (behindImage) {
        menuImageBehind = behindImage;
        handleMenu.hasImageBehind = true;
    }

    const cell = target.closest('td, th');
    if (cell && surface?.contains(cell)) {
        clearSelectedImage();
        activeTableCell.value = cell;
        activeTable.value = cell.closest('table.doc-table');
        nextTick(updateTableHandles);
        handleMenu.kind = 'cell';
        handleMenu.index = 0;
        handleMenu.side = '';
        positionHandleMenu();
        return;
    }

    clearSelectedImage();
    activeTable.value = null;
    activeTableCell.value = null;
    tableHandles.columns = [];
    tableHandles.rows = [];

    handleMenu.kind = surface?.contains(target) ? 'selection' : 'general';
    handleMenu.index = 0;
    handleMenu.side = '';
    positionHandleMenu();
}

function closeHandleMenu() {
    handleMenu.open = false;
    resetMenuImageBehind();
}

function onDocumentClick(event) {
    if (spacingOpen.value) {
        const insideSpacing =
            spacingTriggerRef.value?.contains(event.target) ||
            spacingPanelRef.value?.contains(event.target);

        if (!insideSpacing) spacingOpen.value = false;
    }

    if (!handleMenu.open) return;

    const menu = document.querySelector('[data-handle-menu]');
    if (menu?.contains(event.target)) return;

    closeHandleMenu();
}

function onGlobalKeydown(event) {
    if (event.key === 'Escape') {
        spacingOpen.value = false;

        if (activeBand.value) {
            event.preventDefault();
            deactivateBand();
        }
        closeHandleMenu();
    }
}

function deleteTableRowAt(index) {
    const row = activeTable.value?.rows[index];
    if (!row) return;

    focusCell(row.cells[0]);
    deleteTableRow();
    closeHandleMenu();
}

function rowCellAtGridColumn(row, columnIndex) {
    let cursor = 0;

    for (const cell of row?.cells ?? []) {
        const span = Math.max(1, cell.colSpan || 1);

        if (columnIndex >= cursor && columnIndex < cursor + span) return cell;
        cursor += span;
    }

    return null;
}

function tableCellAtGridColumn(table, columnIndex) {
    for (const row of table?.rows ?? []) {
        const cell = rowCellAtGridColumn(row, columnIndex);
        if (cell) return cell;
    }

    return null;
}

function deleteTableColumnAt(index) {
    const cell = tableCellAtGridColumn(activeTable.value, index);
    if (!cell) return;

    focusCell(cell);
    deleteTableColumn();
    closeHandleMenu();
}

function fillTableColumnAt(index) {
    const table = activeTable.value;
    if (!table) return;

    [...table.rows].forEach((row) => {
        const cell = rowCellAtGridColumn(row, index);
        if (cell) cell.style.backgroundColor = tableStyle.fillColor;
    });
    syncFromDom();
    commitHistory();
    closeHandleMenu();
}

function fillTableRowAt(index) {
    const row = activeTable.value?.rows[index];
    if (!row) return;

    [...row.cells].forEach((cell) => {
        cell.style.backgroundColor = tableStyle.fillColor;
    });
    syncFromDom();
    commitHistory();
    closeHandleMenu();
}

function setRulerMargin(side, value) {
    setup.margins[side] = snapRulerCm(value);
    setup.marginPreset = 'custom';
    commitHistory();
    closeHandleMenu();
}

function setMenuImageWrap(wrap) {
    selectedImageWrap.value = wrap;
    applySelectedImageLayout();
    closeHandleMenu();
}

function currentSelectionText() {
    return window.getSelection()?.toString() ?? '';
}

async function writeSelectionToClipboard() {
    const text = currentSelectionText();
    if (!text) return false;

    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(text);
            return true;
        }
    } catch {
        // Fall through ke execCommand untuk browser yang memblokir Clipboard API.
    }

    try {
        return document.execCommand('copy');
    } catch {
        return false;
    }
}

async function copySelection() {
    await writeSelectionToClipboard();
    closeHandleMenu();
}

async function cutSelection() {
    const copied = await writeSelectionToClipboard();
    if (copied && restoreSelection()) {
        editor.value?.focus();
        document.execCommand('delete');
        syncFromDom();
        commitHistory();
    }
    closeHandleMenu();
}

async function pasteFromClipboard() {
    closeHandleMenu();
    prepareSelection();

    let text = '';

    try {
        if (navigator.clipboard?.readText) {
            text = await navigator.clipboard.readText();
        }
    } catch {
        // Clipboard API bisa ditolak; biarkan pengguna memakai Ctrl+V.
    }

    if (!text) return;

    if (!restoreSelection()) {
        focusEditorAtEnd();
    }

    document.execCommand('insertText', false, text);
    syncFromDom();
    commitHistory();
}

function openLinkFromMenu() {
    closeHandleMenu();
    toggleLink();
}

function insertTableFromMenu() {
    closeHandleMenu();
    toggleTablePanel();
}

function insertImageFromMenu() {
    closeHandleMenu();
    pickImage();
}

function insertRuleFromMenu() {
    closeHandleMenu();
    insertRule();
}

function afterTableMutation(cell) {
    if (activeBand.value) normalizeBandContent(activeEditable());
    else normalizeDocument();
    syncFromDom();
    refreshTableContext();
    if (cell) focusCell(cell);
    commitHistory();
}

function addTableRow() {
    const cell = activeTableCell.value;
    const table = activeTable.value;
    if (!cell || !table) return;

    const row = cell.closest('tr');
    if (!row) return;

    const newRow = document.createElement('tr');
    const columnCount = row.cells.length;

    for (let index = 0; index < columnCount; index += 1) {
        const newCell = document.createElement('td');
        newCell.innerHTML = '<br>';
        newRow.appendChild(newCell);
    }

    if (row.parentElement.tagName === 'THEAD') {
        const body = table.tBodies[0] ?? table.createTBody();
        body.insertBefore(newRow, body.firstChild);
    } else {
        row.parentElement.insertBefore(newRow, row.nextSibling);
    }

    afterTableMutation(newRow.cells[0]);
}

function addTableColumn() {
    const cell = activeTableCell.value;
    const table = activeTable.value;
    if (!cell || !table) return;

    const row = cell.closest('tr');
    const index = [...row.cells].indexOf(cell);

    [...table.rows].forEach((tableRow) => {
        const reference = tableRow.cells[index];
        if (!reference) return;

        const newCell = document.createElement(
            tableRow.parentElement.tagName === 'THEAD' ? 'th' : 'td',
        );
        newCell.innerHTML = '<br>';
        tableRow.insertBefore(newCell, reference.nextSibling);
    });

    const firstRow = table.rows[0];
    afterTableMutation(firstRow?.cells[index + 1] ?? firstRow?.cells[index]);
}

function deleteTableRow() {
    const row = activeTableCell.value?.closest('tr');
    const table = activeTable.value;
    if (!row || !table) return;

    if (table.rows.length <= 1) {
        deleteTable();
        return;
    }

    const nextRow = row.nextElementSibling ?? row.previousElementSibling;
    row.remove();
    afterTableMutation(nextRow?.cells[0]);
}

function deleteTableColumn() {
    const cell = activeTableCell.value;
    const table = activeTable.value;
    if (!cell || !table) return;

    const row = cell.closest('tr');
    const index = [...row.cells].indexOf(cell);

    if ((table.rows[0]?.cells.length ?? 0) <= 1) {
        deleteTable();
        return;
    }

    [...table.rows].forEach((tableRow) => {
        tableRow.cells[index]?.remove();
    });

    const firstRow = table.rows[0];
    afterTableMutation(firstRow?.cells[Math.max(0, index - 1)]);
}

function deleteTable() {
    if (!activeTable.value) return;

    activeTable.value.remove();
    activeTable.value = null;
    activeTableCell.value = null;
    syncFromDom();
    commitHistory();
}

function toggleLink() {
    rememberSelection();
    linkError.value = '';

    const selection = window.getSelection();
    linkText.value = selection?.toString() ?? '';
    linkUrl.value = '';
    const next = !linkOpen.value;
    closePanels('link');
    linkOpen.value = next;

    if (linkOpen.value) {
        nextTick(() => linkInputRef.value?.focus());
    }
}

function normalizeUrl(raw) {
    const value = raw.trim();
    if (!value) return '';

    if (/^(https?:|mailto:|tel:|\/|#)/i.test(value)) return value;
    return `https://${value}`;
}

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function applyLink() {
    const url = normalizeUrl(linkUrl.value);

    if (!url) {
        linkError.value = 'Alamat tautan wajib diisi.';
        return;
    }

    if (!restoreSelection()) {
        linkError.value = 'Letakkan kursor di dalam dokumen terlebih dahulu.';
        return;
    }

    const surface = activeEditable();
    surface?.focus();
    const label = linkText.value.trim();

    if (label) {
        document.execCommand(
            'insertHTML',
            false,
            `<a href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">${escapeHtml(label)}</a>`,
        );
    } else {
        document.execCommand('createLink', false, url);
        surface?.querySelectorAll('a[href]').forEach((anchor) => {
            if (anchor.getAttribute('href') === url) {
                anchor.setAttribute('target', '_blank');
                anchor.setAttribute('rel', 'noopener noreferrer');
            }
        });
    }

    linkOpen.value = false;
    linkUrl.value = '';
    linkText.value = '';
    rememberSelection();
    syncFromDom();
    commitHistory();
}

function readFileAsDataUrl(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result ?? ''));
        reader.onerror = () => reject(reader.error);
        reader.readAsDataURL(file);
    });
}

function clipboardImageFromHtml(html) {
    if (!html || !/<img[\s>]/i.test(html)) return null;

    const parsed = new DOMParser().parseFromString(html, 'text/html');
    const image = parsed.querySelector('img[src]');
    const src = image?.getAttribute('src')?.trim() ?? '';

    if (!/^(data:image\/|https?:\/\/|blob:)/i.test(src)) return null;

    const wrap = IMAGE_WRAPS.some((item) => item.value === image.dataset.wrap)
        ? image.dataset.wrap
        : 'right';
    const width = parseFloat(image.style.width);
    const height = parseFloat(image.style.height);

    return {
        src,
        alt: image.getAttribute('alt') || 'Gambar',
        wrap,
        width: Number.isFinite(width) ? width : 0,
        height: Number.isFinite(height) ? height : 0,
    };
}

function insertPastedImage(image) {
    if (!image?.src) return;

    imageDraft.src = image.src;
    imageDraft.name = image.alt;
    imageDraft.alt = image.alt;
    imageDraft.wrap = image.wrap;

    if (!restoreSelection()) {
        focusEditorAtEnd();
    }

    insertImage();

    const inserted = selectedImage.value;
    if (!inserted) return;

    const applySize = () => {
        if (!inserted.isConnected) return;
        if (image.width) inserted.style.width = `${Math.round(image.width)}px`;
        if (image.height) inserted.style.height = `${Math.round(image.height)}px`;
        syncFromDom();
        commitHistory();
        nextTick(updateResizeBox);
    };

    if (image.width || image.height) {
        if (inserted.complete) applySize();
        else inserted.addEventListener('load', applySize, { once: true });
    }
}

async function onPaste(event) {
    event.preventDefault();
    rememberSelection();

    const clipboard = event.clipboardData;
    const pastedImage = clipboardImageFromHtml(clipboard?.getData('text/html') ?? '');

    if (pastedImage) {
        insertPastedImage(pastedImage);
        return;
    }

    const imageFile = [...(clipboard?.files ?? [])].find((file) =>
        file.type.startsWith('image/'),
    );

    if (imageFile) {
        try {
            const src = await readFileAsDataUrl(imageFile);
            insertPastedImage({
                src,
                alt: imageFile.name.replace(/\.[^.]+$/, '') || 'Gambar',
                wrap: 'right',
            });
        } catch {
            // Biarkan pengguna mencoba lagi atau memakai tombol sisip gambar.
        }
        return;
    }

    const text = clipboard?.getData('text/plain') ?? '';
    if (!text) return;

    document.execCommand('insertText', false, text);
    syncFromDom();
}

function createEmptyParagraph() {
    const paragraph = document.createElement('p');
    // Zero-width space memberi caret tinggi baris yang benar tanpa terlihat.
    paragraph.appendChild(document.createTextNode('\u200b'));
    return paragraph;
}

function focusParagraph(paragraph) {
    const surface = activeEditable();
    if (!surface || !paragraph) return;

    surface.focus({ preventScroll: true });
    const selection = window.getSelection();
    const range = document.createRange();
    const walker = document.createTreeWalker(paragraph, NodeFilter.SHOW_TEXT);
    const text = walker.nextNode();

    if (text) {
        range.setStart(text, 0);
        range.collapse(true);
    } else {
        range.selectNodeContents(paragraph);
        range.collapse(true);
    }

    selection?.removeAllRanges();
    selection?.addRange(range);
}

/**
 * Enter di dalam sel tabel default browser sering hanya menulis <br>.
 * Di sini Enter tanpa modifier memecah blok paragraf di dalam sel agar
 * setiap paragraf dapat memiliki line-height sendiri—termasuk di header/footer.
 * Shift+Enter tetap dibiarkan sebagai soft break.
 */
function insertParagraphInCell() {
    const cell = cellFromSelection();
    const surface = activeEditable();
    const selection = window.getSelection();

    if (!cell || !surface || !surface.contains(cell) || !selection?.rangeCount) return false;
    if (selectedImage.value) return false;

    let range = selection.getRangeAt(0);
    if (
        !isInsideActiveEditable(range.commonAncestorContainer) ||
        !cell.contains(range.commonAncestorContainer)
    ) {
        return false;
    }

    if (!range.collapsed) {
        range.deleteContents();
        range.collapse(true);
    }

    let block = blockFromNode(range.startContainer);

    if (!block || block === cell || !cell.contains(block)) {
        const existing = paragraphBlocksInCell(cell);

        if (existing.length) {
            if (range.startContainer === cell) {
                const insertion = createEmptyParagraph();
                cell.insertBefore(insertion, cell.childNodes[range.startOffset] ?? null);
                focusParagraph(insertion);
                syncFromDom();
                commitHistory();
                refreshToolbar();
                refreshTableContext();
                nextTick(updateTableHandles);
                return true;
            }

            block = existing[0];
            range = document.createRange();
            range.selectNodeContents(block);
            range.collapse(false);
        } else {
            const originalRange = range.cloneRange();
            const [created] = ensureCellParagraphs(cell);
            if (!created || !cell.contains(created)) return false;

            const wrappedBlock = blockFromNode(originalRange.startContainer);
            if (wrappedBlock && wrappedBlock !== cell && cell.contains(wrappedBlock)) {
                block = wrappedBlock;
                range = originalRange;
            } else {
                block = created;
                range = document.createRange();
                range.selectNodeContents(block);
                range.collapse(false);
            }
        }
    }

    if (!block || !cell.contains(block)) return false;
    if (!['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'BLOCKQUOTE'].includes(block.tagName)) {
        return false;
    }

    const blockStart = document.createRange();
    blockStart.selectNodeContents(block);
    blockStart.collapse(true);

    const blockEnd = blockStart.cloneRange();
    blockEnd.selectNodeContents(block);
    blockEnd.collapse(false);

    const atStart = range.compareBoundaryPoints(Range.START_TO_START, blockStart) === 0;
    const atEnd = range.compareBoundaryPoints(Range.START_TO_START, blockEnd) === 0;
    // Paragraf kosong: Enter harus membuat baris baru di bawah dan memindahkan
    // caret ke bawah, bukan menyisipkan paragraf kosong di atas caret.
    const emptyBlock = !block.textContent.trim() && !block.querySelector('img, table, hr, svg');
    const insertBefore = atStart && !emptyBlock;

    if (atStart || atEnd) {
        const paragraph = createEmptyParagraph();
        block.parentNode?.insertBefore(paragraph, insertBefore ? block : block.nextSibling);
        focusParagraph(paragraph);
    } else {
        const tail = range.cloneRange();
        tail.setEnd(block, block.childNodes.length);
        const fragment = tail.extractContents();
        const paragraph = document.createElement('p');

        if (fragment.childNodes.length) paragraph.appendChild(fragment);
        if (!paragraph.childNodes.length) paragraph.appendChild(document.createElement('br'));
        if (!block.textContent.trim() && !block.querySelector('img, table, hr, br, svg')) {
            block.appendChild(document.createElement('br'));
        }

        block.parentNode?.insertBefore(paragraph, block.nextSibling);
        focusParagraph(paragraph);
    }

    syncFromDom();
    commitHistory();
    refreshToolbar();
    refreshTableContext();
    nextTick(updateTableHandles);
    return true;
}

function onEditorKeydown(event) {
    const key = event.key.toLowerCase();
    const modifier = event.ctrlKey || event.metaKey;
    const imageSelected = !!selectedImage.value && !!activeEditable()?.contains(selectedImage.value);

    if (imageSelected && modifier && !event.altKey && !event.shiftKey) {
        if (key === 'c') {
            event.preventDefault();
            copySelectedImage();
            return;
        }

        if (key === 'x') {
            event.preventDefault();
            cutSelectedImage();
            return;
        }
    }

    if (imageSelected && !modifier && (event.key === 'Delete' || event.key === 'Backspace')) {
        event.preventDefault();
        deleteSelectedImage();
        return;
    }

    if (event.key === 'Escape' && activeBand.value) {
        event.preventDefault();
        deactivateBand();
        return;
    }

    if (activeBand.value && event.key === 'Tab') return;

    if (modifier && !event.altKey && event.key === 'Enter') {
        event.preventDefault();
        if (!activeBand.value) insertPageBreak();
        return;
    }

    if (
        event.key === 'Enter' &&
        !event.shiftKey &&
        !event.altKey &&
        !modifier &&
        insertParagraphInCell()
    ) {
        event.preventDefault();
        return;
    }

    if (modifier && !event.altKey && !event.shiftKey && key === 'a') {
        const surface = activeEditable();
        const cell = cellFromSelection();

        if (cell && surface?.contains(cell)) {
            event.preventDefault();

            const selection = window.getSelection();
            const range = document.createRange();
            range.selectNodeContents(cell);
            selection?.removeAllRanges();
            selection?.addRange(range);

            rememberSelection();
            refreshToolbar();
            return;
        }
    }

    if (modifier && !event.altKey && key === 'z') {
        event.preventDefault();
        if (event.shiftKey) redo();
        else undo();
        return;
    }

    if (modifier && !event.altKey && key === 'y') {
        event.preventDefault();
        redo();
        return;
    }

    if (modifier && !event.altKey && !event.shiftKey) {
        if (key === 'b') {
            event.preventDefault();
            run('bold');
            return;
        }

        if (key === 'i') {
            event.preventDefault();
            run('italic');
            return;
        }

        if (key === 'u') {
            event.preventDefault();
            run('underline');
            return;
        }

        if (key === 'k') {
            event.preventDefault();
            toggleLink();
            return;
        }

        if (key === '\\') {
            event.preventDefault();
            clearFormatting();
            return;
        }
    }

    if (modifier && !event.altKey && event.shiftKey) {
        if (key === 'x') {
            event.preventDefault();
            run('strikeThrough');
            return;
        }

        if (event.code === 'Digit7') {
            event.preventDefault();
            run('insertOrderedList');
            return;
        }

        if (event.code === 'Digit8') {
            event.preventDefault();
            run('insertUnorderedList');
            return;
        }

        const alignments = {
            l: 'justifyLeft',
            e: 'justifyCenter',
            r: 'justifyRight',
            j: 'justifyFull',
        };

        if (alignments[key]) {
            event.preventDefault();
            setAlign(alignments[key]);
            return;
        }
    }

    if (
        event.key === 'Tab' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.altKey
    ) {
        const cell = cellFromSelection();

        if (cell) {
            event.preventDefault();
            moveTableCell(event.shiftKey ? -1 : 1);
            return;
        }

        if (!event.shiftKey) {
            event.preventDefault();
            insertTabStop();
            return;
        }
    }

    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 's') {
        event.preventDefault();
        emit('save', getPayload());
    }
}

function onSelectionChange() {
    rememberSelection();
    refreshToolbar();
    refreshTableContext();
}

function buildPrintableStyles() {
    const headerPaddingCm = bandHasContent(setup.header)
        ? Math.max(1.2, headerHeightPx.value / cmToPx(1) + 0.35)
        : 0;
    const footerPaddingCm = bandHasContent(setup.footer)
        ? Math.max(1.2, footerHeightPx.value / cmToPx(1) + 0.35)
        : 0;

    return `
        @page { size: ${pageWidthMm.value}mm ${pageHeightMm.value}mm; margin: ${setup.margins.top}cm ${setup.margins.right}cm ${setup.margins.bottom}cm ${setup.margins.left}cm; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #0f172a; }
        body { font-family: ${setup.font}; font-size: 12pt; line-height: ${setup.lineHeight}; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .doc-content { position: relative; z-index: 0; isolation: isolate; }
        p { margin: 0 0 ${setup.paragraphSpacing}em; text-box-trim: trim-start; text-box-edge: text alphabetic; }
        h1 { font-size: 22pt; line-height: 1.2; margin: 0 0 0.5em; }
        h2 { font-size: 17pt; line-height: 1.25; margin: 0.8em 0 0.4em; }
        h3 { font-size: 14pt; line-height: 1.3; margin: 0.8em 0 0.35em; }
        ul, ol { margin: 0 0 0.75em; padding-left: 1.5em; }
        li { margin: 0.2em 0; }
        blockquote { margin: 0.8em 0; padding: 0.4em 0 0.4em 1em; border-left: 3px solid #cbd5e1; color: #475569; }
        hr { margin: 1.2em 0; border: 0; border-top: 1px solid #cbd5e1; }
        a { color: #1d4ed8; text-decoration: underline; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; }
        td { background: #fff; }
        th { background: #f1f5f9; font-weight: 700; }
        .doc-table { position: relative; z-index: 1; table-layout: fixed; page-break-inside: avoid; }
        img { max-width: 100%; height: auto; }
        img.doc-image-left { float: left; margin: 0 1em 0.75em 0; }
        img.doc-image-right { float: right; margin: 0 0 0.75em 1em; }
        img.doc-image-center { display: block; margin: 0.8em auto; }
        img.doc-image-inline { display: inline-block; vertical-align: middle; }
        img.doc-image-behind { position: absolute; z-index: -1; }
        img.doc-image-front { position: absolute; z-index: 20; }
        .doc-tab { display: inline-block; height: 1em; vertical-align: baseline; }
        .doc-page-break { height: 0; margin: 0; border: 0; }
        .doc-page-top { display: none !important; }
        .doc-print-header, .doc-print-footer { display: block; color: #475569; font-size: 10pt; line-height: 1.3; white-space: pre-wrap; }
        .doc-print-header { padding-bottom: 0.35em; }
        .doc-print-footer { padding-top: 0.35em; }
        .doc-print-header table, .doc-print-footer table,
        .doc-print-header th, .doc-print-footer th,
        .doc-print-header td, .doc-print-footer td {
            white-space: normal;
            font-size: 12pt;
            line-height: ${setup.lineHeight};
            color: #0f172a;
        }
        font[size='1'] { font-size: 8pt; }
        font[size='2'] { font-size: 10pt; }
        font[size='3'] { font-size: 12pt; }
        font[size='4'] { font-size: 14pt; }
        font[size='5'] { font-size: 18pt; }
        font[size='6'] { font-size: 24pt; }
        font[size='7'] { font-size: 36pt; }
        ::selection { background: #bfdbfe; }
        @media print {
            .doc-page-break { display: block; height: 0 !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; border: 0 !important; overflow: hidden; break-before: page; page-break-before: always; }
            .doc-page-top { display: none !important; }
            .doc-content {
                padding-top: ${headerPaddingCm.toFixed(2)}cm;
                padding-bottom: ${footerPaddingCm.toFixed(2)}cm;
            }
            .doc-print-header {
                display: block;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                color: #475569;
                font-size: 10pt;
                line-height: 1.3;
                white-space: pre-wrap;
                z-index: 5;
            }
            .doc-print-footer {
                display: block;
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                color: #475569;
                font-size: 10pt;
                line-height: 1.3;
                white-space: pre-wrap;
                z-index: 5;
            }
        }
    `;
}

function printableBand(kind) {
    if (!bandHasContent(setup[kind])) return '';

    return `<div class="doc-print-${kind}">${setup[kind]}</div>`;
}

function printDocument() {
    if (typeof window === 'undefined' || !editor.value) return;

    const win = window.open('', '_blank');
    if (!win) return;

    win.document.write(`<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>${escapeHtml(docTitle.value || 'Surat')}</title>
<style>${buildPrintableStyles()}</style>
</head>
<body>${printableBand('header')}<div class="doc-content">${editor.value.innerHTML}</div>${printableBand('footer')}</body>
</html>`);
    win.document.close();
    win.focus();
    setTimeout(() => win.print(), 250);
}

function downloadHtml() {
    if (typeof window === 'undefined' || !editor.value) return;

    const html = `<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>${escapeHtml(docTitle.value || 'Surat')}</title>
<style>${buildPrintableStyles()}</style>
</head>
<body>${printableBand('header')}<div class="doc-content">${editor.value.innerHTML}</div>${printableBand('footer')}</body>
</html>`;
    const blob = new Blob([html], { type: 'text/html;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    const slug = (docTitle.value || 'surat')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');

    anchor.href = url;
    anchor.download = `${slug || 'surat'}.html`;
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
    URL.revokeObjectURL(url);
}

function clearDocument() {
    clearConfirmOpen.value = false;
    closePanels();
    closeHandleMenu();
    commitHistory();

    activeBand.value = '';
    clearCellSelection();
    clearSelectedImage();
    activeTable.value = null;
    activeTableCell.value = null;
    tableHandles.columns = [];
    tableHandles.rows = [];
    savedRange.value = null;

    setup.header = '';
    setup.footer = '';
    docTitle.value = 'Surat Baru';
    emit('update:title', docTitle.value);

    if (!editor.value) return;

    editor.value.innerHTML = createEmptyParagraph().outerHTML;

    nextTick(() => {
        syncBandsFromSetup(true);
        syncFromDom();

        const paragraph = editor.value?.querySelector('p');
        if (paragraph) focusParagraph(paragraph);
        else editor.value?.focus({ preventScroll: true });

        rememberSelection();
        commitHistory();
        refreshToolbar();
    });
}

function getPayload() {
    return {
        html: cleanEditorHtml(),
        title: docTitle.value,
        paper: {
            size: setup.size,
            orientation: setup.orientation,
            margins: { ...setup.margins },
            showGuides: setup.showGuides,
            showRuler: setup.showRuler,
            tabStops: [...setup.tabStops],
            font: setup.font,
            lineHeight: setup.lineHeight,
            paragraphSpacing: setup.paragraphSpacing,
            header: cleanBandHtml(setup.header),
            footer: cleanBandHtml(setup.footer),
        },
    };
}

function onTitleInput() {
    emit('update:title', docTitle.value);
    scheduleHistory();
}

function setZoom(next) {
    fitWidth.value = false;
    zoom.value = Math.min(1.6, Math.max(0.32, next));
}

function zoomIn() {
    setZoom(effectiveZoom.value + 0.1);
}

function zoomOut() {
    setZoom(effectiveZoom.value - 0.1);
}

function fitToWidth() {
    fitWidth.value = true;
}

function resetZoom() {
    fitWidth.value = false;
    zoom.value = 1;
}

function onCanvasScroll() {
    const canvas = canvasRef.value;
    const paper = paperEl.value;
    if (!canvas || !paper) return;

    const canvasRect = canvas.getBoundingClientRect();
    const paperRect = paper.getBoundingClientRect();
    const paperTop = paperRect.top - canvasRect.top + canvas.scrollTop;
    const pageHeight = Math.max(1, pageStridePx.value * effectiveZoom.value);
    const viewportCenter = canvas.scrollTop + canvas.clientHeight / 2;
    const page = Math.floor(Math.max(0, viewportCenter - paperTop) / pageHeight) + 1;

    currentPage.value = Math.min(pageCount.value, Math.max(1, page));
}

function goToPage(page) {
    const target = Math.min(Math.max(1, Number(page) || 1), pageCount.value);
    const canvas = canvasRef.value;
    const paper = paperEl.value;
    if (!canvas || !paper) return;

    const canvasRect = canvas.getBoundingClientRect();
    const paperRect = paper.getBoundingClientRect();
    const paperTop = paperRect.top - canvasRect.top + canvas.scrollTop;
    const pageHeight = Math.max(1, pageStridePx.value * effectiveZoom.value);

    currentPage.value = target;
    canvas.scrollTo({
        top: Math.max(0, paperTop + (target - 1) * pageHeight - 8),
        behavior: 'smooth',
    });
}

function onCanvasWheel(event) {
    if (!event.ctrlKey && !event.metaKey) return;
    if (!event.deltaY) return;

    event.preventDefault();
    event.stopPropagation();

    const direction = event.deltaY < 0 ? 1 : -1;
    setZoom(effectiveZoom.value + direction * 0.1);
}

let editorObserver;
let canvasObserver;
let bandObserver;

onMounted(() => {
    applyPaper(props.paper);
    nextTick(syncBandsFromSetup);

    try {
        document.execCommand('defaultParagraphSeparator', false, 'p');
    } catch {
        // Sebagian browser tidak mendukung pengaturan ini.
    }

    if (editor.value) {
        editor.value.innerHTML = props.modelValue || '';
        wrapLooseInlineContent();

        if (!editor.value.querySelector(BLOCK_SELECTOR)) {
            editor.value.innerHTML = '<p><br></p>';
        }

        syncFromDom();

        editorObserver = new ResizeObserver(() => {
            measurePages();
        });
        editorObserver.observe(editor.value);

        if (typeof ResizeObserver !== 'undefined') {
            bandObserver = new ResizeObserver(() => {
                nextTick(measureBandHeights);
            });
            if (headerEl.value) bandObserver.observe(headerEl.value);
            if (footerEl.value) bandObserver.observe(footerEl.value);
        }

        if (props.autofocus) {
            nextTick(() => editor.value?.focus());
        }
    }

    if (canvasRef.value) {
        canvasObserver = new ResizeObserver(([entry]) => {
            canvasWidth.value = entry.contentRect.width;
        });
        canvasObserver.observe(canvasRef.value);
        canvasWidth.value = canvasRef.value.clientWidth;
    }

    document.addEventListener('selectionchange', onSelectionChange);
    document.addEventListener('keydown', onGlobalKeydown);
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('scroll', repositionHandleMenu, true);
    window.addEventListener('resize', repositionHandleMenu);
    nextTick(() => {
        resetHistory();
        emit('ready');
    });
});

onBeforeUnmount(() => {
    if (historyTimer) clearTimeout(historyTimer);
    if (autoPaginateTimer) clearTimeout(autoPaginateTimer);
    editorObserver?.disconnect();
    canvasObserver?.disconnect();
    bandObserver?.disconnect();
    document.removeEventListener('selectionchange', onSelectionChange);
    document.removeEventListener('keydown', onGlobalKeydown);
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('scroll', repositionHandleMenu, true);
    window.removeEventListener('resize', repositionHandleMenu);
});

watch(
    () => props.modelValue,
    (value) => {
        if (!editor.value) return;
        if (document.activeElement === editor.value) return;
        if (cleanEditorHtml(value ?? '') === cleanEditorHtml()) return;

        editor.value.innerHTML = value ?? '';
        syncFromDom();
    },
);

watch(
    () => setup.font,
    (font) => {
        fontChoice.value = font;
    },
    { immediate: true },
);

watch(
    () => [setup.header, setup.footer],
    () => {
        syncBandsFromSetup();
    },
);

watch(activeBand, () => {
    const surface = activeEditable();
    if (selectedImage.value && !surface?.contains(selectedImage.value)) {
        clearSelectedImage();
    }
    nextTick(measureBandHeights);
    nextTick(updateResizeBox);
});

watch(
    () => props.title,
    (value) => {
        if (value !== docTitle.value) docTitle.value = value;
    },
);

watch(
    setup,
    () => {
        emitPaper();
        nextTick(measurePages);
        nextTick(measureBandHeights);
        scheduleHistory();
    },
    { deep: true },
);

watch([paperHeightPx, marginTopPx, marginBottomPx], () => nextTick(measurePages));
watch(pageCount, (value) => {
    if (currentPage.value > value) currentPage.value = value;
});

watch(effectiveZoom, () => {
    nextTick(measureBandHeights);
    nextTick(updateResizeBox);
    nextTick(updateTableHandles);
    nextTick(repositionHandleMenu);
});

watch(activeTableCell, (cell) => {
    syncTableCellStyle(cell);
    highlightActiveCell(cell);
});

defineExpose({ focus: () => editor.value?.focus(), printDocument, downloadHtml, getPayload });
</script>

<template>
    <section class="flex h-full min-h-0 flex-col overflow-hidden rounded-[1.5rem] border border-line/70 bg-surface shadow-[0_30px_70px_-50px_rgba(15,23,42,0.45)]">
        <header class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-5">
            <div class="flex min-w-0 items-center gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand">
                    <i class="ph-light ph-file-text text-xl" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <label for="doc-title" class="sr-only">Judul dokumen</label>
                    <input
                        id="doc-title"
                        v-model="docTitle"
                        class="w-full min-w-0 rounded-lg bg-transparent px-1 py-0.5 text-lg font-semibold tracking-[-0.02em] text-ink outline-none transition focus:bg-elevated/70"
                        @input="onTitleInput"
                    />
                    <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-muted">
                        <span class="inline-flex items-center gap-1">
                            <span class="h-1.5 w-1.5 rounded-full bg-success" aria-hidden="true"></span>
                            Draf lokal
                        </span>
                        <span aria-hidden="true">·</span>
                        <span>{{ setup.size }} {{ orientationLabel }}</span>
                        <span aria-hidden="true">·</span>
                        <span>{{ stats.words }} kata</span>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <slot name="header-actions" />
                <button type="button" class="btn-secondary btn-sm" :disabled="!!activeBand" @click="insertPageBreak">
                    <i class="ph-light ph-file-plus text-base" aria-hidden="true"></i>
                    Halaman baru
                </button>
                <button type="button" class="btn-secondary btn-sm text-danger" @click="clearConfirmOpen = true">
                    <i class="ph-light ph-trash text-base" aria-hidden="true"></i>
                    Bersihkan
                </button>
                <button type="button" class="btn-secondary btn-sm" @click="printDocument">
                    <i class="ph-light ph-printer text-base" aria-hidden="true"></i>
                    Cetak
                </button>
                <button type="button" class="btn-secondary btn-sm" @click="downloadHtml">
                    <i class="ph-light ph-download-simple text-base" aria-hidden="true"></i>
                    HTML
                </button>
                <button
                    type="button"
                    class="btn-secondary btn-sm xl:hidden"
                    :aria-expanded="settingsOpen"
                    aria-controls="editor-settings"
                    @click="settingsOpen = !settingsOpen"
                >
                    <i class="ph-light ph-sliders-horizontal text-base" aria-hidden="true"></i>
                    Atur kertas
                </button>
            </div>
        </header>

        <div class="relative z-40 shrink-0 border-b border-line bg-surface/95 px-2 py-2 backdrop-blur sm:px-3">
            <div class="flex flex-nowrap items-center gap-1 overflow-x-auto pb-1">
                <div class="flex items-center gap-0.5">
                    <button
                        type="button"
                        class="tool disabled:cursor-not-allowed disabled:opacity-35"
                        title="Urungkan (Ctrl+Z)"
                        aria-label="Urungkan"
                        :disabled="!canUndo"
                        @mousedown.prevent
                        @click="undo"
                    >
                        <i class="ph-light ph-arrow-u-up-left" aria-hidden="true"></i>
                    </button>
                    <button
                        type="button"
                        class="tool disabled:cursor-not-allowed disabled:opacity-35"
                        title="Ulangi (Ctrl+Shift+Z / Ctrl+Y)"
                        aria-label="Ulangi"
                        :disabled="!canRedo"
                        @mousedown.prevent
                        @click="redo"
                    >
                        <i class="ph-light ph-arrow-u-up-right" aria-hidden="true"></i>
                    </button>
                </div>

                <span class="tool-divider" aria-hidden="true"></span>

                <select
                    class="editor-select w-[8.25rem]"
                    :value="fontChoice"
                    aria-label="Font teks terpilih"
                    title="Font untuk teks yang dipilih"
                    @mousedown="rememberSelection"
                    @change="setFontFamily($event.target.value)"
                >
                    <option
                        v-for="font in FONT_OPTIONS"
                        :key="font.value"
                        :value="font.value"
                        :style="{ fontFamily: font.value }"
                    >
                        {{ font.label }}
                    </option>
                </select>

                <select
                    class="editor-select w-[6.75rem]"
                    :value="blockChoice"
                    aria-label="Gaya paragraf"
                    @mousedown="rememberSelection"
                    @change="setBlock($event.target.value)"
                >
                    <option value="p">Normal</option>
                    <option value="h1">Judul 1</option>
                    <option value="h2">Judul 2</option>
                    <option value="h3">Judul 3</option>
                    <option value="blockquote">Kutipan</option>
                </select>

                <select
                    class="editor-select w-[4.75rem]"
                    :value="sizeChoice"
                    aria-label="Ukuran teks"
                    @mousedown="rememberSelection"
                    @change="setFontSize($event.target.value)"
                >
                    <option v-for="size in SIZE_OPTIONS" :key="size.value" :value="size.value">
                        {{ size.label }}
                    </option>
                </select>

                <button
                    ref="spacingTriggerRef"
                    type="button"
                    class="editor-select flex w-[8.8rem] items-center justify-between gap-2 text-left"
                    :class="{ 'ring-1 ring-brand/30': spacingOpen }"
                    aria-label="Spacing paragraf"
                    aria-haspopup="dialog"
                    :aria-expanded="spacingOpen"
                    aria-controls="editor-spacing-panel"
                    @mousedown.prevent
                    @click="toggleSpacingPanel"
                >
                    <span class="font-semibold">Spacing</span>
                    <span class="font-mono text-[9px] font-normal text-muted">
                        {{ lineHeightChoice === 'default' ? 'auto' : lineHeightChoice.replace('.', ',') }}
                    </span>
                    <i class="ph-light ph-caret-down text-xs text-muted" aria-hidden="true"></i>
                </button>

                <div
                    v-if="spacingOpen"
                    id="editor-spacing-panel"
                    ref="spacingPanelRef"
                    class="absolute left-2 top-full z-50 mt-1 w-[min(22rem,calc(100vw-2rem))] rounded-2xl border border-line/70 bg-surface p-3 shadow-[0_24px_50px_-24px_rgba(15,23,42,0.45)] sm:left-3"
                    role="dialog"
                    aria-label="Spacing paragraf"
                    @click.stop
                    @keydown.esc.prevent="spacingOpen = false"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold text-ink">Spacing</p>
                            <p class="mt-0.5 text-[10px] text-muted">Berlaku untuk paragraf yang dipilih.</p>
                        </div>
                        <button
                            type="button"
                            class="icon-btn-sm h-7 w-7"
                            aria-label="Tutup spacing"
                            @click="spacingOpen = false"
                        >
                            <i class="ph-light ph-x text-sm" aria-hidden="true"></i>
                        </button>
                    </div>

                    <div class="mt-3">
                        <label for="editor-spacing-line-height" class="label">Spasi baris</label>
                        <select
                            id="editor-spacing-line-height"
                            class="select h-9 text-xs"
                            :value="lineHeightChoice"
                            @mousedown="rememberSelection"
                            @change="setParagraphLineHeight($event.target.value)"
                        >
                            <option value="default">Default</option>
                            <option value="1">1,0</option>
                            <option value="1.15">1,15</option>
                            <option value="1.5">1,5</option>
                            <option value="1.75">1,75</option>
                            <option value="2">2,0</option>
                        </select>
                    </div>

                    <div class="mt-3 border-t border-line pt-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-muted">Jarak paragraf</p>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                class="btn-secondary btn-sm min-h-9 justify-start px-2 text-left text-[10px] leading-tight"
                                @mousedown.prevent
                                @click="adjustParagraphSpacing('before', 0.25)"
                            >
                                <i class="ph-light ph-plus text-xs" aria-hidden="true"></i>
                                Tambah jarak sebelum
                            </button>
                            <button
                                type="button"
                                class="btn-secondary btn-sm min-h-9 justify-start px-2 text-left text-[10px] leading-tight"
                                @mousedown.prevent
                                @click="adjustParagraphSpacing('before', -0.25)"
                            >
                                <i class="ph-light ph-minus text-xs" aria-hidden="true"></i>
                                Hapus jarak sebelum
                            </button>
                            <button
                                type="button"
                                class="btn-secondary btn-sm min-h-9 justify-start px-2 text-left text-[10px] leading-tight"
                                @mousedown.prevent
                                @click="adjustParagraphSpacing('after', 0.25)"
                            >
                                <i class="ph-light ph-plus text-xs" aria-hidden="true"></i>
                                Tambah jarak sesudah
                            </button>
                            <button
                                type="button"
                                class="btn-secondary btn-sm min-h-9 justify-start px-2 text-left text-[10px] leading-tight"
                                @mousedown.prevent
                                @click="adjustParagraphSpacing('after', -0.25)"
                            >
                                <i class="ph-light ph-minus text-xs" aria-hidden="true"></i>
                                Hapus jarak sesudah
                            </button>
                        </div>
                        <p class="mt-2 text-[10px] leading-relaxed text-muted">
                            Langkah 0,25 em. “Hapus” mengurangi sampai 0.
                        </p>
                    </div>
                </div>

                <span class="tool-divider" aria-hidden="true"></span>

                <div class="flex items-center gap-0.5">
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.bold }" title="Tebal (Ctrl+B)" aria-label="Tebal" @mousedown.prevent @click="run('bold')">
                        <i class="ph-light ph-text-b" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.italic }" title="Miring (Ctrl+I)" aria-label="Miring" @mousedown.prevent @click="run('italic')">
                        <i class="ph-light ph-text-italic" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.underline }" title="Garis bawah (Ctrl+U)" aria-label="Garis bawah" @mousedown.prevent @click="run('underline')">
                        <i class="ph-light ph-text-underline" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.strikeThrough }" title="Coret (Ctrl+Shift+X)" aria-label="Coret" @mousedown.prevent @click="run('strikeThrough')">
                        <i class="ph-light ph-text-strikethrough" aria-hidden="true"></i>
                    </button>
                </div>

                <span class="tool-divider" aria-hidden="true"></span>

                <div class="flex items-center gap-0.5">
                    <ColorPicker
                        :model-value="textColor"
                        label="Warna teks"
                        variant="tool"
                        @update:model-value="setColor('foreColor', $event)"
                    >
                        <template #icon>
                            <i class="ph-light ph-text-aa" aria-hidden="true"></i>
                        </template>
                    </ColorPicker>
                    <ColorPicker
                        :model-value="highlightColor"
                        label="Sorot teks"
                        variant="tool"
                        @update:model-value="setColor('hiliteColor', $event)"
                    >
                        <template #icon>
                            <i class="ph-light ph-highlighter-circle" aria-hidden="true"></i>
                        </template>
                    </ColorPicker>
                </div>

                <span class="tool-divider" aria-hidden="true"></span>

                <div class="flex items-center gap-0.5">
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.justifyLeft }" title="Rata kiri (Ctrl+Shift+L)" aria-label="Rata kiri" @mousedown.prevent @click="setAlign('justifyLeft')">
                        <i class="ph-light ph-text-align-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.justifyCenter }" title="Rata tengah (Ctrl+Shift+E)" aria-label="Rata tengah" @mousedown.prevent @click="setAlign('justifyCenter')">
                        <i class="ph-light ph-text-align-center" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.justifyRight }" title="Rata kanan (Ctrl+Shift+R)" aria-label="Rata kanan" @mousedown.prevent @click="setAlign('justifyRight')">
                        <i class="ph-light ph-text-align-right" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.justifyFull }" title="Rata kanan-kiri (Ctrl+Shift+J)" aria-label="Rata kanan-kiri" @mousedown.prevent @click="setAlign('justifyFull')">
                        <i class="ph-light ph-text-align-justify" aria-hidden="true"></i>
                    </button>
                </div>

                <span class="tool-divider" aria-hidden="true"></span>

                <div class="flex items-center gap-0.5">
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.insertUnorderedList }" title="Daftar butir (Ctrl+Shift+8)" aria-label="Daftar butir" @mousedown.prevent @click="run('insertUnorderedList')">
                        <i class="ph-light ph-list-bullets" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" :class="{ 'is-active': toolbar.insertOrderedList }" title="Daftar bernomor (Ctrl+Shift+7)" aria-label="Daftar bernomor" @mousedown.prevent @click="run('insertOrderedList')">
                        <i class="ph-light ph-list-numbers" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" title="Kurangi indentasi" aria-label="Kurangi indentasi" @mousedown.prevent @click="run('outdent')">
                        <i class="ph-light ph-text-outdent" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" title="Tambah indentasi" aria-label="Tambah indentasi" @mousedown.prevent @click="run('indent')">
                        <i class="ph-light ph-text-indent" aria-hidden="true"></i>
                    </button>
                </div>

                <span class="tool-divider" aria-hidden="true"></span>

                <div class="flex items-center gap-0.5">
                    <button type="button" class="tool" :class="{ 'is-active': linkOpen }" title="Sisipkan tautan (Ctrl+K)" aria-label="Sisipkan tautan" @mousedown.prevent @click="toggleLink">
                        <i class="ph-light ph-link" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" :class="{ 'is-active': imageOpen || selectedImage }" title="Sisipkan gambar" aria-label="Sisipkan gambar" @mousedown.prevent @click="pickImage">
                        <i class="ph-light ph-image" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" :class="{ 'is-active': tableOpen || activeTable }" title="Sisipkan tabel" aria-label="Sisipkan tabel" @mousedown.prevent @click="toggleTablePanel">
                        <i class="ph-light ph-table" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" title="Garis pemisah" aria-label="Garis pemisah" @mousedown.prevent @click="insertRule">
                        <i class="ph-light ph-minus" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" title="Page break (Ctrl+Enter)" aria-label="Sisipkan page break" :disabled="!!activeBand" @mousedown.prevent @click="insertPageBreak">
                        <i class="ph-light ph-file-plus" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" title="Sisipkan tanggal hari ini" aria-label="Sisipkan tanggal hari ini" @mousedown.prevent @click="insertDate">
                        <i class="ph-light ph-calendar-blank" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="tool" title="Hapus format (Ctrl+\\)" aria-label="Hapus format teks" @mousedown.prevent @click="clearFormatting">
                        <i class="ph-light ph-eraser" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <input ref="imageInputRef" type="file" accept="image/*" class="hidden" @change="onImageFile" />

            <div
                v-if="linkOpen"
                class="absolute left-2 top-full z-50 mt-1 w-[min(21rem,calc(100vw-2rem))] rounded-2xl border border-line bg-surface p-3 shadow-[0_24px_50px_-24px_rgba(15,23,42,0.45)] sm:left-3"
                @keydown.esc.prevent="linkOpen = false"
            >
                <p class="text-xs font-bold text-ink">Sisipkan tautan</p>
                <label for="editor-link-text" class="label mt-2">Label</label>
                <input
                    id="editor-link-text"
                    ref="linkInputRef"
                    v-model="linkText"
                    type="text"
                    class="input h-9 text-xs"
                    placeholder="Contoh: Unduh dokumen"
                />
                <label for="editor-link-url" class="label mt-2">Alamat</label>
                <input
                    id="editor-link-url"
                    v-model="linkUrl"
                    type="text"
                    class="input h-9 text-xs"
                    placeholder="https://…"
                    @keydown.enter.prevent="applyLink"
                />
                <p v-if="linkError" class="mt-1 text-[11px] font-medium text-danger">{{ linkError }}</p>
                <div class="mt-3 flex justify-end gap-2">
                    <button type="button" class="btn-ghost btn-sm" @click="linkOpen = false">Batal</button>
                    <button type="button" class="btn-primary btn-sm" @click="applyLink">Terapkan</button>
                </div>
            </div>

            <div
                v-if="imageOpen"
                class="absolute left-2 top-full z-50 mt-1 max-h-[calc(100dvh-8rem)] w-[min(22rem,calc(100vw-2rem))] overflow-y-auto rounded-2xl border border-line bg-surface p-3 shadow-[0_24px_50px_-24px_rgba(15,23,42,0.45)] sm:left-3"
                @keydown.esc.prevent="imageOpen = false"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold text-ink">Sisipkan gambar</p>
                        <p class="mt-0.5 text-[11px] text-muted">Pilih pembungkusan teks di sekitar gambar.</p>
                    </div>
                    <button type="button" class="btn-ghost btn-sm" @click="pickImage">Ganti</button>
                </div>

                <img
                    v-if="imageDraft.src"
                    :src="imageDraft.src"
                    alt=""
                    class="mt-3 max-h-40 w-full rounded-xl bg-elevated object-contain"
                />

                <label for="editor-image-alt" class="label mt-3">Teks alternatif</label>
                <input
                    id="editor-image-alt"
                    v-model="imageDraft.alt"
                    type="text"
                    class="input h-9 text-xs"
                    placeholder="Deskripsi gambar"
                />

                <div class="mt-3">
                    <label for="editor-image-wrap" class="label">Wrap</label>
                    <select id="editor-image-wrap" v-model="imageDraft.wrap" class="select h-9 text-xs">
                        <option v-for="wrap in IMAGE_WRAPS" :key="wrap.value" :value="wrap.value">
                            {{ wrap.label }}
                        </option>
                    </select>
                </div>

                <p class="mt-2 text-[11px] leading-relaxed text-muted">{{ imageDraftHint }}</p>
                <p class="mt-1 text-[10px] leading-relaxed text-muted">
                    Gambar disisipkan pada ukuran aslinya. Setelah itu, tarik handle di tepi gambar untuk resize bebas.
                </p>
                <p v-if="imageError" class="mt-1 text-[11px] font-medium text-danger">{{ imageError }}</p>

                <div class="mt-3 flex justify-end gap-2">
                    <button type="button" class="btn-ghost btn-sm" @click="imageOpen = false">Batal</button>
                    <button type="button" class="btn-primary btn-sm" @click="insertImage">Sisipkan</button>
                </div>
            </div>

            <div
                v-if="tableOpen"
                class="absolute left-2 top-full z-50 mt-1 max-h-[calc(100dvh-8rem)] w-[min(20rem,calc(100vw-2rem))] overflow-y-auto rounded-2xl border border-line bg-surface p-3 shadow-[0_24px_50px_-24px_rgba(15,23,42,0.45)] sm:left-3"
                @keydown.esc.prevent="tableOpen = false"
            >
                <p class="text-xs font-bold text-ink">Sisipkan tabel</p>
                <p class="mt-0.5 text-[11px] text-muted">Tabel dapat diedit langsung di dalam dokumen.</p>

                <div class="mt-3 grid grid-cols-2 gap-2">
                    <div>
                        <label for="editor-table-rows" class="label">Baris</label>
                        <input
                            id="editor-table-rows"
                            v-model.number="tableDraft.rows"
                            type="number"
                            min="1"
                            max="12"
                            class="input h-9 text-xs"
                        />
                    </div>
                    <div>
                        <label for="editor-table-cols" class="label">Kolom</label>
                        <input
                            id="editor-table-cols"
                            v-model.number="tableDraft.cols"
                            type="number"
                            min="1"
                            max="8"
                            class="input h-9 text-xs"
                        />
                    </div>
                </div>

                <label class="mt-3 flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                    <input
                        v-model="tableDraft.header"
                        type="checkbox"
                        class="h-4 w-4 cursor-pointer rounded border-line accent-[rgb(var(--brand))]"
                    />
                    Baris judul (header)
                </label>

                <div class="mt-3 flex justify-end gap-2">
                    <button type="button" class="btn-ghost btn-sm" @click="tableOpen = false">Batal</button>
                    <button type="button" class="btn-primary btn-sm" @click="insertTable">Sisipkan</button>
                </div>
            </div>
        </div>

        <div class="grid min-h-0 flex-1 gap-4 p-3 sm:p-4 xl:grid-cols-[minmax(0,1fr)_17.5rem] xl:grid-rows-[minmax(0,1fr)]">
            <div class="flex min-w-0 min-h-0 flex-col" :class="settingsOpen ? 'order-2 xl:order-none' : 'order-1 xl:order-none'">

                <div
                    ref="canvasRef"
                    class="editor-canvas min-h-0 flex-1 overflow-auto rounded-2xl border border-line/70 p-4 sm:p-8"
                    @scroll.passive="onCanvasScroll"
                    @wheel="onCanvasWheel"
                >
                    <div class="mx-auto w-max">
                        <div
                            v-if="setup.showRuler"
                            class="ruler"
                            :style="{ width: `${pageWidthMm}mm`, zoom: effectiveZoom }"
                            role="group"
                            aria-label="Ruler, batas margin, dan tab stop"
                            title="Klik untuk menambah tab stop; geser penanda tab untuk memindahkan; Ctrl/⌘ mematikan snap"
                            @click="onRulerClick"
                        >
                            <span class="ruler-shade left" :style="{ width: `${setup.margins.left}cm` }" aria-hidden="true"></span>
                            <span class="ruler-shade right" :style="{ width: `${setup.margins.right}cm` }" aria-hidden="true"></span>
                            <template v-for="mark in rulerMarks" :key="mark.key">
                                <span
                                    class="ruler-tick"
                                    :class="{ 'is-major': mark.major }"
                                    :style="{ left: mark.left }"
                                    aria-hidden="true"
                                ></span>
                                <span
                                    v-if="mark.label !== null"
                                    class="ruler-label"
                                    :style="{ left: mark.left }"
                                    aria-hidden="true"
                                >{{ mark.label }}</span>
                            </template>
                            <button
                                v-for="(stop, index) in setup.tabStops"
                                :key="`tab-${index}`"
                                type="button"
                                class="ruler-tabstop"
                                :style="{ left: `${stop}cm` }"
                                :title="`Geser tab stop ${stop} cm; klik untuk menghapus`"
                                :aria-label="`Geser atau hapus tab stop ${stop} cm`"
                                @pointerdown.stop="startTabStopDrag(stop, $event)"
                                @click.stop="onTabStopClick(stop)"
                            ></button>
                            <button
                                type="button"
                                class="ruler-handle"
                                :style="{ left: `${setup.margins.left}cm` }"
                                title="Geser margin kiri"
                                aria-label="Geser margin kiri"
                                @pointerdown.stop="startMarginDrag('left', $event)"
                                @contextmenu.prevent.stop="openHandleMenu('ruler', 'left', $event)"
                                @click.stop
                            ></button>
                            <button
                                type="button"
                                class="ruler-handle"
                                :style="{ right: `${setup.margins.right}cm` }"
                                title="Geser margin kanan"
                                aria-label="Geser margin kanan"
                                @pointerdown.stop="startMarginDrag('right', $event)"
                                @contextmenu.prevent.stop="openHandleMenu('ruler', 'right', $event)"
                                @click.stop
                            ></button>
                        </div>
                        <article ref="paperEl" class="paper relative shrink-0" :class="{ 'is-band-editing': activeBand }" :style="{ ...paperStyle, zoom: effectiveZoom }" @dblclick="onPaperDblClick" @contextmenu.prevent.stop="onPaperContextMenu">
                        <div class="page-sheet-layer pointer-events-none absolute inset-0 z-0" aria-hidden="true">
                            <div
                                v-for="sheet in pageSheets"
                                :key="sheet.key"
                                class="page-sheet"
                                :style="{ top: sheet.top, height: sheet.height }"
                            ></div>
                        </div>
                        <div
                            v-if="!hasHeader"
                            class="doc-band-hit doc-band-hit-top"
                            :style="{ left: `${setup.margins.left}cm`, right: `${setup.margins.right}cm`, height: `${Math.min(1.2, Number(setup.margins.top) || 1.2)}cm` }"
                            title="Klik 2x untuk menambah header"
                            aria-label="Klik dua kali untuk menambah header"
                            @dblclick.prevent.stop="activeBand ? deactivateBand() : activateBand('header')"
                            @pointerdown.stop
                        ></div>
                        <div
                            ref="headerEl"
                            class="doc-page-band doc-page-header"
                            :contenteditable="activeBand === 'header'"
                            :class="{ 'is-band-active': activeBand === 'header', 'is-band-empty': !hasHeader }"
                            role="textbox"
                            aria-label="Header halaman"
                            aria-multiline="true"
                            data-placeholder="Header halaman — klik 2x untuk mengedit"
                            :style="bandStyle('header')"
                            spellcheck="false"
                            @input="onBandInput('header', $event)"
                            @paste="onPaste"
                            @keydown.stop="onEditorKeydown"
                            @dblclick="onBandDblClick('header', $event)"
                            @pointerdown.stop="onBandPointerDown"
                            @click.stop
                        ></div>
                        <div
                            v-if="!hasFooter"
                            class="doc-band-hit doc-band-hit-bottom"
                            :style="{ left: `${setup.margins.left}cm`, right: `${setup.margins.right}cm`, height: `${Math.min(1.2, Number(setup.margins.bottom) || 1.2)}cm` }"
                            title="Klik 2x untuk menambah footer"
                            aria-label="Klik dua kali untuk menambah footer"
                            @dblclick.prevent.stop="activeBand ? deactivateBand() : activateBand('footer')"
                            @pointerdown.stop
                        ></div>
                        <div
                            ref="footerEl"
                            class="doc-page-band doc-page-footer"
                            :contenteditable="activeBand === 'footer'"
                            :class="{ 'is-band-active': activeBand === 'footer', 'is-band-empty': !hasFooter }"
                            role="textbox"
                            aria-label="Footer halaman"
                            aria-multiline="true"
                            data-placeholder="Footer halaman — klik 2x untuk mengedit"
                            :style="bandStyle('footer')"
                            spellcheck="false"
                            @input="onBandInput('footer', $event)"
                            @paste="onPaste"
                            @keydown.stop="onEditorKeydown"
                            @dblclick="onBandDblClick('footer', $event)"
                            @pointerdown.stop="onBandPointerDown"
                            @click.stop
                        ></div>
                        <div v-if="setup.showGuides" class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
                            <span class="guide-line absolute border-t" :style="{ top: `${setup.margins.top}cm`, left: `${setup.margins.left}cm`, right: `${setup.margins.right}cm` }"></span>
                            <span class="guide-line absolute border-b" :style="{ bottom: `${setup.margins.bottom}cm`, left: `${setup.margins.left}cm`, right: `${setup.margins.right}cm` }"></span>
                            <span class="guide-line absolute border-l" :style="{ top: `${setup.margins.top}cm`, bottom: `${setup.margins.bottom}cm`, left: `${setup.margins.left}cm` }"></span>
                            <span class="guide-line absolute border-r" :style="{ top: `${setup.margins.top}cm`, bottom: `${setup.margins.bottom}cm`, right: `${setup.margins.right}cm` }"></span>
                        </div>
                        <span
                            v-if="tabGuide !== null"
                            class="tab-guide"
                            :style="{ left: `${tabGuide}cm` }"
                            aria-hidden="true"
                        ></span>
                        <span
                            v-if="imageAnchorGuide.visible"
                            class="image-anchor-guide"
                            :style="{
                                left: `${imageAnchorGuide.left}px`,
                                top: `${imageAnchorGuide.top}px`,
                                height: `${imageAnchorGuide.height}px`,
                            }"
                            aria-hidden="true"
                        ></span>
                        <div class="relative z-10 flex min-h-0 flex-1 flex-col" style="order: 2">
                            <div
                                ref="editor"
                                class="doc-content"
                                :contenteditable="!activeBand"
                                role="textbox"
                                aria-multiline="true"
                                :aria-label="`Isi ${docTitle}`"
                                :data-placeholder="placeholder"
                                :style="editorStyle"
                                spellcheck="true"
                                @input="onEditorInput"
                                @paste="onPaste"
                                @keydown="onEditorKeydown"
                                @click="onEditorClick"
                                @pointerdown="onEditorPointerDown"
                            ></div>
                            <p
                                v-if="isEmpty"
                                class="doc-placeholder pointer-events-none absolute inset-x-0 top-0"
                                :style="{ fontFamily: setup.font, lineHeight: setup.lineHeight }"
                                aria-hidden="true"
                            >
                                {{ placeholder }}
                            </p>

                            <div
                                v-if="selectedImage"
                                class="image-resizer"
                                :style="{
                                    left: `${resizeBox.left}px`,
                                    top: `${resizeBox.top}px`,
                                    width: `${resizeBox.width}px`,
                                    height: `${resizeBox.height}px`,
                                }"
                            >
                                <button
                                    v-for="handle in ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w']"
                                    :key="handle"
                                    type="button"
                                    class="resize-handle"
                                    :class="handle"
                                    title="Tarik untuk resize"
                                    :aria-label="`Resize gambar dari sudut ${handle}`"
                                    @pointerdown.stop="startImageResize(handle, $event)"
                                    @contextmenu.prevent.stop="openHandleMenu('image', 0, $event)"
                                ></button>
                            </div>

                            <div
                                v-if="activeTable && (tableHandles.columns.length || tableHandles.rows.length)"
                                class="table-resize-layer"
                            >
                                <button
                                    v-for="handle in tableHandles.columns"
                                    :key="handle.key"
                                    type="button"
                                    class="table-col-handle"
                                    :style="{
                                        left: `${handle.left}px`,
                                        top: `${handle.top}px`,
                                        height: `${handle.height}px`,
                                    }"
                                    title="Geser lebar kolom"
                                    :aria-label="`Geser lebar kolom ${handle.index + 1}`"
                                    @pointerdown.stop="startTableColumnResize(handle.index, $event)"
                                    @contextmenu.prevent.stop="openHandleMenu('column', handle.index, $event)"
                                ></button>
                                <button
                                    v-for="handle in tableHandles.rows"
                                    :key="handle.key"
                                    type="button"
                                    class="table-row-handle"
                                    :style="{
                                        left: `${handle.left}px`,
                                        top: `${handle.top}px`,
                                        width: `${handle.width}px`,
                                    }"
                                    title="Geser tinggi baris"
                                    :aria-label="`Geser tinggi baris ${handle.index + 1}`"
                                    @pointerdown.stop="startTableRowResize(handle.index, $event)"
                                    @contextmenu.prevent.stop="openHandleMenu('row', handle.index, $event)"
                                    @dblclick.stop="fitTableRowHeight(handle.index)"
                                ></button>
                            </div>
                        </div>
                    </article>
                    </div>
                </div>

                <div class="mt-2 flex shrink-0 flex-wrap items-center justify-between gap-2 px-1 text-[11px] text-muted">
                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span>{{ stats.words }} kata</span>
                        <span aria-hidden="true">·</span>
                        <span>{{ stats.chars }} karakter</span>
                        <span aria-hidden="true">·</span>
                        <span>±{{ stats.pages }} halaman</span>
                        <span v-if="isEmpty" class="text-muted/80">· mulai menulis untuk melihat hitungan</span>
                    </p>

                    <div class="flex items-center gap-1">
                        <div class="mr-1 flex items-center gap-1 border-r border-line pr-2">
                            <button
                                type="button"
                                class="tool h-8 w-8 disabled:cursor-not-allowed disabled:opacity-35"
                                aria-label="Halaman sebelumnya"
                                title="Halaman sebelumnya"
                                :disabled="currentPage <= 1"
                                @click="goToPage(currentPage - 1)"
                            >
                                <i class="ph-light ph-caret-left text-sm" aria-hidden="true"></i>
                            </button>
                            <span class="min-w-[4.5rem] text-center font-mono text-[10px] text-muted">
                                {{ currentPage }} / {{ pageCount }}
                            </span>
                            <button
                                type="button"
                                class="tool h-8 w-8 disabled:cursor-not-allowed disabled:opacity-35"
                                aria-label="Halaman berikutnya"
                                title="Halaman berikutnya"
                                :disabled="currentPage >= pageCount"
                                @click="goToPage(currentPage + 1)"
                            >
                                <i class="ph-light ph-caret-right text-sm" aria-hidden="true"></i>
                            </button>
                        </div>
                        <button type="button" class="tool h-8 w-8" aria-label="Perkecil tampilan" title="Perkecil" @click="zoomOut">
                            <i class="ph-light ph-minus text-sm" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="min-w-12 cursor-pointer rounded-lg px-2 py-1 text-center font-mono text-[11px] text-muted transition hover:bg-elevated hover:text-ink" title="Reset ke 100%" @click="resetZoom">
                            {{ zoomPercent }}%
                        </button>
                        <button type="button" class="tool h-8 w-8" aria-label="Perbesar tampilan" title="Perbesar" @click="zoomIn">
                            <i class="ph-light ph-plus text-sm" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="chip !py-1 text-[10px]" :class="{ 'is-active': fitWidth }" @click="fitToWidth">
                            Fit
                        </button>
                    </div>
                </div>
            </div>

            <aside
                id="editor-settings"
                :class="['min-h-0 overflow-y-auto p-4', settingsOpen ? 'order-1 block xl:order-none' : 'order-2 hidden xl:order-none xl:block']"
            >
                <div class="context-toolbar-sidebar mb-3">
                <div
                    v-if="selectedImage"
                    class="context-toolbar-sidebar flex flex-wrap items-center gap-2 rounded-xl border border-line/70 bg-surface px-2.5 py-2 text-[11px]"
                >
                    <span class="inline-flex items-center gap-1 font-semibold text-ink">
                        <i class="ph-light ph-image text-sm text-brand" aria-hidden="true"></i>
                        Gambar
                    </span>
                    <label class="flex items-center gap-1 text-muted">
                        Wrap
                        <select
                            v-model="selectedImageWrap"
                            class="rounded-lg border border-line bg-surface px-1.5 py-1 text-[11px] text-ink"
                            @change="setSelectedImageWrap($event.target.value)"
                        >
                            <option v-for="wrap in IMAGE_WRAPS" :key="wrap.value" :value="wrap.value">{{ wrap.label }}</option>
                        </select>
                    </label>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-elevated px-2 py-1 font-mono text-[10px] text-muted">
                        {{ selectedImageSize.width }} × {{ selectedImageSize.height }} px
                    </span>
                    <button
                        type="button"
                        class="cursor-pointer rounded-lg px-2 py-1 font-semibold text-brand transition hover:bg-brand-soft"
                        @click="resetSelectedImageSize"
                    >
                        Ukuran asli
                    </button>
                    <button
                        type="button"
                        class="cursor-pointer rounded-lg px-2 py-1 font-semibold text-brand transition hover:bg-brand-soft"
                        @click="copySelectedImage"
                    >
                        Salin
                    </button>
                    <button
                        type="button"
                        class="cursor-pointer rounded-lg px-2 py-1 font-semibold text-brand transition hover:bg-brand-soft"
                        @click="cutSelectedImage"
                    >
                        Potong
                    </button>
                    <span class="text-[10px] leading-relaxed text-muted">{{ selectedImageHint }}</span>
                    <button
                        type="button"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg px-2 py-1 font-semibold text-danger transition hover:bg-danger-soft"
                        @click="deleteSelectedImage"
                    >
                        <i class="ph-light ph-trash text-sm" aria-hidden="true"></i>
                        Hapus
                    </button>
                </div>

                <div
                    v-else-if="activeTable"
                    class="context-toolbar-sidebar flex flex-col gap-2 rounded-xl border border-line/70 bg-surface p-2.5 text-[11px]"
                >
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center gap-1 font-semibold text-ink">
                            <i class="ph-light ph-table text-sm text-brand" aria-hidden="true"></i>
                            Tabel
                        </span>
                        <div class="flex items-center gap-0.5 rounded-lg bg-elevated p-0.5" role="group" aria-label="Cakupan pengaturan tabel">
                            <button
                                type="button"
                                class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold transition"
                                :class="tableScope === 'cell' ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink'"
                                :aria-pressed="tableScope === 'cell'"
                                title="Terapkan ke sel aktif"
                                @click="tableScope = 'cell'"
                            >
                                Sel
                            </button>
                            <button
                                type="button"
                                class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold transition"
                                :class="tableScope === 'table' ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink'"
                                :aria-pressed="tableScope === 'table'"
                                title="Terapkan ke semua sel"
                                @click="tableScope = 'table'"
                            >
                                Tabel
                            </button>
                        </div>
                        <span v-if="cellSelectionCount > 1" class="rounded-full bg-brand-soft px-2 py-0.5 text-[10px] font-semibold text-brand">
                            {{ cellSelectionCount }} sel
                        </span>
                    </div>

                    <div class="border-t border-line/70 pt-2">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[9px] font-bold uppercase tracking-[0.12em] text-muted">Border</p>
                            <span class="text-[9px] text-muted">Atur per sisi</span>
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1">
                            <select
                                v-model="tableStyle.borderStyle"
                                class="h-7 rounded-lg border border-line bg-surface px-1 text-[10px] text-ink"
                                aria-label="Gaya border tabel"
                                @change="applyTableBorder"
                            >
                                <option value="solid">Garis</option>
                                <option value="dashed">Putus</option>
                                <option value="dotted">Titik</option>
                                <option value="none">Tanpa</option>
                            </select>
                            <select
                                v-model="tableStyle.borderWidth"
                                class="h-7 rounded-lg border border-line bg-surface px-1 text-[10px] text-ink"
                                aria-label="Ketebalan border tabel"
                                @change="applyTableBorder"
                            >
                                <option value="1">1 px</option>
                                <option value="2">2 px</option>
                                <option value="3">3 px</option>
                            </select>
                            <ColorPicker
                                :model-value="tableStyle.borderColor"
                                label="Warna border tabel"
                                @update:model-value="setTableBorderColor"
                            />
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1" role="group" aria-label="Sisi border">
                            <span class="text-[10px] font-semibold text-muted">Sisi</span>
                            <button
                                v-for="(label, side) in { top: 'Atas', right: 'Kanan', bottom: 'Bawah', left: 'Kiri' }"
                                :key="side"
                                type="button"
                                class="chip !px-2 !py-0.5 !text-[10px]"
                                :class="{ 'is-active': tableStyle.borderSides[side] }"
                                :aria-pressed="tableStyle.borderSides[side]"
                                :title="`Aktifkan border ${label.toLowerCase()}`"
                                @click="toggleTableBorderSide(side)"
                            >
                                {{ label }}
                            </button>
                        </div>
                    </div>

                    <div class="border-t border-line/70 pt-2">
                        <p class="text-[9px] font-bold uppercase tracking-[0.12em] text-muted">Isi sel</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1">
                            <span class="text-[10px] font-semibold text-muted">Warna</span>
                            <ColorPicker
                                :model-value="tableStyle.fillColor"
                                label="Warna isi sel"
                                @update:model-value="setTableFillColor"
                            />
                            <button type="button" class="chip !py-0.5 !text-[10px]" title="Warnai semua sel" @click="applyTableFillAll">
                                Semua sel
                            </button>
                            <button type="button" class="chip !py-0.5 !text-[10px]" title="Buat isi tabel transparan" @click="setTableFillTransparent">
                                Transparan
                            </button>
                        </div>
                    </div>

                    <div class="border-t border-line/70 pt-2">
                        <p class="text-[9px] font-bold uppercase tracking-[0.12em] text-muted">Format teks</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1" role="group" aria-label="Perataan teks sel">
                            <span class="text-[10px] font-semibold text-muted">Rata</span>
                            <button
                                v-for="align in [
                                    { value: 'left', icon: 'ph-text-align-left', label: 'Kiri' },
                                    { value: 'center', icon: 'ph-text-align-center', label: 'Tengah' },
                                    { value: 'right', icon: 'ph-text-align-right', label: 'Kanan' },
                                ]"
                                :key="align.value"
                                type="button"
                                class="chip !px-2 !py-0.5 !text-[10px]"
                                :class="{ 'is-active': tableCellStyle.textAlign === align.value }"
                                :aria-pressed="tableCellStyle.textAlign === align.value"
                                :title="`Rata ${align.label.toLowerCase()}`"
                                @click="setTableCellTextAlign(align.value)"
                            >
                                <i :class="['ph-light', align.icon]" aria-hidden="true"></i>
                            </button>
                            <span class="mx-0.5 h-4 w-px bg-line" aria-hidden="true"></span>
                            <span class="text-[10px] font-semibold text-muted">Vertikal</span>
                            <button
                                v-for="vertical in [
                                    { value: 'top', label: 'Atas' },
                                    { value: 'middle', label: 'Tengah' },
                                    { value: 'bottom', label: 'Bawah' },
                                ]"
                                :key="vertical.value"
                                type="button"
                                class="chip !px-2 !py-0.5 !text-[10px]"
                                :class="{ 'is-active': tableCellStyle.verticalAlign === vertical.value }"
                                :aria-pressed="tableCellStyle.verticalAlign === vertical.value"
                                :title="`Vertikal ${vertical.label.toLowerCase()}`"
                                @click="setTableCellVerticalAlign(vertical.value)"
                            >
                                {{ vertical.label }}
                            </button>
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                            <label class="inline-flex items-center gap-1 text-[10px] font-semibold text-muted">
                                Padding
                                <input
                                    v-model.number="tableCellStyle.padding"
                                    type="number"
                                    min="0"
                                    max="48"
                                    step="1"
                                    class="h-6 w-11 rounded-md border border-line bg-surface px-1 text-center text-[10px] text-ink"
                                    aria-label="Padding sel dalam piksel"
                                    @change="applyTableCellPadding"
                                />
                                px
                            </label>
                            <label class="inline-flex items-center gap-1 text-[10px] font-semibold text-muted" title="Default spasi baris sel; pengaturan Spasi baris per paragraf di toolbar menimpa nilai ini.">
                                Spasi baris sel
                                <select
                                    class="h-7 rounded-lg border border-line bg-surface px-1 text-[10px] text-ink"
                                    :value="tableCellStyle.lineHeight"
                                    aria-label="Spasi baris sel"
                                    title="Default spasi baris sel; pengaturan Spasi baris per paragraf di toolbar menimpa nilai ini."
                                    @change="setTableCellLineHeight($event.target.value)"
                                >
                                    <option value="default">Default</option>
                                    <option value="1">1,0</option>
                                    <option value="1.15">1,15</option>
                                    <option value="1.5">1,5</option>
                                    <option value="1.75">1,75</option>
                                    <option value="2">2,0</option>
                                </select>
                            </label>
                        </div>
                    </div>

                    <div class="border-t border-line/70 pt-2">
                        <p class="text-[9px] font-bold uppercase tracking-[0.12em] text-muted">Baris &amp; kolom</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1">
                            <button type="button" class="chip !py-0.5 !text-[10px]" @click="addTableRow">
                                <i class="ph-light ph-plus text-xs" aria-hidden="true"></i>
                                Baris
                            </button>
                            <button type="button" class="chip !py-0.5 !text-[10px]" @click="addTableColumn">
                                <i class="ph-light ph-plus text-xs" aria-hidden="true"></i>
                                Kolom
                            </button>
                            <button
                                type="button"
                                class="chip !py-0.5 !text-[10px]"
                                :class="{ 'opacity-45': cellSelectionCount < 2 }"
                                title="Gabungkan sel yang dipilih"
                                @click="mergeSelectedTableCells"
                            >
                                <i class="ph-light ph-selection-plus text-xs" aria-hidden="true"></i>
                                Gabung sel
                            </button>
                            <button type="button" class="chip !py-0.5 !text-[10px]" title="Tinggi baris mengikuti isi" @click="fitTableRowHeights">
                                Tinggi otomatis
                            </button>
                            <button type="button" class="chip !py-0.5 !text-[10px]" @click="deleteTableRow">Hapus baris</button>
                            <button type="button" class="chip !py-0.5 !text-[10px]" @click="deleteTableColumn">Hapus kolom</button>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="mt-0.5 inline-flex w-full cursor-pointer items-center justify-center gap-1 rounded-lg px-2 py-1 font-semibold text-danger transition hover:bg-danger-soft"
                        @click="deleteTable"
                    >
                        <i class="ph-light ph-trash text-sm" aria-hidden="true"></i>
                        Hapus tabel
                    </button>
                </div>
                <div
                    v-if="!selectedImage && !activeTable"
                    class="flex items-center gap-2 rounded-xl border border-dashed border-line/70 bg-surface/40 px-2.5 text-[10px] text-muted"
                >
                    <i class="ph-light ph-cursor-click text-sm" aria-hidden="true"></i>
                    <span class="truncate">Klik teks, gambar, atau tabel untuk opsi kontekstual.</span>
                </div>
                </div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold">Pengaturan kertas</h3>
                        <p class="mt-0.5 text-[11px] text-muted">Format {{ paper.label }} · {{ orientationLabel }}</p>
                    </div>
                    <button type="button" class="icon-btn-sm h-8 w-8 xl:hidden" aria-label="Tutup pengaturan" @click="settingsOpen = false">
                        <i class="ph-light ph-x text-sm" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="editor-paper-size" class="label">Ukuran kertas</label>
                        <select id="editor-paper-size" v-model="setup.size" class="select h-9 text-xs">
                            <option v-for="(item, key) in PAPER_SIZES" :key="key" :value="key">
                                {{ item.label }} · {{ item.hint }}
                            </option>
                        </select>
                        <p class="mt-1 text-[10px] text-muted">{{ paperHint }}</p>
                    </div>

                    <div>
                        <span class="label">Orientasi</span>
                        <div class="grid grid-cols-2 gap-1 rounded-xl bg-elevated p-1">
                            <button
                                type="button"
                                class="cursor-pointer rounded-lg px-2 py-1.5 text-xs font-semibold transition"
                                :class="setup.orientation === 'portrait' ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink'"
                                :aria-pressed="setup.orientation === 'portrait'"
                                @click="setup.orientation = 'portrait'"
                            >
                                Tegak
                            </button>
                            <button
                                type="button"
                                class="cursor-pointer rounded-lg px-2 py-1.5 text-xs font-semibold transition"
                                :class="setup.orientation === 'landscape' ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink'"
                                :aria-pressed="setup.orientation === 'landscape'"
                                @click="setup.orientation = 'landscape'"
                            >
                                Mendatar
                            </button>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label for="editor-margin-preset" class="label mb-0">Margin (cm)</label>
                            <span class="font-mono text-[10px] text-muted">{{ setup.marginPreset === 'custom' ? 'Kustom' : 'Preset' }}</span>
                        </div>
                        <select
                            id="editor-margin-preset"
                            v-model="setup.marginPreset"
                            class="select mt-1.5 h-9 text-xs"
                            @change="applyMarginPreset($event.target.value)"
                        >
                            <option v-for="(preset, key) in MARGIN_PRESETS" :key="key" :value="key">
                                {{ preset.label }}
                            </option>
                            <option value="custom">Kustom</option>
                        </select>

                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <label v-for="field in [
                                { key: 'top', label: 'Atas' },
                                { key: 'bottom', label: 'Bawah' },
                                { key: 'left', label: 'Kiri' },
                                { key: 'right', label: 'Kanan' },
                            ]" :key="field.key" class="block">
                                <span class="mb-1 block text-[10px] font-semibold text-muted">{{ field.label }}</span>
                                <span class="relative block">
                                    <input
                                        v-model.number="setup.margins[field.key]"
                                        type="number"
                                        min="0.5"
                                        max="8"
                                        step="0.1"
                                        class="input h-9 pr-8 text-xs"
                                        :aria-label="`Margin ${field.label} (cm)`"
                                        @input="markCustomMargin"
                                    />
                                    <span class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] text-muted">cm</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="border-t border-line pt-4">
                        <h3 class="text-sm font-bold">Tipografi</h3>
                        <div class="mt-3 space-y-3">
                            <div>
                                <label for="editor-font" class="label">Font dokumen</label>
                                <select id="editor-font" v-model="setup.font" class="select h-9 text-xs">
                                    <option
                                        v-for="font in FONT_OPTIONS"
                                        :key="font.value"
                                        :value="font.value"
                                        :style="{ fontFamily: font.value }"
                                    >
                                        {{ font.label }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label for="editor-paragraph-spacing" class="label">Jarak paragraf</label>
                                <select id="editor-paragraph-spacing" v-model="setup.paragraphSpacing" class="select h-9 text-xs">
                                    <option value="0">Tanpa jarak</option>
                                    <option value="0.25">Rapat · 0,25em</option>
                                    <option value="0.5">Normal · 0,5em</option>
                                    <option value="0.75">Longgar · 0,75em</option>
                                </select>
                                <p class="mt-1 text-[10px] leading-relaxed text-muted">
                                    Jarak default antara akhir paragraf dan paragraf berikutnya. Untuk paragraf tertentu—termasuk di sel tabel/header/footer—gunakan kontrol <strong>Jarak</strong> di toolbar.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-line pt-4">
                        <h3 class="text-sm font-bold">Header &amp; footer</h3>
                        <p class="mt-1 text-[10px] leading-relaxed text-muted">
                            Klik dua kali area header/footer untuk masuk mode edit. Saat berada di mode header/footer, klik dua kali area dokumen di luar band aktif untuk keluar. Toolbar atas berlaku untuk header/footer, sama seperti badan surat; tidak ada perataan khusus header/footer—gunakan tombol perataan toolbar pada paragraf seperti di body.
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                class="chip justify-center !py-1.5 !text-[11px]"
                                :class="{ 'is-active': activeBand === 'header' }"
                                @click="activateBand('header')"
                            >
                                Edit header
                            </button>
                            <button
                                type="button"
                                class="chip justify-center !py-1.5 !text-[11px]"
                                :class="{ 'is-active': activeBand === 'footer' }"
                                @click="activateBand('footer')"
                            >
                                Edit footer
                            </button>
                        </div>
                        <div v-if="activeBand" class="mt-2 flex items-center justify-between gap-2 rounded-lg bg-brand-soft px-2 py-1.5 text-[10px] font-semibold text-brand">
                            <span>Mode edit {{ activeBand === 'header' ? 'header' : 'footer' }}</span>
                            <button type="button" class="underline underline-offset-2" @click="deactivateBand">Selesai</button>
                        </div>
                        <p class="mt-2 text-[10px] leading-relaxed text-muted">
                            Page break: tombol <strong>Page break</strong> di toolbar atau <kbd>Ctrl/⌘+Enter</kbd>. Tekan <kbd>Esc</kbd> untuk keluar dari mode header/footer.
                        </p>
                    </div>

                    <div class="space-y-2 border-t border-line pt-4">
                        <label class="flex cursor-pointer items-center justify-between gap-3 text-xs font-semibold text-ink">
                            <span>Tampilkan garis margin</span>
                            <input
                                v-model="setup.showGuides"
                                type="checkbox"
                                class="h-4 w-4 cursor-pointer rounded border-line accent-[rgb(var(--brand))]"
                            />
                        </label>
                        <label class="flex cursor-pointer items-center justify-between gap-3 text-xs font-semibold text-ink">
                            <span>Tampilkan ruler</span>
                            <input
                                v-model="setup.showRuler"
                                type="checkbox"
                                class="h-4 w-4 cursor-pointer rounded border-line accent-[rgb(var(--brand))]"
                            />
                        </label>
                        <p class="text-[10px] leading-relaxed text-muted">
                            Klik ruler untuk menaruh tab stop. Ruler memakai snap 0,1 cm. Tahan Ctrl/⌘ saat menggeser margin atau penanda tab untuk mematikan snap. Geser penanda tab untuk memindahkannya; garis titik-titik membantu posisinya.
                        </p>
                        <button
                            v-if="setup.tabStops.length"
                            type="button"
                            class="cursor-pointer text-left text-[10px] font-semibold text-brand hover:underline"
                            @click="clearTabStops"
                        >
                            Hapus semua tab stop ({{ setup.tabStops.length }})
                        </button>
                    </div>
                </div>
                <slot name="sidebar-footer" />
            </aside>
        </div>
    <Teleport to="body">
        <Transition name="handle-menu">
        <div
            v-if="handleMenu.open"
            class="pointer-events-none fixed inset-0 z-[80]"
        >
            <div
                data-handle-menu
                class="pointer-events-auto absolute w-56 max-h-[70vh] overflow-y-auto rounded-xl border border-line bg-surface p-1.5 shadow-2xl"
                :style="{ left: `${handleMenu.x}px`, top: `${handleMenu.y}px` }"
                role="menu"
                :aria-label="handleMenuTitle"
                @click.stop
                @contextmenu.prevent
            >
                <p class="px-2.5 pb-1.5 pt-1 text-[10px] font-bold uppercase tracking-[0.12em] text-muted">
                    {{ handleMenuTitle }}
                </p>

                <template v-if="handleMenu.hasImageBehind">
                    <button type="button" class="handle-menu-item" @click="selectImageBehindFromMenu">
                        <i class="ph-light ph-image text-sm" aria-hidden="true"></i>
                        Pilih gambar di belakang
                    </button>
                    <span class="my-1 block h-px bg-line" aria-hidden="true"></span>
                </template>

                <template v-if="handleMenu.kind === 'column'">
                    <button type="button" class="handle-menu-item" @click="deleteTableColumnAt(handleMenu.index)">
                        <i class="ph-light ph-columns text-sm" aria-hidden="true"></i>
                        Hapus kolom
                    </button>
                    <button type="button" class="handle-menu-item" @click="fillTableColumnAt(handleMenu.index)">
                        <i class="ph-light ph-paint-bucket text-sm" aria-hidden="true"></i>
                        Warnai kolom
                    </button>
                </template>

                <template v-else-if="handleMenu.kind === 'row'">
                    <button type="button" class="handle-menu-item" @click="deleteTableRowAt(handleMenu.index)">
                        <i class="ph-light ph-rows text-sm" aria-hidden="true"></i>
                        Hapus baris
                    </button>
                    <button type="button" class="handle-menu-item" @click="fillTableRowAt(handleMenu.index)">
                        <i class="ph-light ph-paint-bucket text-sm" aria-hidden="true"></i>
                        Warnai baris
                    </button>
                </template>

                <template v-else-if="handleMenu.kind === 'cell'">
                    <button type="button" class="handle-menu-item" @click="deleteTableRow(); closeHandleMenu()">
                        <i class="ph-light ph-rows text-sm" aria-hidden="true"></i>
                        Hapus baris
                    </button>
                    <button type="button" class="handle-menu-item" @click="deleteTableColumn(); closeHandleMenu()">
                        <i class="ph-light ph-columns text-sm" aria-hidden="true"></i>
                        Hapus kolom
                    </button>
                    <button type="button" class="handle-menu-item" @click="applyTableCellFill(); closeHandleMenu()">
                        <i class="ph-light ph-paint-bucket text-sm" aria-hidden="true"></i>
                        Warnai sel ini
                    </button>
                    <button type="button" class="handle-menu-item" @click="applyTableFillAll(); closeHandleMenu()">
                        <i class="ph-light ph-fill text-sm" aria-hidden="true"></i>
                        Warnai semua sel
                    </button>
                    <button
                        type="button"
                        class="handle-menu-item text-danger"
                        @click="deleteTable(); closeHandleMenu()"
                    >
                        <i class="ph-light ph-trash text-sm" aria-hidden="true"></i>
                        Hapus tabel
                    </button>
                </template>

                <template v-else-if="handleMenu.kind === 'selection'">
                    <button type="button" class="handle-menu-item" @click="cutSelection">
                        <i class="ph-light ph-scissors text-sm" aria-hidden="true"></i>
                        Potong
                    </button>
                    <button type="button" class="handle-menu-item" @click="copySelection">
                        <i class="ph-light ph-copy text-sm" aria-hidden="true"></i>
                        Salin
                    </button>
                    <button type="button" class="handle-menu-item" @click="pasteFromClipboard">
                        <i class="ph-light ph-clipboard text-sm" aria-hidden="true"></i>
                        Tempel
                    </button>
                    <span class="my-1 block h-px bg-line" aria-hidden="true"></span>
                    <button
                        type="button"
                        class="handle-menu-item"
                        @click="run('bold'); closeHandleMenu()"
                    >
                        <i class="ph-light ph-text-b text-sm" aria-hidden="true"></i>
                        Tebal
                    </button>
                    <button
                        type="button"
                        class="handle-menu-item"
                        @click="run('italic'); closeHandleMenu()"
                    >
                        <i class="ph-light ph-text-italic text-sm" aria-hidden="true"></i>
                        Miring
                    </button>
                    <button
                        type="button"
                        class="handle-menu-item"
                        @click="run('underline'); closeHandleMenu()"
                    >
                        <i class="ph-light ph-text-underline text-sm" aria-hidden="true"></i>
                        Garis bawah
                    </button>
                    <button
                        type="button"
                        class="handle-menu-item"
                        @click="openLinkFromMenu"
                    >
                        <i class="ph-light ph-link text-sm" aria-hidden="true"></i>
                        Buat tautan
                    </button>
                    <button
                        type="button"
                        class="handle-menu-item"
                        @click="clearFormatting(); closeHandleMenu()"
                    >
                        <i class="ph-light ph-eraser text-sm" aria-hidden="true"></i>
                        Hapus format
                    </button>
                </template>

                <template v-else-if="handleMenu.kind === 'general'">
                    <button type="button" class="handle-menu-item" @click="pasteFromClipboard">
                        <i class="ph-light ph-clipboard text-sm" aria-hidden="true"></i>
                        Tempel
                    </button>
                    <span class="my-1 block h-px bg-line" aria-hidden="true"></span>
                    <button type="button" class="handle-menu-item" @click="insertImageFromMenu">
                        <i class="ph-light ph-image text-sm" aria-hidden="true"></i>
                        Sisipkan gambar
                    </button>
                    <button type="button" class="handle-menu-item" @click="insertTableFromMenu">
                        <i class="ph-light ph-table text-sm" aria-hidden="true"></i>
                        Sisipkan tabel
                    </button>
                    <button type="button" class="handle-menu-item" @click="insertRuleFromMenu">
                        <i class="ph-light ph-minus text-sm" aria-hidden="true"></i>
                        Garis pemisah
                    </button>
                </template>

                <template v-else-if="handleMenu.kind === 'image'">
                    <button
                        type="button"
                        class="handle-menu-item"
                        @click="copySelectedImage"
                    >
                        <i class="ph-light ph-copy text-sm" aria-hidden="true"></i>
                        Salin gambar
                    </button>
                    <button
                        type="button"
                        class="handle-menu-item"
                        @click="cutSelectedImage"
                    >
                        <i class="ph-light ph-scissors text-sm" aria-hidden="true"></i>
                        Potong gambar
                    </button>
                    <span class="my-1 block h-px bg-line" aria-hidden="true"></span>
                    <button
                        type="button"
                        class="handle-menu-item"
                        @click="resetSelectedImageSize(); closeHandleMenu()"
                    >
                        <i class="ph-light ph-arrows-out text-sm" aria-hidden="true"></i>
                        Ukuran asli
                    </button>
                    <button type="button" class="handle-menu-item" @click="setMenuImageWrap('behind')">
                        <i class="ph-light ph-arrow-line-down text-sm" aria-hidden="true"></i>
                        Di belakang teks
                    </button>
                    <button type="button" class="handle-menu-item" @click="setMenuImageWrap('front')">
                        <i class="ph-light ph-arrow-line-up text-sm" aria-hidden="true"></i>
                        Di depan teks
                    </button>
                    <button
                        type="button"
                        class="handle-menu-item text-danger"
                        @click="deleteSelectedImage(); closeHandleMenu()"
                    >
                        <i class="ph-light ph-trash text-sm" aria-hidden="true"></i>
                        Hapus gambar
                    </button>
                </template>

                <template v-else-if="handleMenu.kind === 'ruler'">
                    <button type="button" class="handle-menu-item" @click="setRulerMargin(handleMenu.side, 2.54)">
                        <i class="ph-light ph-arrows-out-line-horizontal text-sm" aria-hidden="true"></i>
                        Margin normal · 2,54 cm
                    </button>
                    <button type="button" class="handle-menu-item" @click="setRulerMargin(handleMenu.side, 1.27)">
                        <i class="ph-light ph-arrows-in-line-horizontal text-sm" aria-hidden="true"></i>
                        Margin sempit · 1,27 cm
                    </button>
                </template>
            </div>
        </div>
        </Transition>
    </Teleport>

    <ConfirmModal
        :open="clearConfirmOpen"
        title="Bersihkan dokumen?"
        message="Isi surat, header, footer, dan judul akan dihapus. Pengaturan kertas tetap dipertahankan."
        confirm-label="Bersihkan dokumen"
        @close="clearConfirmOpen = false"
        @confirm="clearDocument"
    />
    </section>
</template>

<style scoped>
.tool {
    display: inline-grid;
    height: 2rem;
    width: 2rem;
    place-items: center;
    border-radius: 0.55rem;
    color: rgb(var(--muted));
    transition:
        background-color 180ms ease,
        color 180ms ease,
        transform 180ms ease;
    cursor: pointer;
}

.tool:hover {
    background: rgb(var(--elevated));
    color: rgb(var(--ink));
}

.tool:active {
    transform: scale(0.94);
}

.tool.is-active {
    background: rgb(var(--brand-soft));
    color: rgb(var(--brand));
}

.tool-divider {
    display: inline-block;
    height: 1.5rem;
    width: 1px;
    margin: 0 0.2rem;
    background: rgb(var(--line) / 0.8);
}

.editor-select {
    height: 2.25rem;
    cursor: pointer;
    border: 1px solid rgb(var(--line) / 0.75);
    border-radius: 0.55rem;
    background-color: rgb(var(--surface));
    padding: 0 0.5rem;
    font-size: 0.72rem;
    font-weight: 600;
    color: rgb(var(--ink));
    transition:
        border-color 180ms ease,
        background-color 180ms ease;
}

.editor-select:hover {
    background-color: rgb(var(--elevated));
}

.editor-select:focus {
    border-color: rgb(var(--brand));
    outline: none;
    box-shadow: 0 0 0 3px rgb(var(--brand) / 0.15);
}

input[type='number']::-webkit-inner-spin-button,
input[type='number']::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

input[type='number'] {
    -moz-appearance: textfield;
}

.context-toolbar-sidebar {
    min-width: 0;
}

.editor-canvas {
    justify-content: safe center;
    background-color: rgb(var(--elevated) / 0.55);
    background-image: radial-gradient(rgb(var(--line) / 0.75) 1px, transparent 1px);
    background-size: 18px 18px;
}

.ruler {
    position: relative;
    height: 26px;
    margin: 0 auto 8px;
    overflow: hidden;
    border: 1px solid #cbd5e1;
    border-radius: 5px;
    background: #f8fafc;
    color: #64748b;
    user-select: none;
}

.ruler-shade {
    position: absolute;
    top: 0;
    bottom: 0;
    z-index: 0;
    background: rgb(37 99 235 / 0.08);
}

.ruler-shade.left {
    left: 0;
    border-right: 1px dashed rgb(37 99 235 / 0.35);
}

.ruler-shade.right {
    right: 0;
    border-left: 1px dashed rgb(37 99 235 / 0.35);
}

.ruler-tick {
    position: absolute;
    bottom: 0;
    z-index: 1;
    width: 1px;
    height: 6px;
    background: #cbd5e1;
    transform: translateX(-0.5px);
}

.ruler-tick.is-major {
    height: 10px;
    background: #94a3b8;
}

.ruler-label {
    position: absolute;
    top: 2px;
    z-index: 2;
    font-size: 8px;
    line-height: 1;
    color: #64748b;
    transform: translateX(-50%);
}

.ruler-handle {
    position: absolute;
    top: -1px;
    bottom: -1px;
    z-index: 3;
    width: 12px;
    cursor: ew-resize;
    transform: translateX(-50%);
    background: transparent;
}

.ruler-handle::before {
    content: '';
    position: absolute;
    top: 0;
    bottom: 0;
    left: 5px;
    width: 2px;
    border-radius: 2px;
    background: rgb(var(--brand));
}

.ruler-handle::after {
    content: '';
    position: absolute;
    top: 3px;
    left: 2px;
    width: 8px;
    height: 4px;
    border-radius: 1px;
    background: rgb(var(--brand));
}

.ruler-tabstop {
    position: absolute;
    bottom: 0;
    z-index: 4;
    width: 12px;
    height: 15px;
    cursor: ew-resize;
    transform: translateX(-50%);
    background: transparent;
}

.ruler-tabstop::before {
    content: '';
    position: absolute;
    bottom: 0;
    left: 4px;
    width: 2px;
    height: 10px;
    border-radius: 1px;
    background: #0f172a;
}

.ruler-tabstop::after {
    content: '';
    position: absolute;
    bottom: 8px;
    left: 1px;
    width: 8px;
    height: 2px;
    border-radius: 1px;
    background: #0f172a;
}

.paper {
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    border-radius: 2px;
    background: transparent;
    color: #0f172a;
    box-shadow: none;
    transform-origin: top center;
}

.page-sheet {
    position: absolute;
    left: 0;
    right: 0;
    border-radius: 2px;
    background: #ffffff;
    box-shadow:
        0 0 0 1px rgb(15 23 42 / 0.06),
        0 28px 60px -36px rgb(15 23 42 / 0.55);
}

.doc-page-band {
    position: relative;
    order: 1;
    z-index: 6;
    display: block;
    flex: none;
    min-height: 1.2em;
    max-height: none;
    overflow: visible;
    padding: 0;
    /* Inset tipis agar caret tidak menempel/keluar garis margin. */
    margin: 1px;
    color: #64748b;
    font-size: 10pt;
    line-height: 1.3;
    white-space: normal;
    outline: none;
    border-radius: 3px;
    transition: background-color 150ms ease, box-shadow 150ms ease;
}

.doc-page-footer {
    order: 3;
}

.doc-page-band.is-band-empty {
    display: none;
}

.doc-band-hit {
    position: absolute;
    z-index: 8;
    cursor: text;
    border-radius: 3px;
}

.doc-band-hit-top {
    top: 0;
}

.doc-band-hit-bottom {
    bottom: 0;
}

.doc-band-hit:hover {
    background: rgb(var(--brand) / 0.04);
}

.doc-page-band:empty::before {
    content: attr(data-placeholder);
    color: #cbd5e1;
    font-style: italic;
    pointer-events: none;
}

.doc-page-band:hover {
    background: rgb(var(--brand) / 0.05);
}

.doc-page-band.is-band-active {
    max-height: none;
    overflow: visible;
    background: rgb(var(--brand) / 0.08);
    box-shadow: 0 0 0 1px rgb(var(--brand) / 0.45);
    color: #0f172a;
}

.doc-page-band.is-band-active:focus {
    background: rgb(var(--brand) / 0.08);
    box-shadow: 0 0 0 1px rgb(var(--brand) / 0.5);
}

.doc-page-band :deep(p) {
    margin: 0 0 var(--doc-paragraph-gap, 0.2em);
    /* Leading line-height dipindah ke bawah: teks menempel atas, sisa ruang di bawah. */
    text-box-trim: trim-start;
    text-box-edge: text alphabetic;
}

.doc-page-band :deep(p:last-child) {
    margin-bottom: 0;
}

.doc-page-band :deep(font[size='1']) { font-size: 8pt; }
.doc-page-band :deep(font[size='2']) { font-size: 10pt; }
.doc-page-band :deep(font[size='3']) { font-size: 12pt; }
.doc-page-band :deep(font[size='4']) { font-size: 14pt; }
.doc-page-band :deep(font[size='5']) { font-size: 18pt; }
.doc-page-band :deep(font[size='6']) { font-size: 24pt; }
.doc-page-band :deep(font[size='7']) { font-size: 36pt; }

.doc-page-band :deep(table) {
    width: 100%;
    border-collapse: collapse;
}

.doc-page-band :deep(th),
.doc-page-band :deep(td) {
    border: 1px solid #cbd5e1;
    padding: 6px 8px;
    color: #0f172a;
    font-size: 12pt;
    line-height: var(--doc-line-height, 1.5);
    text-align: left;
    vertical-align: top;
}

.doc-page-band :deep(.doc-table) {
    table-layout: fixed;
    color: #0f172a;
    font-size: 12pt;
    line-height: var(--doc-line-height, 1.5);
}

.doc-page-band :deep(th) {
    background: #f1f5f9;
    font-weight: 700;
}

.doc-page-band :deep(.doc-table th.is-active-cell),
.doc-page-band :deep(.doc-table td.is-active-cell) {
    box-shadow: inset 0 0 0 2px rgb(var(--brand) / 0.45);
}

.doc-page-band :deep(.doc-table th.is-cell-selected),
.doc-page-band :deep(.doc-table td.is-cell-selected) {
    background-color: rgb(var(--brand) / 0.16) !important;
    box-shadow: inset 0 0 0 2px rgb(var(--brand) / 0.8);
}

.doc-page-band :deep(img.doc-image) {
    max-width: 100%;
    height: auto;
    cursor: grab;
    touch-action: none;
}

.doc-page-band :deep(img.doc-image:active) {
    cursor: grabbing;
}

.doc-page-band :deep(img.doc-image.is-anchor-dragging) {
    opacity: 0.45;
    pointer-events: none;
}

.doc-page-band :deep(img.doc-image.is-selected) {
    outline: 2px solid rgb(var(--brand));
    outline-offset: 2px;
}

.doc-page-band :deep(img.doc-image-left) {
    float: left;
    margin: 0 0.5em 0.4em 0;
}

.doc-page-band :deep(img.doc-image-right) {
    float: right;
    margin: 0 0 0.4em 0.5em;
}

.doc-page-band :deep(img.doc-image-center) {
    display: block;
    margin: 0.3em auto;
}

.doc-page-band :deep(img.doc-image-behind) {
    position: absolute;
    z-index: -1;
}

.doc-page-band :deep(img.doc-image-front) {
    position: absolute;
    z-index: 20;
}

.doc-page-band :deep(a) {
    color: #1d4ed8;
    text-decoration: underline;
}

.paper.is-band-editing .doc-content {
    opacity: 0.45;
}

.doc-content :deep(.doc-page-break) {
    position: relative;
    min-height: 1.9rem;
    margin: 0;
    background: transparent;
    pointer-events: none;
    user-select: none;
}

.doc-content :deep(.doc-page-break > span) {
    display: none;
}

.doc-content :deep(.doc-page-top) {
    background: #ffffff;
    pointer-events: none;
    user-select: none;
}

.guide-line {
    border-color: rgb(var(--brand) / 0.2);
    border-style: dashed;
    border-width: 0;
}

.guide-line.border-t {
    border-top-width: 1px;
}

.guide-line.border-b {
    border-bottom-width: 1px;
}

.guide-line.border-l {
    border-left-width: 1px;
}

.guide-line.border-r {
    border-right-width: 1px;
}

.tab-guide {
    position: absolute;
    top: 0;
    bottom: 0;
    z-index: 5;
    width: 0;
    border-left: 1px dotted rgb(var(--brand) / 0.7);
    pointer-events: none;
}

.image-anchor-guide {
    position: absolute;
    z-index: 25;
    width: 2px;
    border-radius: 2px;
    background: rgb(var(--brand));
    box-shadow: 0 0 0 2px rgb(var(--brand) / 0.16);
    pointer-events: none;
    transform: translateX(-1px);
}

.doc-content {
    position: relative;
    z-index: 0;
    display: block;
    flex: 0 0 auto;
    min-height: 0;
    /* Inset tipis agar caret tidak menempel/keluar garis margin. */
    margin: 1px;
    isolation: isolate;
    outline: none;
    color: #0f172a;
    font-size: 12pt;
    overflow-wrap: anywhere;
    white-space: normal;
}

.doc-content:focus,
.doc-content:focus-visible {
    outline: none;
    box-shadow: none;
}

.doc-content :deep(p) {
    margin: 0 0 var(--doc-paragraph-gap, 0.25em);
    /* Leading line-height dipindah ke bawah: teks menempel atas, sisa ruang di bawah. */
    text-box-trim: trim-start;
    text-box-edge: text alphabetic;
}

.doc-content :deep(p:last-child) {
    margin-bottom: 0;
}

.doc-content :deep(h1) {
    margin: 0 0 0.5em;
    font-size: 22pt;
    font-weight: 700;
    line-height: 1.2;
}

.doc-content :deep(h2) {
    margin: 0.8em 0 0.4em;
    font-size: 17pt;
    font-weight: 700;
    line-height: 1.25;
}

.doc-content :deep(h3) {
    margin: 0.8em 0 0.35em;
    font-size: 14pt;
    font-weight: 700;
    line-height: 1.3;
}

.doc-content :deep(ul) {
    margin: 0 0 0.75em;
    padding-left: 1.5em;
    list-style: disc;
}

.doc-content :deep(ol) {
    margin: 0 0 0.75em;
    padding-left: 1.5em;
    list-style: decimal;
}

.doc-content :deep(li) {
    margin: 0.2em 0;
}

.doc-content :deep(blockquote) {
    margin: 0.8em 0;
    padding: 0.4em 0 0.4em 1em;
    border-left: 3px solid #cbd5e1;
    color: #475569;
}

.doc-content :deep(hr) {
    margin: 1.2em 0;
    border: 0;
    border-top: 1px solid #cbd5e1;
}

.doc-content :deep(a) {
    color: #1d4ed8;
    text-decoration: underline;
}

.doc-content :deep(table) {
    width: 100%;
    border-collapse: collapse;
}

.doc-content :deep(th),
.doc-content :deep(td) {
    border: 1px solid #cbd5e1;
    padding: 6px 8px;
    text-align: left;
    vertical-align: top;
}

.doc-content :deep(th) {
    background: #f1f5f9;
    font-weight: 700;
}

.doc-content :deep(.doc-table) {
    position: relative;
    z-index: 1;
    margin: 0.6em 0 1em;
    table-layout: fixed;
}

.doc-content :deep(.doc-table th),
.doc-content :deep(.doc-table td) {
    min-width: 0;
    padding: 6px 8px;
    vertical-align: top;
}

.doc-content :deep(.doc-table td) {
    background-color: #fff;
}

.doc-content :deep(.doc-table th.is-active-cell),
.doc-content :deep(.doc-table td.is-active-cell) {
    box-shadow: inset 0 0 0 2px rgb(var(--brand) / 0.45);
}

.doc-content :deep(.doc-table th.is-cell-selected),
.doc-content :deep(.doc-table td.is-cell-selected) {
    background-color: rgb(var(--brand) / 0.16) !important;
    box-shadow: inset 0 0 0 2px rgb(var(--brand) / 0.8);
}

.doc-content :deep(img.doc-image) {
    max-width: 100%;
    height: auto;
    border-radius: 4px;
    cursor: grab;
    touch-action: none;
}

.doc-content :deep(img.doc-image-inline) {
    display: inline-block;
    margin: 0.15em 0.35em;
    vertical-align: middle;
}

.doc-content :deep(img.doc-image-left) {
    float: left;
    margin: 0.2em 1em 0.8em 0;
}

.doc-content :deep(img.doc-image-right) {
    float: right;
    margin: 0.2em 0 0.8em 1em;
}

.doc-content :deep(img.doc-image-center) {
    display: block;
    margin: 0.8em auto;
}

.doc-content :deep(img.doc-image-behind) {
    position: absolute;
    z-index: -1;
    cursor: grab;
    touch-action: none;
}

.doc-content :deep(img.doc-image-behind:active),
.doc-content :deep(img.doc-image-front:active) {
    cursor: grabbing;
}

.doc-content :deep(img.doc-image-front) {
    position: absolute;
    z-index: 20;
    cursor: grab;
    touch-action: none;
}

.doc-content :deep(img.doc-image.is-selected) {
    outline: 2px solid rgb(var(--brand));
    outline-offset: 2px;
}

.doc-content :deep(img.doc-image:active) {
    cursor: grabbing;
}

.doc-content :deep(img.doc-image.is-anchor-dragging) {
    opacity: 0.45;
    pointer-events: none;
}

.image-resizer {
    position: absolute;
    z-index: 30;
    border: 1px solid rgb(var(--brand));
    pointer-events: none;
}

.table-resize-layer {
    position: absolute;
    inset: 0;
    z-index: 26;
    pointer-events: none;
}

.table-col-handle,
.table-row-handle {
    position: absolute;
    padding: 0;
    border: 0;
    background: transparent;
    pointer-events: auto;
    touch-action: none;
}

.table-col-handle {
    width: 10px;
    transform: translateX(-50%);
    cursor: col-resize;
}

.table-row-handle {
    height: 10px;
    transform: translateY(-50%);
    cursor: row-resize;
}

.table-col-handle::after,
.table-row-handle::after {
    content: '';
    position: absolute;
    border-radius: 2px;
    background: rgb(var(--brand) / 0.65);
    opacity: 0.3;
    transition: opacity 150ms ease;
}

.table-col-handle::after {
    top: 0;
    bottom: 0;
    left: 4px;
    width: 2px;
}

.table-row-handle::after {
    right: 0;
    left: 0;
    top: 4px;
    height: 2px;
}

.table-col-handle:hover::after,
.table-row-handle:hover::after,
.table-col-handle:active::after,
.table-row-handle:active::after {
    opacity: 1;
}

.handle-menu-item {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 0.5rem;
    padding: 0.45rem 0.65rem;
    border: 0;
    border-radius: 0.5rem;
    background: transparent;
    color: rgb(var(--ink));
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1.25rem;
    text-align: left;
    cursor: pointer;
    transition: background-color 150ms ease, color 150ms ease;
}

.handle-menu-enter-active,
.handle-menu-leave-active {
    transition: opacity 150ms ease;
}

.handle-menu-enter-from,
.handle-menu-leave-to {
    opacity: 0;
}

.handle-menu-item:hover {
    background: rgb(var(--brand) / 0.08);
    color: rgb(var(--brand));
}

.handle-menu-item.text-danger {
    color: rgb(var(--danger));
}

.handle-menu-item.text-danger:hover {
    background: rgb(var(--danger) / 0.08);
    color: rgb(var(--danger));
}

.handle-menu-item i {
    flex-shrink: 0;
}

.resize-handle {
    position: absolute;
    width: 11px;
    height: 11px;
    padding: 0;
    border: 2px solid #fff;
    border-radius: 2px;
    background: rgb(var(--brand));
    box-shadow: 0 1px 3px rgb(15 23 42 / 0.35);
    cursor: pointer;
    pointer-events: auto;
}

.resize-handle.nw {
    left: -6px;
    top: -6px;
    cursor: nwse-resize;
}

.resize-handle.n {
    left: 50%;
    top: -6px;
    transform: translateX(-50%);
    cursor: ns-resize;
}

.resize-handle.ne {
    right: -6px;
    top: -6px;
    cursor: nesw-resize;
}

.resize-handle.e {
    right: -6px;
    top: 50%;
    transform: translateY(-50%);
    cursor: ew-resize;
}

.resize-handle.se {
    right: -6px;
    bottom: -6px;
    cursor: nwse-resize;
}

.resize-handle.s {
    left: 50%;
    bottom: -6px;
    transform: translateX(-50%);
    cursor: ns-resize;
}

.resize-handle.sw {
    left: -6px;
    bottom: -6px;
    cursor: nesw-resize;
}

.resize-handle.w {
    left: -6px;
    top: 50%;
    transform: translateY(-50%);
    cursor: ew-resize;
}

.doc-content :deep(.doc-tab) {
    display: inline-block;
    height: 1em;
    vertical-align: baseline;
}

.doc-content :deep(font[size='1']) {
    font-size: 8pt;
}

.doc-content :deep(font[size='2']) {
    font-size: 10pt;
}

.doc-content :deep(font[size='3']) {
    font-size: 12pt;
}

.doc-content :deep(font[size='4']) {
    font-size: 14pt;
}

.doc-content :deep(font[size='5']) {
    font-size: 18pt;
}

.doc-content :deep(font[size='6']) {
    font-size: 24pt;
}

.doc-content :deep(font[size='7']) {
    font-size: 36pt;
}

.doc-placeholder {
    color: #94a3b8;
    font-size: 12pt;
    user-select: none;
}

@media (max-width: 640px) {
    .tool {
        height: 2.5rem;
        width: 2.5rem;
    }

    .tool-divider {
        margin: 0 0.15rem;
    }

    .editor-canvas {
        padding: 0.75rem;
    }
}
</style>
