
import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'

const STORAGE_KEY = 'ecommerce_cart'

function loadCart() {
    try {
        const data = localStorage.getItem(STORAGE_KEY)
        return data ? JSON.parse(data) : []
    } catch {
        return []
    }
}

export const useCartStore = defineStore('cart', () => {

    // Estado
    const items = ref(loadCart())
    const isDrawerOpen = ref(false)

    // Cantidad total de unidades
    const totalItems = computed(() => {
        return items.value.reduce(
            (total, item) => total + item.quantity,
            0
        )
    })

    // Subtotal informativo
    const subtotal = computed(() => {
        return items.value.reduce(
            (total, item) =>
                total + item.unit_price * item.quantity,
            0
        )
    })

    const isEmpty = computed(() => items.value.length === 0)

    // Identificador único por producto y variante
    function getItemKey(productId, variantId = null) {
        return `${productId}-${variantId ?? 'default'}`
    }

    // Agregar producto
    function addItem(product, quantity = 1) {

        if (quantity < 1) return

        const key = getItemKey(
            product.id,
            product.variant_id
        )

        const existingItem = items.value.find(item =>
            getItemKey(item.product_id, item.variant_id) === key
        )

        if (existingItem) {
            existingItem.quantity += quantity
        } else {
            items.value.push({
                product_id: product.id,
                variant_id: product.variant_id ?? null,
                name: product.name,
                slug: product.slug,
                image: product.image,
                sku: product.sku,
                unit_price: Number(product.price),
                quantity,
            })
        }

        openDrawer()
    }

    // Modificar cantidad
    function updateQuantity(productId, variantId, quantity) {

        const item = items.value.find(item =>
            getItemKey(item.product_id, item.variant_id) ===
            getItemKey(productId, variantId)
        )

        if (!item) return

        if (quantity <= 0) {
            removeItem(productId, variantId)
            return
        }

        item.quantity = quantity
    }

    // Eliminar producto
    function removeItem(productId, variantId = null) {

        items.value = items.value.filter(item =>
            getItemKey(item.product_id, item.variant_id) !==
            getItemKey(productId, variantId)
        )
    }

    // Vaciar carrito
    function clearCart() {
        items.value = []
    }

    // Panel lateral
    function openDrawer() {
        isDrawerOpen.value = true
    }

    function closeDrawer() {
        isDrawerOpen.value = false
    }

    // Persistencia local
    watch(
        items,
        (newItems) => {
            localStorage.setItem(
                STORAGE_KEY,
                JSON.stringify(newItems)
            )
        },
        { deep: true }
    )

    return {
        items,
        isDrawerOpen,
        totalItems,
        subtotal,
        isEmpty,
        addItem,
        updateQuantity,
        removeItem,
        clearCart,
        openDrawer,
        closeDrawer,
    }
})
