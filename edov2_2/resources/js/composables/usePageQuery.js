import { computed, toValue } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

export function usePageQuery() {
    const page = usePage();
    const url = computed(() => new URL(page.url || '/', 'http://localhost'));
    const query = computed(() => url.value.searchParams);

    function replaceQuery(patch) {
        const next = new URL(url.value.href);
        for (const [key, value] of Object.entries(patch)) {
            if (value == null || value === '') next.searchParams.delete(key);
            else next.searchParams.set(key, value);
        }
        const href = `${next.pathname}${next.search}${next.hash}`;
        if (href !== page.url) router.replace({ url: href, preserveState: true, preserveScroll: true });
    }

    return { query, replaceQuery };
}

export function useQueryTab(tabs, aliases = {}) {
    const { query, replaceQuery } = usePageQuery();
    const list = computed(() => toValue(tabs));
    const defaultTab = computed(() => list.value[0].key);
    const tab = computed(() => {
        const requested = query.value.get('tab');
        const key = Object.hasOwn(aliases, requested) ? aliases[requested] : requested;
        return list.value.some((item) => item.key === key) ? key : defaultTab.value;
    });
    const setTab = (key) => replaceQuery({ tab: key === defaultTab.value ? null : key });
    return { query, replaceQuery, tab, setTab };
}
