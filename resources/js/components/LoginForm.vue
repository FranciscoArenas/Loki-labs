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
            <span
                class="inline-block px-2.5 py-1 text-xs font-semibold uppercase tracking-wider rounded bg-amber-100 text-amber-800"
            >
                ConstrucKIT
            </span>
            <h2 class="mt-3 text-xl font-bold text-slate-900">Ingreso a Panel Operacional</h2>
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
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"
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
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200"
                />
            </div>

            <p v-if="errorMessage" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2">
                {{ errorMessage }}
            </p>

            <button
                type="submit"
                :disabled="loading"
                class="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 transition"
            >
                {{ loading ? 'Ingresando...' : 'Iniciar sesión' }}
            </button>
        </form>
    </div>
</template>
