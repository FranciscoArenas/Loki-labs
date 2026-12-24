<script setup>
import { ref } from 'vue';
import { login } from '../services/api';

const emit = defineEmits(['authenticated']);

const email = ref('admin@construckit.cl');
const password = ref('password');
const loading = ref(false);
const errorMessage = ref('');

async function handleSubmit() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const data = await login(email.value, password.value);
        emit('authenticated', data.user);
    } catch (error) {
        errorMessage.value =
            error?.response?.data?.message || 'No fue posible iniciar sesión. Revisa tus datos.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="max-w-md mx-auto mt-12 bg-white rounded-xl shadow-sm border border-slate-200 p-8">
        <div class="mb-6">
            <div class="flex items-center gap-2">
                <span
                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-[#FF8C00] text-white font-black text-xs tracking-tight"
                >
                    CK
                </span>
                <span class="text-lg font-black tracking-tight text-[#0A0E27]">
                    Construc<span class="text-[#FF8C00]">KIT</span>
                </span>
            </div>
            <h2 class="mt-4 text-xl font-bold text-[#0A0E27]">Ingreso a Panel Operacional</h2>
            <p class="mt-1 text-sm text-slate-600">
                Accede con tu cuenta para consultar reportes de consumo y alertas preventivas.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="handleSubmit">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Correo</label>
                <input
                    id="email"
                    v-model="email"
                    type="email"
                    required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none focus:ring-2 focus:ring-[#FF8C00]/20"
                />
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">
                    Contraseña
                </label>
                <input
                    id="password"
                    v-model="password"
                    type="password"
                    required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none focus:ring-2 focus:ring-[#FF8C00]/20"
                />
            </div>

            <p v-if="errorMessage" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">
                {{ errorMessage }}
            </p>

            <button
                type="submit"
                :disabled="loading"
                class="w-full rounded-lg bg-[#FF8C00] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#E67E00] disabled:opacity-50 transition"
            >
                {{ loading ? 'Ingresando...' : 'Iniciar sesión' }}
            </button>
        </form>
    </div>
</template>
