<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import ColorPicker from '@/Components/ColorPicker.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import SuratEditorPageSheet from '@/Components/SuratEditorPageSheet.vue';
import { showToast } from '@/composables/useToast';
import documentLayoutCss from '../../css/surat-document.css?raw';

const props = defineProps({
    initialDocument: { type: Object, default: null },
    workspace: { type: String, default: 'surat' },
    titleMaxLength: { type: Number, default: undefined },
});

const emit = defineEmits(['save', 'reset', 'ready']);

const WORKSPACE_LABELS = {
    surat: {
        heading: 'Tulis surat', titleLabel: 'Judul surat', resetLabel: 'Kosongkan halaman',
        resetTitle: 'Kosongkan seluruh dokumen?', resetConfirm: 'Kosongkan seluruh dokumen',
        resetMessage: 'Semua halaman, header, footer, format, dan draf tersimpan akan dihapus. Pengaturan kembali ke bawaan. Tindakan ini tidak dapat diurungkan.',
    },
    template: {
        heading: 'Template surat', titleLabel: 'Nama template', resetLabel: 'Buang perubahan',
        resetTitle: 'Buang perubahan template?', resetConfirm: 'Buang perubahan',
        resetMessage: 'Perubahan yang belum disimpan akan dibuang. Template yang sudah tersimpan tidak dihapus.',
    },
    salinan: {
        heading: 'Surat dari template', titleLabel: 'Judul surat', resetLabel: 'Mulai ulang dari template',
        resetTitle: 'Mulai ulang surat ini?', resetConfirm: 'Mulai ulang',
        resetMessage: 'Perubahan dan draf sesi untuk surat ini akan dibuang. Template asal dan draf editor biasa tidak berubah.',
    },
};
const workspaceLabels = computed(() => WORKSPACE_LABELS[props.workspace] ?? WORKSPACE_LABELS.surat);

const PAPER_SIZES = {
    A4: { label: 'A4', width: 210, height: 297 },
    F4: { label: 'F4 / Folio', width: 215, height: 330 },
    Letter: { label: 'Letter', width: 215.9, height: 279.4 },
    Legal: { label: 'Legal', width: 215.9, height: 355.6 },
};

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

const paperSettings = reactive({
    size: 'A4',
    orientation: 'portrait',
    marginPreset: 'normal',
    margins: { top: 2.54, right: 2.54, bottom: 2.54, left: 2.54 },
    font: 'Times New Roman',
    lineHeight: '1.5',
    guides: true,
    showRuler: true,
    tabStops: [],
    headerHtml: '',
    footerHtml: '',
});

const title = ref('Surat Baru');
const titleInput = ref(null);
const pages = ref([{ id: 'page-1', html: '<p><br></p>' }]);
const activePageId = ref('page-1');
const activeBand = ref('');
const editorRefs = new Map();
const canvasRef = ref(null);
const initialized = ref(false);
const uploadRef = ref(null);
const linkInputRef = ref(null);
const lastRange = ref(null);
const selectedImage = ref(null);
const internalImageClipboard = ref(null);
const selectedTable = ref(null);
const selectedTableCell = ref(null);
const selectedTableCells = ref([]);
const tableSelectionAnchor = ref(null);
const tableScope = ref('cell');
const tableBorderColor = ref('#cbd5e1');
const tableFillColor = ref('#ffffff');
const tableBorderWidth = ref('1');
const contextMenu = reactive({ open: false, x: 0, y: 0, kind: '', side: '', tabStop: null });
const contextMenuRef = ref(null);
const tableBorderSides = reactive({ top: true, right: true, bottom: true, left: true });
const tableVerticalAlign = ref('top');
const tableCellPadding = ref(6);
const linkOpen = ref(false);
const tableOpen = ref(false);
const linkUrl = ref('');
const linkLabel = ref('');
const imageOpen = ref(false);
const imageAlt = ref('');
const imageWrap = ref('inline');
const inlineImageDropMarker = ref(null);
let stopImageDrag = null;
const imageWrapRevision = ref(0);
const WORD_IMAGE_WRAPS = [
    { value: 'inline', label: 'Sejajar dengan teks' },
    { value: 'square', label: 'Persegi' },
    { value: 'top-bottom', label: 'Atas dan bawah' },
    { value: 'behind', label: 'Di belakang teks' },
    { value: 'front', label: 'Di depan teks' },
];
const SIDE_WRAPS = ['square'];
const LEGACY_WRAPS = ['left', 'right', 'center'];
const WRAP_CLASSES = [...WORD_IMAGE_WRAPS.map(({ value }) => value), ...LEGACY_WRAPS].map((value) => `image-${value}`);
const imageSource = ref('');
const settingsOpen = ref(false);
const clearOpen = ref(false);
const zoom = ref(1);
const fitWidth = ref(true);
const canvasWidth = ref(0);
const currentPage = ref(1);
const formatState = reactive({ bold: false, italic: false, underline: false, strikeThrough: false });
const blockStyle = ref('p');
const selectionFont = ref('');
const toolbarFont = computed(() => selectionFont.value || paperSettings.font);
let savedBodySelection = null;
const fontSize = ref('12');
const FONT_SIZE_PRESETS = [8, 10, 12, 14, 18, 24, 36];
const lineHeightChoice = ref('1.5');
let lineSpacingRange = null;
const LINE_SPACING_OPTIONS = [
    { value: '1', label: '1,0' }, { value: '1.15', label: '1,15' },
    { value: '1.5', label: '1,5' }, { value: '1.75', label: '1,75' }, { value: '2', label: '2,0' },
];
const textColor = ref('#0f172a');
const highlightColor = ref('#fef08a');
const wordCount = ref(0);
const characterCount = ref(0);
const errorMessage = ref('');
const tableDraft = reactive({ rows: 3, columns: 3, header: true });
const history = reactive({ entries: [], index: -1 });
let historyTimer = null;
let resizeObserver = null;
let paginationFrame = null;
let caretRevealFrame = null;
let canvasScrollFrame = null;
let canvasScrollTarget = null;
let stopBodySelectionDrag = null;
let queuedPaginationStart = null;
let composingBody = false;
let paginationInProgress = false;
let tableResizeActive = false;
let stopTableResize = null;
let suppressCellClick = false;
let suppressCellClickTimer = null;
let cellDrag = null;
const paper = computed(() => PAPER_SIZES[paperSettings.size] ?? PAPER_SIZES.A4);
const landscape = computed(() => paperSettings.orientation === 'landscape');
const pageWidthMm = computed(() => landscape.value ? paper.value.height : paper.value.width);
const pageHeightMm = computed(() => landscape.value ? paper.value.width : paper.value.height);
const pxPerMm = 96 / 25.4;
const pageWidthPx = computed(() => pageWidthMm.value * pxPerMm);
const pageHeightPx = computed(() => pageHeightMm.value * pxPerMm);
const pageGapPx = 28;
const pageStridePx = computed(() => pageHeightPx.value + pageGapPx);
const rulerMarks = computed(() => Array.from({ length: Math.floor(pageWidthMm.value / 5) + 1 }, (_, index) => ({
    key: index,
    mm: index * 5,
    major: index % 2 === 0,
    label: index % 4 === 0 ? String((index * 5) / 10) : '',
})));
const pageCount = computed(() => Math.max(1, pages.value.length));
const pageStyle = computed(() => ({
    width: `${pageWidthMm.value}mm`,
    height: `${pageHeightMm.value}mm`,
    padding: `${paperSettings.margins.top}cm ${paperSettings.margins.right}cm ${paperSettings.margins.bottom}cm ${paperSettings.margins.left}cm`,
    '--editor-line-height': paperSettings.lineHeight,
}));
const bodyStyle = computed(() => ({
    fontFamily: paperSettings.font,
    lineHeight: paperSettings.lineHeight,
    '--editor-line-height': paperSettings.lineHeight,
}));
const zoomValue = computed(() => {
    if (!fitWidth.value) return zoom.value;
    const usable = Math.max(260, canvasWidth.value - 68);
    return Math.min(1, Math.max(0.35, usable / pageWidthPx.value));
});
const zoomLabel = computed(() => `${Math.round(zoomValue.value * 100)}%`);
const pageLabel = computed(() => `${currentPage.value} / ${pageCount.value}`);
const canUndo = computed(() => history.index > 0);
const canRedo = computed(() => history.index >= 0 && history.index < history.entries.length - 1);

function plainText(html = '') {
    const node = document.createElement('div');
    node.innerHTML = html;
    return (node.innerText || node.textContent || '').replace(/\u200b/g, '').trim();
}

function sanitizeDocumentHtml(html = '') {
    const template = document.createElement('template');
    template.innerHTML = String(html ?? '');
    template.content.querySelectorAll('script,style,iframe,object,embed,form,meta,link').forEach((node) => node.remove());
    template.content.querySelectorAll('*').forEach((element) => {
        if (element instanceof HTMLImageElement && element.matches('.image-tight,.image-through')) {
            element.style.removeProperty('shape-outside');
            element.classList.remove('image-tight', 'image-through');
            element.classList.add('image-square');
        }
        [...element.attributes].forEach((attribute) => {
            const name = attribute.name.toLowerCase();
            const value = attribute.value.trim();
            if (name.startsWith('on') || name === 'srcdoc') element.removeAttribute(attribute.name);
            if (['href', 'src'].includes(name) && /^\s*javascript:/i.test(value)) element.removeAttribute(attribute.name);
            if (name === 'style' && /url\s*\(|expression\s*\(/i.test(value)) element.removeAttribute('style');
        });
        if (element instanceof HTMLImageElement) {
            const src = element.getAttribute('src') || '';
            if (!/^(data:image\/(png|jpeg|gif|webp);base64,|https:\/\/)/i.test(src)) element.remove();
            element.setAttribute('draggable', 'false');
            if (element.matches('.image-front, .image-behind')) element.style.removeProperty('z-index');
        }
        if (element instanceof HTMLAnchorElement) {
            element.setAttribute('rel', 'noopener noreferrer');
            element.setAttribute('target', '_blank');
        }
    });
    return template.innerHTML.replace(/\u200b/g, '');
}

function normalizeBandHtml(html) {
    const content = sanitizeDocumentHtml(html);
    const template = document.createElement('template');
    template.innerHTML = content;
    // The caret landing area after a table is not part of the printable band.
    const isWhitespace = (node) => node.nodeType === Node.TEXT_NODE && !node.textContent.trim();
    const isBlankParagraph = (node) => node.nodeName === 'P' &&
        !node.textContent.replace(/[\s\u200b\u2060\ufeff]/g, '') &&
        !node.querySelector('img,table,hr,svg,.editor-tab');
    let tail = template.content.lastChild;
    while (tail && (tail.nodeName === 'BR' || isWhitespace(tail))) {
        const previous = tail.previousSibling;
        tail.remove();
        tail = previous;
    }
    let before = tail;
    const trailingPlaceholders = [];
    while (before && (isBlankParagraph(before) || before.nodeName === 'BR' || isWhitespace(before))) {
        trailingPlaceholders.push(before);
        before = before.previousSibling;
    }
    if (before?.nodeName === 'TABLE') trailingPlaceholders.forEach((node) => node.remove());
    const text = template.content.textContent.replace(/[\s\u200b\u2060\ufeff]/g, '');
    return text || template.content.querySelector('img,table,hr,svg') ? template.innerHTML : '';
}

function getEditorRef(id = activePageId.value) {
    return editorRefs.get(id) ?? null;
}

function setEditorRef(id, instance) {
    if (instance) editorRefs.set(id, instance);
    else editorRefs.delete(id);
}

function activeSurface() {
    const editor = getEditorRef();
    if (!editor) return null;
    if (activeBand.value) return editor.getBandElement(activeBand.value);
    return editor.getBodyElement();
}

function rememberSelection() {
    const selection = window.getSelection();
    if (!selection?.rangeCount) return;
    const range = selection.getRangeAt(0);
    const surface = activeSurface();
    if (surface?.contains(range.commonAncestorContainer)) {
        lastRange.value = range.cloneRange();
        savedBodySelection = null;
    } else if (!activeBand.value && bodyOf(range.startContainer) && bodyOf(range.endContainer) &&
        canvasRef.value?.contains(range.commonAncestorContainer)) {
        savedBodySelection = range.cloneRange();
    }
}

function restoreSelection() {
    const surface = activeSurface();
    if (!surface || !lastRange.value || !surface.contains(lastRange.value.commonAncestorContainer)) return false;
    const selection = window.getSelection();
    try {
        selection?.removeAllRanges();
        selection?.addRange(lastRange.value);
        return true;
    } catch {
        return false;
    }
}

function focusActiveSurface() {
    const editor = getEditorRef();
    if (!editor) return;
    if (activeBand.value) editor.getBandElement(activeBand.value)?.focus();
    else editor.focusBody();
}

function onPageFocus(pageId) {
    const changedPage = activePageId.value !== pageId;
    activePageId.value = pageId;
    currentPage.value = Math.max(1, pages.value.findIndex((page) => page.id === pageId) + 1);
    activeBand.value = '';
    if (changedPage) {
        selectedImage.value = null;
        selectedTable.value = null;
        selectedTableCell.value = null;
        selectedTableCells.value = [];
    }
    rememberSelection();
}

function activateBand(kind, pageId = activePageId.value) {
    if (activeBand.value) persistActiveSurface();
    activePageId.value = pageId;
    activeBand.value = kind;
    savedBodySelection = null;
    selectedImage.value = null;
    selectedTable.value = null;
    selectedTableCell.value = null;
    nextTick(() => {
        if (activeBand.value !== kind || activePageId.value !== pageId) return;
        const band = getEditorRef(pageId)?.getBandElement(kind);
        if (!band) return;
        if (band.lastElementChild?.matches('table')) band.append(createBlankParagraph());
        band.focus();
    });
}

function deactivateBand() {
    if (!activeBand.value) return;
    const was = activeBand.value;
    persistActiveSurface();
    activeBand.value = '';
    nextTick(() => {
        if (was === 'header' || was === 'footer') getEditorRef()?.focusBody();
        scheduleAllPagination();
    });
}

function pageBody(id) {
    return editorRefs.get(id)?.getBodyElement() ?? null;
}

function pageForElement(node) {
    for (const [id, instance] of editorRefs) {
        const body = instance.getBodyElement();
        const header = instance.getBandElement('header');
        const footer = instance.getBandElement('footer');
        if (body?.contains(node) || header?.contains(node) || footer?.contains(node)) return id;
    }
    return null;
}

function paragraphFor(node, surface = activeSurface()) {
    const element = node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement;
    const block = element?.closest('p,div,h1,h2,h3,h4,h5,h6,blockquote,li,td,th');
    return block && surface?.contains(block) ? block : null;
}

function refreshToolbar() {
    const selection = window.getSelection();
    if (!selection?.rangeCount) return;
    if (!activeSurface()?.contains(selection.anchorNode)) {
        if (crossBodyRanges().length) refreshLineSpacing(selection.getRangeAt(0));
        return;
    }
    Object.keys(formatState).forEach((command) => {
        try { formatState[command] = document.queryCommandState(command); }
        catch { formatState[command] = false; }
    });
    const font = String(document.queryCommandValue('fontName') || '').split(',')[0].replace(/["']/g, '').trim().toLowerCase();
    selectionFont.value = FONT_OPTIONS.find(({ value }) => value.split(',')[0].replace(/["']/g, '').trim().toLowerCase() === font)?.value || '';
    const block = String(document.queryCommandValue('formatBlock') || 'p').toLowerCase().replace(/[<>]/g, '');
    blockStyle.value = ['h1', 'h2', 'h3', 'blockquote'].includes(block) ? block : 'p';
    const element = selection.anchorNode instanceof Element ? selection.anchorNode : selection.anchorNode?.parentElement;
    if (element) fontSize.value = String(Math.round(parseFloat(getComputedStyle(element).fontSize) * .75 * 100) / 100);
    refreshLineSpacing(selection.getRangeAt(0));
}

function restoreToolbarBodySelection() {
    if (!savedBodySelection || activeBand.value || !canvasRef.value?.contains(savedBodySelection.commonAncestorContainer)) return;
    const selection = window.getSelection();
    if (bodyOf(selection?.anchorNode) && bodyOf(selection?.focusNode)) return;
    selection?.removeAllRanges();
    selection?.addRange(savedBodySelection);
}

function normalizeParagraphFontBoxes(surface) {
    const blockSelector = 'p,li,h1,h2,h3,h4,h5,h6,blockquote,div';
    const blocks = new Set([...surface.querySelectorAll('font[size],[style*="font-size"]')]
        .map((element) => element.parentElement?.closest(blockSelector))
        .filter((block) => block && block !== surface && surface.contains(block)));
    let changed = false;
    for (const block of blocks) {
        if (block.querySelector(`${blockSelector},img,table,.editor-tab`)) continue;
        let size;
        let uniform = true;
        for (const node of textNodes(block)) {
            if (!node.data.replace(/[\s\u200b]/g, '')) continue;
            const current = getComputedStyle(node.parentElement).fontSize;
            if (size && size !== current) { uniform = false; break; }
            size = current;
        }
        // Inline font size alone leaves the paragraph's larger line-height strut in place.
        if (uniform && size && size !== getComputedStyle(block).fontSize) {
            block.style.fontSize = size;
            changed = true;
        }
    }
    return changed;
}

function executeEditorCommand(command, value, surface) {
    if (command !== 'fontSize') return document.execCommand(command, false, value);
    const selection = window.getSelection();
    if (!selection?.rangeCount) return false;
    const range = selection.getRangeAt(0);
    if (range.collapsed) {
        const span = document.createElement('span');
        span.style.fontSize = `${value}pt`;
        span.textContent = '\u200b';
        range.insertNode(span);
        selection.collapse(span.firstChild, 1);
        return true;
    }
    document.execCommand('fontSize', false, '7');
    if (!selection.rangeCount) return false;
    const result = selection.getRangeAt(0);
    for (const element of surface.querySelectorAll('span[style],font[size="7"]')) {
        if ((element.style.fontSize === 'xxx-large' || element.getAttribute('size') === '7') && result.intersectsNode(element)) {
            element.style.fontSize = `${value}pt`;
            if (element.matches('font')) element.removeAttribute('size');
        }
    }
    return true;
}

function runCommand(command, value = null) {
    restoreToolbarBodySelection();
    const parts = crossBodyRanges();
    if (parts.length) {
        if (!['bold', 'italic', 'underline', 'strikeThrough', 'removeFormat', 'fontSize', 'fontName', 'foreColor', 'hiliteColor', 'formatBlock', 'justifyLeft', 'justifyCenter', 'justifyRight', 'justifyFull'].includes(command)) {
            showToast('Perintah ini hanya tersedia untuk pilihan dalam satu halaman.', 'info');
            return;
        }
        const selection = window.getSelection();
        const backward = selection.anchorNode === parts.at(-1).range.endContainer && selection.anchorOffset === parts.at(-1).range.endOffset;
        const updated = [];
        let toggleOff = null;
        commitHistory();
        for (const { page, body, range } of parts) {
            if (range.collapsed) continue;
            body.focus({ preventScroll: true });
            selection.removeAllRanges(); selection.addRange(range);
            document.execCommand('styleWithCSS', false, true);
            if (['bold', 'italic', 'underline', 'strikeThrough'].includes(command)) {
                const enabled = document.queryCommandState(command);
                toggleOff ??= enabled;
                if (enabled === toggleOff) document.execCommand(command, false, value);
            } else executeEditorCommand(command, value, body);
            if (command === 'fontSize') normalizeParagraphFontBoxes(body);
            const result = selection.rangeCount ? selection.getRangeAt(0) : range;
            if (body.contains(result.commonAncestorContainer)) updated.push(result.cloneRange());
            page.html = sanitizeDocumentHtml(body.innerHTML);
        }
        const first = updated[0];
        const last = updated.at(-1);
        if (first && last) {
            const a = [first.startContainer, first.startOffset];
            const b = [last.endContainer, last.endOffset];
            selection.setBaseAndExtent(...(backward ? [...b, ...a] : [...a, ...b]));
        }
        rememberSelection();
        refreshToolbar();
        updateCounts();
        commitHistory();
        schedulePagination(parts[0].page.id);
        return;
    }
    const surface = activeSurface();
    if (!surface) return;
    commitHistory();
    if (!restoreSelection()) focusActiveSurface();
    surface.focus({ preventScroll: true });
    try {
        document.execCommand('styleWithCSS', false, true);
        executeEditorCommand(command, value, surface);
    } catch {
        showToast('Format ini tidak didukung browser.', 'info');
    }
    if (command === 'fontSize') normalizeParagraphFontBoxes(surface);
    persistActiveSurface();
    refreshToolbar();
    commitHistory();
    if (!activeBand.value) schedulePagination(activePageId.value);
}

function applyBlockStyle(value) {
    runCommand('formatBlock', `<${value}>`);
}

function numericToolbarValue(value, min, max) {
    const raw = String(value).trim().replace(',', '.');
    if (!/^\d+(?:\.\d+)?$/.test(raw)) return null;
    const number = Number(raw);
    return Number.isFinite(number) && number >= min && number <= max ? String(Math.round(number * 100) / 100) : null;
}

function applyFontSizeInput(event) {
    const input = event.target;
    const value = numericToolbarValue(input.value, 1, 200);
    if (value && value !== fontSize.value) {
        runCommand('fontSize', value);
        fontSize.value = value;
    }
    input.value = fontSize.value;
}

function setFontFamily(value) {
    if (!FONT_OPTIONS.some((font) => font.value === value)) return;
    runCommand('fontName', value);
    selectionFont.value = value;
}

function colorCommand(command, value) {
    if (value === 'transparent') {
        showToast('Pilih warna solid untuk teks. Transparan tersedia untuk isi sel tabel.', 'info');
        return;
    }
    if (command === 'foreColor') textColor.value = value;
    if (command === 'hiliteColor') highlightColor.value = value;
    runCommand(command, value);
}

function persistActiveSurface() {
    if (activeBand.value) {
        const surface = activeSurface();
        if (!surface) return;
        const value = normalizeBandHtml(surface.innerHTML);
        if (activeBand.value === 'header') paperSettings.headerHtml = value;
        else paperSettings.footerHtml = value;
        return;
    }
    const id = activePageId.value;
    const page = pages.value.find((item) => item.id === id);
    const surface = pageBody(id);
    if (page && surface) page.html = sanitizeDocumentHtml(surface.innerHTML);
    updateCounts();
}

function updateCounts() {
    const text = pages.value.map((page) => plainText(page.html)).join(' ');
    wordCount.value = text ? text.split(/\s+/).filter(Boolean).length : 0;
    characterCount.value = text.length;
}

function onBodyInput({ pageId, element, inputType }) {
    // Chromium can place the caret outside an editable sheet when new text overflows its visible bottom.
    if (!composingBody && document.activeElement === element && !element.contains(window.getSelection()?.focusNode)) {
        getEditorRef(pageId)?.setBodyFocusAtEnd();
    }
    const page = pages.value.find((item) => item.id === pageId);
    if (page) page.html = sanitizeDocumentHtml(element.innerHTML);
    activePageId.value = pageId;
    updateCounts();
    scheduleHistory();
    schedulePagination(pageId);
    if (!composingBody && ['insertParagraph', 'insertLineBreak'].includes(inputType)) revealCaretWithRoom();
}

function onHeaderInput({ element }) {
    paperSettings.headerHtml = normalizeBandHtml(element.innerHTML);
    scheduleHistory();
}

function onFooterInput({ element }) {
    paperSettings.footerHtml = normalizeBandHtml(element.innerHTML);
    scheduleHistory();
}

function recoverCaretBesideParagraph(event, target, surface) {
    if (!surface?.isContentEditable || !surface.contains(target) || event.detail !== 1 ||
        event.shiftKey || event.ctrlKey || event.metaKey || event.altKey || target?.closest('img,a')) return;
    const selection = window.getSelection();
    if (!selection) return;
    let block = paragraphFor(target, surface);
    if (!block || block === surface) {
        block = [...surface.children].find((item) => {
            if (!item.matches('p,div,li,h1,h2,h3,h4,h5,h6,blockquote')) return false;
            const rect = item.getBoundingClientRect();
            return event.clientY >= rect.top && event.clientY < rect.bottom;
        });
    }
    const tabs = [...(block?.querySelectorAll('.editor-tab') ?? [])];
    const tab = target?.closest('.editor-tab') ?? tabs.find((item) => {
        const rect = item.getBoundingClientRect();
        const style = getComputedStyle(item.parentElement);
        const lineHeight = (parseFloat(style.lineHeight) || parseFloat(style.fontSize) * 1.2) * zoomValue.value;
        return event.clientX >= rect.left && event.clientX <= rect.right &&
            event.clientY >= rect.top - lineHeight && event.clientY <= rect.bottom + lineHeight / 3;
    });
    if (tab && surface.contains(tab) && selection.isCollapsed) {
        const rect = tab.getBoundingClientRect();
        const after = event.clientX >= rect.left + rect.width / 2;
        let marker = after ? tab.nextSibling : tab.previousSibling;
        if (marker?.nodeType !== Node.TEXT_NODE || !marker.length) {
            marker = document.createTextNode('\u200b');
            if (after) tab.after(marker);
            else tab.before(marker);
        }
        surface.focus({ preventScroll: true });
        selection.collapse(marker, after ? (marker.data.startsWith('\u200b') ? 1 : 0) : marker.length);
        return;
    }
    if (!selection.isCollapsed) return;
    if (!block && target === surface) {
        const blocks = [...surface.children].filter((item) =>
            !item.matches('[data-manual-break],.image-front,.image-behind') && item.getBoundingClientRect().height > 0);
        const last = blocks.at(-1);
        if (!last || event.clientY >= last.getBoundingClientRect().bottom) {
            const content = blocks.findLast((item) => /[^\s\u200b]/.test(item.textContent) || item.querySelector('img,table,hr,svg,.editor-tab') || item.matches('table,img,hr,svg'));
            const end = content ?? blocks[0] ?? surface;
            const leaves = textNodes(end);
            const text = leaves.findLast((node) => node.length && !node.parentElement?.closest('[contenteditable="false"]'));
            const tab = [...end.querySelectorAll('.editor-tab')].at(-1);
            surface.focus({ preventScroll: true });
            if (tab && (!text || (text.compareDocumentPosition(tab) & Node.DOCUMENT_POSITION_FOLLOWING))) {
                const marker = document.createTextNode('\u200b');
                tab.after(marker);
                selection.collapse(marker, 1);
            } else if (text) selection.collapse(text, text.length);
            else {
                const landing = end.matches('table') ? end.rows[end.rows.length - 1]?.cells : null;
                const caretBlock = landing ? landing[landing.length - 1] : end;
                const range = document.createRange();
                if (!content && !end.textContent) {
                    const marker = end.appendChild(document.createTextNode('\u200b'));
                    selection.collapse(marker, 1);
                } else {
                    range.selectNodeContents(caretBlock ?? end);
                    range.collapse(false);
                    selection.collapse(range.startContainer, range.startOffset);
                }
            }
            return;
        }
    }
    if (block && !block.textContent && !block.querySelector('img,table,hr,svg,.editor-tab')) {
        const marker = document.createTextNode('\u200b');
        block.prepend(marker);
        surface.focus({ preventScroll: true });
        selection.collapse(marker, 1);
        return;
    }
    if (tabs.length) {
        const last = textNodes(block).filter((node) => !node.parentElement?.closest('.editor-tab') && node.length).at(-1);
        const end = document.createRange();
        if (last) end.setStart(last, last.length);
        else end.selectNodeContents(block);
        end.collapse(false);
        const rect = end.getBoundingClientRect();
        if (rect.height && event.clientX >= rect.right && event.clientY >= rect.top && event.clientY <= rect.bottom) {
            surface.focus({ preventScroll: true });
            selection.collapse(end.startContainer, end.startOffset);
            return;
        }
        const finalTab = tabs.at(-1);
        const tail = document.createRange();
        tail.setStartAfter(finalTab);
        tail.setEnd(block, block.childNodes.length);
        const tailContent = tail.cloneContents();
        const box = finalTab.getBoundingClientRect();
        const line = (parseFloat(getComputedStyle(block).lineHeight) || 20) * zoomValue.value;
        if (!tailContent.textContent.replace(/[\s\u200b]/g, '') && !tailContent.querySelector('img,br,table,hr,svg') &&
            event.clientX >= box.right && event.clientY >= box.top - line && event.clientY <= box.bottom + line / 3) {
            const marker = document.createTextNode('\u200b');
            finalTab.after(marker);
            surface.focus({ preventScroll: true });
            selection.collapse(marker, 1);
            return;
        }
    }
    if (document.activeElement === surface && surface.contains(selection.focusNode) && selection.rangeCount &&
        selection.getRangeAt(0).getBoundingClientRect().height > 0) return;

    let range = rangeFromPoint(event.clientX, event.clientY);
    if (!range || !surface.contains(range.startContainer) || range.startContainer === surface) {
        if (!block || block === surface) return;
        range = document.createRange();
        range.selectNodeContents(block);
        range.collapse(false);
    }
    surface.focus({ preventScroll: true });
    selection.collapse(range.startContainer, range.startOffset);
}

function onEditorClick(event) {
    if (suppressCellClick) { suppressCellClick = false; clearTimeout(suppressCellClickTimer); suppressCellClickTimer = null; event.preventDefault(); return; }
    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    const pageId = pageForElement(target);
    if (pageId) activePageId.value = pageId;
    const surface = activeSurface();
    selectedImage.value = target?.closest('img') && surface?.contains(target.closest('img')) ? target.closest('img') : null;
    const cell = target?.closest('td,th');
    if (selectedImage.value || cell) {
        if (typeof window !== 'undefined' && window.innerWidth < 1280) settingsOpen.value = true;
    }
    const priorCell = tableSelectionAnchor.value;
    selectedTableCell.value = cell && surface?.contains(cell) ? cell : null;
    selectedTable.value = selectedTableCell.value?.closest('table') ?? null;
    if (selectedTableCell.value && event.shiftKey && priorCell?.closest('table') === selectedTable.value) {
        const table = selectedTable.value;
        const rows = [...table.rows];
        const first = { row: rows.indexOf(priorCell.parentElement), column: [...priorCell.parentElement.cells].indexOf(priorCell) };
        const last = { row: rows.indexOf(selectedTableCell.value.parentElement), column: [...selectedTableCell.value.parentElement.cells].indexOf(selectedTableCell.value) };
        const range = [];
        rows.slice(Math.min(first.row,last.row), Math.max(first.row,last.row)+1).forEach((row) => [...row.cells].forEach((item,index) => { if(index>=Math.min(first.column,last.column)&&index<=Math.max(first.column,last.column)) range.push(item); }));
        selectedTableCells.value.forEach((item) => item.classList.remove('is-selected-cell'));
        selectedTableCells.value = range;
        range.forEach((item) => item.classList.add('is-selected-cell'));
        tableSelectionAnchor.value = priorCell;
    } else {
        selectedTableCells.value.forEach((item) => item.classList.remove('is-selected-cell'));
        selectedTableCells.value = [];
        tableSelectionAnchor.value = selectedTableCell.value;
    }
    if (!selectedImage.value) recoverCaretBesideParagraph(event, target, surface);
    rememberSelection();
}

function setImageWidth(value) {
    if (!selectedImage.value) return;
    commitHistory();
    const width = Math.max(24, Math.min(1600, Number(value) || 24));
    selectedImage.value.style.width = `${width}px`;
    selectedImage.value.style.height = 'auto';
    persistActiveSurface(); commitHistory();
    if (!activeBand.value) schedulePagination(activePageId.value);
}

function getImageWrap(image) {
    return WRAP_CLASSES.find((className) => image?.classList.contains(className))?.slice(6) ?? 'inline';
}

const selectedWrap = computed(() => {
    // Image DOM nodes are not reactive; update after direct wrap/side changes.
    void imageWrapRevision.value;
    return getImageWrap(selectedImage.value);
});
const selectedWrapSide = computed(() => {
    void imageWrapRevision.value;
    return selectedImage.value?.dataset.wrapSide === 'right' ? 'right' : 'left';
});

function setImageWrapSide(side) {
    const image = selectedImage.value;
    if (!image || !SIDE_WRAPS.includes(getImageWrap(image))) return;
    commitHistory();
    image.dataset.wrapSide = side === 'right' ? 'right' : 'left';
    imageWrapRevision.value += 1;
    persistActiveSurface(); commitHistory();
    if (!activeBand.value) schedulePagination(activePageId.value);
}

function setImageWrap(value) {
    const image = selectedImage.value;
    const surface = activeSurface();
    if (!image || !surface || !WRAP_CLASSES.includes(`image-${value}`)) return;
    commitHistory();
    const oldWrap = getImageWrap(image);
    const before = image.getBoundingClientRect();
    const surfaceRect = surface.getBoundingClientRect();
    image.classList.remove(...WRAP_CLASSES);
    image.classList.add(`image-${value}`);
    if (SIDE_WRAPS.includes(value) && !image.dataset.wrapSide) image.dataset.wrapSide = oldWrap === 'right' ? 'right' : 'left';
    imageWrapRevision.value += 1;
    if (value === 'behind' || value === 'front') {
        image.style.position = 'absolute';
        image.style.left = `${(before.left-surfaceRect.left)/zoomValue.value}px`;
        image.style.top = `${(before.top-surfaceRect.top)/zoomValue.value}px`;
        image.style.zIndex = '';
    } else {
        image.style.position = '';
        image.style.left = '';
        image.style.top = '';
        image.style.zIndex = '';
    }
    persistActiveSurface(); commitHistory();
    if (!activeBand.value) schedulePagination(activePageId.value);
}

function deleteSelectedImage() {
    if (!selectedImage.value) return;
    commitHistory();
    selectedImage.value.remove();
    selectedImage.value = null;
    persistActiveSurface(); commitHistory();
}

function startImageResize({ image, handle, event }) {
    if (!image || event.button !== 0) return;
    event.preventDefault();
    const scale = Math.max(.1, zoomValue.value);
    const rect = image.getBoundingClientRect();
    const startWidth = rect.width / scale;
    const startHeight = rect.height / scale;
    const ratio = startWidth / Math.max(1, startHeight);
    const startX = event.clientX; const startY = event.clientY;
    const startLeft = Number.parseFloat(image.style.left) || 0;
    const startTop = Number.parseFloat(image.style.top) || 0;
    const floating = ['behind','front'].some((name) => image.classList.contains(`image-${name}`));
    const keepRatio = ['nw','ne','sw','se'].includes(handle);
    const onMove = (move) => {
        const dx = (move.clientX-startX)/scale; const dy=(move.clientY-startY)/scale;
        let width=startWidth; let height=startHeight;
        if (handle.includes('e')) width=startWidth+dx;
        if (handle.includes('w')) width=startWidth-dx;
        if (handle.includes('s')) height=startHeight+dy;
        if (handle.includes('n')) height=startHeight-dy;
        if (keepRatio) {
            if (Math.abs(dx)>=Math.abs(dy)) height=width/ratio;
            else width=height*ratio;
        }
        const body=activeSurface();
        width=Math.max(24,Math.min(body?.clientWidth || width,width));
        height=Math.max(16,height);
        image.style.width=`${Math.round(width)}px`;
        image.style.height=`${Math.round(height)}px`;
        if (floating) {
            image.style.left=`${Math.round(handle.includes('w')?startLeft+startWidth-width:startLeft)}px`;
            image.style.top=`${Math.round(handle.includes('n')?startTop+startHeight-height:startTop)}px`;
        }
    };
    const cleanup = () => {
        window.removeEventListener('pointermove',onMove); window.removeEventListener('pointerup',cleanup); window.removeEventListener('pointercancel',cleanup);
        persistActiveSurface(); scheduleHistory(); if(!activeBand.value)schedulePagination(activePageId.value);
    };
    window.addEventListener('pointermove',onMove); window.addEventListener('pointerup',cleanup,{once:true}); window.addEventListener('pointercancel',cleanup,{once:true});
}

function rangeFromPoint(x,y) {
    try {
        if (document.caretRangeFromPoint) return document.caretRangeFromPoint(x,y);
        const pos=document.caretPositionFromPoint?.(x,y);
        if (!pos?.offsetNode) return null;
        const range=document.createRange(); range.setStart(pos.offsetNode,pos.offset); range.collapse(true); return range;
    } catch { return null; }
}

function imageDropCaretRect(range, surface, x, y) {
    const caret = range.getBoundingClientRect();
    if (caret.height) return caret;
    const node = range.startContainer;
    const next = node.childNodes[range.startOffset];
    const previous = node.childNodes[range.startOffset - 1];
    const adjacent = next instanceof Element ? next : previous instanceof Element ? previous : null;
    const block = paragraphFor(node, surface);
    const box = (adjacent ?? block ?? surface).getBoundingClientRect();
    const lineHeight = parseFloat(getComputedStyle(block ?? surface).lineHeight) || 18;
    const left = adjacent ? (adjacent === next ? box.left : box.right) : block ? box.left : x;
    const top = block || adjacent ? box.top : y - lineHeight / 2;
    return { left, top, height: Math.min(box.height || lineHeight, lineHeight) };
}

function startImageDrag({ image, event }) {
    if (!image || event.button !== 0) return;
    event.preventDefault(); selectedImage.value=image;
    const surface=activeSurface(); if(!surface?.contains(image))return;
    stopImageDrag?.();
    const scale = Math.max(.1, zoomValue.value);
    const startX = event.clientX; const startY = event.clientY;
    const originalLeft = image.style.left; const originalTop = image.style.top;
    const startLeft = parseFloat(originalLeft) || 0; const startTop = parseFloat(originalTop) || 0;
    const wrap = getImageWrap(image);
    const floating = wrap === 'behind' || wrap === 'front';
    let moved = false; let targetRange = null;
    let endX = startX; let endY = startY;

    const updateTarget = () => {
        targetRange = null;
        inlineImageDropMarker.value = null;
        if (!moved || floating || !surface.contains(document.elementFromPoint(endX, endY))) return;
        const range = rangeFromPoint(endX, endY);
        const node = range?.startContainer;
        const element = node instanceof Element ? node : node?.parentElement;
        if (!range || !surface.contains(node) || element?.closest('img,table,[data-manual-break]')) return;
        targetRange = range;
        if (wrap === 'inline') {
            const { left, top, height } = imageDropCaretRect(range, surface, endX, endY);
            inlineImageDropMarker.value = { left: `${left}px`, top: `${top}px`, height: `${height}px` };
        }
    };
    const onMove = (move) => {
        if (move.pointerId !== event.pointerId) return;
        endX = move.clientX; endY = move.clientY;
        const dx = (endX - startX) / scale; const dy = (endY - startY) / scale;
        if (!moved && Math.hypot(dx, dy) <= 2) return;
        if (!moved) { moved = true; image.classList.add('is-dragging'); }
        if (floating) {
            image.style.left = `${Math.round(startLeft + dx)}px`;
            image.style.top = `${Math.round(startTop + dy)}px`;
        } else updateTarget();
    };
    const cleanup = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onCancel);
        window.removeEventListener('blur', cancel);
        window.removeEventListener('scroll', updateTarget, true);
        image.classList.remove('is-dragging');
        inlineImageDropMarker.value = null;
        stopImageDrag = null;
    };
    const cancel = () => {
        if (moved && floating) { image.style.left = originalLeft; image.style.top = originalTop; }
        cleanup();
    };
    const onCancel = (cancelEvent) => { if (cancelEvent.pointerId === event.pointerId) cancel(); };
    const onUp = (up) => {
        if (up.pointerId !== event.pointerId) return;
        endX = up.clientX; endY = up.clientY;
        if (!floating) updateTarget();
        cleanup();
        if (!moved || (!floating && !targetRange)) return;
        if (!floating && targetRange) {
            const parent=image.parentElement; targetRange.insertNode(image);
            if (SIDE_WRAPS.includes(getImageWrap(image))) {
                const rect = surface.getBoundingClientRect();
                image.dataset.wrapSide = endX > rect.left + rect.width / 2 ? 'right' : 'left';
                imageWrapRevision.value += 1;
            }
            if(parent&&parent!==image.parentElement&&parent.tagName==='P'&&!parent.textContent.trim()&&!parent.querySelector('img,table,hr,br'))parent.remove();
        }
        persistActiveSurface();
        scheduleHistory();
        if (!activeBand.value) schedulePagination(activePageId.value);
    };
    stopImageDrag = cancel;
    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onCancel);
    window.addEventListener('blur', cancel);
    if (!floating) window.addEventListener('scroll', updateTarget, true);
}

function tableGrid(table, scale) {
    const slots = new Map();
    const positions = [];
    const occupied = [];
    let count = 0;
    let section;
    [...table.rows].forEach((row, rowIndex) => {
        if (row.parentElement !== section) { section = row.parentElement; occupied.length = 0; }
        let start = 0;
        for (const cell of row.cells) {
            while (occupied[start] > rowIndex) start++;
            const end = start + cell.colSpan;
            for (let i = start; i < end; i++) occupied[i] = cell.rowSpan === 0 ? Infinity : rowIndex + cell.rowSpan;
            slots.set(cell, { start, end });
            const rect = cell.getBoundingClientRect();
            positions[start] = rect.left / scale;
            positions[end] = rect.right / scale;
            count = Math.max(count, end);
            start = end;
        }
    });
    const cols = [...table.querySelectorAll(':scope > colgroup > col')];
    if (cols.length === count && cols.every((col) => col.span === 1 && col.getBoundingClientRect().width > 0)) {
        return { slots, widths: cols.map((col) => col.getBoundingClientRect().width / scale) };
    }
    const edges = [positions[0]];
    for (let i = 1; i <= count; i++) {
        if (positions[i] !== undefined) edges[i] = positions[i];
        else {
            let known = i + 1;
            while (known < count && positions[known] === undefined) known++;
            edges[i] = edges[i - 1] + (positions[known] - edges[i - 1]) / (known - i + 1);
        }
    }
    return { slots, widths: edges.slice(1).map((edge, i) => edge - edges[i]) };
}

function imageProtectedColumnWidth(slots, widths, column, neighbor, scale) {
    let minimum = Math.min(24, widths[column]);
    for (const [cell, { start, end }] of slots) {
        if (column < start || column >= end || (neighbor !== null && neighbor >= start && neighbor < end)) continue;
        const images = [...cell.querySelectorAll('img')].filter((image) => image.closest('td,th') === cell && !image.matches('.image-front,.image-behind'));
        if (!images.length) continue;
        const css = getComputedStyle(cell);
        const horizontalPadding = parseFloat(css.paddingLeft) + parseFloat(css.paddingRight);
        const required = Math.max(...images.map((image) => {
            const style = getComputedStyle(image);
            return image.getBoundingClientRect().width / scale + parseFloat(style.marginLeft) + parseFloat(style.marginRight);
        })) + horizontalPadding + (parseFloat(css.borderLeftWidth) + parseFloat(css.borderRightWidth)) / 2;
        const otherColumns = widths.slice(start, end).reduce((sum, width, index) => sum + (start + index === column ? 0 : width), 0);
        minimum = Math.max(minimum, Math.min(widths[column], required - otherColumns));
    }
    return minimum;
}

function tableResizeEdge(cell, event) {
    const rect = cell.getBoundingClientRect();
    if (Math.abs(rect.right - event.clientX) <= 6) return 'right';
    if (Math.abs(rect.left - event.clientX) <= 6 && Math.abs(cell.closest('table').getBoundingClientRect().left - rect.left) > 2) return 'left';
    if (Math.abs(rect.bottom - event.clientY) <= 6) return 'row';
    return null;
}

function startTableResize(event, cell, edge) {
    const table = cell?.closest('table');
    const row = cell?.closest('tr');
    if (!table || !row || event.button !== 0) return;
    event.preventDefault();
    event.stopPropagation();
    const scale = Math.max(.1, zoomValue.value);
    const startX = event.clientX;
    const startY = event.clientY;
    tableResizeActive = true;

    if (edge !== 'row') {
        const { slots, widths } = tableGrid(table, scale);
        const slot = slots.get(cell);
        const boundary = edge === 'left' ? slot?.start : slot?.end;
        if (!boundary || !widths.every((width) => Number.isFinite(width) && width > 0)) { tableResizeActive = false; return; }
        const left = boundary - 1;
        const right = boundary < widths.length ? boundary : null;
        const minLeft = imageProtectedColumnWidth(slots, widths, left, right, scale);
        const minRight = right === null ? 0 : imageProtectedColumnWidth(slots, widths, right, left, scale);
        const before = table.getAttribute('style');
        const originalGroups = [...table.children].filter((el) => el.matches('colgroup'));
        const group = document.createElement('colgroup');
        const surface = activeSurface();
        const tableRect = table.getBoundingClientRect();
        const tableWidth = tableRect.width / scale;
        const room = Math.max(0, ((surface?.getBoundingClientRect().right ?? tableRect.right) - tableRect.right) / scale);
        let started = false;
        const onMove = (move) => {
            if (move.pointerId !== event.pointerId) return;
            const dx = (move.clientX - startX) / scale;
            if (!started) {
                if (Math.abs(dx) < 2) return;
                commitHistory();
                started = true;
                originalGroups.forEach((el) => el.remove());
                for (const width of widths) {
                    const col = group.appendChild(document.createElement('col'));
                    col.style.width = `${width}px`;
                }
                table.insertBefore(group, table.caption?.nextSibling ?? table.firstChild);
                table.style.tableLayout = 'fixed';
            }
            const lower = minLeft - widths[left];
            const upper = right === null ? room : widths[right] - minRight;
            const delta = Math.max(lower, Math.min(upper, dx));
            group.children[left].style.width = `${widths[left] + delta}px`;
            if (right !== null) group.children[right].style.width = `${widths[right] - delta}px`;
            table.style.width = `${tableWidth + (right === null ? delta : 0)}px`;
        };
        const cleanup = () => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', finish);
            window.removeEventListener('pointercancel', cancel);
            window.removeEventListener('blur', rollback);
            tableResizeActive = false;
            stopTableResize = null;
        };
        const rollback = () => {
            if (started) {
                group.remove();
                const anchor = table.caption?.nextSibling ?? table.firstChild;
                originalGroups.forEach((el) => table.insertBefore(el, anchor));
                if (before === null) table.removeAttribute('style');
                else table.setAttribute('style', before);
            }
            cleanup();
        };
        const cancel = (move) => { if (move.pointerId === event.pointerId) rollback(); };
        const finish = (move) => {
            if (move.pointerId !== event.pointerId) return;
            onMove(move);
            cleanup();
            if (!started) return;
            persistActiveSurface();
            commitHistory();
            if (!activeBand.value) schedulePagination(activePageId.value);
        };
        stopTableResize = rollback;
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', finish);
        window.addEventListener('pointercancel', cancel);
        window.addEventListener('blur', rollback);
        return;
    }

    const startHeight = row.getBoundingClientRect().height / scale;
    const onMove=(move)=>{row.style.height=`${Math.max(12,Math.round(startHeight+(move.clientY-startY)/scale))}px`;};
    const cleanup=()=>{window.removeEventListener('pointermove',onMove);window.removeEventListener('pointerup',cleanup);window.removeEventListener('pointercancel',cleanup);tableResizeActive=false;persistActiveSurface();scheduleHistory();if(!activeBand.value)schedulePagination(activePageId.value);};
    window.addEventListener('pointermove',onMove);window.addEventListener('pointerup',cleanup,{once:true});window.addEventListener('pointercancel',cleanup,{once:true});
}

function onEditorPointerMove(event) {
    if (tableResizeActive) return;
    const target=event.target instanceof Element?event.target:event.target?.parentElement;
    const cell=target?.closest('td,th');
    const body=event.currentTarget;

    if (cellDrag && (event.buttons & 1) !== 0 && cell && (cellDrag.started || cell !== cellDrag.anchor) && cell.closest('table') === cellDrag.table) {
        if (!cellDrag.started) {
            cellDrag.started = true;
            document.addEventListener('selectstart', cellDrag.onSelectStart, true);
            window.getSelection()?.removeAllRanges();
        }
        selectTableCells(cellsInRectangle(cellDrag.anchor, cell), cellDrag.anchor);
    }

    if (!cell || (!activeSurface()?.contains(cell) && (activeBand.value || !body.matches('.document-body')))) { body.style.cursor=''; return; }
    const edge = tableResizeEdge(cell, event);
    body.style.cursor = edge === 'row' ? 'row-resize' : edge ? 'col-resize' : '';
}

function onEditorPointerLeave(event) { if(!tableResizeActive) event.currentTarget.style.cursor=''; }

function cellsInRectangle(anchor, target) {
    const table = anchor?.closest('table');
    if (!table || !target || target.closest('table') !== table) return [];
    const rows = [...table.rows];
    const firstRow = rows.indexOf(anchor.parentElement); const lastRow = rows.indexOf(target.parentElement);
    const firstColumn = [...anchor.parentElement.cells].indexOf(anchor); const lastColumn = [...target.parentElement.cells].indexOf(target);
    if ([firstRow,lastRow,firstColumn,lastColumn].includes(-1)) return [anchor,target];
    const result=[];
    rows.slice(Math.min(firstRow,lastRow),Math.max(firstRow,lastRow)+1).forEach((row)=>[...row.cells].forEach((cell,index)=>{if(index>=Math.min(firstColumn,lastColumn)&&index<=Math.max(firstColumn,lastColumn))result.push(cell)}));
    return result;
}

function selectTableCells(cells, anchor) {
    selectedTableCells.value.forEach((cell)=>cell.classList.remove('is-selected-cell'));
    selectedTableCells.value = cells;
    cells.forEach((cell)=>cell.classList.add('is-selected-cell'));
    selectedTableCell.value = anchor;
    selectedTable.value = anchor?.closest('table') ?? null;
    tableSelectionAnchor.value = anchor;
}

function startCellDragSelection(event, anchor) {
    if (event.button !== 0 || event.shiftKey) return;
    cellDrag?.cleanup();
    const onSelectStart = (selectEvent) => { if (cellDrag?.started) selectEvent.preventDefault(); };
    // Native dragging of previously selected text cancels the pointer stream.
    const preventNativeDrag = (dragEvent) => dragEvent.preventDefault();
    const cleanup = () => {
        window.removeEventListener('pointerup', cleanup);
        window.removeEventListener('pointercancel', cleanup);
        document.removeEventListener('selectstart', onSelectStart, true);
        document.removeEventListener('dragstart', preventNativeDrag, true);
        if (cellDrag?.started) {
            suppressCellClick = true;
            clearTimeout(suppressCellClickTimer);
            suppressCellClickTimer = setTimeout(() => { suppressCellClick = false; suppressCellClickTimer = null; }, 120);
        }
        cellDrag = null;
    };
    cellDrag = { anchor, table: anchor.closest('table'), started: false, onSelectStart, cleanup };
    document.addEventListener('dragstart', preventNativeDrag, true);
    window.addEventListener('pointerup', cleanup, { once: true });
    window.addEventListener('pointercancel', cleanup, { once: true });
}

function onEditorPointerDown(event) {
    const target=event.target instanceof Element?event.target:event.target?.parentElement;
    if (event.button === 0 && !event.shiftKey && !event.ctrlKey && !event.altKey && !event.metaKey &&
        target?.matches('.document-body') && target.isContentEditable &&
        !/[^\s\u200b]/.test(target.textContent) && !target.querySelector('table,img,svg,hr,.editor-tab')) {
        // Suppress the browser's native click placement in the blank sheet area.
        event.preventDefault();
        const paragraph = target.firstElementChild;
        target.focus({ preventScroll: true });
        const selection = window.getSelection();
        if (paragraph?.matches('p')) {
            let marker = textNodes(paragraph).find((node) => node.length);
            if (!marker) {
                marker = document.createTextNode('\u200b');
                const placeholder = paragraph.querySelector('br:only-child');
                if (placeholder) placeholder.replaceWith(marker);
                else paragraph.prepend(marker);
            }
            selection?.collapse(marker, marker.length);
        } else selection?.collapse(target, 0);
        rememberSelection();
        return;
    }
    const image=target?.closest('img');
    if(image&&activeSurface()?.contains(image)){startImageDrag({image,event});return;}
    const cell=target?.closest('td,th');
    const body = target?.closest('.document-body');
    if (cell && (activeSurface()?.contains(cell) || (!activeBand.value && body?.contains(cell)))) {
        const pageId = pageForElement(cell);
        if (pageId) activePageId.value = pageId;
        selectedTableCell.value=cell;selectedTable.value=cell.closest('table');
        const edge = tableResizeEdge(cell, event);
        if (edge) { startTableResize(event, cell, edge); return; }
        startCellDragSelection(event,cell);
        return;
    }
    if (body && !activeBand.value) trackBodySelectionDrag(event, body);
}

function deleteSelectedTable() {
    if (!selectedTable.value) return;
    selectedTable.value.remove();
    selectedTable.value = null;
    selectedTableCell.value = null;
    selectedTableCells.value = [];
    persistActiveSurface(); scheduleHistory();
}

function tableStyleTargets() {
    if (!selectedTable.value) return [];
    if (tableScope.value === 'table') return [...selectedTable.value.querySelectorAll('th,td')];
    return selectedTableCells.value.length ? selectedTableCells.value : [selectedTableCell.value].filter(Boolean);
}

function applyTableFill() {
    tableStyleTargets().forEach((cell) => { cell.style.backgroundColor = tableFillColor.value; });
    persistActiveSurface(); scheduleHistory();
}

function applyTableBorder() {
    tableStyleTargets().forEach((cell) => {
        for (const side of ['top','right','bottom','left']) {
            cell.style[`border${side[0].toUpperCase()}${side.slice(1)}`] = tableBorderSides[side]
                ? `${tableBorderWidth.value}px solid ${tableBorderColor.value}`
                : 'none';
        }
    });
    persistActiveSurface(); scheduleHistory();
}

function applyTableCellLayout() {
    tableStyleTargets().forEach((cell) => {
        cell.style.padding = `${Math.max(0,Math.min(48,Number(tableCellPadding.value)||0))}px`;
        cell.style.verticalAlign = tableVerticalAlign.value;
    });
    persistActiveSurface(); scheduleHistory();
}

function mergeSelectedCells() {
    if (selectedTableCells.value.length < 2 || !selectedTable.value) return;
    const table = selectedTable.value;
    const cells = selectedTableCells.value.filter((cell) => table.contains(cell));
    const rows = [...table.rows];
    const positions = cells.map((cell) => ({ cell, row: rows.indexOf(cell.parentElement), column: [...cell.parentElement.cells].indexOf(cell) }));
    const top = Math.min(...positions.map((item)=>item.row)); const bottom = Math.max(...positions.map((item)=>item.row));
    const left = Math.min(...positions.map((item)=>item.column)); const right = Math.max(...positions.map((item)=>item.column));
    const rectangle = [];
    rows.slice(top,bottom+1).forEach((row)=>[...row.cells].forEach((cell,index)=>{if(index>=left&&index<=right)rectangle.push(cell)}));
    if (rectangle.length !== cells.length) return;
    const anchor = rows[top]?.cells[left]; if (!anchor) return;
    anchor.rowSpan = bottom-top+1; anchor.colSpan = right-left+1;
    const html = rectangle.filter((cell)=>cell!==anchor).map((cell)=>cell.innerHTML).filter(Boolean).join('<br>');
    if (html) anchor.insertAdjacentHTML('beforeend', `<br>${html}`);
    rectangle.filter((cell)=>cell!==anchor).forEach((cell)=>cell.remove());
    selectedTableCells.value = [];
    selectedTableCell.value = anchor;
    persistActiveSurface(); scheduleHistory();
}

function onSelectionChange() {
    if (window.CSS?.highlights && typeof Highlight === 'function') {
        const parts = crossBodyRanges();
        if (parts.length) CSS.highlights.set('surat-body-selection', new Highlight(...parts.map(({ range }) => range)));
        else CSS.highlights.delete('surat-body-selection');
    }
    const selection = window.getSelection();
    if (!selection?.rangeCount) return;
    const range = selection.getRangeAt(0);
    const pageId = pageForElement(range.commonAncestorContainer);
    if (pageId) activePageId.value = pageId;
    rememberSelection();
    refreshToolbar();
    if (activeSurface()?.contains(selection.anchorNode) || crossBodyRanges().length) refreshRulerTabs();
    updateContextSelection();
}

function updateContextSelection() {
    const selection = window.getSelection();
    const node = selection?.anchorNode;
    const surface = activeSurface();
    if (!node || !surface?.contains(node)) return;
    if (selectedImage.value?.isConnected && surface.contains(selectedImage.value)) return;
    const element = node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement;
    selectedImage.value = element?.closest('img') && surface?.contains(element.closest('img')) ? element.closest('img') : null;
    selectedTableCell.value = element?.closest('td,th') && surface?.contains(element.closest('td,th')) ? element.closest('td,th') : null;
    selectedTable.value = selectedTableCell.value?.closest('table') ?? null;
}

function createPage(html = '<p><br></p>') {
    return { id: nextId(), html: html || '<p><br></p>' };
}

function clearEmptyPagePlaceholder(body) {
    if (!body || plainText(body.innerHTML) || body.querySelector('img,table,hr,svg')) return;
    if (body.children.length === 1 && body.firstElementChild?.tagName === 'P') body.replaceChildren();
}

let pageSequence = 1;
function nextId() {
    pageSequence += 1;
    return `sheet-${Date.now().toString(36)}-${pageSequence.toString(36)}`;
}

function bodyOf(node) {
    return (node instanceof Element ? node : node?.parentElement)?.closest('.document-body');
}

function selectAllBodies() {
    const first = pageBody(pages.value[0]?.id);
    const last = pageBody(pages.value.at(-1)?.id);
    if (!first || !last) return;
    selectedImage.value = null;
    const selection = window.getSelection();
    selection?.setBaseAndExtent(first, 0, last, last.childNodes.length);
}

function crossBodyRanges(range = window.getSelection()?.rangeCount ? window.getSelection().getRangeAt(0) : null) {
    if (!range || range.collapsed || activeBand.value) return [];
    const first = bodyOf(range.startContainer);
    const last = bodyOf(range.endContainer);
    if (!first || !last || first === last) return [];
    const parts = [];
    for (const page of pages.value) {
        const body = pageBody(page.id);
        if (!body || !range.intersectsNode(body)) continue;
        const part = document.createRange();
        part.selectNodeContents(body);
        if (body === first) part.setStart(range.startContainer, range.startOffset);
        if (body === last) part.setEnd(range.endContainer, range.endOffset);
        parts.push({ page, body, range: part });
    }
    return parts;
}

const SURAT_CLIPBOARD_TEXT = 'application/x-edo-surat-text';
const SURAT_CLIPBOARD_TABS = 'application/x-edo-surat-tabs';

function readTabClipboardHtml(html) {
    if (!html || !/data-tab-stops|editor-tab/.test(html)) return '';
    const template = document.createElement('template');
    template.innerHTML = sanitizeDocumentHtml(html);
    for (const element of [...template.content.querySelectorAll('*')]) {
        if (!element.matches('p,div,span,h1,h2,h3,h4,h5,h6,blockquote,ul,ol,li,table,caption,colgroup,col,thead,tbody,tfoot,tr,th,td,strong,b,em,i,u,s,strike,sub,sup,font,br,hr,img,a')) {
            element.remove();
            continue;
        }
        for (const { name } of [...element.attributes]) {
            if (!['style','class','data-tab-stops','data-wrap-side','colspan','rowspan','span','size','face','color','src','alt','width','height','href','rel','target','contenteditable','aria-hidden'].includes(name)) element.removeAttribute(name);
        }
        if (element.matches('.editor-tab')) {
            element.contentEditable = 'false';
            element.setAttribute('aria-hidden', 'true');
        } else element.removeAttribute('contenteditable');
    }
    return template.content.querySelector('[data-tab-stops],.editor-tab') ? template.innerHTML : '';
}

function clipboardTabParagraphs(ranges) {
    const records = [];
    let hasTabs = false;
    for (const range of ranges) {
        const body = bodyOf(range.startContainer);
        if (!body) return null;
        const blocks = paragraphsInRange(body, range);
        if (!blocks.length || blocks.some((block) => !block.matches('p') || block.parentElement !== body || block.querySelector('img,table,hr,svg'))) return null;
        for (const block of blocks) {
            const part = range.cloneRange();
            const inside = document.createRange();
            inside.selectNodeContents(block);
            if (inside.comparePoint(part.startContainer, part.startOffset) < 0) part.setStart(block, 0);
            if (inside.comparePoint(part.endContainer, part.endOffset) > 0) part.setEnd(block, block.childNodes.length);
            const fragment = part.cloneContents();
            const tabs = [...fragment.querySelectorAll('.editor-tab')];
            tabs.forEach((tab) => tab.replaceWith('\t'));
            hasTabs ||= block.hasAttribute('data-tab-stops') || tabs.length > 0;
            records.push({ text: fragment.textContent.replace(/\u200b/g, ''), stops: paragraphTabStops(block) });
        }
    }
    return hasTabs ? records : null;
}

function readClipboardTabs(clipboard) {
    try {
        const raw = clipboard?.getData(SURAT_CLIPBOARD_TABS);
        if (!raw || raw.length > 2000000) return null;
        const records = JSON.parse(raw);
        return Array.isArray(records) && records.length && records.every((row) => typeof row?.text === 'string' &&
            Array.isArray(row.stops) && row.stops.length <= 400 && row.stops.every((stop) => Number.isFinite(stop) && stop >= 0 && stop <= 40)) ? records : null;
    } catch { return null; }
}

function appendTabText(paragraph, text) {
    let last;
    text.split('\t').forEach((value, index) => {
        if (index) {
            const tab = document.createElement('span');
            tab.className = 'editor-tab';
            tab.contentEditable = 'false';
            tab.setAttribute('aria-hidden', 'true');
            tab.textContent = '\u00a0';
            paragraph.append(tab);
        }
        last = document.createTextNode(value || (index ? '\u200b' : ''));
        paragraph.append(last);
    });
    return last;
}
const clipboardBlocks = 'p,div,li,tr,h1,h2,h3,h4,h5,h6,blockquote,ul,ol,table,thead,tbody,tfoot';

function clipboardDocumentText(root) {
    const lines = [];
    let line = '';
    const flush = () => { lines.push(line); line = ''; };
    const walk = (parent) => {
        for (const node of parent.childNodes) {
            if (node.nodeType === Node.TEXT_NODE) { line += node.data.replace(/\u200b/g, ''); continue; }
            if (!(node instanceof Element)) continue;
            if (node.matches('br')) {
                if (node !== parent.lastChild || !parent.matches?.(clipboardBlocks)) flush();
            } else if (node.matches(clipboardBlocks)) {
                if (line) flush();
                const before = lines.length;
                walk(node);
                if (line || before === lines.length) flush();
            } else walk(node);
        }
    };
    walk(root);
    if (line) flush();
    return lines.join('\n');
}

function copyBodySelection(event) {
    const parts = crossBodyRanges();
    const clipboard = event.clipboardData;
    if (!clipboard || activeBand.value || (!canvasRef.value?.contains(document.activeElement) && !contextMenu.open)) return;
    let ranges = parts.map(({ range }) => range);
    if (!ranges.length) {
        const selection = window.getSelection();
        if (!selection?.rangeCount || selection.isCollapsed) return;
        const range = selection.getRangeAt(0);
        const body = bodyOf(range.commonAncestorContainer);
        if (!body || !canvasRef.value?.contains(body)) return;
        ranges = [range];
    }
    const sections = ranges.map((range) => {
        const wrapper = document.createElement('div');
        wrapper.append(range.cloneContents());
        return { html: sanitizeDocumentHtml(wrapper.innerHTML), text: clipboardDocumentText(wrapper) };
    });
    const tabRecords = clipboardTabParagraphs(ranges);
    const text = tabRecords ? tabRecords.map((row) => row.text).join('\n') : sections.map((section) => section.text).join('\n');
    event.preventDefault();
    clipboard.setData('text/plain', text);
    clipboard.setData('text/html', sections.map((section) => section.html).join(''));
    if (tabRecords) clipboard.setData(SURAT_CLIPBOARD_TABS, JSON.stringify(tabRecords));
    if (text) {
        clipboard.setData(SURAT_CLIPBOARD_TEXT, text);
        internalImageClipboard.value = null;
    }
    if (event.type === 'cut') {
        if (parts.length) deleteCrossBodySelection(parts);
        else {
            const range = ranges[0];
            const body = bodyOf(range.commonAncestorContainer);
            const page = pages.value.find((item) => pageBody(item.id) === body);
            if (page && range.startContainer === body && range.startOffset === 0 &&
                range.endContainer === body && range.endOffset === body.childNodes.length) {
                deleteCrossBodySelection([{ page, body, range }]);
            } else document.execCommand('delete');
        }
    }
}

function deleteCrossBodySelection(parts = crossBodyRanges()) {
    if (!parts.length) return false;
    commitHistory();
    const emptiedPages = new Set();
    for (const [index, { page, body, range }] of parts.entries()) {
        const fullySelected = range.startContainer === body && range.startOffset === 0 &&
            range.endContainer === body && range.endOffset === body.childNodes.length;
        range.deleteContents();
        if (!body.hasChildNodes()) {
            body.append(createBlankParagraph());
            range.selectNodeContents(body.firstElementChild);
            if (index > 0 && fullySelected && !page.manualBreak) emptiedPages.add(page.id);
        }
        page.html = sanitizeDocumentHtml(body.innerHTML);
    }
    if (emptiedPages.size) pages.value = pages.value.filter((page) => !emptiedPages.has(page.id));
    const { page, body, range } = parts[0];
    range.collapse(true);
    body.focus({ preventScroll: true });
    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(range);
    rememberSelection();
    updateCounts();
    schedulePagination(page.id);
    scheduleHistory();
    revealCaretWithRoom();
    return true;
}

function trackBodySelectionDrag(event, startBody) {
    if (event.button !== 0 || event.pointerType !== 'mouse') return;
    const origin = rangeFromPoint(event.clientX, event.clientY);
    if (!origin || !startBody.contains(origin.startContainer)) return;
    stopBodySelectionDrag?.();
    let crossed = false;
    let x = event.clientX;
    let y = event.clientY;
    let frame = null;
    function update() {
        frame = null;
        const canvas = canvasRef.value;
        if (!canvas) return;
        const viewport = canvas.getBoundingClientRect();
        const edge = 28;
        const step = y < viewport.top + edge ? -Math.min(24, viewport.top + edge - y) :
            y > viewport.bottom - edge ? Math.min(24, y - (viewport.bottom - edge)) : 0;
        const topBefore = canvas.scrollTop;
        if (step) canvas.scrollTop += step;
        const hitY = Math.max(viewport.top + 1, Math.min(viewport.bottom - 1, y));
        let nearest = null;
        let best = Infinity;
        for (const page of pages.value) {
            const body = pageBody(page.id);
            if (!body) continue;
            const rect = body.getBoundingClientRect();
            const distance = Math.max(rect.top - hitY, hitY - rect.bottom, 0);
            if (distance < best) { best = distance; nearest = { body, rect }; }
        }
        if (nearest && (crossed || nearest.body !== startBody)) {
            crossed = true;
            const { body, rect } = nearest;
            const hitX = Math.max(rect.left + 1, Math.min(rect.right - 1, x));
            const pointY = Math.max(rect.top + 1, Math.min(rect.bottom - 1, hitY));
            const point = rangeFromPoint(hitX, pointY);
            const node = point && body.contains(point.startContainer) ? point.startContainer : body;
            const offset = node === body && (!point || point.startContainer !== body) ? (hitY < rect.top ? 0 : body.childNodes.length) : point.startOffset;
            window.getSelection()?.setBaseAndExtent(origin.startContainer, origin.startOffset, node, offset);
        }
        if (step && topBefore !== canvas.scrollTop) frame = requestAnimationFrame(update);
    }
    function move(moveEvent) {
        if (!(moveEvent.buttons & 1)) { cleanup(); return; }
        x = moveEvent.clientX;
        y = moveEvent.clientY;
        if (crossed) moveEvent.preventDefault();
        if (frame === null) frame = requestAnimationFrame(update);
    }
    function cleanup() {
        if (frame !== null) cancelAnimationFrame(frame);
        window.removeEventListener('mousemove', move, true);
        window.removeEventListener('mouseup', cleanup, true);
        window.removeEventListener('blur', cleanup);
        stopBodySelectionDrag = null;
    }
    stopBodySelectionDrag = cleanup;
    window.addEventListener('mousemove', move, true);
    window.addEventListener('mouseup', cleanup, true);
    window.addEventListener('blur', cleanup);
}

function textNodes(root) {
    const nodes = [];
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    let node = walker.nextNode();
    while (node) { nodes.push(node); node = walker.nextNode(); }
    return nodes;
}

function rangeForTextOffsets(root, start, end) {
    const nodes = textNodes(root);
    const at = (offset) => {
        let rest = offset;
        for (const node of nodes) {
            if (rest <= node.textContent.length) return { node, offset: rest };
            rest -= node.textContent.length;
        }
        const last = nodes[nodes.length - 1];
        return last ? { node: last, offset: last.textContent.length } : null;
    };
    const a = at(start); const b = at(end);
    if (!a || !b) return null;
    const range = document.createRange();
    range.setStart(a.node, a.offset); range.setEnd(b.node, b.offset);
    return range;
}

function textRangeBottom(root, end) {
    const range = rangeForTextOffsets(root, 0, end);
    if (!range) return null;
    const rects = [...range.getClientRects()].filter((rect) => rect.height > 0);
    return rects.at(-1)?.bottom ?? null;
}

function selectionTextOffset(root) {
    const selection = window.getSelection();
    if (!selection?.rangeCount || !root.contains(selection.anchorNode)) return null;
    const range = document.createRange();
    range.selectNodeContents(root);
    range.setEnd(selection.anchorNode, selection.anchorOffset);
    return range.toString().length;
}

function placeCaretByTextOffset(root, offset) {
    const nodes = textNodes(root);
    let remaining = Math.max(0, offset);
    for (const node of nodes) {
        if (remaining <= node.textContent.length) {
            const range = document.createRange();
            range.setStart(node, remaining); range.collapse(true);
            const selection = window.getSelection(); selection?.removeAllRanges(); selection?.addRange(range);
            return;
        }
        remaining -= node.textContent.length;
    }
    const range = document.createRange(); range.selectNodeContents(root); range.collapse(false);
    const selection = window.getSelection(); selection?.removeAllRanges(); selection?.addRange(range);
}

function canFlowText(block) {
    return block.matches('p,div,h1,h2,h3,h4,h5,h6,blockquote') && !block.querySelector('img,table,hr,svg');
}

function captureMovedSelection(block) {
    if (document.activeElement !== block.closest('.document-body')) return null;
    const selection = window.getSelection();
    if (!selection?.rangeCount || !block.contains(selection.anchorNode) || !block.contains(selection.focusNode)) return null;
    return [selection.anchorNode, selection.anchorOffset, selection.focusNode, selection.focusOffset];
}

function stopCanvasScroll() {
    if (canvasScrollFrame !== null) cancelAnimationFrame(canvasScrollFrame);
    canvasScrollFrame = null;
    canvasScrollTarget = null;
}

function scrollCanvasTo(canvas, position) {
    const target = Math.max(0, Math.min(position, canvas.scrollHeight - canvas.clientHeight));
    if (canvasScrollTarget !== null && Math.abs(canvasScrollTarget - target) < 2) return;
    stopCanvasScroll();
    const start = canvas.scrollTop;
    const distance = target - start;
    if (Math.abs(distance) < 2) {
        canvas.scrollTop = target;
        return;
    }
    const duration = Math.min(190, 105 + Math.abs(distance) * .12);
    const started = performance.now();
    canvasScrollTarget = target;
    const step = (now) => {
        const progress = Math.min(1, Math.max(0, (now - started) / duration));
        canvas.scrollTop = start + distance * (1 - (1 - progress) ** 3);
        if (progress < 1) canvasScrollFrame = requestAnimationFrame(step);
        else stopCanvasScroll();
    };
    canvasScrollFrame = requestAnimationFrame(step);
}

function revealCaretWithRoom() {
    if (caretRevealFrame !== null) return;
    caretRevealFrame = requestAnimationFrame(() => {
        caretRevealFrame = null;
        const canvas = canvasRef.value;
        const body = document.activeElement;
        const selection = window.getSelection();
        if (!canvas || !body?.matches('.document-body') || !canvas.contains(body) || !body.contains(selection?.focusNode)) return;
        const range = document.createRange();
        range.setStart(selection.focusNode, selection.focusOffset);
        range.collapse(true);
        const caret = range.getBoundingClientRect();
        const fallback = selection.focusNode instanceof Element ? selection.focusNode : selection.focusNode?.parentElement;
        const rect = caret.height ? caret : fallback?.getBoundingClientRect();
        if (!rect) return;
        const viewport = canvas.getBoundingClientRect();
        const top = viewport.top + 24;
        // A new line should leave a preview of the space below, not sit at the scroll edge.
        const lookAhead = Math.min(160, Math.round(canvas.clientHeight * 0.24));
        const bottom = viewport.top + canvas.clientHeight - lookAhead;
        const caretBottom = caret.height ? rect.bottom : rect.top + Math.min(rect.height, 24);
        const delta = rect.top < top ? rect.top - top : caretBottom > bottom ? caretBottom - bottom : 0;
        if (delta) scrollCanvasTo(canvas, canvas.scrollTop + delta);
    });
}

function restoreMovedSelection(body, points) {
    if (!points || !body.contains(points[0]) || !body.contains(points[2])) return;
    body.focus({ preventScroll: true });
    window.getSelection()?.setBaseAndExtent(...points);
    rememberSelection();
    revealCaretWithRoom();
}

// Measure before moving real content and never cross an explicit page break.
function pullFromNextPage(index, body) {
    const next = pages.value[index + 1];
    if (!next || next.manualBreak) return false;
    const source = pageBody(next.id);
    const first = source?.firstElementChild;
    if (!first || first !== source.firstChild || first.matches('[data-manual-break]')) return false;

    const previous = body.lastElementChild;
    const continuation = previous && first.dataset.flowParagraph &&
        previous.dataset.flowParagraph === first.dataset.flowParagraph && previous.tagName === first.tagName &&
        previous.style.cssText === first.style.cssText && previous.className === first.className &&
        previous.getAttribute('data-tab-stops') === first.getAttribute('data-tab-stops');
    const trial = continuation ? previous.cloneNode(true) : first.cloneNode(true);
    const prefixLength = continuation ? trial.textContent.length : 0;
    if (continuation) trial.append(...[...first.childNodes].map(node => node.cloneNode(true)));
    const replace = continuation || body.innerHTML === '<p><br></p>' ? previous : null;
    if (replace) replace.before(trial);
    else body.append(trial);
    // Keep the original in the DOM so its live selection is not invalidated by the probe.
    const originalDisplay = replace?.getAttribute('style');
    if (replace) replace.style.display = 'none';
    const limit = body.getBoundingClientRect().bottom;
    const fits = trial.getBoundingClientRect().bottom <= limit + 0.5;
    const nextText = trial.textContent.slice(prefixLength);
    const firstNonSpace = nextText.search(/\S/);
    const firstLine = !fits && firstNonSpace >= 0 && canFlowText(trial)
        ? textRangeBottom(trial, prefixLength + firstNonSpace + 1) : null;
    const fitsPart = !fits && firstLine !== null && firstLine <= limit - 1 &&
        textRangeBottom(trial, trial.textContent.length) > limit - 1;
    trial.remove();
    if (replace) {
        if (originalDisplay === null) replace.removeAttribute('style');
        else replace.setAttribute('style', originalDisplay);
    }
    if (!fits && !fitsPart) return false;

    const points = captureMovedSelection(first);
    if (continuation) {
        const offset = previous.childNodes.length;
        if (points) {
            if (points[0] === first) { points[0] = previous; points[1] += offset; }
            if (points[2] === first) { points[2] = previous; points[3] += offset; }
        }
        previous.append(...first.childNodes);
        first.remove();
    } else if (replace) replace.replaceWith(first);
    else body.append(first);
    restoreMovedSelection(body, points);
    pages.value[index].html = sanitizeDocumentHtml(body.innerHTML);
    next.html = sanitizeDocumentHtml(source.innerHTML);
    if (!source.hasChildNodes() && !fitsPart) {
        if (activePageId.value === next.id) activePageId.value = pages.value[index].id;
        pages.value.splice(index + 1, 1);
    }
    return true;
}

function schedulePagination(pageId) {
    const index = Math.max(0, pages.value.findIndex((page) => page.id === pageId));
    queuedPaginationStart = Math.min(queuedPaginationStart ?? index, index);
    if (paginationFrame !== null || composingBody) return;
    paginationFrame = requestAnimationFrame(() => {
        paginationFrame = null;
        if (composingBody || activeBand.value) return;
        const start = queuedPaginationStart ?? 0;
        queuedPaginationStart = null;
        const firstAffected = pages.value[start]?.id;
        if (paginationInProgress) schedulePagination(firstAffected);
        else void paginateFrom(firstAffected);
    });
}

function scheduleAllPagination() {
    schedulePagination(pages.value[0]?.id);
}

function cancelScheduledPagination() {
    if (paginationFrame !== null) cancelAnimationFrame(paginationFrame);
    paginationFrame = null;
    queuedPaginationStart = null;
}

function onBodyComposition(active, pageId) {
    composingBody = active;
    if (!active) schedulePagination(pageId);
}

async function paginateFrom(pageId) {
    if (paginationInProgress || activeBand.value || composingBody) return;
    paginationInProgress = true;
    let index = pages.value.findIndex((page) => page.id === pageId);
    if (index < 0) index = 0;
    while (index > 0 && !pages.value[index].manualBreak) index -= 1;

    let guard = 0;
    let changed = false;
    while (index < pages.value.length && guard < 1000) {
        guard += 1;
        const page = pages.value[index];
        const body = pageBody(page.id);
        if (!body) break;
        const tabLayoutChanged = layoutTabs(body);
        if (normalizeParagraphFontBoxes(body) || tabLayoutChanged) page.html = sanitizeDocumentHtml(body.innerHTML);
        const bodyRect = body.getBoundingClientRect();
        const directBlocks = [...body.children].filter((node) => !node.matches('[data-manual-break]'));
        const hasOverflow = body.scrollHeight > body.clientHeight + 1;
        const overflowBlock = directBlocks.find((node) => {
            if (node.matches('.image-front,.image-behind')) return false;
            const rect = node.getBoundingClientRect();
            const splittable = canFlowText(node);
            if (rect.bottom > bodyRect.bottom + 0.5) {
                // A clipped, unsplittable object must not block later paragraphs.
                return rect.height <= bodyRect.height + 1 || splittable;
            }
            // Pasted paragraphs can inherit a fixed box height while their text extends below it.
            return hasOverflow && splittable && textRangeBottom(node, node.textContent.length) > bodyRect.bottom + 0.5;
        });
        if (!overflowBlock) {
            if (pullFromNextPage(index, body)) { changed = true; continue; }
            index += 1;
            continue;
        }
        const blockRect = overflowBlock.getBoundingClientRect();
        const blockIsOversized = blockRect.height > bodyRect.height + 1;
        const canSplitTextBlock = canFlowText(overflowBlock);
        let targetPage = pages.value[index + 1];
        let createdTargetPage = false;
        if (!targetPage || targetPage.manualBreak) {
            targetPage = createPage('');
            pages.value.splice(index + 1, 0, targetPage);
            createdTargetPage = true;
            await nextTick();
        }
        const targetBody = pageBody(targetPage.id);
        if (!targetBody) break;

        const selection = window.getSelection();
        const activeRange = selection?.rangeCount ? selection.getRangeAt(0) : null;
        const caretInsideBlock = document.activeElement === body && activeRange?.collapsed && overflowBlock.contains(activeRange.startContainer);
        const caretOffset = caretInsideBlock ? selectionTextOffset(overflowBlock) : null;

        let didSplit = false;
        if (canSplitTextBlock) {
            const nodes = textNodes(overflowBlock);
            const total = nodes.reduce((sum, node) => sum + node.textContent.length, 0);
            let low = 1; let high = total; let split = null;
            while (low <= high) {
                const middle = Math.floor((low + high) / 2);
                const bottom = textRangeBottom(overflowBlock, middle);
                if (bottom !== null && bottom <= bodyRect.bottom - 1) { split = middle; low = middle + 1; }
                else high = middle - 1;
            }
            if (split && split < total) {
                const allNodes = textNodes(overflowBlock);
                let remaining = split; let splitNode = null; let splitOffset = 0;
                for (const node of allNodes) {
                    if (remaining <= node.textContent.length) { splitNode = node; splitOffset = remaining; break; }
                    remaining -= node.textContent.length;
                }
                if (splitNode && splitOffset > 0 && splitOffset < splitNode.textContent.length) splitNode.splitText(splitOffset);
                const tailRange = document.createRange();
                const freshNodes = textNodes(overflowBlock);
                let count = split; let startNode = freshNodes.at(-1); let startOffset = startNode?.textContent.length ?? 0;
                for (const node of freshNodes) {
                    if (count <= node.textContent.length) { startNode = node; startOffset = count; break; }
                    count -= node.textContent.length;
                }
                if (startNode) {
                    tailRange.setStart(startNode, startOffset);
                    tailRange.setEnd(overflowBlock, overflowBlock.childNodes.length);
                    const fragment = tailRange.extractContents();
                    overflowBlock.dataset.flowParagraph ||= nextId();
                    const tailBlock = overflowBlock.cloneNode(false);
                    tailBlock.removeAttribute('id');
                    tailBlock.appendChild(fragment);
                    tailBlock.normalize();
                    overflowBlock.normalize();
                    if (!overflowBlock.textContent.trim()) overflowBlock.appendChild(document.createElement('br'));
                    const trailing = directBlocks.slice(directBlocks.indexOf(overflowBlock) + 1);
                    const trailingSelection = trailing.map(captureMovedSelection).find(Boolean);
                    clearEmptyPagePlaceholder(targetBody);
                    targetBody.prepend(tailBlock, ...trailing);
                    restoreMovedSelection(targetBody, trailingSelection);
                    didSplit = true;
                    changed = true;
                    if (caretInsideBlock && caretOffset !== null && caretOffset >= split) {
                        activePageId.value = targetPage.id;
                        await nextTick();
                        pageBody(targetPage.id)?.focus({ preventScroll: true });
                        placeCaretByTextOffset(tailBlock, caretOffset - split);
                        rememberSelection();
                        revealCaretWithRoom();
                    } else if (caretInsideBlock && caretOffset !== null) {
                        placeCaretByTextOffset(overflowBlock, caretOffset);
                    }
                }
            }
        }
        if (!didSplit) {
            const blockIndex = directBlocks.indexOf(overflowBlock);
            const startsBelowContent = blockRect.top > bodyRect.top + 1 && directBlocks.slice(0, blockIndex).some((block) =>
                !block.matches('.image-front,.image-behind') && block.getBoundingClientRect().height > 0);
            if (blockIsOversized && !startsBelowContent) {
                if (createdTargetPage) pages.value.splice(index + 1, 1);
                index += 1;
                continue;
            }
            // A large paste starting below the last fitting line must first move to a fresh sheet.
            const blocks = directBlocks.slice(blockIndex);
            const points = blocks.map(captureMovedSelection).find(Boolean);
            clearEmptyPagePlaceholder(targetBody);
            targetBody.prepend(...blocks);
            changed = true;
            restoreMovedSelection(targetBody, points);
        }

        pages.value[index].html = sanitizeDocumentHtml(body.innerHTML);
        pages.value[index + 1].html = sanitizeDocumentHtml(targetBody.innerHTML);
        updateCounts();
        await nextTick();
        index += 1;
    }

    paginationInProgress = false;
    if (changed) { updateCounts(); scheduleHistory(); }
}

function insertManualPageBreak() {
    if (activeBand.value) return;
    const body = pageBody(activePageId.value);
    if (!body) return;
    restoreSelection();
    const selection = window.getSelection();
    if (!selection?.rangeCount || !body.contains(selection.anchorNode)) {
        getEditorRef()?.setBodyFocusAtEnd();
    }
    const activeSelection = window.getSelection();
    if (!activeSelection?.rangeCount) return;
    const range = activeSelection.getRangeAt(0);
    const block = paragraphFor(range.startContainer, body);
    const next = { ...createPage(''), manualBreak: true };
    const currentIndex = pages.value.findIndex((page) => page.id === activePageId.value);
    pages.value.splice(currentIndex + 1, 0, next);
    nextTick(() => {
        const nextBody = pageBody(next.id);
        if (!nextBody) return;
        clearEmptyPagePlaceholder(nextBody);
        if (block && body.contains(block)) {
            if (!range.collapsed) range.deleteContents();
            const tailRange = range.cloneRange();
            tailRange.setEnd(block, block.childNodes.length);
            const fragment = tailRange.extractContents();
            const tail = block.cloneNode(false);
            tail.removeAttribute('id');
            if (fragment.childNodes.length) tail.appendChild(fragment);
            if (!block.textContent.trim()) block.appendChild(document.createElement('br'));
            if (tail.textContent.trim() || tail.querySelector('img,table,hr')) nextBody.appendChild(tail);
            let sibling = block.nextElementSibling;
            while (sibling) { const following = sibling.nextElementSibling; nextBody.appendChild(sibling); sibling = following; }
        } else {
            while (body.lastChild) nextBody.insertBefore(body.lastChild, nextBody.firstChild);
        }
        clearEmptyPagePlaceholder(nextBody);
        if (!nextBody.childNodes.length) nextBody.innerHTML = createBlankParagraph().outerHTML;
        pages.value[currentIndex].html = sanitizeDocumentHtml(body.innerHTML);
        pages.value[currentIndex + 1].html = sanitizeDocumentHtml(nextBody.innerHTML);
        activePageId.value = next.id;
        const firstBlock = nextBody.querySelector('p,div,h1,h2,h3,h4,h5,h6,blockquote');
        if (firstBlock) focusParagraph(firstBlock);
        else {
            nextBody.focus({ preventScroll: true });
            const caret = document.createRange(); caret.selectNodeContents(nextBody); caret.collapse(true);
            activeSelection.removeAllRanges(); activeSelection.addRange(caret);
        }
        updateCounts(); scheduleHistory();
        nextTick(() => {
            goToPage(currentIndex + 2);
            revealCaretWithRoom();
        });
    });
}

function createBlankParagraph() {
    const paragraph = document.createElement('p');
    paragraph.appendChild(document.createTextNode('\u200b'));
    return paragraph;
}

function focusParagraph(paragraph) {
    const surface = activeSurface();
    if (!surface || !paragraph) return;
    surface.focus({ preventScroll: true });
    const range = document.createRange();
    const textNode = textNodes(paragraph).find((node) => node.length && !node.parentElement?.closest('[contenteditable="false"]'));
    if (textNode) range.setStart(textNode, textNode.data.startsWith('\u200b') ? 1 : 0);
    else { range.selectNodeContents(paragraph); range.collapse(true); }
    range.collapse(true);
    const selection = window.getSelection(); selection?.removeAllRanges(); selection?.addRange(range);
}

function typingStyleAt(range, block, surface) {
    const point = range.startContainer;
    let source = point instanceof Element ? point : point.parentElement;
    if (source === block || source?.closest('[contenteditable="false"]')) {
        const prefix = range.cloneRange();
        prefix.setStart(block, 0);
        const offset = prefix.toString().length;
        let position = 0;
        for (const text of textNodes(block)) {
            const end = position + text.length;
            if (position < offset && !text.parentElement?.closest('[contenteditable="false"]')) source = text.parentElement;
            if (end >= offset) break;
            position = end;
        }
    }
    if (!source || !block.contains(source) || source === block) return {};
    const style = getComputedStyle(source);
    const base = getComputedStyle(block);
    const result = {};
    for (const key of ['fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'color', 'letterSpacing']) {
        if (style[key] !== base[key]) result[key] = style[key];
    }
    const decorations = new Set();
    for (let node = source; node && node !== block && node !== surface; node = node.parentElement) {
        const css = getComputedStyle(node);
        if (!result.backgroundColor && css.backgroundColor !== 'rgba(0, 0, 0, 0)' && css.backgroundColor !== 'transparent') result.backgroundColor = css.backgroundColor;
        css.textDecorationLine.split(' ').filter((line) => line !== 'none').forEach((line) => decorations.add(line));
    }
    if (decorations.size) result.textDecorationLine = [...decorations].join(' ');
    return result;
}

function insertEditorParagraph() {
    const surface = activeSurface();
    const selection = window.getSelection();
    if (!surface || !selection?.rangeCount) return false;
    let range = selection.getRangeAt(0);
    if (!surface.contains(range.startContainer)) return false;
    const node = range.startContainer;
    const element = node.nodeType === Node.ELEMENT_NODE ? node : node.parentElement;
    const cell = element?.closest('td,th');
    const container = cell && surface.contains(cell) ? cell : surface;
    if (!range.collapsed) {
        if (!container.contains(range.endContainer)) return false;
        range.deleteContents();
        range.collapse(true);
    }

    let block = paragraphFor(range.startContainer, container);
    if (!block?.matches('p,div,h1,h2,h3,h4,h5,h6,blockquote,li') || block === container) {
        block = createBlankParagraph();
        const node = range.startContainer;
        const offset = range.startOffset;
        if (node === container) container.insertBefore(block, container.childNodes[offset] ?? null);
        else if (node.nodeType === Node.TEXT_NODE && node.parentNode === container) {
            node.before(block);
            block.replaceChildren(node);
        } else container.append(block);
        range = document.createRange();
        if (node.parentNode === block) range.setStart(node, offset);
        else range.selectNodeContents(block);
        range.collapse(node.parentNode === block);
    }

    const typingStyle = typingStyleAt(range, block, surface);
    const next = document.createElement(block.matches('li,h1,h2,h3,h4,h5,h6,blockquote') ? block.localName : 'p');
    next.style.cssText = block.style.cssText;
    if (block.hasAttribute('data-tab-stops')) next.dataset.tabStops = block.dataset.tabStops;
    const tail = range.cloneRange();
    tail.setEnd(block, block.childNodes.length);
    const remainder = tail.cloneContents();
    const tabs = [...remainder.querySelectorAll('.editor-tab')];
    tabs.forEach((tab) => tab.remove());
    const onlyTrailingTabs = tabs.length > 0 && !remainder.textContent.replace(/[\s\u200b]/g, '') &&
        !remainder.querySelector('br,img,table,hr,svg,ul,ol');
    // A caret at the near edge of a trailing tab is still at the end of the visible text.
    if (!onlyTrailingTabs) next.append(tail.extractContents());
    for (const paragraph of [block, next]) {
        if (!paragraph.textContent.replace(/\u200b/g, '') && !paragraph.querySelector('img,table,hr,svg,.editor-tab,ul,ol')) {
            const marker = document.createTextNode('\u200b');
            if (paragraph === next && Object.keys(typingStyle).length) {
                const span = document.createElement('span');
                Object.assign(span.style, typingStyle);
                span.append(marker);
                paragraph.replaceChildren(span);
            } else paragraph.replaceChildren(marker);
        }
    }
    block.after(next);

    focusParagraph(next);
    persistActiveSurface(); updateCounts(); scheduleHistory();
    if (!activeBand.value) {
        schedulePagination(activePageId.value);
        revealCaretWithRoom();
    }
    return true;
}

function deleteAtPageBoundary() {
    if (activeBand.value || paginationInProgress || composingBody) return false;
    const selection = window.getSelection();
    const body = bodyOf(selection?.focusNode);
    if (!selection?.isCollapsed || !body || document.activeElement !== body) return false;
    const index = pages.value.findIndex((page) => pageBody(page.id) === body);
    const page = pages.value[index];
    const next = pages.value[index + 1];
    if (!page || !next) return false;

    const caret = selection.getRangeAt(0);
    const last = body.lastElementChild;
    if (caret.startContainer !== body && !last?.contains(caret.startContainer)) return false;
    const rest = caret.cloneRange();
    rest.setEnd(body, body.childNodes.length);
    const remaining = rest.cloneContents();
    if (remaining.textContent.replace(/\u200b/g, '') || remaining.querySelector('img,table,hr,svg') || remaining.querySelectorAll('br').length > 1) return false;

    const nextBody = pageBody(next.id);
    const first = nextBody?.firstElementChild;
    if (!nextBody) return false;
    if (next.manualBreak) {
        commitHistory();
        next.manualBreak = false;
    } else if (last && first && canFlowText(last) && canFlowText(first)) {
        const isContinuation = last.dataset.flowParagraph && last.dataset.flowParagraph === first.dataset.flowParagraph;
        commitHistory();
        if (isContinuation) {
            const text = first.textContent;
            if (!text) { first.remove(); }
            else {
                const grapheme = typeof Intl.Segmenter === 'function'
                    ? new Intl.Segmenter(undefined, { granularity: 'grapheme' }).segment(text)[Symbol.iterator]().next().value.segment
                    : [...text][0];
                rangeForTextOffsets(first, 0, grapheme.length)?.deleteContents();
                if (!first.textContent.replace(/\u200b/g, '') && !first.querySelector('br')) first.remove();
            }
        } else {
            // At a paragraph boundary Delete removes the paragraph break, not the next letter.
            const offset = last.textContent.length;
            if (!plainText(last.innerHTML)) last.replaceChildren();
            if (plainText(first.innerHTML)) last.append(...first.childNodes);
            first.remove();
            if (!last.hasChildNodes()) last.append(document.createElement('br'));
            placeCaretByTextOffset(last, offset);
        }
        if (!nextBody.hasChildNodes()) pages.value.splice(index + 1, 1);
        else next.html = sanitizeDocumentHtml(nextBody.innerHTML);
        page.html = sanitizeDocumentHtml(body.innerHTML);
    } else return false;

    rememberSelection();
    updateCounts();
    schedulePagination(page.id);
    scheduleHistory();
    return true;
}

function keepTableOnBackspace() {
    const selection = window.getSelection();
    const surface = activeSurface();
    if (!surface || !selection?.rangeCount || !selection.isCollapsed || !surface.contains(selection.focusNode)) return false;
    const caret = selection.getRangeAt(0);
    let block = caret.startContainer;
    while (block !== surface && block.parentNode !== surface) block = block.parentNode;
    const previous = (node) => {
        while (node && (node.nodeType === Node.COMMENT_NODE || (node.nodeType === Node.TEXT_NODE && !node.textContent.replace(/\u200b/g, '')))) node = node.previousSibling;
        return node;
    };
    const before = previous(block === surface ? surface.childNodes[caret.startOffset - 1] : block.previousSibling);
    if (!before?.matches?.('table')) return false;
    if (block !== surface) {
        const prefix = caret.cloneRange();
        prefix.setStartBefore(block);
        const content = prefix.cloneContents();
        if (content.textContent.replace(/\u200b/g, '') || content.querySelector('br,img,hr,table,svg,.editor-tab')) return false;
    }
    // Move into the last cell without deleting the table or the paragraph after it.
    const cell = before.rows[before.rows.length - 1]?.cells;
    const last = cell?.[cell.length - 1];
    if (last) { placeCaretByTextOffset(last, last.textContent.length); rememberSelection(); revealCaretWithRoom(); }
    return true;
}

function moveToBodyRangeEdge(range, atEnd) {
    const node = atEnd ? range.endContainer : range.startContainer;
    const offset = atEnd ? range.endOffset : range.startOffset;
    const body = bodyOf(node);
    if (!body) return false;
    body.focus({ preventScroll: true });
    window.getSelection()?.collapse(node, offset);
    selectedImage.value = null;
    rememberSelection();
    revealCaretWithRoom();
    return true;
}

function onEditorKeydown(event) {
    const modifier = event.ctrlKey || event.metaKey;
    const key = event.key.toLowerCase();
    if (!activeBand.value && modifier && !event.altKey && !event.shiftKey && ['Home', 'End'].includes(event.key)) {
        const atEnd = event.key === 'End';
        const page = atEnd ? pages.value.at(-1) : pages.value[0];
        const body = pageBody(page?.id);
        if (body) {
            event.preventDefault();
            if (atEnd) {
                getEditorRef(page.id)?.setBodyFocusAtEnd();
                selectedImage.value = null;
                rememberSelection();
                revealCaretWithRoom();
            } else {
                const range = document.createRange();
                range.selectNodeContents(body.firstElementChild ?? body);
                moveToBodyRangeEdge(range, false);
            }
            return;
        }
    }
    if (!modifier && !event.altKey && !event.shiftKey && ['ArrowLeft', 'ArrowRight'].includes(event.key) && crossBodyRanges().length) {
        const range = window.getSelection().getRangeAt(0);
        if (moveToBodyRangeEdge(range, event.key === 'ArrowRight')) { event.preventDefault(); return; }
    }
    if (['Delete', 'Backspace'].includes(event.key) && !activeBand.value && deleteCrossBodySelection()) {
        event.preventDefault();
        return;
    }
    if (event.key === 'Enter' && !event.altKey) deleteCrossBodySelection();
    if (selectedImage.value && activeSurface()?.contains(selectedImage.value) && modifier && !event.altKey && !event.shiftKey && (key === 'c' || key === 'x')) {
        event.preventDefault();
        copyOrCutImage(key === 'x');
        return;
    }
    if (modifier && !event.altKey && !event.shiftKey && key === 'v' && internalImageClipboard.value) {
        event.preventDefault();
        pasteInternalImage();
        return;
    }
    if (event.key === 'Escape' && activeBand.value) { event.preventDefault(); deactivateBand(); return; }
    if (selectedImage.value && (event.key === 'Delete' || event.key === 'Backspace') && !modifier) { event.preventDefault(); deleteSelectedImage(); return; }
    if (event.key === 'Backspace' && !modifier && !event.altKey && keepTableOnBackspace()) {
        event.preventDefault();
        return;
    }
    if (event.key === 'Delete' && !modifier && !event.altKey && !event.shiftKey && deleteAtPageBoundary()) {
        event.preventDefault();
        return;
    }
    if (modifier && !event.altKey && !event.shiftKey && key === 'a') {
        const selectionNode = window.getSelection()?.anchorNode;
        const element = selectionNode?.nodeType === Node.ELEMENT_NODE ? selectionNode : selectionNode?.parentElement;
        const cell = element?.closest('td,th');
        if (cell && activeSurface()?.contains(cell)) {
            const selection = window.getSelection();
            const current = selection?.rangeCount ? selection.getRangeAt(0) : null;
            const wholeCell = current?.startContainer === cell && current.startOffset === 0 &&
                current.endContainer === cell && current.endOffset === cell.childNodes.length;
            event.preventDefault();
            if (wholeCell && !activeBand.value) selectAllBodies();
            else {
                const range = document.createRange(); range.selectNodeContents(cell);
                selection?.removeAllRanges(); selection?.addRange(range);
                rememberSelection(); refreshToolbar();
            }
            return;
        }
        if (!activeBand.value) { event.preventDefault(); selectAllBodies(); return; }
    }
    if (modifier && !event.altKey && event.key === 'Enter') { event.preventDefault(); insertManualPageBreak(); return; }
    if (event.key === 'Enter' && !event.altKey && !modifier && !event.isComposing && !composingBody && insertEditorParagraph()) { event.preventDefault(); return; }
    if (event.key === 'Tab' && !event.ctrlKey && !event.metaKey && !event.altKey) {
        const selectionNode = window.getSelection()?.anchorNode;
        const selectionElement = selectionNode?.nodeType === Node.ELEMENT_NODE ? selectionNode : selectionNode?.parentElement;
        const tableCell = event.target?.closest?.('td,th') ?? selectionElement?.closest('td,th');
        if (tableCell) {
            event.preventDefault();
            const cells = [...tableCell.closest('table').querySelectorAll('td,th')];
            const next = cells[cells.indexOf(tableCell) + (event.shiftKey ? -1 : 1)];
            if (next) { const r=document.createRange(); r.selectNodeContents(next); r.collapse(true); const s=window.getSelection(); s?.removeAllRanges(); s?.addRange(r); }
        } else if (!event.shiftKey) {
            event.preventDefault();
            insertTabStop();
        }
    }
}

const TAB_PARAGRAPH = 'p,h1,h2,h3,h4,h5,h6,li,blockquote';
const rulerTabStops = ref([]);
const mixedRulerTabStops = ref(new Set());

function paragraphTabStops(block) {
    const local = block?.getAttribute('data-tab-stops');
    return local === null || local === undefined ? paperSettings.tabStops :
        [...new Set(local.split(',').filter(Boolean).map(Number).filter((n) => Number.isFinite(n) && n >= 0 && n <= 40))].sort((a, b) => a - b);
}

function tabTargets() {
    const blocks = (selectedParagraphTargets() ?? []).flatMap(({ blocks }) => blocks).filter((block) => block.matches(TAB_PARAGRAPH));
    if (blocks.length) return blocks;
    return [];
}

function refreshRulerTabs() {
    const blocks = tabTargets();
    const sets = blocks.length ? blocks.map((block) => new Set(paragraphTabStops(block))) : [new Set(paragraphTabStops(null))];
    rulerTabStops.value = [...new Set(sets.flatMap((stops) => [...stops]))].sort((a, b) => a - b);
    mixedRulerTabStops.value = new Set(rulerTabStops.value.filter((stop) => !sets.every((stops) => stops.has(stop))));
}

function changeTabStops(transform) {
    const blocks = tabTargets();
    if (!blocks.length) {
        const body = activeSurface();
        if (!body?.isContentEditable || body.textContent.trim() || body.querySelector('table,img,hr')) return;
        body.replaceChildren(createBlankParagraph());
        focusParagraph(body.firstElementChild);
        rememberSelection();
        blocks.push(body.firstElementChild);
    }
    const ids = new Set(blocks.map((block) => block.dataset.flowParagraph).filter(Boolean));
    if (ids.size && !activeBand.value) {
        for (const page of pages.value) {
            for (const paragraph of pageBody(page.id)?.querySelectorAll('[data-flow-paragraph]') ?? []) {
                if (ids.has(paragraph.dataset.flowParagraph) && !blocks.includes(paragraph)) blocks.push(paragraph);
            }
        }
    }
    commitHistory();
    for (const block of blocks) block.dataset.tabStops = transform(paragraphTabStops(block)).join(',');
    if (activeBand.value) {
        layoutTabs(activeSurface());
        persistActiveSurface();
    } else {
        for (const page of pages.value) {
            const body = pageBody(page.id);
            if (!body || !blocks.some((block) => body.contains(block))) continue;
            layoutTabs(body);
            page.html = sanitizeDocumentHtml(body.innerHTML);
        }
        scheduleAllPagination();
    }
    refreshRulerTabs();
    commitHistory();
}

function layoutTabs(surface) {
    const tabs = surface.querySelectorAll('.editor-tab');
    if (!tabs.length) return false;
    const sheet = surface.closest('.document-sheet');
    const pageRect = sheet?.getBoundingClientRect();
    if (!pageRect?.width) return false;
    const pxPerCm = pageRect.width / (pageWidthMm.value / 10);
    const surfaceRect = surface.getBoundingClientRect();
    const left = (surfaceRect.left - pageRect.left) / pxPerCm;
    const right = (surfaceRect.right - pageRect.left) / pxPerCm;
    let changed = false;
    for (const tab of tabs) {
        const original = tab.style.width;
        // Measure the real insertion point, including wrapping and inline styles.
        tab.style.width = '0px';
        const x = (tab.getBoundingClientRect().left - pageRect.left) / pxPerCm;
        const custom = paragraphTabStops(tab.closest(TAB_PARAGRAPH)).find((stop) => stop > x + .015 && stop <= right);
        const fallback = left + (Math.floor((x - left + .015) / 1.27) + 1) * 1.27;
        // A tab at the far edge still needs room for a caret on the same line.
        const caretLimit = right - 2 / pxPerCm;
        tab.style.width = `${Math.max(0, Math.min(caretLimit, custom ?? fallback) - x).toFixed(4)}cm`;
        changed ||= tab.style.width !== original;
    }
    return changed;
}

function insertTabStop() {
    deleteCrossBodySelection();
    const surface = activeSurface();
    if (!surface) return;
    const selection = window.getSelection();
    if (!selection?.rangeCount || !surface.contains(selection.getRangeAt(0).commonAncestorContainer)) {
        if (!restoreSelection()) focusActiveSurface();
    }
    if (!selection?.rangeCount) return;
    const range = selection.getRangeAt(0).cloneRange();
    if (!surface.contains(range.commonAncestorContainer)) return;
    surface.focus({ preventScroll: true });
    commitHistory();
    if (!range.collapsed) range.deleteContents();
    range.collapse(true);
    if (range.startContainer === surface) {
        const paragraph = createBlankParagraph();
        range.insertNode(paragraph);
        range.setStart(paragraph, 0);
        range.collapse(true);
    }
    const span = document.createElement('span');
    span.className = 'editor-tab';
    span.contentEditable = 'false';
    span.setAttribute('aria-hidden', 'true');
    span.textContent = '\u00a0';
    range.insertNode(span);
    const marker = document.createTextNode('\u200b');
    span.after(marker);
    layoutTabs(surface);
    selection.collapse(marker, marker.length);
    rememberSelection();
    persistActiveSurface();
    scheduleHistory();
    if (!activeBand.value) {
        schedulePagination(activePageId.value);
        revealCaretWithRoom();
    }
}

function insertDate() {
    const date = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date());
    runCommand('insertText', date);
}

function insertHorizontalRule() { runCommand('insertHorizontalRule'); }

function insertLink() {
    let url = linkUrl.value.trim();
    if (url && !/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(url)) url = `https://${url}`;
    if (!url) {
        errorMessage.value = 'Alamat tautan wajib diisi.';
        return;
    }
    restoreSelection();
    const label = linkLabel.value.trim();
    if (label) document.execCommand('insertHTML', false, `<a href="${escapeHtml(url)}" rel="noopener noreferrer" target="_blank">${escapeHtml(label)}</a>`);
    else document.execCommand('createLink', false, url);
    linkOpen.value = false; linkUrl.value = ''; linkLabel.value = ''; errorMessage.value = '';
    persistActiveSurface(); scheduleHistory();
    if (!activeBand.value) schedulePagination(activePageId.value);
}

function escapeHtml(value = '') {
    return String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');
}

function insertTable() {
    const rows = Math.min(12, Math.max(1, Math.trunc(Number(tableDraft.rows)) || 1));
    const columns = Math.min(8, Math.max(1, Math.trunc(Number(tableDraft.columns)) || 1));
    let html = '<table class="editor-table">';
    if (tableDraft.header) {
        html += '<thead><tr>';
        for (let c = 0; c < columns; c += 1) html += '<th><p><br></p></th>';
        html += '</tr></thead>';
    }
    html += '<tbody>';
    for (let r = tableDraft.header ? 1 : 0; r < rows; r += 1) {
        html += '<tr>';
        for (let c = 0; c < columns; c += 1) html += '<td><p><br></p></td>';
        html += '</tr>';
    }
    html += '</tbody></table>';
    const token = nextId();
    html = html.replace('class="editor-table"', `class="editor-table" data-new-editor-table="${token}"`);
    const surface = activeSurface();
    if (!surface) return;
    commitHistory();
    surface.focus({ preventScroll: true });
    if (!restoreSelection()) {
        const selection = window.getSelection();
        const range = document.createRange();
        range.selectNodeContents(surface);
        range.collapse(false);
        selection?.removeAllRanges();
        selection?.addRange(range);
    }
    document.execCommand('insertHTML', false, html);
    const table = surface.querySelector(`[data-new-editor-table="${token}"]`);
    if (table) {
        table.removeAttribute('data-new-editor-table');
        if (!table.nextElementSibling) table.after(createBlankParagraph());
        selectedTable.value = table;
        selectedTableCell.value = table.querySelector('th,td');
        const range = document.createRange();
        if (selectedTableCell.value) { range.selectNodeContents(selectedTableCell.value); range.collapse(true); const selection = window.getSelection(); selection?.removeAllRanges(); selection?.addRange(range); }
        if (typeof window !== 'undefined' && window.innerWidth < 1280) settingsOpen.value = true;
    }
    tableOpen.value = false; persistActiveSurface(); scheduleHistory();
    if (!activeBand.value) schedulePagination(activePageId.value);
}

function mutateTable(action) {
    const cell = selectedTableCell.value;
    const table = selectedTable.value;
    if (!cell || !table) return;
    const row = cell.closest('tr');
    const index = [...row.cells].indexOf(cell);
    if (action === 'row-add') {
        const fresh = document.createElement('tr');
        [...row.cells].forEach((source) => { const td=document.createElement('td'); td.innerHTML='<p><br></p>'; fresh.appendChild(td); });
        if (row.parentElement.tagName === 'THEAD') {
            const tbody = table.tBodies[0] ?? table.createTBody();
            tbody.insertBefore(fresh, tbody.firstChild);
        } else row.after(fresh);
    }
    if (action === 'row-remove' && table.rows.length > 1) row.remove();
    if (action === 'column-add') {
        [...table.rows].forEach((tr) => { const el=document.createElement(tr.parentElement.tagName==='THEAD'?'th':'td'); el.innerHTML='<p><br></p>'; tr.insertBefore(el, tr.cells[index+1] ?? null); });
    }
    if (action === 'column-remove' && (table.rows[0]?.cells.length ?? 0) > 1) [...table.rows].forEach((tr) => tr.cells[index]?.remove());
    persistActiveSurface(); scheduleHistory(); updateContextSelection();
    if (!activeBand.value) schedulePagination(activePageId.value);
}

function pickImage() {
    restoreSelection();
    uploadRef.value?.click();
}

function onImageSelected(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) { showToast('Pilih file gambar.', 'error'); return; }
    if (file.size > 2 * 1024 * 1024) { showToast('Ukuran gambar maksimal 2 MB.', 'error'); return; }
    const reader = new FileReader();
    reader.onload = () => {
        imageSource.value = String(reader.result || '');
        imageAlt.value = file.name.replace(/\.[^.]+$/, '');
        imageOpen.value = true;
    };
    reader.readAsDataURL(file);
}

function insertImage() {
    if (!imageSource.value) return;
    restoreSelection();
    const token = nextId();
    const html = `<img data-new-editor-image="${token}" src="${escapeHtml(imageSource.value)}" alt="${escapeHtml(imageAlt.value || 'Gambar')}" class="editor-image image-inline" style="max-width:100%;height:auto" draggable="false">`;
    document.execCommand('insertHTML', false, html);
    const inserted = activeSurface()?.querySelector(`[data-new-editor-image="${token}"]`);
    if (inserted) {
        inserted.removeAttribute('data-new-editor-image');
        selectedImage.value = inserted;
        setImageWrap(imageWrap.value);
        if (typeof window !== 'undefined' && window.innerWidth < 1280) settingsOpen.value = true;
    }
    imageOpen.value = false; imageSource.value = ''; imageAlt.value = '';
    persistActiveSurface(); scheduleHistory();
    if (!activeBand.value) schedulePagination(activePageId.value);
}

function insertPageBreak() { insertManualPageBreak(); }

function clearDocument() {
    clearOpen.value = false;
    emit('reset');
}

function applyPaperPreset(preset) {
    const values = {
        normal: { top: 2.54, right: 2.54, bottom: 2.54, left: 2.54 },
        narrow: { top: 1.27, right: 1.27, bottom: 1.27, left: 1.27 },
        wide: { top: 2.54, right: 5.08, bottom: 2.54, left: 5.08 },
    };
    if (values[preset]) {
        Object.assign(paperSettings.margins, values[preset]);
        paperSettings.marginPreset = preset;
    }
}

function setZoom(value) { fitWidth.value = false; zoom.value = Math.min(1.5, Math.max(0.4, value)); }
function fitToWidth() { fitWidth.value = true; }
function zoomIn() { setZoom(zoomValue.value + 0.1); }
function zoomOut() { setZoom(zoomValue.value - 0.1); }
function onWheelZoom(event) {
    if (!event.ctrlKey && !event.metaKey) return;
    event.preventDefault();
    setZoom(zoomValue.value + (event.deltaY < 0 ? 0.1 : -0.1));
}

const rulerGuide = ref(null);
const tabStopPreview = ref(null);
let endRulerDrag = null;

function snapRulerCm(value, event) {
    const precision = event?.ctrlKey || event?.metaKey ? 100 : 10;
    return Math.round(Math.max(0, Number(value) || 0) * precision) / precision;
}

function trackRulerDrag(onMove) {
    const cleanup = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', cleanup);
        window.removeEventListener('pointercancel', cleanup);
        rulerGuide.value = null;
        endRulerDrag = null;
        scheduleHistory();
    };
    endRulerDrag = cleanup;
    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', cleanup);
    window.addEventListener('pointercancel', cleanup);
}

function startNewTabStop(event) {
    if (event.button !== 0 || event.target.closest?.('[data-ruler-handle],[data-tab-stop]')) return;
    const ruler = event.currentTarget;
    const rect = ruler.getBoundingClientRect();
    const cm = snapRulerCm((event.clientX - rect.left) / rect.width * (pageWidthMm.value / 10), event);
    const minimum = paperSettings.margins.left;
    const maximum = pageWidthMm.value / 10 - paperSettings.margins.right;
    if (cm < minimum || cm > maximum) return;
    const existing = rulerTabStops.value.find((stop) => Math.abs(stop - cm) < 0.06);
    startTabStopDrag(existing ?? cm, event, existing === undefined);
}

function removeTabStop(stop) {
    changeTabStops((stops) => stops.filter((item) => item !== stop));
}

function applyMixedTabStop(stop) {
    if (!mixedRulerTabStops.value.has(stop)) return;
    changeTabStops((stops) => [...new Set([...stops, stop])].sort((a, b) => a - b));
}

function startRulerDrag(side, event) {
    if (event.button !== 0) return;
    event.preventDefault();
    const startX = event.clientX;
    const start = paperSettings.margins[side];
    endRulerDrag?.();
    commitHistory();
    const position = (margin) => side === 'left' ? margin : pageWidthMm.value / 10 - margin;
    rulerGuide.value = position(start);
    trackRulerDrag((move) => {
        const delta = (move.clientX - startX) / (96 * zoomValue.value / 2.54);
        const value = side === 'left' ? start + delta : start - delta;
        paperSettings.margins[side] = Math.min(8, Math.max(0.5, snapRulerCm(value, move)));
        rulerGuide.value = position(paperSettings.margins[side]);
    });
}

function startTabStopDrag(stop, event, creating = false) {
    if (event.button !== 0) return;
    event.preventDefault(); event.stopPropagation();
    const mixed = !creating && mixedRulerTabStops.value.has(stop);
    const startX = event.clientX; const startY = event.clientY;
    const ruler = event.currentTarget.closest('.editor-ruler');
    const rect = ruler.getBoundingClientRect();
    const pxPerCm = rect.width / (pageWidthMm.value / 10);
    endRulerDrag?.();
    let moved = false;
    let target = stop;
    let remove = false;
    if (creating || mixed) {
        rulerGuide.value = target;
        tabStopPreview.value = { stop, target, remove, creating };
    }
    const moveStop = (move) => {
        if (move.pointerId !== event.pointerId) return;
        moved ||= Math.hypot(move.clientX - startX, move.clientY - startY) > 3;
        if (!moved) return;
        remove = move.clientY < rect.top - 12 || move.clientY > rect.bottom + 12;
        const min = paperSettings.margins.left;
        const max = pageWidthMm.value / 10 - paperSettings.margins.right;
        target = Math.max(min, Math.min(max, snapRulerCm(stop + (move.clientX - startX) / pxPerCm, move)));
        rulerGuide.value = remove ? null : target;
        tabStopPreview.value = { stop, target, remove, creating };
    };
    const cleanup = () => {
        window.removeEventListener('pointermove', moveStop);
        window.removeEventListener('pointerup', finish);
        window.removeEventListener('pointercancel', cancel);
        rulerGuide.value = null;
        tabStopPreview.value = null;
        endRulerDrag = null;
    };
    const cancel = (cancelEvent) => { if (cancelEvent.pointerId === event.pointerId) cleanup(); };
    const finish = (up) => {
        if (up.pointerId !== event.pointerId) return;
        moveStop(up);
        cleanup();
        if (!moved && !creating && !mixed) return;
        if (remove) { if (!creating) removeTabStop(stop); }
        else if (creating || mixed || target !== stop) {
            changeTabStops((stops) => [...new Set([...(creating ? stops : stops.filter((item) => item !== stop)), target])].sort((a,b)=>a-b));
        }
    };
    endRulerDrag = cleanup;
    window.addEventListener('pointermove', moveStop);
    window.addEventListener('pointerup', finish);
    window.addEventListener('pointercancel', cancel);
}
const paragraphSpacing = reactive({ before: false, after: false });
const spacingBlocks = 'p,div,h1,h2,h3,h4,h5,h6,blockquote,li,td,th';

function paragraphsInRange(body, range) {
    if (range.collapsed) return [paragraphFor(range.startContainer, body)].filter((block) => block && block !== body);
    const candidates = [...body.querySelectorAll(spacingBlocks)].filter((block) => {
        if (!range.intersectsNode(block)) return false;
        const overlap = range.cloneRange();
        const inside = document.createRange();
        inside.selectNodeContents(block);
        if (inside.comparePoint(overlap.startContainer, overlap.startOffset) < 0) overlap.setStart(block, 0);
        if (inside.comparePoint(overlap.endContainer, overlap.endOffset) > 0) overlap.setEnd(block, block.childNodes.length);
        if (overlap.collapsed) return false;
        const content = overlap.cloneContents();
        if (content.textContent.replace(/\u200b/g, '') || content.querySelector('img,table,hr,svg,.editor-tab')) return true;
        // Endpoints at offset zero (or at the end of the previous paragraph) don't select its text.
        if (block.textContent.replace(/\u200b/g, '')) return false;
        const outer = document.createRange();
        outer.selectNode(block);
        return range.compareBoundaryPoints(Range.START_TO_START, outer) <= 0 &&
            range.compareBoundaryPoints(Range.END_TO_END, outer) >= 0;
    });
    return candidates.filter((block) => !candidates.some((other) => other !== block && block.contains(other)));
}

function selectedParagraphTargets(capturedRange = null) {
    let parts = crossBodyRanges(capturedRange ?? undefined);
    if (!parts.length) {
        const body = activeSurface();
        if (!body) return;
        const selection = window.getSelection();
        const live = selection?.rangeCount ? selection.getRangeAt(0) : null;
        const range = capturedRange && body.contains(capturedRange.commonAncestorContainer) ? capturedRange :
            live && body.contains(live.commonAncestorContainer) ? live : lastRange.value;
        if (!range || !body.contains(range.commonAncestorContainer)) return;
        parts = [{ body, range }];
    }
    return parts.map((part) => ({ ...part, blocks: paragraphsInRange(part.body, part.range) }));
}

function refreshParagraphSpacing(range = null) {
    const blocks = (selectedParagraphTargets(range) ?? []).flatMap((part) => part.blocks);
    for (const [side, property] of [['before', 'marginTop'], ['after', 'marginBottom']]) {
        const values = blocks.map((block) => parseFloat(getComputedStyle(block)[property]) || 0);
        paragraphSpacing[side] = values.length > 0 && values.every((value) => value > 0);
    }
}

function formatSelectedParagraphs(apply, capturedRange = null) {
    if (!capturedRange) restoreToolbarBodySelection();
    const targets = selectedParagraphTargets(capturedRange);
    if (!targets?.some(({ blocks }) => blocks.length)) return;
    commitHistory();
    for (const { page, body, blocks } of targets) {
        blocks.forEach(apply);
        if (page) page.html = sanitizeDocumentHtml(body.innerHTML);
    }
    if (!targets[0].page) persistActiveSurface();
    rememberSelection();
    commitHistory();
    if (!activeBand.value) schedulePagination(targets[0].page?.id ?? activePageId.value);
}

function refreshLineSpacing(range) {
    const surface = activeSurface();
    const parts = crossBodyRanges(range);
    const blocks = parts.length ? parts.flatMap(({ body, range: part }) => paragraphsInRange(body, part)) :
        surface?.contains(range.commonAncestorContainer) ? paragraphsInRange(surface, range) : [];
    const values = new Set(blocks.map((block) => block.style.lineHeight || paperSettings.lineHeight));
    const value = values.size ? [...values][0] : paperSettings.lineHeight;
    lineHeightChoice.value = values.size > 1 ? '' : numericToolbarValue(value, .5, 10) ?? '';
}

function captureLineSpacingRange() {
    rememberSelection();
    lineSpacingRange = (savedBodySelection ?? lastRange.value)?.cloneRange() ?? null;
    refreshParagraphSpacing(lineSpacingRange);
}

function applySpacingOption(event) {
    const select = event.target;
    const range = lineSpacingRange;
    const value = select.value;
    if (value === 'before' || value === 'after') {
        const property = value === 'before' ? 'margin-top' : 'margin-bottom';
        const spacing = paragraphSpacing[value] ? '0' : '0.25';
        formatSelectedParagraphs((block) => block.style.setProperty(property, `${spacing}em`), range);
        refreshParagraphSpacing(range);
    } else setLineSpacing(value, range);
    select.value = lineHeightChoice.value;
}

function setLineSpacing(value, range = null) {
    value = numericToolbarValue(value, .5, 10);
    if (!value) return;
    formatSelectedParagraphs((block) => { block.style.lineHeight = value; }, range);
    lineHeightChoice.value = value;
}

function applyLineSpacingInput(event) {
    const input = event.target;
    const value = numericToolbarValue(input.value, .5, 10);
    if (value && value !== lineHeightChoice.value) setLineSpacing(value, lineSpacingRange);
    input.value = lineHeightChoice.value;
}


function onCanvasResize(entries) { canvasWidth.value = entries[0]?.contentRect.width ?? 0; }

function updatePageFromScroll() {
    const canvas = canvasRef.value;
    const first = editorRefs.get(pages.value[0]?.id)?.getPageElement();
    if (!canvas || !first) return;
    const canvasRect = canvas.getBoundingClientRect();
    const pageRect = first.getBoundingClientRect();
    const paperTop = pageRect.top - canvasRect.top + canvas.scrollTop;
    const viewportCenter = canvas.scrollTop + canvas.clientHeight / 2;
    currentPage.value = Math.max(1, Math.min(pageCount.value, Math.floor(Math.max(0, viewportCenter-paperTop)/(pageStridePx.value*zoomValue.value))+1));
}

function goToPage(index) {
    const target = Math.max(1, Math.min(pageCount.value, Number(index) || 1));
    const canvas = canvasRef.value;
    const sheet = editorRefs.get(pages.value[target - 1]?.id)?.getPageElement();
    if (!canvas || !sheet) return;
    const top = sheet.getBoundingClientRect().top - canvas.getBoundingClientRect().top + canvas.scrollTop;
    scrollCanvasTo(canvas, top - 20);
}

function currentSnapshot() {
    return {
        title: title.value,
        pages: pages.value.map(pageSnapshot),
        settings: JSON.parse(JSON.stringify(paperSettings)),
    };
}

function pushHistory() {
    const state = currentSnapshot();
    const signature = JSON.stringify(state);
    if (history.index >= 0 && history.entries[history.index]?.signature === signature) return;
    if (history.index < history.entries.length - 1) history.entries.splice(history.index + 1);
    history.entries.push({ state, signature });
    if (history.entries.length > 30) history.entries.shift();
    history.index = history.entries.length - 1;
}

function scheduleHistory() {
    clearTimeout(historyTimer);
    historyTimer = setTimeout(() => { pushHistory(); }, 400);
}

function commitHistory() {
    clearTimeout(historyTimer);
    historyTimer = null;
    pushHistory();
}

function applyHistory(index) {
    const entry = history.entries[index];
    if (!entry) return;
    history.index = index;
    title.value = entry.state.title;
    pages.value = entry.state.pages.map((page) => ({ ...page }));
    Object.assign(paperSettings, entry.state.settings);
    Object.assign(paperSettings.margins, entry.state.settings.margins);
    activePageId.value = pages.value[0]?.id ?? '';
    activeBand.value = '';
    selectedImage.value = null;
    selectedTable.value = null;
    selectedTableCell.value = null;
    nextTick(() => { syncSheetContents(); updateCounts(); getEditorRef()?.setBodyFocusAtEnd(); });
}

function undo() {
    commitHistory();
    if (history.index > 0) applyHistory(history.index - 1);
}
function redo() {
    commitHistory();
    if (history.index < history.entries.length - 1) applyHistory(history.index + 1);
}

function pageSnapshot(page) {
    return { id: page.id, html: sanitizeDocumentHtml(page.html), manualBreak: page.manualBreak === true };
}

function getPayload() {
    persistActiveSurface();
    return { title: title.value, pages: pages.value.map(pageSnapshot), settings: JSON.parse(JSON.stringify(paperSettings)) };
}

function saveDraft() {
    emit('save', getPayload());
}

async function prepareOutputDocument() {
    persistActiveSurface();
    cancelScheduledPagination();
    await nextTick();
    while (paginationInProgress) await nextTick();
    await paginateFrom(pages.value[0]?.id);
    return renderOutputDocument();
}

async function copyDocumentHtml() {
    try {
        if (navigator.clipboard?.write && typeof ClipboardItem === 'function') {
            // Start while the click is still active; prepare paginated HTML asynchronously.
            const content = prepareOutputDocument().then((html) => new Blob([html], { type: 'text/plain' }));
            await navigator.clipboard.write([new ClipboardItem({ 'text/plain': content })]);
        } else {
            await navigator.clipboard.writeText(await prepareOutputDocument());
        }
        showToast('Kode HTML surat disalin.');
    } catch {
        showToast('HTML tidak bisa disalin. Izinkan akses clipboard atau gunakan Unduh HTML.', 'error');
    }
}

async function exportHtml() {
    const html = await prepareOutputDocument();
    const url = URL.createObjectURL(new Blob([html], { type: 'text/html;charset=utf-8' }));
    const link = document.createElement('a'); link.href=url; link.download=`${title.value.toLowerCase().replace(/[^a-z0-9]+/g,'-') || 'surat'}.html`; link.click(); URL.revokeObjectURL(url);
}

function renderOutputDocument() {
    const band = (tag, html) => {
        const content = normalizeBandHtml(html);
        return content ? `<${tag} class="document-band">${content}</${tag}>` : '';
    };
    const header = band('header', paperSettings.headerHtml);
    const footer = band('footer', paperSettings.footerHtml);
    const content = pages.value.map((page) => `<section class="sheet document-sheet">${header}<main class="document-body">${sanitizeDocumentHtml(page.html)}</main>${footer}</section>`).join('');
    const { width, height, padding } = pageStyle.value;
    const css = `@page{size:${width} ${height};margin:0}
        *,*::before,*::after{box-sizing:border-box}
        body{margin:0;font-family:${paperSettings.font};line-height:${paperSettings.lineHeight}}
        ${documentLayoutCss}
        .sheet{width:${width};height:${height};padding:${padding};overflow:hidden;break-after:page;break-inside:avoid}
        .sheet:last-child{break-after:auto}`;
    return `<!doctype html><html lang="id"><head><meta charset="utf-8"><title>${escapeHtml(title.value)}</title><style>${css}</style></head><body>${content}</body></html>`;
}

async function printDocument() {
    const popup = window.open('', '_blank');
    if (!popup) { showToast('Izinkan pop-up untuk mencetak surat.', 'error'); return; }
    const html = await prepareOutputDocument();
    if (popup.closed) return;
    popup.document.open(); popup.document.write(html); popup.document.close();
    await Promise.all([popup.document.fonts.ready, ...[...popup.document.images].map((image) => image.decode().catch(() => {}))]);
    if (!popup.closed) { popup.focus(); popup.print(); }
}

async function copyOrCutImage(cut = false) {
    const image = selectedImage.value;
    if (!image || !activeSurface()?.contains(image)) return false;
    const html = image.outerHTML;
    internalImageClipboard.value = {
        src: image.src,
        alt: image.alt || 'Gambar',
        wrap: getImageWrap(image),
        wrapSide: image.dataset.wrapSide,
        width: Math.round(image.getBoundingClientRect().width / zoomValue.value),
        height: Math.round(image.getBoundingClientRect().height / zoomValue.value),
    };
    let copied = false;
    try {
        if (navigator.clipboard?.write && window.ClipboardItem) {
            const items = {
                'text/html': new Blob([html], { type: 'text/html' }),
                'text/plain': new Blob([image.alt || 'Gambar'], { type: 'text/plain' }),
            };
            if (image.src.startsWith('data:image/')) {
                try { items['image/png'] = await (await fetch(image.src)).blob(); } catch { /* HTML clipboard still works. */ }
            }
            await navigator.clipboard.write([new ClipboardItem(items)]);
            copied = true;
        }
    } catch { copied = false; }

    if (!copied && navigator.clipboard?.write && window.ClipboardItem) {
        try {
            await navigator.clipboard.write([new ClipboardItem({
                'text/html': new Blob([html], { type: 'text/html' }),
                'text/plain': new Blob([image.alt || 'Gambar'], { type: 'text/plain' }),
            })]);
            copied = true;
        } catch { copied = false; }
    }

    if (!copied) {
        const holder = document.createElement('div');
        holder.contentEditable = 'true';
        holder.style.cssText = 'position:fixed;left:-10000px;top:0;opacity:0;';
        holder.innerHTML = html;
        document.body.appendChild(holder);
        const selection = window.getSelection();
        const prior = selection?.rangeCount ? selection.getRangeAt(0).cloneRange() : null;
        const range = document.createRange(); range.selectNodeContents(holder);
        selection?.removeAllRanges(); selection?.addRange(range);
        try { copied = document.execCommand('copy'); } catch { copied = false; }
        holder.remove();
        if (prior) { selection?.removeAllRanges(); selection?.addRange(prior); }
    }

    // Keep a local image clipboard as a reliable fallback if browser clipboard
    // permissions are unavailable; cut is still recoverable with Ctrl/⌘+V.
    if (cut) deleteSelectedImage();
    if (!copied) showToast('Gambar disimpan di clipboard editor untuk ditempel di dokumen ini.', 'info');
    return true;
}

function readImageFile(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result || ''));
        reader.onerror = () => reject(reader.error);
        reader.readAsDataURL(file);
    });
}

function insertClipboardImage(src, alt = 'Gambar', options = {}) {
    if (!/^(data:image\/(png|jpeg|gif|webp);base64,|https:\/\/)/i.test(src)) return false;
    restoreSelection();
    const token = nextId();
    const imageStyle = `${options.width ? `width:${Math.round(options.width)}px;` : ''}${options.height ? `height:${Math.round(options.height)}px;` : ''}max-width:100%;`;
    const markup = `<img data-clipboard-image="${token}" src="${escapeHtml(src)}" alt="${escapeHtml(alt)}" class="editor-image image-inline" style="${imageStyle}height:${options.height ? `${Math.round(options.height)}px` : 'auto'}" draggable="false">`;
    document.execCommand('insertHTML', false, markup);
    const inserted = activeSurface()?.querySelector(`[data-clipboard-image="${token}"]`);
    if (inserted) {
        inserted.removeAttribute('data-clipboard-image');
        selectedImage.value = inserted;
        if (options.wrapSide === 'right') inserted.dataset.wrapSide = 'right';
        if (options.wrap) setImageWrap(options.wrap);
    }
    if (typeof window !== 'undefined' && window.innerWidth < 1280) settingsOpen.value = true;
    persistActiveSurface(); scheduleHistory();
    if (!activeBand.value) schedulePagination(activePageId.value);
    return true;
}

function pasteInternalImage() {
    const image = internalImageClipboard.value;
    if (!image) return;
    insertClipboardImage(image.src, image.alt, image);
}

function pastePlainParagraphs(surface, selection, text, copiedHtml = '', tabRecords = null) {
    if (!surface.matches('.document-body') || !selection?.rangeCount) return false;
    const lines = tabRecords?.map((record) => record.text) ?? text.replace(/\r\n?/g, '\n').split('\n');
    if (lines.length < 2 && !tabRecords) return false;
    const range = selection.getRangeAt(0).cloneRange();
    if (!range.collapsed) {
        const all = document.createRange();
        all.selectNodeContents(surface);
        if (range.compareBoundaryPoints(Range.START_TO_START, all) !== 0 ||
            range.compareBoundaryPoints(Range.END_TO_END, all) !== 0) return false;
        // Rebuild the selected sheet with real paragraphs, retaining copied spacing if available.
        const source = document.createElement('template');
        source.innerHTML = copiedHtml;
        const originals = [...source.content.children];
        const matches = originals.length === lines.length && originals.every((p, i) =>
            p.matches('p') && !p.querySelector('img,table,hr,svg,.editor-tab') && p.textContent.replace(/\u200b/g, '') === lines[i]);
        const fallback = surface.firstElementChild?.matches('p') ? surface.firstElementChild : null;
        const fragment = document.createDocumentFragment();
        let lastText;
        lines.forEach((line, index) => {
            const paragraph = document.createElement('p');
            const original = matches ? originals[index] : fallback;
            for (const property of ['margin-top', 'margin-bottom', 'line-height']) {
                const value = original?.style.getPropertyValue(property);
                if (/^(?:normal|0|[\d.]+(?:px|pt|em|rem|%)?)$/.test(value ?? '')) paragraph.style.setProperty(property, value);
            }
            if (tabRecords) paragraph.dataset.tabStops = tabRecords[index].stops.join(',');
            lastText = appendTabText(paragraph, line);
            if (!line) paragraph.append(document.createElement('br'));
            fragment.append(paragraph);
        });
        surface.replaceChildren(fragment);
        if (tabRecords) layoutTabs(surface);
        selection.collapse(lastText, lastText.length);
        return true;
    }
    const block = paragraphFor(range.startContainer, surface);
    if (!block?.matches('p') || block.parentElement !== surface || block.querySelector('img,table,hr,svg') || (!tabRecords && block.querySelector('.editor-tab'))) return false;

    // Insert real paragraphs so repeated paste does not depend on browser-generated line-break markup.
    const tailRange = range.cloneRange();
    tailRange.setEnd(block, block.childNodes.length);
    const tail = tailRange.extractContents();
    const hasTail = tail.textContent.replace(/\u200b/g, '').length || tail.querySelector('img,table,hr,svg') || tail.querySelectorAll('br').length > 1;
    if (!block.textContent.replace(/[\s\u200b]/g, '') && !block.querySelector('br:not(:last-child),.editor-tab')) block.replaceChildren();
    else if (block.lastChild?.nodeName === 'BR' && !hasTail) block.lastChild.remove();
    if (tabRecords) block.dataset.tabStops = tabRecords[0].stops.join(',');
    let end = appendTabText(block, lines[0]);
    if (!block.textContent && !block.querySelector('br')) block.append(document.createElement('br'));

    const fragment = document.createDocumentFragment();
    let last = block;
    for (let index = 1; index < lines.length; index++) {
        const line = lines[index];
        last = block.cloneNode(false);
        last.removeAttribute('id');
        last.removeAttribute('data-flow-paragraph');
        for (const property of ['height', 'min-height', 'max-height']) last.style.removeProperty(property);
        if (tabRecords) last.dataset.tabStops = tabRecords[index].stops.join(',');
        end = appendTabText(last, line);
        if (!line) last.append(document.createElement('br'));
        fragment.append(last);
    }
    if (hasTail) {
        if (!end.length && last.lastChild?.nodeName === 'BR') last.lastChild.remove();
        last.append(tail);
    }
    block.after(fragment);
    if (tabRecords) layoutTabs(surface);
    selection.collapse(end, end.length);
    return true;
}

async function onPaste(event) {
    event.preventDefault();
    const clipboard = event.clipboardData;
    if (!clipboard?.files.length && !clipboard?.getData('text/plain') && !clipboard?.getData('text/html')) return;
    const replacedAcrossPages = deleteCrossBodySelection();
    rememberSelection();
    const internalText = clipboard?.getData(SURAT_CLIPBOARD_TEXT);
    const tabRecords = readClipboardTabs(clipboard);
    const html = clipboard?.getData('text/html') || '';
    const tabHtml = readTabClipboardHtml(html);
    const pastedImage = html ? new DOMParser().parseFromString(html, 'text/html').querySelector('img[src]') : null;
    if (!internalText && !tabHtml && pastedImage && insertClipboardImage(pastedImage.getAttribute('src') || '', pastedImage.alt || 'Gambar')) return;

    const file = !internalText && [...(clipboard?.files ?? [])].find((item) => item.type.startsWith('image/'));
    if (file) {
        if (file.size > 2 * 1024 * 1024) { showToast('Ukuran gambar maksimal 2 MB.', 'error'); return; }
        try { insertClipboardImage(await readImageFile(file), file.name.replace(/\.[^.]+$/, '') || 'Gambar'); }
        catch { showToast('Gambar dari clipboard tidak dapat dibaca.', 'error'); }
        return;
    }

    const text = internalText || clipboard?.getData('text/plain') || '';
    if (!text && !tabRecords && !tabHtml) return;
    const surface = replacedAcrossPages ? activeSurface() : event.target?.closest?.('[contenteditable="true"]') ?? activeSurface();
    if (!surface) return;
    const selection = window.getSelection();
    if (!selection?.rangeCount || !surface.contains(selection.getRangeAt(0).commonAncestorContainer)) {
        if (!restoreSelection() || !surface.contains(selection?.focusNode)) {
            surface.focus({ preventScroll: true });
            const range = document.createRange();
            range.selectNodeContents(surface.lastElementChild ?? surface);
            range.collapse(false);
            selection?.removeAllRanges();
            selection?.addRange(range);
        }
    }
    commitHistory();
    if ((!tabHtml || tabRecords) && pastePlainParagraphs(surface, selection, text, internalText ? html : '', tabRecords)) {
        // Plain paragraphs already restore their tab advances directly.
    } else if (tabHtml) {
        document.execCommand('insertHTML', false, tabHtml);
        layoutTabs(surface);
    } else document.execCommand('insertText', false, text);
    rememberSelection();
    persistActiveSurface();
    scheduleHistory();
    if (!activeBand.value) {
        schedulePagination(activePageId.value);
        revealCaretWithRoom();
    }
}

function positionContextMenu(event, kind, side = '') {
    event.preventDefault();
    event.stopPropagation();
    rememberSelection();
    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    const clickedPageId = pageForElement(target);
    if (clickedPageId) activePageId.value = clickedPageId;
    const surface = activeSurface();
    const image = target?.closest('img');
    const cell = target?.closest('td,th');
    selectedImage.value = image && surface?.contains(image) ? image : null;
    selectedTableCell.value = cell && surface?.contains(cell) ? cell : null;
    selectedTable.value = selectedTableCell.value?.closest('table') ?? null;
    contextMenu.kind = image ? 'image' : cell ? 'cell' : kind;
    contextMenu.side = side;
    contextMenu.x = Math.max(8, Math.min(event.clientX, window.innerWidth - 250));
    contextMenu.y = Math.max(8, Math.min(event.clientY, window.innerHeight - 380));
    contextMenu.open = true;
    nextTick(() => contextMenuRef.value?.querySelector('button:not([disabled])')?.focus());
}

function onEditorContextMenu(event) {
    positionContextMenu(event, activeSurface()?.contains(event.target) ? 'selection' : 'general');
}

function onRulerContextMenu(event) {
    const target = event.target instanceof Element ? event.target : event.target?.parentElement;
    const handle = target?.closest('[data-ruler-handle]');
    const side = handle?.dataset.side ?? '';
    const marker = target?.closest('[data-tab-stop]');
    contextMenu.tabStop = marker ? Number(marker.dataset.tabStop) : null;
    positionContextMenu(event, 'ruler', side);
}

function closeContextMenu(returnFocus = false) {
    contextMenu.open = false;
    if (returnFocus) nextTick(() => focusActiveSurface());
}

async function copyTextSelection(cut = false) {
    const parts = crossBodyRanges();
    if (parts.length) {
        const copied = document.execCommand('copy');
        if (copied && cut) deleteCrossBodySelection(parts);
        closeContextMenu();
        return;
    }
    const text = window.getSelection()?.toString() ?? '';
    if (!text) { closeContextMenu(); return; }
    let copied = false;
    try { await navigator.clipboard.writeText(text); copied = true; } catch { try { copied = document.execCommand('copy'); } catch { copied = false; } }
    if (copied && cut && restoreSelection()) {
        activeSurface()?.focus({ preventScroll: true });
        document.execCommand('delete');
        persistActiveSurface(); scheduleHistory();
    }
    closeContextMenu(true);
}

async function pasteClipboardText() {
    closeContextMenu();
    let text = '';
    try { text = await navigator.clipboard.readText(); } catch { /* Ctrl+V stays available. */ }
    if (!text) return;
    restoreSelection(); focusActiveSurface();
    document.execCommand('insertText', false, text);
    persistActiveSurface(); scheduleHistory();
    if (!activeBand.value) schedulePagination(activePageId.value);
}

function resetRulerMargin(side, value) {
    if (side) paperSettings.margins[side] = value;
    else Object.assign(paperSettings.margins, { top:value, right:value, bottom:value, left:value });
    scheduleHistory(); closeContextMenu();
}

function onContextMenuKeydown(event) {
    const items = [...(contextMenuRef.value?.querySelectorAll('button:not([disabled])') ?? [])];
    if (!items.length) return;
    const index = items.indexOf(document.activeElement);
    if (event.key === 'Escape') { event.preventDefault(); closeContextMenu(true); return; }
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const step = event.key === 'ArrowDown' ? 1 : -1;
        items[(index + step + items.length) % items.length]?.focus();
    }
    if (event.key === 'Home') { event.preventDefault(); items[0]?.focus(); }
    if (event.key === 'End') { event.preventDefault(); items.at(-1)?.focus(); }
}

function onKeyDown(event) {
    if (!event.defaultPrevented) onEditorKeydown(event);
}

function onBodyBeforeInput(event) {
    if (['insertParagraph', 'insertLineBreak'].includes(event.inputType) && !event.isComposing && !composingBody && event.cancelable) {
        deleteCrossBodySelection();
        if (insertEditorParagraph()) event.preventDefault();
        return;
    }
    if (event.inputType === 'deleteContentBackward' && keepTableOnBackspace()) {
        event.preventDefault();
        return;
    }
    if (event.inputType === 'insertText' && !event.isComposing && event.data && crossBodyRanges().length) {
        event.preventDefault();
        deleteCrossBodySelection();
        const selection = window.getSelection();
        if (!selection?.rangeCount) return;
        const range = selection.getRangeAt(0);
        const node = document.createTextNode(event.data);
        range.insertNode(node);
        selection.collapse(node, node.length);
        persistActiveSurface();
        scheduleHistory();
    }
}

watch(pages, async () => {
    await nextTick();
    updatePageFromScroll();
    updateCounts();
}, { deep: false });

watch([pageHeightPx, pageWidthPx, zoomValue], () => nextTick(updatePageFromScroll));

watch(() => props.initialDocument, (document) => {
    if (document) restoreDocument(document);
}, { immediate: true });

function normalizeSettings(source = {}) {
    const settings = {
        size: PAPER_SIZES[source.size] ? source.size : 'A4',
        orientation: source.orientation === 'landscape' ? 'landscape' : 'portrait',
        font: FONT_OPTIONS.some((font) => font.value === source.font) ? source.font : 'Times New Roman',
        lineHeight: ['1','1.15','1.5','1.75','2'].includes(String(source.lineHeight)) ? String(source.lineHeight) : '1.5',
        guides: typeof source.guides === 'boolean' ? source.guides : true,
        showRuler: typeof source.showRuler === 'boolean' ? source.showRuler : true,
        headerHtml: normalizeBandHtml(source.headerHtml),
        footerHtml: normalizeBandHtml(source.footerHtml),
        tabStops: Array.isArray(source.tabStops) ? source.tabStops.map(Number).filter(Number.isFinite).map((stop) => Math.max(0.5, Math.min(40, stop))).sort((a,b)=>a-b) : [],
        marginPreset: ['normal','narrow','wide','custom'].includes(source.marginPreset) ? source.marginPreset : 'normal',
        margins: { top: 2.54, right: 2.54, bottom: 2.54, left: 2.54 },
    };
    for (const side of ['top','right','bottom','left']) {
        const value = Number(source.margins?.[side]);
        if (Number.isFinite(value)) settings.margins[side] = Math.max(0.5, Math.min(8, value));
    }
    return settings;
}

function restoreDocument(document) {
    title.value = typeof document.title === 'string' ? document.title.slice(0, 180) : 'Surat Baru';
    if (Array.isArray(document.pages) && document.pages.length) {
        pages.value = document.pages.slice(0, 100).map((page) => ({ id: typeof page.id === 'string' ? page.id : nextId(), html: sanitizeDocumentHtml(page.html || '<p><br></p>'), manualBreak: page.manualBreak === true }));
    }
    const normalizedSettings = normalizeSettings(document.settings);
    Object.assign(paperSettings, normalizedSettings);
    Object.assign(paperSettings.margins, normalizedSettings.margins);
    activePageId.value = pages.value[0]?.id ?? '';
    nextTick(async () => {
        syncSheetContents(); updateCounts(); resetHistory();
        await paginateFrom(pages.value[0]?.id);
    });
}

function syncSheetContents() {
    for (const page of pages.value) {
        const instance = editorRefs.get(page.id);
        if (!instance) continue;
        const body = instance.getBodyElement();
        if (body && body.innerHTML !== page.html) instance.setBodyHtml(page.html);
    }
}

function resetHistory() {
    history.entries = [];
    history.index = -1;
    pushHistory();
}

function onDocumentClick(event) {
    const target = event.target;
    if (contextMenu.open && !contextMenuRef.value?.contains(target)) closeContextMenu();
    if (linkOpen.value && !target.closest?.('.toolbar-popover') && !target.closest?.('[aria-label="Sisipkan tautan"]')) linkOpen.value = false;
    if (tableOpen.value && !target.closest?.('.toolbar-popover') && !target.closest?.('[aria-label="Sisipkan tabel"]')) tableOpen.value = false;
    if (imageOpen.value && !target.closest?.('.toolbar-popover') && !target.closest?.('[aria-label="Sisipkan gambar"]')) imageOpen.value = false;
    if (imageOpen.value && !target.closest?.('.toolbar-popover') && !target.closest?.('[aria-label="Sisipkan gambar"]')) imageOpen.value = false;
}

const alignShortcuts = { l: 'justifyLeft', e: 'justifyCenter', r: 'justifyRight', j: 'justifyFull' };
const formatShortcuts = { b: 'bold', i: 'italic', u: 'underline', '\\': 'removeFormat', ...alignShortcuts };

function handleDocumentShortcut(event) {
    if (event.defaultPrevented || event.isComposing || !(event.ctrlKey || event.metaKey) || event.altKey) return;
    const key = event.key.toLowerCase();
    const field = event.target?.closest?.('input,textarea,select,[role="combobox"]');
    let action;
    if (!event.shiftKey && key === 's') action = () => saveDraft();
    else if (!event.shiftKey && key === 'p') action = () => printDocument();
    else if (!field && key === 'z') action = event.shiftKey ? redo : undo;
    else if (!field && !event.shiftKey && key === 'y') action = redo;
    else if (!field && !event.shiftKey && key === 'k') action = () => {
        rememberSelection();
        linkOpen.value = true;
        nextTick(() => linkInputRef.value?.focus());
    };
    else if (!field && !event.shiftKey && ['1', '2', '5'].includes(key)) action = () => setLineSpacing(key === '5' ? '1.5' : key);
    else if (!field) {
        const command = event.shiftKey
            ? alignShortcuts[key] ?? (key === 'x' ? 'strikeThrough' : { Digit7: 'insertOrderedList', Digit8: 'insertUnorderedList' }[event.code])
            : formatShortcuts[key];
        if (command) action = () => runCommand(command);
    }
    // Ctrl+R belongs to the editor, even when a settings field has focus.
    if (action || (!event.shiftKey && key === 'r')) event.preventDefault();
    if (action && !event.repeat) action();
}

function onGlobalKeydown(event) {
    handleDocumentShortcut(event);
    if (event.key === 'Escape') {
        if (tabStopPreview.value) endRulerDrag?.();
        stopImageDrag?.();
        stopTableResize?.();
        closeContextMenu();
        linkOpen.value = false;
        tableOpen.value = false;
        imageOpen.value = false;
        linkUrl.value = '';
        errorMessage.value = '';
        if (activeBand.value) deactivateBand();
    }
}

watch(paperSettings, () => {
    scheduleHistory();
    scheduleAllPagination();
}, { deep: true });

onMounted(() => {
    resizeObserver = new ResizeObserver((entries) => { canvasWidth.value = entries[0]?.contentRect.width ?? 0; });
    if (canvasRef.value) { resizeObserver.observe(canvasRef.value); canvasWidth.value = canvasRef.value.clientWidth; }
    document.addEventListener('selectionchange', onSelectionChange);
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('copy', copyBodySelection);
    document.addEventListener('cut', copyBodySelection);
    document.addEventListener('keydown', onGlobalKeydown, true);
    nextTick(async () => {
        syncSheetContents(); updateCounts(); resetHistory();
        await paginateFrom(pages.value[0]?.id);
        initialized.value = true;
        emit('ready');
    });
});

onBeforeUnmount(() => {
    endRulerDrag?.();
    cellDrag?.cleanup();
    clearTimeout(suppressCellClickTimer);
    clearTimeout(historyTimer);
    cancelScheduledPagination();
    if (caretRevealFrame !== null) cancelAnimationFrame(caretRevealFrame);
    stopCanvasScroll();
    resizeObserver?.disconnect();
    document.removeEventListener('selectionchange', onSelectionChange);
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('copy', copyBodySelection);
    document.removeEventListener('cut', copyBodySelection);
    stopBodySelectionDrag?.();
    stopImageDrag?.();
    stopTableResize?.();
    window.CSS?.highlights?.delete('surat-body-selection');
    document.removeEventListener('keydown', onGlobalKeydown, true);
});

defineExpose({ getPayload, saveDraft, printDocument, exportHtml, focusTitle: () => titleInput.value?.focus() });
</script>

<template>
    <div class="new-editor flex h-full min-h-0 flex-col overflow-hidden bg-canvas text-ink">
        <a href="#letter-workspace" class="skip-link">Lewati ke area dokumen</a>
        <h1 class="sr-only">{{ workspaceLabels.heading }}: {{ title }}</h1>
        <header class="sticky top-0 z-30 shrink-0 border-b border-line/70 bg-surface/95 px-3 py-2 shadow-[0_12px_30px_-24px_rgba(15,23,42,0.4)] backdrop-blur-xl sm:px-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-soft text-brand"><i class="ph-light ph-file-doc text-xl" aria-hidden="true"></i></span>
                    <div class="min-w-0">
                        <label for="new-letter-title" class="sr-only">{{ workspaceLabels.titleLabel }}</label>
                        <input id="new-letter-title" ref="titleInput" v-model="title" :maxlength="titleMaxLength" :placeholder="workspace === 'template' ? workspaceLabels.titleLabel : undefined"
                            :aria-required="workspace === 'template' ? 'true' : undefined" class="w-full min-w-0 rounded-lg bg-transparent px-1 py-0.5 text-base font-bold text-ink outline-none focus:bg-elevated/70" @input="scheduleHistory" />
                        <p class="mt-0.5 text-[11px] text-muted"><slot name="header-meta" />{{ pageLabel }} · {{ wordCount }} kata · {{ paper.size }} {{ landscape ? 'mendatar' : 'tegak' }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <slot name="header-actions" />
                    <button type="button" class="btn-secondary btn-sm" :disabled="!canUndo" title="Urungkan · Ctrl/⌘+Z" @click="undo"><i class="ph-light ph-arrow-u-up-left" aria-hidden="true"></i>Urungkan</button>
                    <button type="button" class="btn-secondary btn-sm" :disabled="!canRedo" title="Ulangi · Ctrl/⌘+Shift+Z" @click="redo"><i class="ph-light ph-arrow-u-up-right" aria-hidden="true"></i>Ulangi</button>
                    <button type="button" class="btn-secondary btn-sm" title="Cetak · Ctrl/⌘+P" @click="printDocument"><i class="ph-light ph-printer" aria-hidden="true"></i>Cetak</button>
                    <button type="button" class="btn-secondary btn-sm" @click="copyDocumentHtml"><i class="ph-light ph-copy" aria-hidden="true"></i>Salin HTML</button>
                    <button type="button" class="btn-secondary btn-sm" @click="exportHtml"><i class="ph-light ph-download-simple" aria-hidden="true"></i>Unduh HTML</button>
                </div>
            </div>
        </header>

        <div class="editor-toolbar sticky top-[64px] z-20 flex shrink-0 items-center border-b border-line bg-surface px-3 py-2" role="toolbar" aria-label="Pemformatan dokumen surat">
            <div class="flex min-w-0 items-center gap-1 overflow-x-auto">
            <select class="editor-control editor-toolbar-select w-36 shrink-0" aria-label="Font teks" :value="toolbarFont" @mousedown="rememberSelection" @change="setFontFamily($event.target.value)">
                <option v-for="font in FONT_OPTIONS" :key="font.value" :value="font.value">{{ font.label }}</option>
            </select>
            <select class="editor-control editor-toolbar-select w-28 shrink-0" aria-label="Gaya paragraf" :value="blockStyle" @mousedown="rememberSelection" @change="applyBlockStyle($event.target.value)">
                <option value="p">Normal</option><option value="h1">Judul 1</option><option value="h2">Judul 2</option><option value="h3">Judul 3</option><option value="blockquote">Kutipan</option>
            </select>
            <div class="editor-number-control w-24" role="group" aria-label="Ukuran font">
                <input aria-label="Ukuran teks" title="Ukuran teks dalam pt (1–200)" inputmode="decimal" :value="fontSize" @pointerdown="rememberSelection" @focus="rememberSelection" @change="applyFontSizeInput" @keydown.enter.prevent="applyFontSizeInput">
                <div class="editor-number-arrow">
                    <i class="ph-light ph-caret-down" aria-hidden="true"></i>
                    <select aria-label="Preset ukuran teks" :value="fontSize" @pointerdown="rememberSelection" @focus="rememberSelection" @change="applyFontSizeInput">
                        <option value="" disabled>Ukuran font</option>
                        <option v-for="size in FONT_SIZE_PRESETS" :key="size" :value="size">{{ size }} pt</option>
                    </select>
                </div>
            </div>
            <div class="editor-number-control w-24" role="group" aria-label="Spasi baris dan paragraf">
                <input aria-label="Spasi baris manual" title="Spasi baris (0,5–10)" inputmode="decimal" :value="lineHeightChoice" placeholder="Spasi" @pointerdown="captureLineSpacingRange" @focus="lineSpacingRange || captureLineSpacingRange()" @change="applyLineSpacingInput" @keydown.enter.prevent="applyLineSpacingInput" @blur="lineSpacingRange=null">
                <div class="editor-number-arrow">
                    <i class="ph-light ph-caret-down" aria-hidden="true"></i>
                    <select id="new-editor-line-height" aria-label="Spacing paragraf" title="Preset spasi dan jarak paragraf" :value="lineHeightChoice" @pointerdown="captureLineSpacingRange" @focus="lineSpacingRange || captureLineSpacingRange()" @change="applySpacingOption" @blur="lineSpacingRange=null">
                        <option value="" disabled>Spasi</option>
                        <optgroup label="Spasi baris"><option v-for="option in LINE_SPACING_OPTIONS" :key="option.value" :value="option.value">{{ option.label }}</option></optgroup>
                        <optgroup label="Jarak paragraf">
                            <option value="before">{{ paragraphSpacing.before ? 'Hapus' : 'Tambah' }} jarak sebelum paragraf</option>
                            <option value="after">{{ paragraphSpacing.after ? 'Hapus' : 'Tambah' }} jarak sesudah paragraf</option>
                        </optgroup>
                    </select>
                </div>
            </div>
            <div class="toolbar-separator" aria-hidden="true"></div>
            <button v-for="item in [
                { command:'bold', label:'Tebal', icon:'ph-text-b', shortcut:'Ctrl+B' },
                { command:'italic', label:'Miring', icon:'ph-text-italic', shortcut:'Ctrl+I' },
                { command:'underline', label:'Garis bawah', icon:'ph-text-underline', shortcut:'Ctrl+U' },
                { command:'strikeThrough', label:'Coret', icon:'ph-text-strikethrough', shortcut:'Ctrl/⌘+Shift+X' },
            ]" :key="item.command" type="button" class="editor-tool" :class="{ 'is-active':formatState[item.command] }" :aria-label="item.label" :aria-pressed="formatState[item.command]" :title="`${item.label} ${item.shortcut}`" @mousedown.prevent @click="runCommand(item.command)"><i :class="['ph-light',item.icon]" aria-hidden="true"></i></button>
            <ColorPicker :model-value="textColor" label="Warna teks" variant="tool" @update:model-value="colorCommand('foreColor',$event)"><template #icon><i class="ph-light ph-text-aa" aria-hidden="true"></i></template></ColorPicker>
            <ColorPicker :model-value="highlightColor" label="Sorot teks" variant="tool" @update:model-value="colorCommand('hiliteColor',$event)"><template #icon><i class="ph-light ph-highlighter-circle" aria-hidden="true"></i></template></ColorPicker>
            <div class="toolbar-separator" aria-hidden="true"></div>
            <button v-for="item in [
                { command:'justifyLeft', label:'Rata kiri', icon:'ph-text-align-left', key:'L' },
                { command:'justifyCenter', label:'Rata tengah', icon:'ph-text-align-center', key:'E' },
                { command:'justifyRight', label:'Rata kanan', icon:'ph-text-align-right', key:'R' },
                { command:'justifyFull', label:'Rata kanan-kiri', icon:'ph-text-align-justify', key:'J' },
            ]" :key="item.command" type="button" class="editor-tool" :aria-label="item.label" :title="`${item.label} · Ctrl/⌘+${item.key}`" @mousedown.prevent @click="runCommand(item.command)"><i :class="['ph-light',item.icon]" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Daftar butir" title="Daftar butir" @mousedown.prevent @click="runCommand('insertUnorderedList')"><i class="ph-light ph-list-bullets" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Daftar bernomor" title="Daftar bernomor" @mousedown.prevent @click="runCommand('insertOrderedList')"><i class="ph-light ph-list-numbers" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Tambah indentasi" @mousedown.prevent @click="runCommand('indent')"><i class="ph-light ph-text-indent" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Kurangi indentasi" @mousedown.prevent @click="runCommand('outdent')"><i class="ph-light ph-text-outdent" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Sisipkan tautan" title="Sisipkan tautan" @mousedown.prevent @click="linkOpen=!linkOpen; rememberSelection()"><i class="ph-light ph-link" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Sisipkan gambar" title="Sisipkan gambar" @mousedown.prevent @click="pickImage"><i class="ph-light ph-image" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Sisipkan tabel" title="Sisipkan tabel" @mousedown.prevent @click="tableOpen=!tableOpen; rememberSelection()"><i class="ph-light ph-table" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Page break" title="Halaman baru (Ctrl/⌘+Enter)" :disabled="!!activeBand" @mousedown.prevent @click="insertManualPageBreak"><i class="ph-light ph-file-plus" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Sisipkan tanggal" title="Sisipkan tanggal hari ini" @mousedown.prevent @click="insertDate"><i class="ph-light ph-calendar-blank" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Garis pemisah" @mousedown.prevent @click="insertHorizontalRule"><i class="ph-light ph-minus" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool" aria-label="Hapus format" @mousedown.prevent @click="runCommand('removeFormat')"><i class="ph-light ph-eraser" aria-hidden="true"></i></button>
            <button type="button" class="editor-tool xl:hidden" :aria-expanded="settingsOpen" @click="settingsOpen=!settingsOpen"><i class="ph-light ph-sliders-horizontal" aria-hidden="true"></i><span class="sr-only">Pengaturan dokumen</span></button>
            <button type="button" class="editor-tool text-danger" aria-label="Bersihkan dokumen" title="Bersihkan dokumen" @mousedown.prevent @click="clearOpen=true"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
            </div>

            <input ref="uploadRef" type="file" accept="image/png,image/jpeg,image/gif,image/webp" class="hidden" aria-label="Pilih gambar" @change="onImageSelected" />
            <div v-if="linkOpen" class="toolbar-popover w-72">
                <p class="text-xs font-bold">Sisipkan tautan</p>
                <label for="new-link-label" class="label mt-2">Teks tautan (opsional)</label><input id="new-link-label" v-model="linkLabel" class="input h-9" />
                <label for="new-link-url" class="label mt-2">Alamat tautan</label><input id="new-link-url" ref="linkInputRef" v-model="linkUrl" class="input h-9" placeholder="https://…" @keydown.enter.prevent="insertLink" />
                <p v-if="errorMessage" class="mt-1 text-[11px] text-danger">{{ errorMessage }}</p>
                <div class="mt-3 flex justify-end gap-2"><button class="btn-secondary btn-sm" @click="linkOpen=false">Batal</button><button class="btn-primary btn-sm" @click="insertLink">Terapkan</button></div>
            </div>
            <div v-if="tableOpen" class="toolbar-popover w-72">
                <p class="text-xs font-bold">Sisipkan tabel</p>
                <div class="mt-3 grid grid-cols-2 gap-2"><label class="text-[11px] text-muted">Baris<input v-model.number="tableDraft.rows" type="number" min="1" max="12" class="input mt-1 h-9" /></label><label class="text-[11px] text-muted">Kolom<input v-model.number="tableDraft.columns" type="number" min="1" max="8" class="input mt-1 h-9" /></label></div>
                <label class="mt-3 flex items-center gap-2 text-xs"><input v-model="tableDraft.header" type="checkbox" class="h-4 w-4 accent-[rgb(var(--brand))]" /> Jadikan baris pertama sebagai header</label>
                <div class="mt-3 flex justify-end gap-2"><button class="btn-secondary btn-sm" @click="tableOpen=false">Batal</button><button class="btn-primary btn-sm" @click="insertTable">Sisipkan</button></div>
            </div>
            <div v-if="imageOpen" class="toolbar-popover w-72">
                <p class="text-xs font-bold">Sisipkan gambar</p>
                <label for="new-image-alt" class="label mt-2">Teks alternatif</label><input id="new-image-alt" v-model="imageAlt" class="input h-9" />
                <label for="new-image-wrap" class="label mt-2">Penempatan gambar</label><select id="new-image-wrap" v-model="imageWrap" class="select h-9"><option v-for="option in WORD_IMAGE_WRAPS" :key="option.value" :value="option.value">{{ option.label }}</option></select>
                <div v-if="imageSource" class="mt-2 flex items-center gap-2"><img :src="imageSource" alt="" class="h-12 w-12 rounded-lg bg-elevated object-contain" /><span class="text-[10px] text-muted">Siap disisipkan</span></div>
                <div class="mt-3 flex justify-end gap-2"><button class="btn-secondary btn-sm" @click="imageOpen=false">Batal</button><button class="btn-primary btn-sm" :disabled="!imageSource" @click="insertImage">Sisipkan</button></div>
            </div>
        </div>

        <div class="relative flex min-h-0 flex-1 gap-4 overflow-hidden p-3 sm:p-4">
            <div v-if="settingsOpen" class="fixed inset-0 z-30 bg-slate-950/35 backdrop-blur-[1px] xl:hidden" aria-hidden="true" @click="settingsOpen=false"></div>
            <main id="letter-workspace" tabindex="-1" class="flex min-w-0 flex-1 flex-col" aria-label="Area kerja dokumen">
                <div ref="canvasRef" class="workspace-canvas min-h-0 flex-1 overflow-auto rounded-2xl border border-line/70 p-4 sm:p-8" @scroll.passive="updatePageFromScroll" @wheel="stopCanvasScroll(); onWheelZoom($event)" @pointerdown.capture="stopCanvasScroll">
                    <div class="relative mx-auto w-max" :style="{ zoom: zoomValue }">
                        <span v-if="rulerGuide !== null" class="ruler-drag-guide" :style="{ left: `${rulerGuide}cm` }" aria-hidden="true"></span>
                        <div
                            v-if="paperSettings.showRuler"
                            class="editor-ruler"
                            :style="{ width: `${pageWidthMm}mm` }"
                            role="group"
                            aria-label="Ruler, margin, dan tab stop"
                            title="Klik untuk menambah tab stop; geser penanda untuk memindahkan, atau tarik keluar ruler untuk menghapus"
                            @mousedown.prevent
                            @pointerdown="startNewTabStop"
                            @contextmenu="onRulerContextMenu"
                        >
                            <span class="ruler-shade left" :style="{ width: `${paperSettings.margins.left}cm` }" aria-hidden="true"></span>
                            <span class="ruler-shade right" :style="{ width: `${paperSettings.margins.right}cm` }" aria-hidden="true"></span>
                            <template v-for="mark in rulerMarks" :key="mark.key">
                                <span class="ruler-tick" :class="{ 'is-major':mark.major }" :style="{ left:`${mark.mm/10}cm` }" aria-hidden="true"></span>
                                <span v-if="mark.label" class="ruler-label" :style="{ left:`${mark.mm/10}cm` }" aria-hidden="true">{{ mark.label }}</span>
                            </template>
                            <span v-if="tabStopPreview?.creating && !tabStopPreview.remove" class="ruler-tabstop pointer-events-none" :style="{ left: `${tabStopPreview.target}cm` }" aria-hidden="true"></span>
                            <button v-for="stop in rulerTabStops" :key="`stop-${stop}`" type="button" class="ruler-tabstop" :style="{ left: `${!tabStopPreview?.creating && tabStopPreview?.stop === stop ? tabStopPreview.target : stop}cm`, opacity: !tabStopPreview?.creating && tabStopPreview?.stop === stop ? (tabStopPreview.remove ? 0.25 : 1) : mixedRulerTabStops.has(stop) ? 0.45 : 1 }" :data-tab-stop="stop" :data-mixed="mixedRulerTabStops.has(stop) ? 'true' : null" :aria-label="mixedRulerTabStops.has(stop) ? `Terapkan tab stop ${stop} cm ke paragraf terpilih` : `Geser atau hapus tab stop ${stop} cm`" :title="mixedRulerTabStops.has(stop) ? `Tab stop campuran ${stop} cm · klik untuk terapkan, geser untuk ganti` : `Tab stop ${stop} cm`" @keydown.enter.prevent="applyMixedTabStop(stop)" @keydown.space.prevent="applyMixedTabStop(stop)" @pointerdown="startTabStopDrag(stop,$event)" @keydown.delete.prevent="removeTabStop(stop)" @keydown.backspace.prevent="removeTabStop(stop)" @dblclick.stop="removeTabStop(stop)"></button>
                            <button type="button" class="ruler-handle" :style="{ left:`${paperSettings.margins.left}cm` }" data-side="left" aria-label="Geser margin kiri" title="Geser margin kiri" data-ruler-handle @pointerdown="startRulerDrag('left',$event)"></button>
                            <button type="button" class="ruler-handle" :style="{ right:`${paperSettings.margins.right}cm` }" data-side="right" aria-label="Geser margin kanan" title="Geser margin kanan" data-ruler-handle @pointerdown="startRulerDrag('right',$event)"></button>
                        </div>
                        <div class="space-y-7">
                        <SuratEditorPageSheet
                            v-for="(page, index) in pages"
                            :key="page.id"
                            :ref="(instance) => setEditorRef(page.id, instance)"
                            :page="page"
                            :page-number="index + 1"
                            :page-style="pageStyle"
                            :body-style="bodyStyle"
                            :margins="paperSettings.margins"
                            :show-guides="paperSettings.guides"
                            :ready="initialized"
                            :selected-image="selectedImage"
                            :zoom="zoomValue"
                            :header-html="paperSettings.headerHtml"
                            :footer-html="paperSettings.footerHtml"
                            :active-band="activeBand"
                            @body-input="onBodyInput"
                            @body-before-input="onBodyBeforeInput"
                            @body-composition="onBodyComposition"
                            @header-input="onHeaderInput"
                            @footer-input="onFooterInput"
                            @activate-band="activateBand"
                            @deactivate-band="deactivateBand"
                            @focus-body="onPageFocus"
                            @selection-change="onSelectionChange"
                            @editor-click="onEditorClick"
                            @editor-pointerdown="onEditorPointerDown"
                            @editor-pointermove="onEditorPointerMove"
                            @editor-pointerleave="onEditorPointerLeave"
                            @image-resize="startImageResize"
                            @editor-keydown="onKeyDown"
                            @paste="onPaste"
                            @contextmenu="onEditorContextMenu"
                        />
                        </div>
                    </div>
                </div>
                <div class="mt-2 flex flex-wrap items-center justify-between gap-3 px-1 text-[11px] text-muted">
                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1"><span>{{ wordCount }} kata</span><span aria-hidden="true">·</span><span>{{ characterCount }} karakter</span><span aria-hidden="true">·</span><span>{{ pageCount }} halaman</span><span v-if="selectedImage" class="text-brand">· gambar terpilih</span><span v-else-if="selectedTable" class="text-brand">· tabel terpilih</span><span class="inline-flex items-center gap-1"><slot name="status-footer" /></span></p>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2 font-semibold text-danger hover:bg-danger/10" @click="clearOpen=true"><i class="ph-light ph-eraser text-base" aria-hidden="true"></i>{{ workspaceLabels.resetLabel }}</button>
                        <button class="icon-btn-sm h-9 w-9" aria-label="Halaman sebelumnya" :disabled="currentPage<=1" @click="goToPage(currentPage-1)"><i class="ph-light ph-caret-left" aria-hidden="true"></i></button>
                        <span class="min-w-14 text-center font-mono">{{ pageLabel }}</span>
                        <button class="icon-btn-sm h-9 w-9" aria-label="Halaman berikutnya" :disabled="currentPage>=pageCount" @click="goToPage(currentPage+1)"><i class="ph-light ph-caret-right" aria-hidden="true"></i></button>
                        <span class="mx-1 h-5 w-px bg-line" aria-hidden="true"></span>
                        <button class="icon-btn-sm h-9 w-9" aria-label="Perkecil" @click="zoomOut"><i class="ph-light ph-minus" aria-hidden="true"></i></button>
                        <button class="min-w-12 rounded-lg px-2 py-1 font-mono hover:bg-elevated" aria-label="Zoom saat ini" @click="fitToWidth">{{ zoomLabel }}</button>
                        <button class="icon-btn-sm h-9 w-9" aria-label="Perbesar" @click="zoomIn"><i class="ph-light ph-plus" aria-hidden="true"></i></button>
                        <button class="chip !py-1 text-[10px]" :class="{ 'is-active':fitWidth }" @click="fitToWidth">Fit</button>
                    </div>
                </div>
            </main>

            <aside :class="['editor-settings w-72 shrink-0 overflow-y-auto p-4', settingsOpen ? 'block' : 'hidden xl:block']" aria-label="Pengaturan surat">
                <div v-if="selectedImage" class="mb-4 rounded-2xl border border-line/70 bg-surface p-3">
                    <div class="flex items-center justify-between gap-2"><h2 class="text-xs font-bold">Gambar</h2><div class="flex gap-1"><button type="button" class="icon-btn-sm h-8 w-8" aria-label="Salin gambar" title="Salin gambar" @click="copyOrCutImage(false)"><i class="ph-light ph-copy" aria-hidden="true"></i></button><button type="button" class="icon-btn-sm h-8 w-8" aria-label="Potong gambar" title="Potong gambar" @click="copyOrCutImage(true)"><i class="ph-light ph-scissors" aria-hidden="true"></i></button><button type="button" class="icon-btn-sm h-8 w-8 text-danger" aria-label="Hapus gambar terpilih" @click="deleteSelectedImage"><i class="ph-light ph-trash" aria-hidden="true"></i></button></div></div>
                    <label for="new-image-wrap-selected" class="label mt-3">Penempatan</label><select id="new-image-wrap-selected" class="select h-9" :value="selectedWrap" @change="setImageWrap($event.target.value)"><option v-if="LEGACY_WRAPS.includes(selectedWrap)" :value="selectedWrap">{{ { left: 'Kiri (draf lama)', right: 'Kanan (draf lama)', center: 'Tengah (draf lama)' }[selectedWrap] }}</option><option v-for="option in WORD_IMAGE_WRAPS" :key="option.value" :value="option.value">{{ option.label }}</option></select>
                    <template v-if="SIDE_WRAPS.includes(selectedWrap)">
                        <label for="new-image-wrap-side" class="label mt-3">Posisi gambar</label><select id="new-image-wrap-side" class="select h-9" :value="selectedWrapSide" @change="setImageWrapSide($event.target.value)"><option value="left">Kiri teks</option><option value="right">Kanan teks</option></select>
                    </template>
                    <label for="new-image-width" class="label mt-3">Lebar gambar (px)</label><input id="new-image-width" type="number" min="24" max="1600" class="input h-9 font-mono" :value="Math.round(selectedImage.getBoundingClientRect().width / zoomValue)" @change="setImageWidth($event.target.value)" />
                    <label for="new-image-alt-selected" class="label mt-3">Teks alternatif</label><input id="new-image-alt-selected" class="input h-9" :value="selectedImage.alt" @change="selectedImage.alt=$event.target.value;persistActiveSurface();scheduleHistory()" />
                </div>
                <div v-else-if="selectedTable" class="mb-4 rounded-2xl border border-line/70 bg-surface p-3">
                    <div class="flex items-center justify-between gap-2"><h2 class="text-xs font-bold">Tabel</h2><button type="button" class="icon-btn-sm h-8 w-8 text-danger" aria-label="Hapus tabel terpilih" @click="deleteSelectedTable"><i class="ph-light ph-trash" aria-hidden="true"></i></button></div>
                    <div class="mt-3 flex items-center gap-1 rounded-lg bg-elevated p-1"><button type="button" class="flex-1 rounded-md px-2 py-1 text-[10px] font-semibold" :class="tableScope==='cell'?'bg-surface text-ink shadow-sm':'text-muted'" :aria-pressed="tableScope==='cell'" @click="tableScope='cell'">Sel</button><button type="button" class="flex-1 rounded-md px-2 py-1 text-[10px] font-semibold" :class="tableScope==='table'?'bg-surface text-ink shadow-sm':'text-muted'" :aria-pressed="tableScope==='table'" @click="tableScope='table'">Tabel</button></div>
                    <p class="mt-2 text-[10px] text-muted">Klik satu sel, lalu Shift+klik sel lain untuk memilih rentang.</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2"><ColorPicker :model-value="tableFillColor" label="Warna isi sel" @update:model-value="tableFillColor=$event;applyTableFill()" /><button type="button" class="chip !py-1 text-[10px]" @click="tableFillColor='transparent';applyTableFill()">Transparan</button><ColorPicker :model-value="tableBorderColor" label="Warna border" @update:model-value="tableBorderColor=$event;applyTableBorder()" /><select v-model="tableBorderWidth" class="editor-control w-16" aria-label="Ketebalan border" @change="applyTableBorder"><option value="1">1 px</option><option value="2">2 px</option><option value="3">3 px</option></select></div>
                    <div class="mt-2 flex flex-wrap gap-1" role="group" aria-label="Sisi border tabel">
                        <button v-for="side in [{key:'top',label:'Atas'},{key:'right',label:'Kanan'},{key:'bottom',label:'Bawah'},{key:'left',label:'Kiri'}]" :key="side.key" type="button" class="chip !px-2 !py-1 text-[10px]" :class="{'is-active':tableBorderSides[side.key]}" :aria-pressed="tableBorderSides[side.key]" @click="tableBorderSides[side.key]=!tableBorderSides[side.key];applyTableBorder()">{{ side.label }}</button>
                    </div>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <label class="text-[10px] font-semibold text-muted">Padding cell<input v-model.number="tableCellPadding" type="number" min="0" max="48" id="new-table-cell-padding" class="input mt-1 h-9" aria-label="Padding sel tabel dalam piksel" @change="applyTableCellLayout" /></label>
                        <label class="text-[10px] font-semibold text-muted">Vertikal<select v-model="tableVerticalAlign" class="select mt-1 h-9" aria-label="Perataan vertikal sel" @change="applyTableCellLayout"><option value="top">Atas</option><option value="middle">Tengah</option><option value="bottom">Bawah</option></select></label>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2"><button type="button" class="btn-secondary btn-sm min-h-9" @click="mutateTable('row-add')"><i class="ph-light ph-plus" aria-hidden="true"></i>Baris</button><button type="button" class="btn-secondary btn-sm min-h-9" @click="mutateTable('column-add')"><i class="ph-light ph-plus" aria-hidden="true"></i>Kolom</button><button type="button" class="btn-secondary btn-sm min-h-9" @click="mutateTable('row-remove')"><i class="ph-light ph-minus" aria-hidden="true"></i>Hapus baris</button><button type="button" class="btn-secondary btn-sm min-h-9" @click="mutateTable('column-remove')"><i class="ph-light ph-minus" aria-hidden="true"></i>Hapus kolom</button><button type="button" class="btn-secondary btn-sm min-h-9 col-span-2" :disabled="selectedTableCells.length<2" @click="mergeSelectedCells"><i class="ph-light ph-selection-plus" aria-hidden="true"></i>Gabung sel terpilih ({{ selectedTableCells.length }})</button></div>
                </div>
                <div class="mb-4 flex items-start justify-between gap-2">
                    <div><h2 class="text-sm font-bold">Pengaturan kertas</h2><p class="mt-1 text-[11px] text-muted">{{ paper.size }} · {{ landscape ? 'Mendatar' : 'Tegak' }}</p></div>
                    <button type="button" class="icon-btn-sm h-9 w-9 xl:hidden" aria-label="Tutup pengaturan" @click="settingsOpen=false"><i class="ph-light ph-x" aria-hidden="true"></i></button>
                </div>
                <label for="new-paper-size" class="label">Ukuran kertas</label>
                <select id="new-paper-size" v-model="paperSettings.size" class="select h-10"><option v-for="(item,key) in PAPER_SIZES" :key="key" :value="key">{{ item.label }} · {{ item.width }} × {{ item.height }} mm</option></select>
                <div class="mt-4"><p class="label">Orientasi</p><div class="grid grid-cols-2 gap-1 rounded-xl bg-elevated p-1"><button type="button" class="rounded-lg px-2 py-2 text-xs font-semibold" :class="landscape?'bg-surface shadow-sm':'text-muted'" :aria-pressed="landscape" @click="paperSettings.orientation='landscape'">Mendatar</button><button type="button" class="rounded-lg px-2 py-2 text-xs font-semibold" :class="!landscape?'bg-surface shadow-sm':'text-muted'" :aria-pressed="!landscape" @click="paperSettings.orientation='portrait'">Tegak</button></div></div>
                <div class="mt-4"><label for="new-margin-preset" class="label">Preset margin</label><select id="new-margin-preset" v-model="paperSettings.marginPreset" class="select h-10" @change="applyPaperPreset($event.target.value)"><option value="normal">Normal · 2,54 cm</option><option value="narrow">Sempit · 1,27 cm</option><option value="wide">Lebar · 5,08 cm</option></select></div>
                <div class="mt-3 grid grid-cols-2 gap-2"><label v-for="item in [{key:'top',label:'Atas'},{key:'bottom',label:'Bawah'},{key:'left',label:'Kiri'},{key:'right',label:'Kanan'}]" :key="item.key" class="text-[10px] font-semibold text-muted">{{ item.label }}<input v-model.number="paperSettings.margins[item.key]" type="number" min="0.5" max="8" step="0.1" class="input mt-1 h-9" :aria-label="`Margin ${item.label} cm`" /></label></div>
                <div class="mt-5 border-t border-line pt-4"><h3 class="text-sm font-bold">Tipografi</h3><label for="new-doc-font" class="label mt-3">Font dokumen</label><select id="new-doc-font" v-model="paperSettings.font" class="select h-10"><option v-for="font in FONT_OPTIONS" :key="font.value" :value="font.value">{{ font.label }}</option></select></div>
                <div class="mt-5 border-t border-line pt-4"><h3 class="text-sm font-bold">Header & footer</h3><p class="mt-1 text-[11px] text-muted">Klik dua kali di atas garis margin atas untuk header, atau di bawah garis margin bawah untuk footer. Perubahan berlaku pada semua halaman.</p><div class="mt-3 flex gap-2"><button class="btn-secondary btn-sm flex-1" :class="{'border-brand text-brand':activeBand==='header'}" @click="activateBand('header')">Edit header</button><button class="btn-secondary btn-sm flex-1" :class="{'border-brand text-brand':activeBand==='footer'}" @click="activateBand('footer')">Edit footer</button></div><div v-if="activeBand" class="mt-2 flex items-center justify-between rounded-xl bg-brand-soft px-3 py-2 text-[11px] font-semibold text-brand"><span>Mode edit {{ activeBand==='header'?'header':'footer' }}</span><button class="underline" @click="deactivateBand">Selesai</button></div></div>
                <label class="mt-5 flex items-center justify-between gap-3 border-t border-line pt-4 text-xs font-semibold"><span>Garis margin</span><input v-model="paperSettings.guides" type="checkbox" class="h-4 w-4 accent-[rgb(var(--brand))]" /></label>
                <label class="mt-3 flex items-center justify-between gap-3 text-xs font-semibold"><span>Tampilkan ruler</span><input v-model="paperSettings.showRuler" type="checkbox" class="h-4 w-4 accent-[rgb(var(--brand))]" /></label>
                <div v-if="rulerTabStops.length" class="mt-2"><button type="button" class="text-[10px] font-semibold text-brand hover:underline" @mousedown.prevent @click="changeTabStops(() => [])">Hapus semua tab stop ({{ rulerTabStops.length }})</button></div>
                <p v-if="errorMessage" class="mt-4 rounded-xl bg-danger-soft p-3 text-xs text-danger" role="alert">{{ errorMessage }}</p>
            </aside>
        </div>

        <Teleport to="body">
            <div v-if="contextMenu.open" class="pointer-events-none fixed inset-0 z-50">
                <div ref="contextMenuRef" class="document-context-menu pointer-events-auto fixed max-h-[70vh] w-60 overflow-y-auto rounded-xl border border-line bg-surface p-1.5 text-ink shadow-2xl" :style="{left:`${contextMenu.x}px`,top:`${contextMenu.y}px`}" role="menu" :aria-label="`Menu konteks ${contextMenu.kind}`" tabindex="-1" @click.stop @contextmenu.prevent @keydown="onContextMenuKeydown">
                    <p class="px-2.5 pb-1.5 pt-1 text-[10px] font-bold uppercase tracking-[.12em] text-muted">{{ contextMenu.kind==='image'?'Gambar':contextMenu.kind==='cell'?'Sel tabel':contextMenu.kind==='ruler'?'Ruler':contextMenu.kind==='selection'?'Teks':'Dokumen' }}</p>
                    <template v-if="contextMenu.kind==='image'">
                        <button class="context-menu-item" @click="copyOrCutImage(false);closeContextMenu()"><i class="ph-light ph-copy" aria-hidden="true"></i>Salin gambar</button>
                        <button class="context-menu-item" @click="copyOrCutImage(true);closeContextMenu()"><i class="ph-light ph-scissors" aria-hidden="true"></i>Potong gambar</button>
                        <button v-for="option in WORD_IMAGE_WRAPS" :key="option.value" class="context-menu-item" @click="setImageWrap(option.value);closeContextMenu()"><i class="ph-light ph-text-align-left" aria-hidden="true"></i>{{ option.label }}</button>
                        <button class="context-menu-item text-danger" @click="deleteSelectedImage();closeContextMenu()"><i class="ph-light ph-trash" aria-hidden="true"></i>Hapus gambar</button>
                    </template>
                    <template v-else-if="contextMenu.kind==='cell'">
                        <button class="context-menu-item" @click="mutateTable('row-add');closeContextMenu()"><i class="ph-light ph-plus" aria-hidden="true"></i>Tambah baris</button>
                        <button class="context-menu-item" @click="mutateTable('column-add');closeContextMenu()"><i class="ph-light ph-plus" aria-hidden="true"></i>Tambah kolom</button>
                        <button class="context-menu-item" @click="mutateTable('row-remove');closeContextMenu()"><i class="ph-light ph-minus" aria-hidden="true"></i>Hapus baris</button>
                        <button class="context-menu-item" @click="mutateTable('column-remove');closeContextMenu()"><i class="ph-light ph-minus" aria-hidden="true"></i>Hapus kolom</button>
                        <button class="context-menu-item" :disabled="selectedTableCells.length<2" @click="mergeSelectedCells();closeContextMenu()"><i class="ph-light ph-selection-plus" aria-hidden="true"></i>Gabung sel terpilih</button>
                        <button class="context-menu-item text-danger" @click="deleteSelectedTable();closeContextMenu()"><i class="ph-light ph-trash" aria-hidden="true"></i>Hapus tabel</button>
                    </template>
                    <template v-else-if="contextMenu.kind==='selection'">
                        <button class="context-menu-item" @click="copyTextSelection(false)"><i class="ph-light ph-copy" aria-hidden="true"></i>Salin</button>
                        <button class="context-menu-item" @click="copyTextSelection(true)"><i class="ph-light ph-scissors" aria-hidden="true"></i>Potong</button>
                        <button class="context-menu-item" @click="pasteClipboardText"><i class="ph-light ph-clipboard" aria-hidden="true"></i>Tempel teks</button>
                        <span class="my-1 block h-px bg-line" aria-hidden="true"></span>
                        <button class="context-menu-item" @click="runCommand('bold');closeContextMenu()"><i class="ph-light ph-text-b" aria-hidden="true"></i>Tebal</button>
                        <button class="context-menu-item" @click="runCommand('italic');closeContextMenu()"><i class="ph-light ph-text-italic" aria-hidden="true"></i>Miring</button>
                        <button class="context-menu-item" @click="runCommand('underline');closeContextMenu()"><i class="ph-light ph-text-underline" aria-hidden="true"></i>Garis bawah</button>
                        <button class="context-menu-item" @click="linkOpen=true;closeContextMenu()"><i class="ph-light ph-link" aria-hidden="true"></i>Sisipkan tautan</button>
                        <button class="context-menu-item" @click="runCommand('removeFormat');closeContextMenu()"><i class="ph-light ph-eraser" aria-hidden="true"></i>Hapus format</button>
                    </template>
                    <template v-else-if="contextMenu.kind==='ruler'">
                        <button class="context-menu-item" @click="resetRulerMargin(contextMenu.side,2.54)"><i class="ph-light ph-arrows-out-line-horizontal" aria-hidden="true"></i>Margin normal · 2,54 cm</button>
                        <button class="context-menu-item" @click="resetRulerMargin(contextMenu.side,1.27)"><i class="ph-light ph-arrows-in-line-horizontal" aria-hidden="true"></i>Margin sempit · 1,27 cm</button>
                        <button v-if="contextMenu.tabStop !== null" class="context-menu-item" @click="removeTabStop(contextMenu.tabStop);closeContextMenu()"><i class="ph-light ph-x" aria-hidden="true"></i>Hapus tab stop ini</button>
                        <button class="context-menu-item" @click="changeTabStops(() => []);closeContextMenu()"><i class="ph-light ph-x" aria-hidden="true"></i>Hapus semua tab stop</button>
                    </template>
                    <template v-else>
                        <button class="context-menu-item" @click="pasteClipboardText"><i class="ph-light ph-clipboard" aria-hidden="true"></i>Tempel teks</button>
                        <button class="context-menu-item" @click="pickImage();closeContextMenu()"><i class="ph-light ph-image" aria-hidden="true"></i>Sisipkan gambar</button>
                        <button class="context-menu-item" @click="tableOpen=true;closeContextMenu()"><i class="ph-light ph-table" aria-hidden="true"></i>Sisipkan tabel</button>
                        <button class="context-menu-item" @click="insertHorizontalRule();closeContextMenu()"><i class="ph-light ph-minus" aria-hidden="true"></i>Garis pemisah</button>
                    </template>
                </div>
            </div>
        </Teleport>

        <Teleport to="body">
            <span v-if="inlineImageDropMarker" class="inline-image-drop-marker" :style="inlineImageDropMarker" aria-hidden="true"></span>
        </Teleport>
        <ConfirmModal :open="clearOpen" :title="workspaceLabels.resetTitle" :message="workspaceLabels.resetMessage" :confirm-label="workspaceLabels.resetConfirm" @close="clearOpen=false" @confirm="clearDocument" />
    </div>
</template>

<style scoped>
.inline-image-drop-marker { position: fixed; z-index: 100; width: 3px; min-height: 12px; border-radius: 2px; background: rgb(var(--brand-deep, 22 101 52)); box-shadow: 0 0 0 1px white; pointer-events: none; transform: translateX(-50%); }
.new-editor { overflow-x: clip; }
.editor-toolbar { position: sticky; top: 64px; }
.editor-number-control { display: inline-flex; flex-shrink: 0; height: 2.25rem; border: 1px solid rgb(var(--line)); border-radius: .65rem; background: rgb(var(--surface)); color: rgb(var(--ink)); font-size: .72rem; font-weight: 600; }
.editor-number-control:focus-within,
.editor-toolbar-select:focus { border-color: rgb(var(--brand)); box-shadow: inset 0 0 0 1px rgb(var(--brand) / .35); outline: none; }
.editor-number-control input { flex: 1; min-width: 0; padding: 0 .5rem; border: 0; border-radius: .6rem 0 0 .6rem; background: transparent; color: inherit; font: inherit; outline: none; box-shadow: none; }
.editor-number-arrow { position: relative; display: grid; width: 1.75rem; flex-shrink: 0; place-items: center; border-inline-start: 1px solid rgb(var(--line)); border-radius: 0 .6rem .6rem 0; }
.editor-number-arrow:is(:hover, :focus-within) { background: rgb(var(--brand) / .08); }
.editor-number-arrow select { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; font-size: .85rem; }
.editor-number-arrow i { pointer-events: none; }
.editor-control { height: 2.25rem; border: 1px solid rgb(var(--line)); border-radius: .65rem; background: rgb(var(--surface)); padding: 0 .5rem; color: rgb(var(--ink)); font-size: .72rem; font-weight: 600; }
.editor-tool { display: inline-grid; min-width: 2.25rem; min-height: 2.25rem; place-items: center; border-radius: .65rem; color: rgb(var(--muted)); cursor: pointer; transition: background-color 180ms var(--ease-spring), color 180ms var(--ease-spring), transform 180ms var(--ease-spring); }
.editor-tool:hover { background: rgb(var(--elevated)); color: rgb(var(--ink)); }
.editor-tool:active { transform: scale(.96); }
.editor-tool.is-active { background: rgb(var(--brand-soft)); color: rgb(var(--brand)); }
.editor-tool:disabled { cursor: not-allowed; opacity: .4; }
.toolbar-separator { width: 1px; height: 1.5rem; margin: 0 .2rem; background: rgb(var(--line)); }
.context-menu-item { display:flex; width:100%; min-height:2.5rem; align-items:center; gap:.5rem; padding:.45rem .65rem; border:0; border-radius:.5rem; background:transparent; color:rgb(var(--ink)); font-size:.75rem; text-align:left; cursor:pointer; }
.context-menu-item:hover,.context-menu-item:focus-visible { background:rgb(var(--brand)/.08); color:rgb(var(--brand)); }
.context-menu-item:disabled { cursor:not-allowed; opacity:.45; }
.context-menu-item i { flex-shrink:0; }
.toolbar-popover { position: absolute; z-index: 50; top: calc(100% + 6px); left: 8px; padding: .85rem; border: 1px solid rgb(var(--line)); border-radius: 1rem; background: rgb(var(--surface)); color: rgb(var(--ink)); box-shadow: 0 24px 50px -24px rgb(15 23 42 / .45); }
.editor-ruler { position: relative; height: 28px; margin: 0 auto 8px; overflow: hidden; box-shadow: inset 0 0 0 1px rgb(var(--line)); border-radius: 5px; background: rgb(var(--surface)); color: rgb(var(--muted)); user-select: none; }
.ruler-drag-guide { position:absolute; inset-block:0; z-index:5; border-left:1px dotted rgb(var(--brand)); pointer-events:none; }
.editor-ruler .ruler-shade { position:absolute; top:0; bottom:0; z-index:0; background:rgb(var(--brand)/.07); }
.editor-ruler .ruler-shade.left { left:0; border-right:1px dashed rgb(var(--brand)/.4); }
.editor-ruler .ruler-shade.right { right:0; border-left:1px dashed rgb(var(--brand)/.4); }
.editor-ruler .ruler-tick { position:absolute; bottom:0; z-index:1; width:1px; height:6px; background:rgb(var(--line)); transform:translateX(-.5px); }
.editor-ruler .ruler-tick.is-major { height:11px; background:rgb(var(--muted)/.7); }
.editor-ruler .ruler-label { position:absolute; top:2px; z-index:2; color:rgb(var(--muted)); font-size:8px; line-height:1; transform:translateX(-50%); }
.ruler-handle { position:absolute; top:0; bottom:0; z-index:4; width:12px; cursor:ew-resize; transform:translateX(-50%); background:transparent; }
.ruler-handle[data-side="right"] { transform: translateX(50%); }
.ruler-handle::before { content:''; position:absolute; top:0; bottom:0; left:5px; width:2px; background:rgb(var(--brand)); }
.ruler-tabstop { position:absolute; bottom:0; z-index:5; width:12px; height:15px; transform:translateX(-50%); cursor:ew-resize; background:transparent; }
.ruler-tabstop::before { content:''; position:absolute; bottom:0; left:4px; width:2px; height:10px; background:rgb(var(--ink)); }
.ruler-tabstop::after { content:''; position:absolute; bottom:0; left:4px; width:7px; height:2px; background:rgb(var(--ink)); }
.workspace-canvas { padding-bottom: 160px; background-color: rgb(var(--elevated) / .6); background-image: radial-gradient(rgb(var(--line) / .75) 1px, transparent 1px); background-size: 18px 18px; }
.document-page :deep(p) { margin: 0 0 var(--editor-paragraph-gap, .25em); text-box-trim: trim-start; text-box-edge: text alphabetic; }
.document-page :deep(p:last-child) { margin-bottom: 0; }
.document-page :deep(h1) { margin: 0 0 .5em; font-size: 22pt; line-height: 1.2; }
.document-page :deep(h2) { margin: .8em 0 .4em; font-size: 17pt; line-height: 1.25; }
.document-page :deep(h3) { margin: .8em 0 .35em; font-size: 14pt; line-height: 1.3; }
.document-page :deep(table) { width: 100%; border-collapse: collapse; table-layout: fixed; }
.document-page :deep(th), .document-page :deep(td) { border: 1px solid rgb(203 213 225); padding: 6px 8px; vertical-align: top; }
.document-page :deep(th) { background: rgb(241 245 249); font-weight: 700; }
.document-page :deep(img) { max-width: 100%; height: auto; }
@media (max-width: 1279px) { .editor-settings { position: fixed; z-index: 35; top: 7rem; right: .75rem; bottom: .75rem; width: min(20rem,calc(100vw - 1.5rem)); border: 1px solid rgb(var(--line)); border-radius: 1.25rem; background: rgb(var(--surface)); box-shadow: 0 24px 60px -30px rgb(15 23 42 / .4); } }
@media print { .editor-toolbar, .editor-settings, header, .workspace-controls { display: none !important; } }
</style>
