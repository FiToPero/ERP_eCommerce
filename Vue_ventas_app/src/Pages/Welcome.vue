<script setup>
import { ref, onMounted } from 'vue';
import ProductCardHorizontal from '@/Components/ProductCardHorizontal.vue';
import ProductCardDetails from '@/Components/ProductCardDetails.vue';
import CartDrawer from '@/Components/Cart/CartDrawer.vue';
import Banner from '@/Components/Banner.vue';
import NavbarTopMenu from '@/Components/NavbarTopMenu.vue';
import { useCartStore } from '@/Stores/cartStore.js';


const API_URL = import.meta.env.VITE_API_URL
const products = ref([]);
const selectedProduct = ref(null);
const categories = ref([]);

const cartStore = useCartStore();
const addToCart = async (product, quantity) => {
    try {
        await cartStore.addItem(product, quantity);
    } catch (error) {
        console.error('Error al guardar el carrito:', error);
        alert('El producto se agregó al carrito local, pero no se pudo guardar en el servidor.');
    }
};

onMounted(async () => {
    const params = new URLSearchParams({ sitio: 'productWebVenta' });
    const productsResponse = await fetch(`${API_URL}/products/index?${params}`, {
        headers: {'Accept': 'application/json'}});
    products.value = await productsResponse.json();

    const categoryResponse = await fetch(`${API_URL}/categories/venta`);
    categories.value = await categoryResponse.json();
});

</script>

<template>
    <NavbarTopMenu :categories="categories" />

    <section class="min-h-screen bg-gray-100 dark:bg-gray-900 p-5">

        <!-- <Banner /> -->

        <div class="my-5 flex flex-wrap items-start justify-center gap-6">
            <ProductCardHorizontal
                v-for="product in products"
                :key="product.id"
                :product="product"
                @select="selectedProduct = $event"
            /> 

        </div>
        <div class="my-5 flex flex-wrap items-start justify-center gap-6">

        </div>
    </section>
    <ProductCardDetails
        v-if="selectedProduct"
        :product="selectedProduct"
        @close="selectedProduct = null"
        @add-to-cart="addToCart"

    />
 
    <CartDrawer />
</template>



 
