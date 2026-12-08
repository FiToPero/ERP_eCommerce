import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useAuthStore = defineStore('auth', () => {
    const token = ref(localStorage.getItem('auth_token') ?? null)
    const expiresAt = ref(localStorage.getItem('auth_expires_at') ?? null)
    const now = ref(Date.now())
    let timer = null

    const isLoggedIn = computed(() => {
        if (!token.value) return false
        if (!expiresAt.value) return true
        return new Date(expiresAt.value).getTime() > now.value
    })

    function scheduleExpiry() {
        clearTimeout(timer)
        if (!expiresAt.value) return
        const ms = new Date(expiresAt.value).getTime() - Date.now()
        // setTimeout falla con valores mayores a ~24 días; aquí son 120 min
        timer = setTimeout(() => {
            now.value = Date.now()
            if (!isLoggedIn.value) clearToken()
        }, Math.max(ms, 0))
    }
    
    function setToken(newToken, newExpiresAt = null) {
        token.value = newToken
        expiresAt.value = newExpiresAt
        now.value = Date.now()
        localStorage.setItem('auth_token', newToken)
        if (newExpiresAt) {
            localStorage.setItem('auth_expires_at', newExpiresAt)
        } else {
            localStorage.removeItem('auth_expires_at')
        }
        scheduleExpiry()
    }

    function clearToken() {
        clearTimeout(timer)
        expiresAt.value = null
        token.value = null
        localStorage.removeItem('auth_token')
        localStorage.removeItem('auth_expires_at')
    }
    
    // Si la pestaña se abrió con un token ya vencido
    if (token.value && !isLoggedIn.value) { 
        clearToken()
    } else {scheduleExpiry()}

    return { token, isLoggedIn, setToken, clearToken }
})
