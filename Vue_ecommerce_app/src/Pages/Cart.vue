<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router'
import NavbarTopMenu from '@/Components/NavbarTopMenu.vue';
import { useCartStore } from '@/Stores/cartStore'
import CartItem from '@/Components/Cart/CartItem.vue'
import CartEmpty from '@/Components/Cart/CartEmpty.vue'
import CartSummary from '@/Components/Cart/CartSummary.vue'

const cart = useCartStore()
const router = useRouter()


///////////////////////////////////////////////////////////////////
function continuePurchase() {
    if (cart.selectedItems.length === 0) {
        return
    }

    cart.setCheckoutItems(cart.selectedItems)
    router.push({ name: 'Order' })
}

const API_URL = import.meta.env.VITE_API_URL
const categories = ref([]);

onMounted(async () => {
    const categoryResponse = await fetch(`${API_URL}/categories/ecommerce`);
    categories.value = await categoryResponse.json();
});

</script>

<template>
    <NavbarTopMenu :categories="categories" />

    <main class="min-h-screen bg-gray-100 dark:bg-gray-900 p-10">

        <h2 class="text-2xl text-gray-900 dark:text-gray-100 font-bold mb-4">
            Carrito de Compras
        </h2>

        <p class="text-gray-500 dark:text-gray-400 mb-8">
            Revisá tus productos antes de continuar.
        </p>

        <CartEmpty v-if="cart.isEmpty" />
        <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <section class="lg:col-span-2">

                <div class="border-b border-gray-200 dark:border-gray-700 pb-3 mb-2">
                    <span class="font-medium text-gray-900 dark:text-gray-100">
                        Productos ({{ cart.totalItems }})
                    </span>
                </div>

                <CartItem
                    v-for="item in cart.items"
                    :key="`${item.product_id}-${item.variant_id ?? 'default'}`"
                    :item="item"
                    selectable
                    :selected="cart.isItemSelected(item.product_id, item.variant_id)"
                    @selection-change="cart.setItemSelected(item.product_id, item.variant_id, $event)"
                    @update-quantity="cart.updateQuantity(item.product_id, item.variant_id, $event)"
                    @remove="cart.removeItem(item.product_id, item.variant_id)"
                />

                <div class="flex justify-between items-center mt-6">

                    <RouterLink
                        to="/"
                        class="text-sm underline text-gray-600 dark:text-gray-300"
                    >
                        Seguir comprando
                    </RouterLink>
                    <button
                        type="button"
                        @click="cart.clearCart()"
                        class="text-sm text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 cursor-pointer"
                    >
                        Vaciar carrito
                    </button>
                </div>

            </section>
            <aside>
                <div class="lg:sticky lg:top-24">
                    <CartSummary
                        :subtotal="cart.selectedSubtotal"
                        :items-to-checkout="cart.selectedItems"
                        @continue-purchase="continuePurchase"
                    />
                </div>
            </aside>

        </div>

    </main>


</template>
