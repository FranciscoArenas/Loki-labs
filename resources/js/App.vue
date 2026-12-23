<script setup>
import { onMounted, ref } from 'vue';
import EquipmentReportCard from './components/EquipmentReportCard.vue';
import LoginForm from './components/LoginForm.vue';
import PreventiveAlertsTable from './components/PreventiveAlertsTable.vue';
import { fetchCurrentUser, getStoredToken, logout, setStoredToken } from './services/api';

const user = ref(null);
const checkingSession = ref(true);

async function restoreSession() {
    if (!getStoredToken()) {
        checkingSession.value = false;
        return;
    }

    try {
        user.value = await fetchCurrentUser();
    } catch {
        setStoredToken(null);
        user.value = null;
    } finally {
        checkingSession.value = false;
    }
}

async function handleLogout() {
    await logout();
    user.value = null;
}

onMounted(restoreSession);
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <header class="bg-slate-900 text-white border-b border-slate-800">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500 text-slate-950 font-black text-sm"
                    >
                        CK
                    </span>
                    <div>
                        <span class="font-bold tracking-tight text-base">ConstrucKIT</span>
                        <span class="hidden sm:inline text-xs text-slate-400 ml-2">
                            Control de Flota &amp; Mantención
                        </span>
                    </div>
                </div>

                <div v-if="user" class="flex items-center gap-4">
                    <span class="text-sm text-slate-300 hidden sm:inline">{{ user.name }}</span>
                    <button
                        type="button"
                        class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-700 transition"
                        @click="handleLogout"
                    >
                        Cerrar sesión
                    </button>
                </div>
            </div>
        </header>

        <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
            <div v-if="checkingSession" class="text-center text-sm text-slate-500 py-16">
                Verificando sesión...
            </div>

            <LoginForm v-else-if="!user" @authenticated="(u) => (user = u)" />

            <div v-else class="space-y-6">
                <EquipmentReportCard />
                <PreventiveAlertsTable />
            </div>
        </main>
    </div>
</template>
