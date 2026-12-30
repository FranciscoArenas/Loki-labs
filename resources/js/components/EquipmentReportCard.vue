<script setup>
import { computed, onMounted, ref, watch } from 'vue';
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

const costBreakdown = computed(() => {
    if (!report.value) {
        return { fuelPct: 0, maintenancePct: 0, total: 0, costPerHour: 0 };
    }
    const fuel = Number(report.value.gasto_combustible_clp || 0);
    const maintenance = Number(report.value.gasto_mantenciones_clp || 0);
    const total =
        report.value.gasto_total_clp !== null && report.value.gasto_total_clp !== undefined
            ? Number(report.value.gasto_total_clp)
            : fuel + maintenance;
    const hours = Number(report.value.horas_uso || 0);
    const costPerHour =
        report.value.costo_total_hora_clp !== null &&
        report.value.costo_total_hora_clp !== undefined
            ? Number(report.value.costo_total_hora_clp)
            : hours > 0
              ? Math.round((total / hours) * 100) / 100
              : 0;
    if (total <= 0) {
        return { fuelPct: 0, maintenancePct: 0, total: 0, costPerHour };
    }
    return {
        fuelPct: Math.round((fuel / total) * 100),
        maintenancePct: Math.round((maintenance / total) * 100),
        total,
        costPerHour,
    };
});

function formatClp(amount) {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0,
    }).format(amount ?? 0);
}

function exportCsv() {
    if (!report.value) return;
    const headers = [
        'codigo_interno',
        'desde',
        'hasta',
        'litros_totales',
        'gasto_combustible_clp',
        'gasto_mantenciones_clp',
        'horas_uso',
        'rendimiento_litros_hora',
        'gasto_total_clp',
        'costo_total_hora_clp',
    ];
    const row = [
        report.value.codigo_interno,
        report.value.desde,
        report.value.hasta,
        report.value.litros_totales,
        report.value.gasto_combustible_clp,
        report.value.gasto_mantenciones_clp,
        report.value.horas_uso,
        report.value.rendimiento_litros_hora ?? 'Sin variacion',
        costBreakdown.value.total,
        costBreakdown.value.costPerHour,
    ];
    const csv = `\uFEFF${headers.join(',')}\n${row.join(',')}\n`;
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `reporte-${report.value.codigo_interno}-${report.value.desde}-${report.value.hasta}.csv`;
    link.click();
    URL.revokeObjectURL(url);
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

            <div class="md:col-span-3 flex items-end gap-2">
                <button
                    type="submit"
                    :disabled="loading || !selectedEquipmentId"
                    class="flex-1 rounded-lg bg-[#FF8C00] px-4 py-2 text-sm font-semibold text-white hover:bg-[#E67E00] disabled:opacity-50 transition"
                >
                    {{ loading ? 'Consultando...' : 'Consultar' }}
                </button>
                <button
                    type="button"
                    :disabled="!report"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-[#0A0E27] hover:bg-slate-50 disabled:opacity-40 transition"
                    @click="exportCsv"
                >
                    Exportar CSV
                </button>
            </div>
        </form>

        <p v-if="errorMessage" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2 mb-4">
            {{ errorMessage }}
        </p>

        <div v-if="report" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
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
            <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-4">
                <p class="text-xs font-medium text-slate-500 uppercase">Gasto total</p>
                <p class="mt-1 text-2xl font-bold text-[#0A0E27]">
                    {{ formatClp(costBreakdown.total) }}
                </p>
            </div>
            <div class="rounded-lg bg-[#F8FAFC] border border-slate-200 p-4">
                <p class="text-xs font-medium text-slate-500 uppercase">Costo total por hora</p>
                <p class="mt-1 text-2xl font-bold text-[#0A0E27]">
                    {{ formatClp(costBreakdown.costPerHour) }}
                </p>
                <p class="mt-0.5 text-xs text-slate-600">CLP/h</p>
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

        <div
            v-if="report"
            class="mt-6 rounded-lg bg-[#F8FAFC] border border-slate-200 p-4 space-y-3"
        >
            <div class="flex items-center justify-between text-xs font-semibold text-slate-600">
                <span>Distribución de gastos del período</span>
                <span class="text-[#0A0E27]">Total: {{ formatClp(costBreakdown.total) }}</span>
            </div>

            <div class="space-y-2">
                <div>
                    <div class="flex justify-between text-xs text-slate-600 mb-1">
                        <span>Combustible ({{ costBreakdown.fuelPct }}%)</span>
                        <span class="font-medium text-[#0A0E27]">
                            {{ formatClp(report.gasto_combustible_clp) }}
                        </span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-slate-200 overflow-hidden">
                        <div
                            class="h-full bg-[#FF8C00] transition-all duration-300"
                            :style="{ width: `${costBreakdown.fuelPct}%` }"
                        />
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-xs text-slate-600 mb-1">
                        <span>Mantenciones ({{ costBreakdown.maintenancePct }}%)</span>
                        <span class="font-medium text-[#0A0E27]">
                            {{ formatClp(report.gasto_mantenciones_clp) }}
                        </span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-slate-200 overflow-hidden">
                        <div
                            class="h-full bg-[#0A0E27] transition-all duration-300"
                            :style="{ width: `${costBreakdown.maintenancePct}%` }"
                        />
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
