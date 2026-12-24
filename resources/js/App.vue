<script setup>
import { onMounted, ref } from 'vue';
import EquipmentManagerCard from './components/EquipmentManagerCard.vue';
import EquipmentReportCard from './components/EquipmentReportCard.vue';
import LoginForm from './components/LoginForm.vue';
import OperationRegisterCard from './components/OperationRegisterCard.vue';
import PreventiveAlertsTable from './components/PreventiveAlertsTable.vue';
import { fetchCurrentUser, getStoredToken, logout, setStoredToken } from './services/api';

const user = ref(null);
const checkingSession = ref(true);
const refreshKey = ref(0);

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
    <div class="min-h-screen bg-[#FFFBF7] text-[#0F172A]">
        <header class="bg-white border-t-4 border-[#FF8C00] border-b border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex items-center gap-2">
                        <span
                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[#FF8C00] text-white font-black text-sm tracking-tight"
                        >
                            CK
                        </span>
                        <span class="text-xl font-black tracking-tight text-[#0A0E27]">
                            Construc<span class="text-[#FF8C00]">KIT</span>
                        </span>
                    </div>
                    <span
                        class="hidden sm:inline text-xs font-medium text-slate-500 pl-2 border-l border-slate-200"
                    >
                        Control de Flota &amp; Mantención
                    </span>
                </div>

                <div v-if="user" class="flex items-center gap-4">
                    <span class="text-sm font-medium text-slate-700 hidden sm:inline">
                        {{ user.name }}
                        <span
                            class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold uppercase"
                            :class="
                                user.role === 'admin'
                                    ? 'bg-[#FF8C00]/15 text-[#E67E00]'
                                    : 'bg-slate-100 text-slate-700'
                            "
                        >
                            {{ user.role }}
                        </span>
                    </span>
                    <button
                        type="button"
                        class="rounded-lg bg-[#0A0E27] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#1A1F3A] transition"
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
                <EquipmentManagerCard
                    :can-manage="user.role === 'admin'"
                    :refresh-key="refreshKey"
                    @updated="refreshKey++"
                />
                <OperationRegisterCard :refresh-key="refreshKey" @registered="refreshKey++" />
                <EquipmentReportCard :refresh-key="refreshKey" />
                <PreventiveAlertsTable :refresh-key="refreshKey" />
            </div>
        </main>
    </div>
</template>
