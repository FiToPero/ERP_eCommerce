<script setup>
import { ref } from 'vue'

const paymentMethod = ref('card')
</script>

<template>
    <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-5">
        <div class="mb-4 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="text-[10px] font-bold tracking-wide text-green-800 dark:text-green-300">03</span>
                <h2 class="text-base font-bold">Método de pago</h2>
            </div>
            <button class="cursor-pointer text-xs font-semibold text-green-800 hover:text-green-950 dark:text-green-300 dark:hover:text-green-200">Cambiar</button>
        </div>

        <label
            class="mt-2 flex cursor-pointer items-center gap-3 rounded-lg border p-3 transition-colors"
            :class="paymentMethod === 'card' ? 'border-green-700 bg-green-50 dark:border-green-600 dark:bg-green-950/40' : 'border-gray-200 dark:border-gray-700'"
        >
            <input v-model="paymentMethod" class="accent-green-800" type="radio" value="card">
            <span class="text-green-800 dark:text-green-300">▰</span>
            <span class="grid gap-1 text-xs">
                <strong>Tarjeta de crédito o débito</strong>
                <span class="text-gray-500 dark:text-gray-400">Visa terminada en 4829</span>
            </span>
            <span class="ml-auto text-xs font-bold italic text-blue-900 dark:text-blue-300">VISA</span>
        </label>

        <label
            class="mt-2 flex cursor-pointer items-center gap-3 rounded-lg border p-3 transition-colors"
            :class="paymentMethod === 'transfer' ? 'border-green-700 bg-green-50 dark:border-green-600 dark:bg-green-950/40' : 'border-gray-200 dark:border-gray-700'"
        >
            <input v-model="paymentMethod" class="accent-green-800" type="radio" value="transfer">
            <span class="text-lg text-green-800 dark:text-green-300">⇄</span>
            <span class="grid gap-1 text-xs">
                <strong>Transferencia bancaria</strong>
                <span class="text-gray-500 dark:text-gray-400">Recibirás los datos al confirmar</span>
            </span>
        </label>

        <div class="pt-4 text-center text-[11px] text-gray-500 dark:text-gray-400">
            <span class="mr-1 text-green-700 dark:text-green-300">♧</span>Tus datos están protegidos y encriptados
        </div>
    </section>
</template>
