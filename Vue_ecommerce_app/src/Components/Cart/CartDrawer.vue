
<script setup>
import { useRouter } from 'vue-router'
import { useCartStore } from '@/Stores/cartStore.js'
import CartItem from './CartItem.vue'
import CartEmpty from './CartEmpty.vue'
import CartSummary from './CartSummary.vue'

const cart = useCartStore()
const router = useRouter()

function continuePurchase() {
    if (cart.selectedItems.length === 0) {
        return
    }

    cart.setCheckoutItems(cart.selectedItems)
    cart.closeDrawer()
    router.push({ name: 'Order' })
}
</script>

<template>
    <Teleport to="body">

        <Transition name="fade">

            <div
                v-if="cart.isDrawerOpen"
                class="fixed inset-0 bg-black/40 z-50"
                @click="cart.closeDrawer()"
            >

                <Transition name="slide">

                    <aside
                        v-if="cart.isDrawerOpen"
                        @click.stop
                        class="absolute right-0 top-0 h-full w-full sm:max-w-md bg-white dark:bg-gray-900 dark:text-gray-100 shadow-xl flex flex-col"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Carrito de compras"
                    >

                        <!-- Header -->
                        <div class="flex justify-between items-center p-5 border-b dark:border-gray-700">

                            <h2 class="text-lg font-semibold">
                                Mi carrito
                                <span class="text-gray-400 text-sm">
                                    ({{ cart.totalItems }})
                                </span>
                            </h2>

                            <button
                                @click="cart.closeDrawer()"
                                class="text-gray-500 hover:text-black dark:text-gray-400 dark:hover:text-white text-2xl"
                                aria-label="Cerrar carrito"
                            >
                                &times;
                            </button>

                        </div>

                        <!-- Productos -->
                        <div class="flex-1 overflow-y-auto px-5">

                            <CartEmpty v-if="cart.isEmpty" />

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

                        </div>

                        <!-- Footer -->
                        <div
                            v-if="!cart.isEmpty"
                            class="border-t dark:border-gray-700 p-5"
                        >

                            <CartSummary
                                :subtotal="cart.selectedSubtotal"
                                :items-to-checkout="cart.selectedItems"
                                @continue-purchase="continuePurchase"
                            />

                            <RouterLink
                                to="/cart"
                                @click="cart.closeDrawer()"
                                class="block text-center mt-4 text-sm underline text-gray-600 dark:text-gray-300"
                            >
                                Ver carrito completo
                            </RouterLink>

                        </div>

                    </aside>

                </Transition>

            </div>

        </Transition>

    </Teleport>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.25s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.slide-enter-active,
.slide-leave-active {
    transition: transform 0.3s ease;
}

.slide-enter-from,
.slide-leave-to {
    transform: translateX(100%);
}
</style>
