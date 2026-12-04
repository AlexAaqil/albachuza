<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ProductCardSingleImage from '@/pages/storefront/components/ProductCardSingleImage.vue';
// import Brands from './Brands.vue';

interface Brand {
	id: number;
	name: string;
	image_url: string;
}

interface Props {
    brands: {
		data: Brand[];
	};
	new_arrivals: any[];
	most_popular: any[];
    search?: string;
};

defineProps<Props>();
</script>

<template>
    <div class="HomePage">
		<section class="Hero lg:h-[90dvh] flex justify-center items-center">
			<div class="container-fluid grid lg:grid-cols-12 gap-8">
				<div class="content lg:col-span-7 space-y-4">
					<h1 class="title font-bold text-l-text lg:text-xl-text uppercase">Walk with confidence. <br> Step in Style.</h1>
					<div class="actions mt-8 bg-amber-400 text-gray-900 font-extrabold py-4 px-8 inline-block rounded-sm">
						<Link href="/shop">View Collection</Link>
					</div>
				</div>

				<div class="image hidden lg:block lg:col-span-5 h-[30dvh] lg:h-full">
					<img src="/assets/images/air-force-sneaker-hero-image.png" alt="Air Force shoe hero image" class="object-contain">
				</div>
			</div>
		</section>

		<!-- <Brands :brands="brands.data"  /> -->

		<!-- <section class="Brands mb-15" v-if="brands.data.length > 2">
			<div class="container-fluid">
				<div class="brands-wrapper flex gap-16 justify-center overflow-x-auto">
					<div class="brand flex flex-col lg:justify-center items-center gap-2" v-for="brand in brands.data" v-bind:key="brand.id">
						<div class="image w-20 h-20 rounded-lg">
							<img :src="brand.image_url" :alt="brand.name" width="60" height="60" class="grayscale">
						</div>
						<span class="font-medium text-body-label-text text-muted-foreground">{{ brand.name }}</span>
					</div>
				</div>
			</div>
		</section> -->

		<section class="NewArrivals mb-15">
			<ProductGrid 
				v-if="new_arrivals?.length"
				title="New Arrivals" 
				:products="new_arrivals" 
				:columns="4"
				class="NewArrivals"
			/>
		</section>

		<!-- Products Grid -->
		<section class="MostPopular">
			<div class="container-fluid">
				<div class="products-wrapper grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
					<ProductCardSingleImage
						v-for="product in most_popular" 
						:key="product.id" 
						:product="product"
					/>
				</div>
			</div>
		</section>

		<section class="MoreButton my-15">
			<div class="container-fluid">
				<div class="action__btn flex justify-center items-center">
					<Link href="/shop" class="inline-block py-4 px-8 bg-amber-400 text-gray-900 font-extrabold rounded-sm">
						View Collection
					</Link>
				</div>
			</div>
		</section>
	</div>
</template>