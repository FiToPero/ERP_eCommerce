
<script setup>
import CartQuantity from './CartQuantity.vue'

defineProps({
    item: {
        type: Object,
        required: true,
    },
})

const emit = defineEmits([
    'update-quantity',
    'remove',
])

const formatPrice = (price) => {
    return new Intl.NumberFormat('es-AR', {
        style: 'currency',
        currency: 'ARS',
        maximumFractionDigits: 2,
    }).format(price)
}
</script>

<template>
    <div class="flex gap-4 py-4 border-b border-gray-200 dark:border-gray-700">

        <img
            v-if="item.image?.[0]?.url"
            :src="item.image?.[0]?.url"
            :alt="item.image?.[0]?.alt_text || item.name"
            class="w-20 h-20 object-cover rounded-lg bg-gray-100 dark:bg-gray-800"
        />

        <div class="flex-1 min-w-0">

            <div class="flex justify-between gap-2">

                <div>
                    <h3 class="font-medium text-gray-900 dark:text-gray-100">
                        {{ item.name }}
                    </h3>

                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        SKU: {{ item.sku }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="emit('remove')"
                    class="text-gray-400 hover:text-red-600 dark:hover:text-red-400 cursor-pointer"
                    aria-label="Eliminar producto"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="w-5 h-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.8"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M6 7h12m-10 0 1 13h6l1-13M9 7V4h6v3"
                        />
                    </svg>
                </button>

            </div>

            <div class="flex justify-between items-center mt-4">

                <CartQuantity
                    :model-value="item.quantity"
                    @update:model-value="emit('update-quantity', $event)"
                />

                <div class="text-right">
                    <p class="font-semibold text-gray-900 dark:text-gray-100">
                        {{ formatPrice(item.unit_price * item.quantity) }}
                    </p>

                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ formatPrice(item.unit_price) }} c/u
                    </p>
                </div>

            </div>

        </div>

    </div>
</template>
