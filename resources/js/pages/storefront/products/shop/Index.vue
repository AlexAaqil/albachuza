<script setup lang="ts">
import { ref, computed } from 'vue';
import Input from '@/components/ui/input/Input.vue';
import Pagination from '@/components/custom/Pagination.vue';
import ProductCardSingleImage from '../../components/ProductCardSingleImage.vue';
import Categories from './Categories.vue';
import ShopFilters from './ShopFilters.vue';
import { useShopFilters } from '@/composables/useShopFilters';
import type { Product } from '@/types/product';

interface Category    { id: number; name: string; slug: string; }
interface Brand       { id: number; name: string; slug: string; }
interface PriceBucket { label: string; min: number | null; max: number | null; }

interface Props {
    products: {
        data: Product[];
        links: any[];
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            from: number;
            to: number;
            links: any[];
        };
    };
    product_categories: Category[];
    brands: Brand[];
    price_range: { min: number; max: number };
    price_buckets: PriceBucket[];
    filters: {
        search?: string;
        category?: string;
        brand?: string[];
        min_price?: number | null;
        max_price?: number | null;
    };
}

const props = defineProps<Props>();

const { filters, clear, activeCount, hasActiveFilters } = useShopFilters(props.filters);

const showMobileFilters = ref(false);

const handleCategorySelect = (slug: string) => {
    filters.category = slug || '';
};

const getDisplayRange = computed(() => ({
    start: props.products.meta.from ?? 0,
    end:   props.products.meta.to ?? 0,
    total: props.products.meta.total,
}));

const selectedCategoryName = computed(
    () => props.product_categories.find((c) => c.slug === filters.category)?.name ?? ''
);

const selectedBrandNames = computed(() =>
    props.brands
        .filter((b) => filters.brand.includes(String(b.id)))
        .map((b) => b.name)
);
</script>

<template>
    <div class="container-fluid">
        <!-- Search -->
        <div class="search lg:w-[30dvw] lg:mx-auto py-2 mb-4 lg:mb-8">
            <Input
                v-model="filters.search"
                type="text"
                placeholder="Search products by name..."
                class="rounded-full px-6 py-6"
            />
        </div>

        <!-- Active filter chips -->
        <!-- <div v-if="hasActiveFilters" class="container-fluid mb-4">
            <div class="flex items-center gap-3 flex-wrap">
                <span class="text-sm text-gray-600">Active filters:</span>

                <span
                    v-if="selectedCategoryName"
                    class="inline-flex items-center gap-1 bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm"
                >
                    {{ selectedCategoryName }}
                    <button @click="filters.category = ''" class="ml-1 hover:text-blue-600">×</button>
                </span>

                <span
                    v-for="(name, i) in selectedBrandNames"
                    :key="name"
                    class="inline-flex items-center gap-1 bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm"
                >
                    {{ name }}
                    <button @click="filters.brand.splice(i, 1)" class="ml-1 hover:text-blue-600">×</button>
                </span>

                <span
                    v-if="filters.min_price != null || filters.max_price != null"
                    class="inline-flex items-center gap-1 bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm"
                >
                    Price: {{ filters.min_price ?? price_range.min }}–{{ filters.max_price ?? price_range.max }}
                    <button
                        @click="filters.min_price = null; filters.max_price = null"
                        class="ml-1 hover:text-blue-600"
                    >×</button>
                </span>

                <button @click="clear" class="text-sm text-gray-500 hover:text-gray-700 underline">
                    Clear all
                </button>
            </div>
        </div> -->

        <!-- Category bar -->
        <!-- <Categories
            :categories="product_categories"
            :selected-category="filters.category"
            @select-category="handleCategorySelect"
        /> -->

        <!-- Layout -->
        <div class="flex gap-8 pb-16">
            <div class="hidden lg:block w-64 shrink-0">
                <ShopFilters
                    :categories="product_categories"
                    :brands="brands"
                    :price-range="price_range"
                    :price_buckets="price_buckets"
                    :filters="filters"
                    @clear="clear"
                />
            </div>

            <div class="flex-1 min-w-0">
                <div class="lg:hidden mb-4">
                    <button
                        @click="showMobileFilters = true"
                        class="px-4 py-2 border rounded-md text-sm inline-flex items-center gap-2"
                    >
                        Filters
                        <span
                            v-if="activeCount"
                            class="bg-gray-900 text-white text-xs rounded-full px-1.5"
                        >{{ activeCount }}</span>
                    </button>
                </div>

                <div v-if="products.data.length > 0" class="text-sm text-gray-500 mb-4">
                    Showing {{ getDisplayRange.start }} to {{ getDisplayRange.end }}
                    of {{ getDisplayRange.total }} shoes
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
                    <ProductCardSingleImage
                        v-for="product in products.data"
                        :key="product.id"
                        :product="product"
                    />
                </div>

                <div v-if="products.data.length === 0" class="text-center py-16">
                    <div class="text-gray-400 text-6xl mb-4">📦</div>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No products found</h3>
                    <p class="text-gray-400">Try adjusting your search or filters.</p>
                </div>

                <Pagination :meta="products.meta" />
            </div>
        </div>

        <!-- Mobile slide-over -->
        <Teleport to="body">
            <div v-if="showMobileFilters" class="fixed inset-0 z-60 flex lg:hidden">
                <div class="absolute inset-0 bg-black/40" @click="showMobileFilters = false" />
                <div class="relative ml-auto w-80 max-w-full h-full bg-foreground dark:bg-white p-4 overflow-y-auto">
                    <button class="mb-4 text-sm underline text-background" @click="showMobileFilters = false">
                        Close
                    </button>
                    <ShopFilters
                        :categories="product_categories"
                        :brands="brands"
                        :price-range="price_range"
                        :price_buckets="price_buckets"
                        :filters="filters"
                        @clear="clear"
                    />
                </div>
            </div>
        </Teleport>
    </div>
</template>