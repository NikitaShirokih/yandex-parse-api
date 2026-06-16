<template>
    <div class="min-h-screen bg-gray-100">
        <!-- Navbar -->
        <nav class="bg-white shadow-sm px-6 py-4 flex items-center justify-between">
            <h1 class="text-xl font-semibold text-gray-800">Настройки</h1>
            <div class="flex items-center gap-4">
                <router-link to="/dashboard" class="text-sm text-blue-600 hover:underline">← Дашборд</router-link>
                <button @click="handleLogout" class="text-sm text-red-500 hover:underline">Выйти</button>
            </div>
        </nav>

        <div class="max-w-2xl mx-auto px-4 py-8 space-y-6">

            <!-- Добавить организацию -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-700 mb-4">Добавить организацию</h2>

                <form @submit.prevent="addOrganization" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Название</label>
                        <input
                            v-model="form.name"
                            type="text"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="Кофейня на Ленина"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Ссылка на Яндекс.Картах <span class="text-red-500">*</span></label>
                        <input
                            v-model="form.url"
                            type="url"
                            required
                            class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="https://yandex.ru/maps/org/..."
                        />
                    </div>

                    <p v-if="addError" class="text-red-500 text-sm">{{ addError }}</p>
                    <p v-if="addSuccess" class="text-green-500 text-sm">Организация добавлена!</p>

                    <button
                        type="submit"
                        :disabled="addLoading"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 rounded-lg transition disabled:opacity-50"
                    >
                        {{ addLoading ? 'Сохранение...' : 'Добавить' }}
                    </button>
                </form>
            </div>

            <!-- Список организаций -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-700 mb-4">Мои организации</h2>

                <div v-if="loading" class="text-gray-400 text-sm">Загрузка...</div>
                <div v-else-if="organizations.length === 0" class="text-gray-400 text-sm">Организаций пока нет.</div>
                <div v-else class="space-y-3">
                    <div
                        v-for="org in organizations"
                        :key="org.id"
                        class="flex items-center justify-between border border-gray-200 rounded-xl px-4 py-3"
                    >
                        <div class="overflow-hidden">
                            <p class="font-medium text-gray-800">{{ org.name || '—' }}</p>
                            <a
                                :href="org.url"
                                target="_blank"
                                class="text-xs text-blue-500 hover:underline truncate block max-w-xs"
                            >{{ org.url }}</a>
                        </div>
                        <button
                            @click="deleteOrganization(org.id)"
                            class="text-sm text-red-500 hover:text-red-700 transition ml-4 shrink-0"
                        >
                            Удалить
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';
import api from '@/api/index.js';

const router = useRouter();
const auth   = useAuthStore();

const organizations = ref([]);
const loading       = ref(false);
const addLoading    = ref(false);
const addError      = ref('');
const addSuccess    = ref(false);
const form          = ref({ name: '', url: '' });

function handleLogout() {
    auth.logout();
    router.push({ name: 'login' });
}

async function loadOrganizations() {
    loading.value = true;
    try {
        const { data } = await api.get('/organizations');
        organizations.value = data.data ?? data;
    } finally {
        loading.value = false;
    }
}

async function addOrganization() {
    addError.value   = '';
    addSuccess.value = false;
    addLoading.value = true;
    try {
        await api.post('/organizations', { name: form.value.name, yandex_url: form.value.url });
        form.value       = { name: '', url: '' };
        addSuccess.value = true;
        await loadOrganizations();
        setTimeout(() => { addSuccess.value = false; }, 3000);
    } catch (e) {
        addError.value = e.response?.data?.message || 'Ошибка при добавлении';
    } finally {
        addLoading.value = false;
    }
}

async function deleteOrganization(id) {
    if (!confirm('Удалить организацию?')) return;
    try {
        await api.delete(`/organizations/${id}`);
        organizations.value = organizations.value.filter(o => o.id !== id);
    } catch (e) {
        alert('Ошибка при удалении');
    }
}

onMounted(loadOrganizations);
</script>
