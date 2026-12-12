
<template>
    <div class="flex flex-col items-center justify-center py-16 text-center">

        <div class="bg-gray-100 dark:bg-gray-800 rounded-full p-6 mb-5">
            <svg
                class="w-12 h-12 text-gray-400"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.5"
                    d="M3 3h2l2.4 12.4a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 8H6"
                />
            </svg>
        </div>

        <h2 class="text-xl font-semibold text-gray-900 dark:text-gray-100">
            Tu carrito está vacío
        </h2>

        <p class="text-gray-500 dark:text-gray-400 mt-2">
            Todavía no agregaste productos a tu carrito.
        </p>

        <RouterLink
            to="/"
            class="mt-6 px-6 py-3 bg-black text-white rounded-lg hover:bg-gray-800 dark:bg-gray-100 dark:text-gray-900 dark:hover:bg-white"
        >
            Seguir comprando
        </RouterLink>

    </div>
</template>
