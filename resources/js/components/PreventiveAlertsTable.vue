<script setup>
import { onMounted, ref } from 'vue';
import { fetchPreventiveAlerts } from '../services/api';

const alerts = ref([]);
const loading = ref(false);
const errorMessage = ref('');

async function loadAlerts() {
    loading.value = true;
    errorMessage.value = '';
    try {
        alerts.value = await fetchPreventiveAlerts();
    } catch (error) {
        errorMessage.value =
            error?.response?.data?.message || 'No se pudieron cargar las alertas preventivas.';
    } finally {
        loading.value = false;
    }
}

onMounted(loadAlerts);
</script>

<template>
    <section class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center justify-between gap-4 mb-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    Equipos con Mantención Preventiva Pendiente (&gt; 250h)
                </h2>
                <p class="text-sm text-slate-500">
                    Maquinaria que superó las 250 horas desde su última mantención preventiva.
                </p>
            </div>
            <button
                type="button"
                :disabled="loading"
                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-50"
                @click="loadAlerts"
            >
                {{ loading ? 'Actualizando...' : 'Actualizar' }}
            </button>
        </div>

        <p v-if="errorMessage" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2 mb-4">
            {{ errorMessage }}
        </p>

        <div v-if="!loading && alerts.length === 0" class="text-sm text-slate-500 py-6 text-center">
            No hay equipos con mantención preventiva vencida.
        </div>

        <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-semibold text-slate-600">Código</th>
                        <th class="px-4 py-2.5 text-left font-semibold text-slate-600">Equipo</th>
                        <th class="px-4 py-2.5 text-left font-semibold text-slate-600">Estado</th>
                        <th class="px-4 py-2.5 text-right font-semibold text-slate-600">
                            Horómetro actual
                        </th>
                        <th class="px-4 py-2.5 text-right font-semibold text-slate-600">
                            Últ. preventiva
                        </th>
                        <th class="px-4 py-2.5 text-right font-semibold text-slate-600">
                            Horas acumuladas
                        </th>
                        <th class="px-4 py-2.5 text-right font-semibold text-slate-600">Exceso</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="item in alerts" :key="item.id" class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">
                            {{ item.codigo_interno }}
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            <span class="capitalize">{{ item.tipo }}</span> · {{ item.marca }}
                            {{ item.modelo }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800"
                            >
                                {{ item.estado }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ item.horometro_actual }} h
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ item.ultimo_horometro_preventivo }} h
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-amber-700 tabular-nums">
                            {{ item.horas_desde_ultima_preventiva }} h
                        </td>
                        <td class="px-4 py-3 text-right">
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 tabular-nums"
                            >
                                +{{ item.horas_excedidas }} h
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
