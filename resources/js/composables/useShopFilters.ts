import { router } from '@inertiajs/vue3';
import { reactive, watch, computed } from 'vue';
import { useDebounceFn } from '@vueuse/core';
import shopPageRoutes from '@/routes/shop-page';

export interface ShopFiltersState {
    search: string;
    category: string;
    brand: string[];
    min_price: number | null;
    max_price: number | null;
}

export function useShopFilters(initial: Partial<ShopFiltersState> = {}) {
    const filters = reactive<ShopFiltersState>({
        search:    initial.search ?? '',
        category:  initial.category ?? '',
        brand:     (initial.brand ?? []).map(String),
        // ← the important part: coerce URL strings to numbers on init
        min_price: initial.min_price != null ? Number(initial.min_price) : null,
        max_price: initial.max_price != null ? Number(initial.max_price) : null,
    });

    const toQuery = (): Record<string, string | number | string[]> => {
        const q: Record<string, string | number | string[]> = {};
        if (filters.search) q.search = filters.search;
        if (filters.category) q.category = filters.category;
        if (filters.brand.length) q.brand = filters.brand;
        if (filters.min_price != null) q.min_price = filters.min_price;
        if (filters.max_price != null) q.max_price = filters.max_price;
        return q;
    };

    const apply = useDebounceFn(() => {
        router.get(shopPageRoutes.index().url, toQuery(), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 350);

    watch(
        () => [
            filters.search,
            filters.category,
            filters.brand.slice(),
            filters.min_price,
            filters.max_price,
        ],
        apply,
        { deep: true }
    );

    const clear = () => {
        filters.search = '';
        filters.category = '';
        filters.brand = [];
        filters.min_price = null;
        filters.max_price = null;
    };

    const activeCount = computed(
        () =>
            (filters.search ? 1 : 0) +
            (filters.category ? 1 : 0) +
            filters.brand.length +
            (filters.min_price != null ? 1 : 0) +
            (filters.max_price != null ? 1 : 0)
    );

    return { filters, clear, activeCount, hasActiveFilters: computed(() => activeCount.value > 0) };
}