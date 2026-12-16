<script setup>
defineProps({
    subtotal: {
        type: Number,
        required: true,
    },
    discount: {
        type: Number,
        required: true,
    },
    shipping: {
        type: Number,
        required: true,
    },
    total: {
        type: Number,
        required: true,
    },
    appliedCoupon: {
        type: String,
        required: true,
    },
})

const emit = defineEmits(['confirm-purchase'])

function formatPrice(value) {
    return new Intl.NumberFormat('es-AR', {
        style: 'currency',
        currency: 'ARS',
        maximumFractionDigits: 0,
    }).format(value)
}
</script>

<template>
    <aside class="order-last rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:sticky lg:top-5">
        <div class="flex items-center justify-between border-b border-gray-200 pb-4 dark:border-gray-700">
            <h2 class="text-base font-bold">Resumen</h2>
            <span class="text-[10px] text-gray-500 dark:text-gray-400">Pedido #ND-20481</span>
        </div>

        <div class="grid gap-3 border-b border-gray-200 py-4 text-xs dark:border-gray-700">
            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                <span>Subtotal</span>
                <span class="text-gray-900 dark:text-gray-100">{{ formatPrice(subtotal) }}</span>
            </div>
            <div v-if="discount" class="flex justify-between text-green-800 dark:text-green-300">
                <span>Descuento ({{ appliedCoupon }})</span>
                <span>− {{ formatPrice(discount) }}</span>
            </div>
            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                <span>Envío</span>
                <span class="font-semibold text-green-800 dark:text-green-300">{{ shipping ? formatPrice(shipping) : 'Gratis' }}</span>
            </div>
        </div>

        <div class="grid grid-cols-[1fr_auto] items-center py-4">
            <span class="text-sm font-semibold">Total a pagar</span>
            <strong class="text-xl font-bold tracking-tight">{{ formatPrice(total) }}</strong>
            <small class="col-span-2 mt-1 text-right text-[10px] text-gray-500 dark:text-gray-400">Impuestos incluidos</small>
        </div>

        <button
            class="w-full cursor-pointer rounded-lg bg-green-800 px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-green-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 dark:bg-green-700 dark:hover:bg-green-600"
            @click="emit('confirm-purchase')"
        >
            Confirmar compra <span class="ml-2 text-base">→</span>
        </button>

        <p class="mt-3 text-center text-[10px] leading-5 text-gray-500 dark:text-gray-400">
            Al confirmar, aceptas nuestros
            <a class="text-green-800 underline underline-offset-2 dark:text-green-300" href="#">términos y condiciones</a>.
        </p>

        <div class="mt-4 flex items-center gap-3 border-t border-gray-200 pt-4 dark:border-gray-700">
            <span class="grid size-9 place-items-center rounded-lg bg-green-100 text-lg text-green-800 dark:bg-green-950 dark:text-green-300">♡</span>
            <div class="grid gap-1 text-xs">
                <strong>Compra con tranquilidad</strong>
                <span class="text-[11px] text-gray-500 dark:text-gray-400">Devoluciones simples durante 30 días.</span>
            </div>
        </div>
    </aside>
</template>
