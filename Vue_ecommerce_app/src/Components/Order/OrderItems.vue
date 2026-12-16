<script setup>
import CartItem from '@/Components/Cart/CartItem.vue'

defineProps({
    items: {
        type: Array,
        required: true,
    },
    couponInput: {
        type: String,
        required: true,
    },
    appliedCoupon: {
        type: String,
        required: true,
    },
    couponMessage: {
        type: String,
        required: true,
    },
})

const emit = defineEmits([
    'update-coupon-input',
    'apply-coupon',
    'remove-coupon',
    'update-quantity',
    'remove-item',
])
</script>

<template>
    <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-5">
        <div class="mb-4 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="text-[10px] font-bold tracking-wide text-green-800 dark:text-green-300">01</span>
                <h2 class="text-base font-bold">Tu pedido</h2>
            </div>
            <span class="text-xs text-gray-500 dark:text-gray-400">{{ items.length }} productos</span>
        </div>

        <CartItem
            v-for="item in items"
            :key="`${item.product_id}-${item.variant_id ?? 'default'}`"
            :item="item"
            @update-quantity="emit('update-quantity', item.product_id, item.variant_id, $event)"
            @remove="emit('remove-item', item.product_id, item.variant_id)"
        />

        <div class="mt-4 border-t border-gray-200 pt-4 dark:border-gray-700">
            <div class="mb-3 flex items-center gap-2.5">
                <span class="grid size-7 place-items-center rounded-lg bg-green-100 font-bold text-green-800 dark:bg-green-950 dark:text-green-300">%</span>
                <div>
                    <strong class="block text-xs">¿Tienes un cupón?</strong>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400">Aplica tu descuento aquí</span>
                </div>
            </div>

            <div v-if="!appliedCoupon" class="flex gap-2">
                <input
                    :value="couponInput"
                    aria-label="Código de descuento"
                    placeholder="Código de descuento"
                    class="h-10 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 text-xs outline-none placeholder:text-gray-400 focus:border-green-700 focus:ring-1 focus:ring-green-700 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-green-500 dark:focus:ring-green-500"
                    @input="emit('update-coupon-input', $event.target.value)"
                    @keyup.enter="emit('apply-coupon')"
                >
                <button
                    type="button"
                    class="cursor-pointer rounded-lg border border-green-800 px-4 text-xs font-semibold text-green-900 transition-colors hover:bg-green-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 dark:border-green-600 dark:text-green-300 dark:hover:bg-green-950"
                    @click="emit('apply-coupon')"
                >
                    Aplicar
                </button>
            </div>

            <div v-else class="flex h-10 items-center justify-between rounded-lg bg-green-50 px-3 text-xs text-green-900 dark:bg-green-950 dark:text-green-200">
                <span>✓ &nbsp;{{ appliedCoupon }} aplicado</span>
                <button class="cursor-pointer font-semibold underline underline-offset-2" @click="emit('remove-coupon')">Quitar</button>
            </div>

            <p
                v-if="couponMessage"
                class="mt-2 text-xs"
                :class="appliedCoupon ? 'text-green-700 dark:text-green-300' : 'text-red-700 dark:text-red-300'"
            >
                {{ couponMessage }}
            </p>
        </div>
    </section>
</template>
