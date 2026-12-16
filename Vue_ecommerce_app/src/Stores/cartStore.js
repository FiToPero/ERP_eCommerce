
import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'
import { storeToRefs } from 'pinia';
import { useAuthStore } from '@/Stores/useAuthStore.js'

const STORAGE_KEY = 'ecommerce_cart_state'
const LEGACY_STORAGE_KEY = 'ecommerce_cart'
const API_URL = import.meta.env.VITE_API_URL

function loadCartState(isLoggedIn) {
    const saved = localStorage.getItem(STORAGE_KEY)
    const legacy = localStorage.getItem(LEGACY_STORAGE_KEY)
    const state = saved
        ? JSON.parse(saved)
        : { guest: !isLoggedIn && legacy ? JSON.parse(legacy) : [], pending: {} }

    state.guest = (state.guest ?? []).map(item => ({
        ...item,
        selected: Boolean(item.selected ?? true),
    }))
    localStorage.setItem(STORAGE_KEY, JSON.stringify(state))

    if (!saved && !isLoggedIn) {
        localStorage.removeItem(LEGACY_STORAGE_KEY)
    }

    return state
}

function stableJson(value) {
    if (Array.isArray(value)) return `[${value.map(stableJson).join(',')}]`
    if (value && typeof value === 'object') {
        return `{${Object.keys(value).sort().map(key => `${JSON.stringify(key)}:${stableJson(value[key])}`).join(',')}}`
    }
    return JSON.stringify(value)
}
    
export const useCartStore = defineStore('cart', () => {

    const authStore = useAuthStore()
    const { isLoggedIn, token } = storeToRefs(authStore)

    // Estado
    const cartState = loadCartState(isLoggedIn.value)
    const items = ref(isLoggedIn.value ? [] : cartState.guest)
    const checkoutItems = ref([])
    const isDrawerOpen = ref(false)
    const isSyncing = ref(false)
    const syncError = ref('')
    let activeCustomerId = null

    function saveCartState() {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(cartState))
    }

    function ensureCartReady() {
        if (isSyncing.value || syncError.value) {
            throw new Error('Primero se debe sincronizar el carrito.')
        }
    }

    async function syncCartAfterLogin(customerId = activeCustomerId) {
        if (isSyncing.value) return
        isSyncing.value = true
        syncError.value = ''
        const sessionToken = token.value
        const headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${sessionToken}`,
        }

        async function request(url, options = {}) {
            const response = await fetch(`${API_URL}${url}`, { ...options, headers })
            if (response.status === 401 && token.value === sessionToken) authStore.clearToken()
            if (!response.ok) throw new Error(`Error del servidor (${response.status}).`)
            return response.json()
        }

        try {
            if (!sessionToken) throw new Error('Se necesita una sesión activa.')
            if (!customerId) customerId = (await request('/auth/me')).id
            if (!customerId) throw new Error('No se pudo identificar al cliente.')
            if (token.value !== sessionToken) throw new Error('La sesión cambió durante la sincronización.')
            activeCustomerId = customerId

            const pending = new Map((cartState.pending[customerId] ?? []).map(item => [item.product_id, item]))
            for (const item of cartState.guest) pending.set(item.product_id, item)
            cartState.pending[customerId] = [...pending.values()]
            cartState.guest = []
            saveCartState()

            const serverCart = (await request('/products/cart')).cart
            let updated = false
            for (const item of cartState.pending[customerId]) {
                const serverItem = serverCart.find(server => server.product_id === item.product_id)
                const unchanged = serverItem
                    && serverItem.quantity === item.quantity
                    && Number(serverItem.unit_price) === Number(item.unit_price)
                    && Number(serverItem.discount) === Number(item.discount)
                    && stableJson(serverItem.options ?? null) === stableJson(item.options ?? null)
                if (!unchanged) {
                    await request('/products/addCart', {
                        method: 'POST',
                        body: JSON.stringify({
                            product_id: item.product_id,
                            quantity: item.quantity,
                            unit_price: item.unit_price,
                            discount: item.discount,
                            options: item.options ?? null,
                            mode: 'replace',
                            selected: item.selected ?? true,
                        }),
                    })
                    updated = true
                }
            }

            const finalCart = updated
                ? (await request('/products/cart')).cart
                : serverCart
            if (token.value !== sessionToken) throw new Error('La sesión cambió durante la sincronización.')
            const mappedItems = finalCart.map(item => {
                if (!item.product) throw new Error(`El producto ${item.product_id} ya no está disponible.`)
                return {
                    product_id: item.product_id,
                    name: item.product.name,
                    slug: item.product.slug,
                    sku: item.product.sku,
                    image: item.product.images,
                    quantity: item.quantity,
                    unit_price: item.unit_price,
                    discount: item.discount,
                    options: item.options,
                    selected: item.selected ?? true,
                }
            })
            delete cartState.pending[customerId]
            saveCartState()
            items.value = mappedItems
        } catch (error) {
            if (token.value === sessionToken) {
                syncError.value = `No se pudo sincronizar el carrito: ${error.message}`
            }
            throw error
        } finally {
            isSyncing.value = false
        }
    }

    watch(isLoggedIn, loggedIn => {
        activeCustomerId = null
        syncError.value = ''
        checkoutItems.value = []
        items.value = loggedIn ? [] : cartState.guest
    }, { flush: 'sync' })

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

    const selectedItems = computed(() => items.value.filter(item => item.selected))
    const selectedSubtotal = computed(() => selectedItems.value.reduce(
        (total, item) => total + item.unit_price * item.quantity,
        0,
    ))

    function isItemSelected(productId, variantId = null) {
        const item = items.value.find(item =>
            getItemKey(item.product_id, item.variant_id) === getItemKey(productId, variantId)
        )

        return Boolean(item?.selected)
    }

    async function setItemSelected(productId, variantId, isSelected) {
        const item = items.value.find(item =>
            getItemKey(item.product_id, item.variant_id) === getItemKey(productId, variantId)
        )

        if (item) {
            item.selected = isSelected
        }

        if (isLoggedIn.value && item) {
            await fetch(
                `${API_URL}/products/setItemSelected`,{
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token.value}`
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        selected: isSelected,
                    })
                }
            )
        }
    }

    // Agregar producto
    async function addItem(product, quantity = 1) {

        ensureCartReady()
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
                name: product.name,
                slug: product.slug,
                image: product.images,
                sku: product.sku,
                unit_price: product.product_web_ecommerce.sale_price ,
                discount: 0,
                quantity,
                options: product.options ?? null,
                selected: Boolean(product.selected ?? true),
            })
        }
        openDrawer()

        /// Save or Update cart on server if logged in
        if (isLoggedIn.value) {
            const addCartResponse = await fetch(
                `${API_URL}/products/addCart`,{
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token.value}`
                    },
                    body: JSON.stringify({
                        product_id: product.id,
                        unit_price: product.product_web_ecommerce.sale_price,
                        discount: 0,
                        quantity,
                        options: product.options ?? null,
                        selected: Boolean(product.selected ?? true),
                    })
                }
            )
            if (addCartResponse.status === 401) authStore.clearToken()
            if (!addCartResponse.ok) {
                throw new Error(`No se pudo guardar el carrito en el servidor (${addCartResponse.status}).`)
            }
        }
    }

    // Modificar cantidad
    async function updateQuantity(productId, variantId, quantity) {

        ensureCartReady()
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

        ///// Update cartItem on server if logged in
        if (isLoggedIn.value) {
            const addCartResponse = await fetch(
                `${API_URL}/products/updateCartQuantity`,{
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token.value}`
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        quantity: quantity
                    })
                }
            )
            if (addCartResponse.status === 401) authStore.clearToken()
            if (!addCartResponse.ok) {
                throw new Error(`No se pudo update Quantity el carrito en el servidor (${addCartResponse.status}).`)
            }
        }
    }

    // Eliminar producto
    async function removeItem(productId, variantId = null) {

        ensureCartReady()
        items.value = items.value.filter(item =>
            getItemKey(item.product_id, item.variant_id) !==
            getItemKey(productId, variantId)
        )

        ///// Delete cartItem on server if logged in
        if (isLoggedIn.value) {
            const addCartResponse = await fetch(
                `${API_URL}/products/deleteCartItem`,{
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token.value}`
                    },
                    body: JSON.stringify({
                        product_id: productId
                    })
                }
            )
            if (addCartResponse.status === 401) authStore.clearToken()
            if (!addCartResponse.ok) {
                throw new Error(`No se pudo eliminar el producto del carrito en el servidor (${addCartResponse.status}).`)
            }
        }
    }

    // Vaciar carrito
    async function clearCart() {
        ensureCartReady()
        items.value = []
        checkoutItems.value = []
        
        ///// Delete cartItem on server if logged in
        if (isLoggedIn.value) {
            const addCartResponse = await fetch(
                `${API_URL}/products/clearCart`,{
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token.value}`
                    }
                }
            )
            if (addCartResponse.status === 401) authStore.clearToken()
            if (!addCartResponse.ok) {
                throw new Error(`No se pudo Clear Cart el producto del carrito en el servidor (${addCartResponse.status}).`)
            }
        }
    }

    // Panel lateral
    function openDrawer() {
        isDrawerOpen.value = true
    }

    function closeDrawer() {
        isDrawerOpen.value = false
    }

    function setCheckoutItems(selectedItems) {
        checkoutItems.value = selectedItems.map(item => ({ ...item }))
    }

    // Persistencia local
    watch(
        items,
        (newItems) => {
            if (!isLoggedIn.value) {
                cartState.guest = newItems
                saveCartState()
            }
        },
        { deep: true, flush: 'sync' }
    )

    return {
        items,
        selectedItems,
        selectedSubtotal,
        checkoutItems,
        isDrawerOpen,
        isSyncing,
        syncError,
        totalItems,
        subtotal,
        isEmpty,
        addItem,
        updateQuantity,
        removeItem,
        clearCart,
        setCheckoutItems,
        isItemSelected,
        setItemSelected,
        openDrawer,
        closeDrawer,
        syncCartAfterLogin,
    }
})
