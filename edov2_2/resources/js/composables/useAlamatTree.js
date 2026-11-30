import { computed, onBeforeUnmount, onMounted, reactive, shallowReactive, shallowRef, watch } from 'vue';
import { seedAlamat } from '@/data/reference';
import { alamatChildren, alamatRantai, dashboard } from '@/stores/dashboard';

const fixtureById = new Map(seedAlamat.map((row) => [row.id, row]));
const byCode = (a, b) => a.kode.localeCompare(b.kode);
const matches = (row, term) => `${row.nama} ${row.kode}`.toLowerCase().includes(term);

function append(map, parentId, row) {
    const rows = map.get(parentId);
    if (rows) rows.push(row);
    else map.set(parentId, [row]);
}

async function fetchAlamat(params, signal) {
    const url = new URL('/dashboard/alamat/data', window.location.origin);
    Object.entries(params).forEach(([key, value]) => url.searchParams.set(key, value));
    const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error(`Alamat: HTTP ${response.status}`);
    const payload = await response.json();
    if (!Array.isArray(payload.data)) throw new Error('Data alamat tidak valid.');
    return payload;
}

export function useAlamatTree(query) {
    const branches = shallowReactive(new Map());
    const pendingBranches = new Map();
    const openBranches = reactive(new Set());
    const collapsedResults = reactive(new Set());
    const search = shallowRef({ status: 'idle' });
    const retryToken = shallowRef(0);
    const term = computed(() => query.value.trim().toLowerCase());
    const searchMode = computed(() => term.value !== '');

    // Perubahan demo tetap di store bersama. Terapkan di atas hasil baca server,
    // sehingga cache tidak menghidupkan kembali baris yang dihapus secara lokal.
    const overlay = computed(() => {
        const added = new Map();
        const patches = new Map();
        const childDeltas = new Map();
        const localIds = new Set();
        const changeCount = (parentId, delta) => childDeltas.set(parentId, (childDeltas.get(parentId) ?? 0) + delta);
        for (const row of dashboard.alamat) {
            localIds.add(row.id);
            const before = fixtureById.get(row.id);
            if (!before) {
                append(added, row.parentId, row);
                changeCount(row.parentId, 1);
                patches.set(row.id, row);
            } else if (row.nama !== before.nama || row.kode !== before.kode) {
                patches.set(row.id, row);
            }
        }
        for (const row of fixtureById.values()) {
            if (!localIds.has(row.id)) {
                patches.set(row.id, null);
                changeCount(row.parentId, -1);
            }
        }
        return { added, patches, childDeltas };
    });

    function project(row) {
        const { patches, childDeltas } = overlay.value;
        const current = patches.has(row.id) ? patches.get(row.id) : row;
        return current ? { ...current, childCount: Math.max(0, (row.childCount ?? 0) + (childDeltas.get(row.id) ?? 0)) } : null;
    }

    async function loadBranch(parentId = null) {
        const state = branches.get(parentId);
        if (state && state.status !== 'error') return;
        if (parentId !== null && !fixtureById.has(parentId) && overlay.value.patches.get(parentId)) {
            branches.set(parentId, { status: 'ready', rows: [] });
            return;
        }

        const controller = new AbortController();
        pendingBranches.set(parentId, controller);
        branches.set(parentId, { status: 'loading' });
        try {
            const { data } = await fetchAlamat(parentId === null ? {} : { parentId }, controller.signal);
            if (!controller.signal.aborted) branches.set(parentId, { status: 'ready', rows: data });
        } catch {
            if (!controller.signal.aborted) branches.set(parentId, { status: 'error' });
        } finally {
            pendingBranches.delete(parentId);
        }
    }

    function expandBranch(id) {
        openBranches.add(id);
        loadBranch(id);
    }

    function toggle(node) {
        const { id } = node;
        if (searchMode.value) {
            if (collapsedResults.has(id)) collapsedResults.delete(id);
            else collapsedResults.add(id);
        } else if (openBranches.has(id)) openBranches.delete(id);
        else expandBranch(id);
    }

    function branchTree(parentId = null) {
        const state = branches.get(parentId);
        if (state?.status !== 'ready') return [];

        return state.rows.concat(overlay.value.added.get(parentId) ?? []).map(project).filter(Boolean).sort(byCode).map((row) => {
            const open = row.childCount > 0 && openBranches.has(row.id);
            return {
                ...row, open,
                expandable: row.childCount > 0,
                status: open ? branches.get(row.id)?.status ?? 'loading' : 'idle',
                children: open ? branchTree(row.id) : [],
            };
        });
    }

    function resultTree(state) {
        if (state.status !== 'ready') return [];
        const rows = new Map(state.rows.map(project).filter(Boolean).map((row) => [row.id, row]));
        const hits = new Set(state.matchIds.filter((id) => rows.has(id) && matches(rows.get(id), term.value)));

        for (const row of overlay.value.patches.values()) {
            if (!row || !matches(row, term.value)) continue;
            for (const ancestor of alamatRantai(row.id)) {
                if (!rows.has(ancestor.id)) rows.set(ancestor.id, { ...ancestor, childCount: alamatChildren(ancestor.id).length });
            }
            hits.add(row.id);
        }

        const visible = new Set();
        const byParent = new Map();
        for (const id of hits) {
            for (let row = rows.get(id); row && !visible.has(row.id); row = rows.get(row.parentId)) {
                visible.add(row.id);
                append(byParent, row.parentId, row);
            }
        }

        const build = (parentId) => (byParent.get(parentId) ?? []).sort(byCode).map((row) => {
            const expandable = byParent.has(row.id);
            const open = expandable && !collapsedResults.has(row.id);
            return { ...row, open, expandable, status: 'ready', children: open ? build(row.id) : [] };
        });
        return build(null);
    }

    watch([term, retryToken], ([keyword], _, onCleanup) => {
        collapsedResults.clear();
        if (!keyword) {
            search.value = { status: 'idle' };
            return;
        }
        search.value = { status: 'loading' };
        const controller = new AbortController();
        const timer = setTimeout(async () => {
            try {
                const { data, matchIds, truncated } = await fetchAlamat({ q: keyword }, controller.signal);
                if (!Array.isArray(matchIds)) throw new Error('Hasil pencarian tidak valid.');
                if (!controller.signal.aborted) search.value = { status: 'ready', rows: data, matchIds, truncated };
            } catch {
                if (!controller.signal.aborted) search.value = { status: 'error' };
            }
        }, 250);
        onCleanup(() => {
            clearTimeout(timer);
            controller.abort();
        });
    });

    onMounted(() => loadBranch());
    onBeforeUnmount(() => pendingBranches.forEach((controller) => controller.abort()));

    return {
        tree: computed(() => searchMode.value ? resultTree(search.value) : branchTree()),
        status: computed(() => searchMode.value ? search.value.status : branches.get(null)?.status ?? 'loading'),
        truncated: computed(() => searchMode.value && search.value.status === 'ready' && search.value.truncated),
        toggle, loadBranch, expandBranch,
        retry: () => searchMode.value ? retryToken.value++ : loadBranch(),
    };
}
