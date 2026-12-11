
<script setup>
const props = defineProps({
    modelValue: {
        type: Number,
        required: true,
    },
    min: {
        type: Number,
        default: 1,
    },
})

const emit = defineEmits(['update:modelValue'])

function decrease() {
    if (props.modelValue > props.min) {
        emit('update:modelValue', props.modelValue - 1)
    }
}

function increase() {
    emit('update:modelValue', props.modelValue + 1)
}
</script>

<template>
    <div class="inline-flex items-center border border-gray-300 dark:border-gray-600 rounded-lg dark:text-gray-100">

        <button
            type="button"
            @click="decrease"
            :disabled="modelValue <= min"
            class="px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-700 disabled:opacity-40"
        >
            −
        </button>

        <span class="min-w-10 text-center text-sm font-medium">
            {{ modelValue }}
        </span>

        <button
            type="button"
            @click="increase"
            class="px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-700"
        >
            +
        </button>

    </div>
</template>
