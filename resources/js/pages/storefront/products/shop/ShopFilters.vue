<script setup lang="ts">
import { computed } from 'vue';

interface Category    { id: number; name: string; slug: string; }
interface Brand       { id: number; name: string; slug: string; }
interface PriceBucket { label: string; min: number | null; max: number | null; }

const props = defineProps<{
    categories: Category[];
    brands: Brand[];
    priceRange: { min: number; max: number };
    price_buckets: PriceBucket[];
    filters: {
        category: string;
        brand: string[];
        min_price: number | null;
        max_price: number | null;
    };
}>();

const emit = defineEmits<{
    (e: 'clear'): void;
}>();

const toggleBrand = (id: number) => {
    const idStr = String(id);
    const idx = props.filters.brand.indexOf(idStr);
    if (idx >= 0) props.filters.brand.splice(idx, 1);
    else props.filters.brand.push(idStr);
};

const setCategory = (slug: string) => {
    props.filters.category = props.filters.category === slug ? '' : slug;
};

/* ---------- Price display values ---------- */

const minDisplay = computed<number>({
    get: () => props.filters.min_price ?? props.priceRange.min,
    set: (v) => {
        const val = Number(v);
        props.filters.min_price =
            Number.isFinite(val) && val > props.priceRange.min ? val : null;
    },
});

const maxDisplay = computed<number>({
    get: () => props.filters.max_price ?? props.priceRange.max,
    set: (v) => {
        const val = Number(v);
        props.filters.max_price =
            Number.isFinite(val) && val < props.priceRange.max ? val : null;
    },
});

const onMinChange = () => {
    if (props.filters.min_price != null &&
        props.filters.max_price != null &&
        props.filters.min_price > props.filters.max_price) {
        props.filters.max_price = props.filters.min_price;
    }
};
const onMaxChange = () => {
    if (props.filters.min_price != null &&
        props.filters.max_price != null &&
        props.filters.max_price < props.filters.min_price) {
        props.filters.min_price = props.filters.max_price;
    }
};

/* ---------- Presets: straight from the DB buckets + "All prices" ---------- */

const presets = computed<PriceBucket[]>(() => [
    ...props.price_buckets,
    { label: 'All prices', min: null, max: null },
]);

const applyPreset = (p: PriceBucket) => {
    props.filters.min_price = p.min;
    props.filters.max_price = p.max;
};

// Normalize both sides to numbers/null before comparing, so a
// string "1500" from the URL still matches a numeric 1500 bucket edge.
const isPresetActive = (p: PriceBucket) => {
    const curMin = props.filters.min_price == null ? null : Number(props.filters.min_price);
    const curMax = props.filters.max_price == null ? null : Number(props.filters.max_price);
    return curMin === p.min && curMax === p.max;
};

/* ---------- Active count ---------- */

const activeCount = computed(
    () =>
        (props.filters.category ? 1 : 0) +
        props.filters.brand.length +
        (props.filters.min_price != null ? 1 : 0) +
        (props.filters.max_price != null ? 1 : 0)
);
</script>

<template>
    <aside class="space-y-6 text-background">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-lg">Filters</h2>
            <button
                v-if="activeCount"
                @click="emit('clear')"
                class="text-sm text-muted-foreground underline hover:text-background"
            >
                Clear ({{ activeCount }})
            </button>
        </div>

        <!-- Category -->
        <details open>
            <summary class="font-medium cursor-pointer py-2 select-none">Category</summary>
            <div class="mt-2 space-y-1 max-h-56 overflow-y-auto pr-1">
                <label
                    v-for="c in categories"
                    :key="c.id"
                    class="flex items-center gap-2 text-sm cursor-pointer text-background/80 hover:text-background"
                >
                    <input
                        type="radio"
                        name="category"
                        :checked="filters.category === c.slug"
                        @change="setCategory(c.slug)"
                        class="accent-primary"
                    />
                    {{ c.name }}
                </label>
                <label
                    v-if="filters.category"
                    class="flex items-center gap-2 text-sm cursor-pointer text-muted-foreground hover:text-background"
                >
                    <input
                        type="radio"
                        name="category"
                        :checked="!filters.category"
                        @change="filters.category = ''"
                        class="accent-primary"
                    />
                    All categories
                </label>
            </div>
        </details>

        <!-- Brand -->
        <details open>
            <summary class="font-medium cursor-pointer py-2 select-none">Brand</summary>
            <div class="mt-2 space-y-1 max-h-56 overflow-y-auto pr-1">
                <label
                    v-for="b in brands"
                    :key="b.id"
                    class="flex items-center gap-2 text-sm cursor-pointer text-background/80 hover:text-background"
                >
                    <input
                        type="checkbox"
                        :checked="filters.brand.includes(String(b.id))"
                        @change="toggleBrand(b.id)"
                        class="accent-primary"
                    />
                    {{ b.name }}
                </label>
                <p v-if="!brands.length" class="text-xs text-muted-foreground">No brands available</p>
            </div>
        </details>

        <!-- Price -->
        <details open>
            <summary class="font-medium cursor-pointer py-2 select-none">Price</summary>

            <div class="mt-2 flex flex-wrap gap-2">
                <button
                    v-for="(p, i) in presets"
                    :key="`${p.min}-${p.max}-${i}`"
                    type="button"
                    @click="applyPreset(p)"
                    :class="[
                        'px-2.5 py-1 rounded-full text-xs border transition',
                        isPresetActive(p)
                            ? 'bg-background text-foreground border-primary'
                            : 'bg-transparent text-background/80 border-border hover:border-ring hover:text-background'
                    ]"
                >
                    {{ p.label }}
                </button>
            </div>

            <div class="mt-3 flex items-center gap-2">
                <input
                    type="number"
                    v-model.number="minDisplay"
                    @change="onMinChange"
                    :min="priceRange.min"
                    :max="priceRange.max"
                    class="w-full rounded-md border border-input bg-background text-background px-2 py-1 text-sm placeholder:text-muted-foreground"
                />
                <span class="text-muted-foreground">–</span>
                <input
                    type="number"
                    v-model.number="maxDisplay"
                    @change="onMaxChange"
                    :min="priceRange.min"
                    :max="priceRange.max"
                    class="w-full rounded-md border border-input bg-background text-background px-2 py-1 text-sm placeholder:text-muted-foreground"
                />
            </div>
            <p class="text-xs text-muted-foreground mt-1">
                Range: {{ priceRange.min.toLocaleString() }} – {{ priceRange.max.toLocaleString() }}
            </p>
        </details>
    </aside>
</template>