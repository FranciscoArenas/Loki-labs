<script setup>
import { onMounted, ref, watch } from 'vue';
import {
    createEquipment,
    deleteEquipment,
    fetchEquipments,
    updateEquipment,
} from '../services/api';
import { estadoBadgeClass, formatEstado, formatTipo } from '../utils/formatters';

const props = defineProps({
    refreshKey: {
        type: Number,
        default: 0,
    },
});

const props = defineProps({
    canManage: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['updated']);

const equipments = ref([]);
const loading = ref(false);
const saving = ref(false);
const showForm = ref(false);
const editingId = ref(null);
const errorMessage = ref('');

const form = ref({
    codigo_interno: '',
    tipo: 'camion',
    patente: '',
    marca: '',
    modelo: '',
    horometro_actual: 0,
    estado: 'operativo',
});

function resetForm() {
    editingId.value = null;
    errorMessage.value = '';
    form.value = {
        codigo_interno: '',
        tipo: 'camion',
        patente: '',
        marca: '',
        modelo: '',
        horometro_actual: 0,
        estado: 'operativo',
    };
}

function openCreate() {
    resetForm();
    showForm.value = true;
}

function openEdit(eq) {
    editingId.value = eq.id;
    errorMessage.value = '';
    form.value = {
        codigo_interno: eq.codigo_interno,
        tipo: eq.tipo,
        patente: eq.patente || '',
        marca: eq.marca,
        modelo: eq.modelo,
        horometro_actual: eq.horometro_actual,
        estado: eq.estado,
    };
    showForm.value = true;
}

async function loadEquipments() {
    loading.value = true;
    errorMessage.value = '';
    try {
        equipments.value = await fetchEquipments();
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'No se pudieron cargar los equipos.';
    } finally {
        loading.value = false;
    }
}

async function handleSubmit() {
    saving.value = true;
    errorMessage.value = '';
    const payload = {
        ...form.value,
        patente: form.value.patente?.trim() ? form.value.patente.trim() : null,
        horometro_actual: Number(form.value.horometro_actual),
    };

    try {
        if (editingId.value) {
            await updateEquipment(editingId.value, payload);
        } else {
            await createEquipment(payload);
        }
        showForm.value = false;
        resetForm();
        await loadEquipments();
        emit('updated');
    } catch (error) {
        const firstFieldError = Object.values(error?.response?.data?.errors || {})[0]?.[0];
        errorMessage.value =
            firstFieldError || error?.response?.data?.message || 'Error al guardar el equipo.';
    } finally {
        saving.value = false;
    }
}

async function handleDelete(eq) {
    errorMessage.value = '';
    try {
        await deleteEquipment(eq.id);
        await loadEquipments();
        emit('updated');
    } catch (error) {
        errorMessage.value = error?.response?.data?.message || 'No se pudo eliminar el equipo.';
    }
}

onMounted(loadEquipments);
watch(() => props.refreshKey, loadEquipments);
</script>

<template>
    <section class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h2 class="text-lg font-bold text-[#0A0E27]">Gestión de Equipos</h2>
                <p class="text-sm text-slate-500">
                    Administra camiones, excavadoras y generadores de la flota.
                </p>
            </div>
            <button
                v-if="props.canManage"
                type="button"
                class="rounded-lg bg-[#FF8C00] px-4 py-2 text-xs font-semibold text-white hover:bg-[#E67E00] transition"
                @click="showForm ? (showForm = false) : openCreate()"
            >
                {{ showForm ? 'Cerrar formulario' : '+ Nuevo equipo' }}
            </button>
        </div>

        <p v-if="errorMessage" class="text-sm text-red-600 bg-red-50 rounded-lg px-3 py-2 mb-4">
            {{ errorMessage }}
        </p>

        <form
            v-if="showForm"
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 p-4 mb-6 rounded-lg bg-[#FFFBF7] border border-[#FF8C00]/30"
            @submit.prevent="handleSubmit"
        >
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    Código interno
                </label>
                <input
                    v-model="form.codigo_interno"
                    type="text"
                    required
                    placeholder="CAM-003"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Tipo</label>
                <select
                    v-model="form.tipo"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                >
                    <option value="camion">Camión</option>
                    <option value="excavadora">Excavadora</option>
                    <option value="generador">Generador</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    Patente (opcional)
                </label>
                <input
                    v-model="form.patente"
                    type="text"
                    placeholder="ABCD-12"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Estado</label>
                <select
                    v-model="form.estado"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                >
                    <option value="operativo">Operativo</option>
                    <option value="en_mantencion">En mantención</option>
                    <option value="fuera_de_servicio">Fuera de servicio</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Marca</label>
                <input
                    v-model="form.marca"
                    type="text"
                    required
                    placeholder="Volvo"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Modelo</label>
                <input
                    v-model="form.modelo"
                    type="text"
                    required
                    placeholder="FMX 460"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    Horómetro actual
                </label>
                <input
                    v-model="form.horometro_actual"
                    type="number"
                    step="0.01"
                    min="0"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    :disabled="saving"
                    class="flex-1 rounded-lg bg-[#0A0E27] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1A1F3A] disabled:opacity-50 transition"
                >
                    {{ saving ? 'Guardando...' : editingId ? 'Actualizar' : 'Crear' }}
                </button>
            </div>
        </form>

        <div v-if="loading" class="text-sm text-slate-500 py-4 text-center">Cargando flota...</div>

        <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-[#0A0E27] text-white">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-semibold">Código</th>
                        <th class="px-4 py-2.5 text-left font-semibold">Tipo</th>
                        <th class="px-4 py-2.5 text-left font-semibold">Patente</th>
                        <th class="px-4 py-2.5 text-left font-semibold">Marca / Modelo</th>
                        <th class="px-4 py-2.5 text-right font-semibold">Horómetro</th>
                        <th class="px-4 py-2.5 text-left font-semibold">Estado</th>
                        <th v-if="props.canManage" class="px-4 py-2.5 text-right font-semibold">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="eq in equipments" :key="eq.id" class="hover:bg-[#FFFBF7]">
                        <td class="px-4 py-2.5 font-semibold text-[#0A0E27]">
                            {{ eq.codigo_interno }}
                        </td>
                        <td class="px-4 py-2.5 text-slate-700">{{ formatTipo(eq.tipo) }}</td>
                        <td class="px-4 py-2.5 text-slate-600">{{ eq.patente || '—' }}</td>
                        <td class="px-4 py-2.5 text-slate-700">{{ eq.marca }} {{ eq.modelo }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums">
                            {{ eq.horometro_actual }} h
                        </td>
                        <td class="px-4 py-2.5">
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                :class="estadoBadgeClass(eq.estado)"
                            >
                                {{ formatEstado(eq.estado) }}
                            </span>
                        </td>
                        <td v-if="props.canManage" class="px-4 py-2.5 text-right space-x-2">
                            <button
                                type="button"
                                class="text-xs font-semibold text-[#E67E00] hover:underline"
                                @click="openEdit(eq)"
                            >
                                Editar
                            </button>
                            <button
                                type="button"
                                class="text-xs font-semibold text-red-600 hover:underline"
                                @click="handleDelete(eq)"
                            >
                                Eliminar
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
