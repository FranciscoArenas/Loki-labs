<script setup>
import { onMounted, ref, watch } from 'vue';
import { fetchEquipmentReport, fetchEquipments } from '../services/api';

const props = defineProps({
    refreshKey: {
        type: Number,
        default: 0,
    },
});

const equipments = ref([]);
const selectedEquipmentId = ref('');

const today = new Date().toISOString().slice(0, 10);
const thirtyDaysAgo = new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10);

const desde = ref(thirtyDaysAgo);
const hasta = ref(today);
const report = ref(null);
const loading = ref(false);
const errorMessage = ref('');

function formatClp(amount) {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0,
    }).format(amount ?? 0);
}

async function loadReport() {
    if (!selectedEquipmentId.value) return;

    loading.value = true;
    errorMessage.value = '';
    try {
        report.value = await fetchEquipmentReport(
            selectedEquipmentId.value,
            desde.value,
            hasta.value,
        );
    } catch (error) {
        errorMessage.value =
            error?.response?.data?.message || 'Error al obtener el reporte del equipo.';
        report.value = null;
    } finally {
        loading.value = false;
    }
}

async function loadEquipments() {
    try {
        equipments.value = await fetchEquipments();
        if (equipments.value.length > 0 && !selectedEquipmentId.value) {
            selectedEquipmentId.value = equipments.value[0].id;
            await loadReport();
        }
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'No se pudieron cargar los equipos.';
    }
}

onMounted(loadEquipments);
watch(() => props.refreshKey, loadEquipments);
</script>

<template>
    <section class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
            <div>
                <h2 class="text-lg font-bold text-[#0A0E27]">Reporte Operacional por Equipo</h2>
                <p class="text-sm text-slate-500">
                    Consumo de combustible, costos de mantención y rendimiento horario.
                </p>
            </div>
        </div>

        <form class="grid grid-cols-1 md:grid-cols-12 gap-4 mb-6" @submit.prevent="loadReport">
            <div class="md:col-span-5">
                <label for="equipment" class="block text-xs font-semibold text-slate-600 mb-1">
                    Equipo
                </label>
                <select
                    id="equipment"
                    v-model="selectedEquipmentId"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-[#FF8C00] focus:outline-none"
                >
                    <option v-for="eq in equipments" :key="eq.id" :value="eq.id">
                        {{ eq.codigo_interno }} — {{ eq.marca }} {{ eq.modelo }}
                    </option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="desde" class="block text-xs font-semibold text-slate-600 mb-1">
                    Desde
                </label>
                <input
                    id="desde"
                    v-model="desde"
                    type="date"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>

            <div class="md:col-span-2">
                <label for="hasta" class="block text-xs font-semibold text-slate-600 mb-1">
                    Hasta
                </label>
                <input
                    id="hasta"
                    v-model="hasta"
                    type="date"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>

            <div class="md:col-span-3 flex items-end">
                <button
                    type="submit"
                    :disabled="loading || !selectedEquipmentId"
                    class="w-full rounded-lg bg-[#FF8C00] px-4 py-2 text-sm font-semibold text-white hover:bg-[#E67E00] disabled:opacity-50 transition"
                >
                    {{ loading ? 'Consultando...' : 'Consultar reporte' }}
                </button>
            </div>
        </form>

        <p v-if="errorMessage" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2 mb-4">
            {{ errorMessage }}
        </p>

        <div v-if="report" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-4">
                <p class="text-xs font-medium text-slate-500 uppercase">Litros totales</p>
                <p class="mt-1 text-2xl font-bold text-[#0A0E27]">{{ report.litros_totales }} L</p>
            </div>

            <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-4">
                <p class="text-xs font-medium text-slate-500 uppercase">Gasto combustible</p>
                <p class="mt-1 text-2xl font-bold text-[#0A0E27]">
                    {{ formatClp(report.gasto_combustible_clp) }}
                </p>
            </div>

            <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-4">
                <p class="text-xs font-medium text-slate-500 uppercase">Gasto mantenciones</p>
                <p class="mt-1 text-2xl font-bold text-[#0A0E27]">
                    {{ formatClp(report.gasto_mantenciones_clp) }}
                </p>
            </div>

            <div class="rounded-lg bg-[#FFFBF7] border border-[#FF8C00]/40 p-4">
                <p class="text-xs font-medium text-[#E67E00] uppercase">Rendimiento promedio</p>
                <p class="mt-1 text-2xl font-bold text-[#0A0E27]">
                    {{
                        report.rendimiento_litros_hora !== null
                            ? `${report.rendimiento_litros_hora} L/h`
                            : 'Sin variación'
                    }}
                </p>
                <p class="mt-0.5 text-xs text-slate-600">Horas de uso: {{ report.horas_uso }} h</p>
            </div>
        </div>
    </section>
</template>
