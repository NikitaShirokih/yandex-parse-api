import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/api/index.js';

export const useAuthStore = defineStore('auth', () => {
    const token = ref(localStorage.getItem('auth_token') || null);
    const user  = ref(null);

    const isAuthenticated = computed(() => !!token.value);

    async function login(email, password) {
        const { data } = await api.post('/login', { email, password });
        token.value = data.token;
        localStorage.setItem('auth_token', data.token);
    }

    function logout() {
        token.value = null;
        user.value  = null;
        localStorage.removeItem('auth_token');
    }

    return { token, user, isAuthenticated, login, logout };
});
