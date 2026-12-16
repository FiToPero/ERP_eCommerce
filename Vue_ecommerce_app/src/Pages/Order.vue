<script setup>
import { computed, onMounted, ref } from 'vue'
import NavbarTopMenu from '@/Components/NavbarTopMenu.vue'
import OrderAddress from '@/Components/Order/OrderAddress.vue'
import OrderItems from '@/Components/Order/OrderItems.vue'
import OrderPayment from '@/Components/Order/OrderPayment.vue'
import OrderProgress from '@/Components/Order/OrderProgress.vue'
import OrderState from '@/Components/Order/OrderState.vue'
import OrderSummary from '@/Components/Order/OrderSummary.vue'
import { useCartStore } from '@/Stores/cartStore'

const API_URL = import.meta.env.VITE_API_URL
const cart = useCartStore()
const items = ref(cart.checkoutItems.map(item => ({ ...item })))
const categories = ref([])
const address = ref({
    name: 'Sofía Martínez',
    street: 'Av. del Libertador 2450, 4° B',
    city: 'Palermo, CABA',
    phone: '+54 11 5555 0182',
})
const couponInput = ref('')
const appliedCoupon = ref('')
const couponMessage = ref('')
const confirmed = ref(false)

const subtotal = computed(() => items.value.reduce(
    (sum, item) => sum + item.unit_price * item.quantity,
    0,
))
const discount = computed(() => appliedCoupon.value === 'HOLA10'
    ? Math.round(subtotal.value * 0.1)
    : 0)
const shipping = computed(() => subtotal.value >= 80000 ? 0 : 4500)
const total = computed(() => subtotal.value - discount.value + shipping.value)

onMounted(async () => {
    const categoryResponse = await fetch(`${API_URL}/categories/ecommerce`)
    categories.value = await categoryResponse.json()
})

function applyCoupon() {
    const code = couponInput.value.trim().toUpperCase()

    if (code === 'HOLA10') {
        appliedCoupon.value = code
        couponInput.value = code
        couponMessage.value = '¡Listo! Tienes un 10% de descuento.'
        return
    }

    appliedCoupon.value = ''
    couponMessage.value = 'Ese código no es válido. Prueba con HOLA10.'
}

function removeCoupon() {
    appliedCoupon.value = ''
    couponInput.value = ''
    couponMessage.value = ''
}

function updateQuantity(productId, variantId, quantity) {
    const item = items.value.find(product =>
        product.product_id === productId && product.variant_id === variantId
    )

    if (item) {
        item.quantity = quantity
    }
}

function removeItem(productId, variantId) {
    items.value = items.value.filter(item =>
        item.product_id !== productId || item.variant_id !== variantId
    )
}

function saveAddress(updatedAddress) {
    address.value = { ...updatedAddress }
}
</script>

<template>
    <NavbarTopMenu :categories="categories" />

    <main class="min-h-screen bg-gray-100 px-4 pb-10 text-gray-900 dark:bg-gray-900 dark:text-gray-100 sm:px-7">
        <div class="mx-auto max-w-5xl">
            <OrderProgress />

            <OrderState
                v-if="confirmed || !items.length"
                :confirmed="confirmed"
                :has-items="items.length > 0"
                @return-to-summary="confirmed = false"
            />

            <template v-else>
                <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p class="mb-2 text-[10px] font-bold tracking-[0.16em] text-green-800 dark:text-green-300">UN ÚLTIMO PASO</p>
                        <h1 class="text-3xl font-bold tracking-tight">Confirma tu compra</h1>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Revisa que todo esté bien antes de finalizar.</p>
                    </div>
                    <div class="inline-flex w-fit items-center gap-2 rounded-full bg-green-100 px-4 py-2.5 text-xs font-semibold text-green-900 dark:bg-green-950 dark:text-green-200">
                        <span>✦</span>Llega entre el 18 y 20 de diciembre
                    </div>
                </div>

                <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(18rem,0.9fr)]">
                    <div class="grid gap-4">
                        <OrderItems
                            :items="items"
                            :coupon-input="couponInput"
                            :applied-coupon="appliedCoupon"
                            :coupon-message="couponMessage"
                            @coupon-input="couponInput = $event"
                            @apply-coupon="applyCoupon"
                            @remove-coupon="removeCoupon"
                            @update-quantity="updateQuantity"
                            @remove-item="removeItem"
                        />
                        <OrderAddress :address="address" @save="saveAddress" />
                        <OrderPayment />
                    </div>

                    <OrderSummary
                        :subtotal="subtotal"
                        :discount="discount"
                        :shipping="shipping"
                        :total="total"
                        :applied-coupon="appliedCoupon"
                        @confirm-purchase="confirmed = true"
                    />
                </div>

                <footer class="flex flex-col gap-2 px-1 pt-6 text-center text-[11px] text-gray-500 dark:text-gray-400 sm:flex-row sm:justify-between sm:text-left">
                    <span>¿Necesitas ayuda? <a class="text-green-800 dark:text-green-300" href="mailto:hola@nido.com">Estamos para ayudarte</a></span>
                    <span>© 2024 Nido · Hecho con cuidado</span>
                </footer>
            </template>
        </div>
    </main>
</template>
