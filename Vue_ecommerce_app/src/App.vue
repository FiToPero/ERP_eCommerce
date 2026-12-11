<script setup>
import { onMounted } from 'vue'
import { RouterView, useRouter } from 'vue-router'
import { useAuthStore } from '@/Stores/useAuthStore'
import { useCartStore } from '@/Stores/cartStore'

const auth = useAuthStore()
const cart = useCartStore()
const router = useRouter()

async function syncCart() {
  try {
    await cart.syncCartAfterLogin()
    if (router.currentRoute.value.path === '/login') await router.push('/')
  } catch (error) {
    console.error('Error al sincronizar el carrito:', error)
  }
}

async function logout() {
  try {
    const response = await fetch(`${import.meta.env.VITE_API_URL}/auth/logout`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${auth.token}`, 'Accept': 'application/json' },
    })
    if (!response.ok) throw new Error(`Error del servidor (${response.status}).`)
  } catch (error) {
    console.error('Error al cerrar la sesión en el servidor:', error)
    window.alert('No se pudo cerrar la sesión en el servidor. Se cerrará la sesión local.')
  } finally {
    auth.clearToken()
  }
}

onMounted(() => {
  if (auth.isLoggedIn) syncCart()
})
</script>

<template>
  <RouterView />
  <div v-if="auth.isLoggedIn && (cart.isSyncing || cart.syncError)"
       class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 p-4">
    <div class="rounded-lg bg-white p-6 text-gray-900 shadow-xl" role="status">
      <p v-if="cart.isSyncing">Sincronizando carrito...</p>
      <template v-else>
        <p role="alert">{{ cart.syncError }}</p>
        <button type="button" class="mt-4 mr-4 underline" @click="syncCart">Reintentar</button>
        <button type="button" class="mt-4 underline" @click="logout">Cerrar sesión</button>
      </template>
    </div>
  </div>
</template>

<style scoped>

</style>
