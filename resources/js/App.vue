<script setup>
const appName = import.meta.env.VITE_APP_NAME || 'ConstrucKIT';
</script>

<template>
    <main class="min-h-screen bg-slate-50 text-slate-900 flex items-center justify-center p-6">
        <div
            class="max-w-lg w-full bg-white rounded-xl shadow-sm border border-slate-200 p-8 text-center"
        >
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ appName }}</h1>
            <p class="mt-2 text-sm text-slate-600">
                Laravel 12 + Vue 3 (Vite) inicializado correctamente.
            </p>
        </div>
    </main>
</template>
