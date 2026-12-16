<script setup>
import { ref } from 'vue'

const props = defineProps({
    address: {
        type: Object,
        required: true,
    },
})

const emit = defineEmits(['save'])

const editing = ref(false)
const draftAddress = ref({ ...props.address })

function toggleEditing() {
    draftAddress.value = { ...props.address }
    editing.value = !editing.value
}

function saveAddress() {
    emit('save', { ...draftAddress.value })
    editing.value = false
}
</script>

<template>
    <section class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-5">
        <div class="mb-4 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="text-[10px] font-bold tracking-wide text-green-800 dark:text-green-300">02</span>
                <h2 class="text-base font-bold">Dirección de envío</h2>
            </div>
            <button
                class="cursor-pointer text-xs font-semibold text-green-800 hover:text-green-950 dark:text-green-300 dark:hover:text-green-200"
                @click="toggleEditing"
            >
                {{ editing ? 'Cancelar' : 'Editar' }}
            </button>
        </div>

        <div v-if="!editing" class="flex items-start gap-3">
            <div class="grid size-9 shrink-0 place-items-center rounded-lg bg-green-100 text-lg text-green-800 dark:bg-green-950 dark:text-green-300">⌖</div>
            <div class="grid gap-1 text-xs">
                <strong>{{ address.name }}</strong>
                <span class="text-gray-600 dark:text-gray-400">{{ address.street }}</span>
                <span class="text-gray-600 dark:text-gray-400">{{ address.city }}</span>
                <span class="text-gray-600 dark:text-gray-400">{{ address.phone }}</span>
            </div>
            <span class="ml-auto rounded-md bg-green-100 px-2 py-1 text-[10px] text-green-900 dark:bg-green-950 dark:text-green-200">Principal</span>
        </div>

        <form v-else class="grid gap-2 sm:grid-cols-2" @submit.prevent="saveAddress">
            <input v-model="draftAddress.name" aria-label="Nombre" class="h-10 rounded-lg border border-gray-300 bg-white px-3 text-xs outline-none focus:border-green-700 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
            <input v-model="draftAddress.street" aria-label="Dirección" class="h-10 rounded-lg border border-gray-300 bg-white px-3 text-xs outline-none focus:border-green-700 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
            <input v-model="draftAddress.city" aria-label="Ciudad" class="h-10 rounded-lg border border-gray-300 bg-white px-3 text-xs outline-none focus:border-green-700 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
            <input v-model="draftAddress.phone" aria-label="Teléfono" class="h-10 rounded-lg border border-gray-300 bg-white px-3 text-xs outline-none focus:border-green-700 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
            <button class="w-fit cursor-pointer rounded-lg border border-green-800 px-4 py-2 text-xs font-semibold text-green-900 hover:bg-green-50 dark:border-green-600 dark:text-green-300 dark:hover:bg-green-950 sm:col-span-2" type="submit">Guardar dirección</button>
        </form>

        <div class="mt-4 border-t border-gray-200 pt-3 text-xs text-gray-600 dark:border-gray-700 dark:text-gray-400">
            <span class="mr-1.5">🚚</span>Envío estándar · Gratis en esta compra
        </div>
    </section>
</template>
