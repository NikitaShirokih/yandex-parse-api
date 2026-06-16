<template>
    <div class="min-h-screen bg-gray-100">
        <!-- Navbar -->
        <nav class="bg-white shadow-sm px-6 py-4 flex items-center justify-between">
            <h1 class="text-xl font-semibold text-gray-800">Яндекс.Отзывы</h1>
            <div class="flex items-center gap-4">
                <router-link to="/settings" class="text-sm text-blue-600 hover:underline">Настройки</router-link>
                <button @click="handleLogout" class="text-sm text-red-500 hover:underline">Выйти</button>
            </div>
        </nav>

        <div class="max-w-5xl mx-auto px-4 py-8 space-y-6">

            <!-- Организации -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-700 mb-4">Организации</h2>

                <div v-if="orgsLoading" class="text-gray-400 text-sm">Загрузка...</div>
                <div v-else-if="organizations.length === 0" class="text-gray-400 text-sm">
                    Нет организаций. Добавьте их в <router-link to="/settings" class="text-blue-500 hover:underline">настройках</router-link>.
                </div>
                <div v-else class="space-y-3">
                    <div
                        v-for="org in organizations"
                        :key="org.id"
                        class="flex items-center justify-between border border-gray-200 rounded-xl px-4 py-3"
                    >
                        <div>
                            <p class="font-medium text-gray-800">{{ org.name || org.url }}</p>
                            <p class="text-xs text-gray-400 truncate max-w-xs">{{ org.url }}</p>
                        </div>
                        <button
                            @click="startParse(org.id)"
                            :disabled="parsing[org.id]"
                            class="text-sm bg-blue-600 hover:bg-blue-700 text-white px-4 py-1.5 rounded-lg transition disabled:opacity-50"
                        >
                            {{ parsing[org.id] ? 'Запущен...' : 'Парсить' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Отзывы -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-700">Отзывы</h2>
                    <select
                        v-model="selectedOrg"
                        @change="loadReviews(1)"
                        class="text-sm border border-gray-300 rounded-lg px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Все организации</option>
                        <option v-for="org in organizations" :key="org.id" :value="org.id">
                            {{ org.name || org.url }}
                        </option>
                    </select>
                </div>

                <div v-if="reviewsLoading" class="text-gray-400 text-sm">Загрузка...</div>
                <div v-else-if="reviews.length === 0" class="text-gray-400 text-sm">Отзывов пока нет.</div>
                <div v-else class="space-y-4">
                    <div
                        v-for="review in reviews"
                        :key="review.id"
                        class="border border-gray-200 rounded-xl p-4"
                    >
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-medium text-gray-800">{{ review.author_name }}</span>
                            <span class="text-yellow-500 text-sm">{{ '★'.repeat(review.rating || 0) }}</span>
                        </div>
                        <p class="text-sm text-gray-600">{{ review.text }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ review.published_at }}</p>
                    </div>
                </div>

                <!-- Пагинация -->
                <div v-if="pagination.last_page > 1" class="flex items-center justify-center gap-2 mt-6">
                    <button
                        v-for="page in pagination.last_page"
                        :key="page"
                        @click="loadReviews(page)"
                        :class="[
                            'px-3 py-1 rounded-lg text-sm transition',
                            page === pagination.current_page
                                ? 'bg-blue-600 text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                        ]"
                    >
                        {{ page }}
                    </button>
                </div>
            </div>

        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';
import api from '@/api/index.js';

const router = useRouter();
const auth   = useAuthStore();

const organizations  = ref([]);
const orgsLoading    = ref(false);
const reviews        = ref([]);
const reviewsLoading = ref(false);
const selectedOrg    = ref('');
const parsing        = reactive({});
const pagination     = ref({ current_page: 1, last_page: 1 });

function handleLogout() {
    auth.logout();
    router.push({ name: 'login' });
}

async function loadOrganizations() {
    orgsLoading.value = true;
    try {
        const { data } = await api.get('/organizations');
        organizations.value = Array.isArray(data.data) ? data.data : (Array.isArray(data) ? data : []);
    } catch (e) {
        organizations.value = [];
    } finally {
        orgsLoading.value = false;
    }
}

async function loadReviews(page = 1) {
    reviewsLoading.value = true;
    try {
        if (selectedOrg.value) {
            // Конкретная организация
            const { data } = await api.get(`/organizations/${selectedOrg.value}/reviews`, { params: { page } });
            reviews.value    = Array.isArray(data.data) ? data.data : [];
            pagination.value = {
                current_page: data.current_page ?? 1,
                last_page:    data.last_page    ?? 1,
            };
        } else {
            // Все организации — грузим параллельно и объединяем
            if (organizations.value.length === 0) {
                reviews.value    = [];
                pagination.value = { current_page: 1, last_page: 1 };
                return;
            }
            const requests = organizations.value.map(org =>
                api.get(`/organizations/${org.id}/reviews`, { params: { page } })
                    .then(r => r.data.data ?? [])
                    .catch(() => [])
            );
            const results = await Promise.all(requests);
            reviews.value = results.flat().sort((a, b) =>
                new Date(b.published_at) - new Date(a.published_at)
            );
            pagination.value = { current_page: 1, last_page: 1 };
        }
    } catch (e) {
        reviews.value    = [];
        pagination.value = { current_page: 1, last_page: 1 };
    } finally {
        reviewsLoading.value = false;
    }
}

async function startParse(orgId) {
    parsing[orgId] = true;
    try {
        await api.post(`/organizations/${orgId}/parse`);
        setTimeout(async () => {
            await loadReviews(1);
            await loadOrganizations();
        }, 5000);
    } catch (e) {
        console.error('Ошибка запуска парсинга:', e);
    } finally {
        setTimeout(() => { parsing[orgId] = false; }, 3000);
    }
}

onMounted(async () => {
    await loadOrganizations();
    loadReviews();
});
</script>
