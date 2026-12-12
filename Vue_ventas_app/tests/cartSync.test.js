import { after, before, beforeEach, test } from 'node:test'
import assert from 'node:assert/strict'
import { createServer } from 'vite'
import { createPinia, setActivePinia } from 'pinia'
import { resolve } from 'node:path'

let server
let useCartStore
let useAuthStore
let storage

const guest = (id, quantity) => ({
    product_id: id, quantity, unit_price: 10, discount: 0, options: null,
    name: `Product ${id}`, slug: `product-${id}`, sku: `SKU-${id}`, image: [],
})
const serverItem = (id, quantity) => ({
    product_id: id, quantity, unit_price: '10.00', discount: '0.00', options: null,
    product: { id, name: `Product ${id}`, slug: `product-${id}`, sku: `SKU-${id}`, images: [] },
})
const response = data => ({ ok: true, status: 200, json: async () => data })

before(async () => {
    server = await createServer({
        configFile: false,
        resolve: { alias: { '@': resolve('src') } },
        optimizeDeps: { noDiscovery: true },
        server: { middlewareMode: true, watch: null },
        appType: 'custom',
    })
    ;({ useCartStore } = await server.ssrLoadModule('/src/Stores/cartStore.js'))
    ;({ useAuthStore } = await server.ssrLoadModule('/src/Stores/useAuthStore.js'))
})

after(async () => {
    await server.close()
})

beforeEach(() => {
    storage = new Map()
    globalThis.localStorage = {
        getItem: key => storage.get(key) ?? null,
        setItem: (key, value) => storage.set(key, String(value)),
        removeItem: key => storage.delete(key),
    }
    setActivePinia(createPinia())
})

test('guest items replace matching quantities, add missing items and retain server-only items', async () => {
    storage.set('ecommerce_cart', JSON.stringify([guest(1, 3), guest(2, 4), guest(3, 5)]))
    const cart = useCartStore()
    const auth = useAuthStore()
    const db = [serverItem(1, 8), serverItem(3, 5), serverItem(4, 6)]
    const posts = []
    globalThis.fetch = async (url, options = {}) => {
        if (url.endsWith('/products/cart')) return response({ cart: structuredClone(db) })
        const payload = JSON.parse(options.body)
        posts.push(payload)
        const existing = db.find(item => item.product_id === payload.product_id)
        if (existing) existing.quantity = payload.quantity
        else db.push(serverItem(payload.product_id, payload.quantity))
        return response({ item: existing })
    }

    auth.setToken('token')
    await cart.syncCartAfterLogin(10)

    assert.deepEqual(posts.map(item => [item.product_id, item.quantity, item.mode]), [
        [1, 3, 'replace'], [2, 4, 'replace'],
    ])
    assert.deepEqual(cart.items.map(item => [item.product_id, item.quantity]), [[1, 3], [3, 5], [4, 6], [2, 4]])
    assert.deepEqual(JSON.parse(storage.get('ecommerce_cart_state')), { guest: [], pending: {} })
    auth.clearToken()
    assert.deepEqual(cart.items, [])
})

test('a lost response remains pending for its customer and can be retried without summing', async () => {
    storage.set('ecommerce_cart', JSON.stringify([guest(1, 3)]))
    const cart = useCartStore()
    const auth = useAuthStore()
    let quantity = 8
    let fail = true
    globalThis.fetch = async (url, options = {}) => {
        if (url.endsWith('/products/cart')) return response({ cart: [serverItem(1, quantity)] })
        quantity = JSON.parse(options.body).quantity
        if (fail) throw new Error('Connection lost')
        return response({ item: serverItem(1, quantity) })
    }
    auth.setToken('first')
    await assert.rejects(cart.syncCartAfterLogin(10), /Connection lost/)
    assert.equal(quantity, 3)
    auth.clearToken()
    assert.deepEqual(cart.items, [])

    auth.setToken('second')
    await cart.syncCartAfterLogin(20)
    assert.deepEqual(JSON.parse(storage.get('ecommerce_cart_state')).pending['10'], [guest(1, 3)])
    auth.clearToken()

    fail = false
    auth.setToken('first-again')
    await cart.syncCartAfterLogin(10)
    assert.equal(cart.items[0].quantity, 3)
    assert.deepEqual(JSON.parse(storage.get('ecommerce_cart_state')).pending, {})
})

test('a restored session resumes its own pending items and skips already synchronized values', async () => {
    storage.set('auth_token', 'restored')
    storage.set('ecommerce_cart_state', JSON.stringify({
        guest: [],
        pending: { 10: [guest(1, 3)] },
    }))
    const calls = []
    globalThis.fetch = async (url, options = {}) => {
        calls.push([url, options.method ?? 'GET'])
        if (url.endsWith('/auth/me')) return response({ id: 10 })
        if (url.endsWith('/products/cart')) return response({ cart: [serverItem(1, 3)] })
        throw new Error('An unchanged item must not be sent again')
    }

    const cart = useCartStore()
    await cart.syncCartAfterLogin()

    assert.equal(cart.items[0].quantity, 3)
    assert.equal(calls.length, 2)
    assert.deepEqual(JSON.parse(storage.get('ecommerce_cart_state')).pending, {})
})
