<script setup>
defineProps({
    confirmed: {
        type: Boolean,
        required: true,
    },
    hasItems: {
        type: Boolean,
        required: true,
    },
})

const emit = defineEmits(['return-to-summary'])
</script>

<template>
    <section
        v-if="confirmed"
        class="mx-auto my-6 max-w-lg rounded-2xl border border-gray-200 bg-white px-6 py-10 text-center shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:px-11"
        aria-live="polite"
    >
        <div class="mx-auto mb-5 grid size-14 place-items-center rounded-full bg-green-100 text-2xl text-green-800 dark:bg-green-950 dark:text-green-300">✓</div>
        <p class="mb-2 text-xs font-bold uppercase tracking-[0.16em] text-green-800 dark:text-green-300">¡Todo en orden!</p>
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Tu compra está confirmada</h1>
        <p class="mt-3 text-sm leading-6 text-gray-600 dark:text-gray-300">En breve recibirás el detalle y seguimiento en tu correo.</p>
        <div class="my-6 rounded-lg bg-gray-100 px-4 py-3 text-sm text-gray-600 dark:bg-gray-900 dark:text-gray-300">
            Pedido <strong class="text-gray-900 dark:text-gray-100">#ND-20481</strong>
        </div>
        <button
            class="w-full cursor-pointer rounded-lg bg-green-800 px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-green-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 dark:bg-green-700 dark:hover:bg-green-600"
            @click="emit('return-to-summary')"
        >
            Volver al resumen
        </button>
    </section>

    <section
        v-else-if="!hasItems"
        class="mx-auto my-6 max-w-lg rounded-2xl border border-gray-200 bg-white p-8 text-center shadow-sm dark:border-gray-700 dark:bg-gray-800"
    >
        <h1 class="text-xl font-bold">No hay productos seleccionados</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Vuelve al carrito y selecciona los productos que quieras comprar.</p>
        <RouterLink to="/cart" class="mt-5 inline-flex rounded-lg bg-green-800 px-5 py-3 text-sm font-semibold text-white hover:bg-green-900 dark:bg-green-700 dark:hover:bg-green-600">
            Volver al carrito
        </RouterLink>
    </section>
</template>
