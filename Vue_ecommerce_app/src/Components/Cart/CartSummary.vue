
<script setup>
defineProps({
    subtotal: {
        type: Number,
        required: true,
    },
})
    
const formatPrice = (price) => {
    return new Intl.NumberFormat('es-AR', {
        style: 'currency',
        currency: 'ARS',
    }).format(price)
}
</script>

<template>
    <div class="border border-gray-200 dark:border-gray-700 rounded-xl p-5 dark:text-gray-100">

        <h2 class="text-lg font-semibold mb-5">
            Resumen de compra
        </h2>

        <div class="flex justify-between text-sm mb-3">
            <span class="text-gray-500 dark:text-gray-400">Subtotal</span>
            <span>{{ formatPrice(subtotal) }}</span>
        </div>

        <div class="flex justify-between text-sm mb-4">
            <span class="text-gray-500 dark:text-gray-400">Envío</span>
            <span class="text-gray-500 dark:text-gray-400">A calcular</span>
        </div>

        <div class="border-t border-gray-200 dark:border-gray-700 pt-4 flex justify-between">
            <span class="font-semibold">Total estimado</span>
            <span class="text-xl font-bold">
                {{ formatPrice(subtotal) }}
            </span>
        </div>

        <button
            type="button"
            class="w-full mt-6 bg-black text-white rounded-lg py-3 font-medium hover:bg-gray-800 dark:bg-gray-100 dark:text-gray-900 dark:hover:bg-white"
        >
            Continuar con la compra
        </button>

        <p class="text-xs text-gray-500 dark:text-gray-400 text-center mt-3">
            Los gastos de envío y el importe definitivo
            se calcularán durante el checkout.
        </p>

    </div>
</template>
