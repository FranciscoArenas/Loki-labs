<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { fetchEquipments, registerFuelLog, registerMaintenance } from '../services/api';

const props = defineProps({
    refreshKey: {
        type: Number,
        default: 0,
    },
});

const emit = defineEmits(['registered']);

const equipments = ref([]);
const selectedEquipmentId = ref('');
const activeTab = ref('fuel');
const saving = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const lastReceiptUrl = ref('');
const selectedFile = ref(null);
const fileInputRef = ref(null);

const nowLocal = new Date(Date.now() - new Date().getTimezoneOffset() * 60000)
    .toISOString()
    .slice(0, 16);
const today = new Date().toISOString().slice(0, 10);

const fuelForm = ref({
    fecha_hora: nowLocal,
    litros: '',
    monto_clp: '',
    horometro: '',
});

const maintenanceForm = ref({
    tipo: 'preventiva',
    fecha: today,
    horometro: '',
    costo_clp: '',
    descripcion: '',
});

const selectedEquipment = computed(() =>
    equipments.value.find((eq) => eq.id === selectedEquipmentId.value),
);

async function loadEquipments() {
    try {
        equipments.value = await fetchEquipments();
        if (equipments.value.length > 0 && !selectedEquipmentId.value) {
            selectedEquipmentId.value = equipments.value[0].id;
        }
    } catch {
        // Silenciado si aún no hay equipos
    }
}

function handleFileChange(event) {
    selectedFile.value = event.target.files?.[0] || null;
}

function clearSelectedFile() {
    selectedFile.value = null;
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
}

async function handleSubmit() {
    if (!selectedEquipmentId.value) return;
    saving.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    lastReceiptUrl.value = '';

    try {
        if (activeTab.value === 'fuel') {
            const created = await registerFuelLog(selectedEquipmentId.value, {
                fecha_hora: fuelForm.value.fecha_hora.replace('T', ' ') + ':00',
                litros: Number(fuelForm.value.litros),
                monto_clp: Number(fuelForm.value.monto_clp),
                horometro: Number(fuelForm.value.horometro),
                comprobante: selectedFile.value,
            });
            lastReceiptUrl.value = created.comprobante_url || '';
            successMessage.value = 'Carga de combustible registrada correctamente.';
            fuelForm.value.litros = '';
            fuelForm.value.monto_clp = '';
            fuelForm.value.horometro = '';
        } else {
            const created = await registerMaintenance(selectedEquipmentId.value, {
                tipo: maintenanceForm.value.tipo,
                fecha: maintenanceForm.value.fecha,
                horometro: Number(maintenanceForm.value.horometro),
                costo_clp: Number(maintenanceForm.value.costo_clp),
                descripcion: maintenanceForm.value.descripcion,
                comprobante: selectedFile.value,
            });
            lastReceiptUrl.value = created.comprobante_url || '';
            successMessage.value = 'Mantención registrada correctamente.';
            maintenanceForm.value.horometro = '';
            maintenanceForm.value.costo_clp = '';
            maintenanceForm.value.descripcion = '';
        }
        clearSelectedFile();
        await loadEquipments();
        emit('registered');
    } catch (error) {
        const firstFieldError = Object.values(error?.response?.data?.errors || {})[0]?.[0];
        errorMessage.value =
            firstFieldError || error?.response?.data?.message || 'Error al registrar operación.';
    } finally {
        saving.value = false;
    }
}

onMounted(loadEquipments);
watch(() => props.refreshKey, loadEquipments);
</script>

<template>
    <section class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <div>
                <h2 class="text-lg font-bold text-[#0A0E27]">Registrar Carga o Mantención</h2>
                <p class="text-sm text-slate-500">
                    Valida avance transaccional del horómetro y actualiza alertas preventivas.
                </p>
            </div>

            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-1">
                <button
                    type="button"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                    :class="
                        activeTab === 'fuel'
                            ? 'bg-[#FF8C00] text-white'
                            : 'text-slate-600 hover:text-slate-900'
                    "
                    @click="
                        activeTab = 'fuel';
                        errorMessage = '';
                        successMessage = '';
                        clearSelectedFile();
                    "
                >
                    Combustible
                </button>
                <button
                    type="button"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                    :class="
                        activeTab === 'maintenance'
                            ? 'bg-[#0A0E27] text-white'
                            : 'text-slate-600 hover:text-slate-900'
                    "
                    @click="
                        activeTab = 'maintenance';
                        errorMessage = '';
                        successMessage = '';
                        clearSelectedFile();
                    "
                >
                    Mantención
                </button>
            </div>
        </div>

        <div class="mb-4">
            <label for="op-equipment" class="block text-xs font-semibold text-slate-600 mb-1">
                Equipo
            </label>
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <select
                    id="op-equipment"
                    v-model="selectedEquipmentId"
                    class="w-full sm:max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-[#FF8C00] focus:outline-none"
                >
                    <option v-for="eq in equipments" :key="eq.id" :value="eq.id">
                        {{ eq.codigo_interno }} — {{ eq.marca }} {{ eq.modelo }}
                    </option>
                </select>
                <span v-if="selectedEquipment" class="text-xs font-medium text-slate-600">
                    Horómetro actual:
                    <strong class="text-[#0A0E27]">
                        {{ selectedEquipment.horometro_actual }} h
                    </strong>
                </span>
            </div>
        </div>

        <p v-if="errorMessage" class="text-sm text-red-700 bg-red-50 rounded-lg px-3 py-2 mb-4">
            {{ errorMessage }}
        </p>
        <p
            v-if="successMessage"
            class="text-sm text-emerald-700 bg-emerald-50 rounded-lg px-3 py-2 mb-4"
        >
            {{ successMessage }}
            <a
                v-if="lastReceiptUrl"
                :href="lastReceiptUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="ml-2 underline font-semibold text-emerald-900"
            >
                Ver comprobante
            </a>
        </p>

        <form
            v-if="activeTab === 'fuel'"
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4"
            @submit.prevent="handleSubmit"
        >
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Fecha y hora</label>
                <input
                    v-model="fuelForm.fecha_hora"
                    type="datetime-local"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Litros</label>
                <input
                    v-model="fuelForm.litros"
                    type="number"
                    step="0.01"
                    min="0.01"
                    required
                    placeholder="120.5"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Monto CLP</label>
                <input
                    v-model="fuelForm.monto_clp"
                    type="number"
                    min="0"
                    required
                    placeholder="140000"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Horómetro</label>
                <input
                    v-model="fuelForm.horometro"
                    type="number"
                    step="0.01"
                    min="0"
                    required
                    placeholder="1540"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    Comprobante / Boleta (opcional: PDF, JPG, PNG)
                </label>
                <input
                    ref="fileInputRef"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                    @change="handleFileChange"
                />
            </div>
            <div class="flex items-end">
                <button
                    type="submit"
                    :disabled="saving || !selectedEquipmentId"
                    class="w-full rounded-lg bg-[#FF8C00] px-4 py-2 text-sm font-semibold text-white hover:bg-[#E67E00] disabled:opacity-50 transition"
                >
                    {{ saving ? 'Guardando...' : 'Registrar carga' }}
                </button>
            </div>
        </form>

        <form
            v-else
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4"
            @submit.prevent="handleSubmit"
        >
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Tipo</label>
                <select
                    v-model="maintenanceForm.tipo"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white focus:border-[#FF8C00] focus:outline-none"
                >
                    <option value="preventiva">Preventiva</option>
                    <option value="correctiva">Correctiva</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Fecha</label>
                <input
                    v-model="maintenanceForm.fecha"
                    type="date"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Horómetro</label>
                <input
                    v-model="maintenanceForm.horometro"
                    type="number"
                    step="0.01"
                    min="0"
                    required
                    placeholder="1540"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Costo CLP</label>
                <input
                    v-model="maintenanceForm.costo_clp"
                    type="number"
                    min="0"
                    required
                    placeholder="450000"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Descripción</label>
                <input
                    v-model="maintenanceForm.descripcion"
                    type="text"
                    required
                    minlength="3"
                    placeholder="Cambio de aceite y filtros de pauta"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#FF8C00] focus:outline-none"
                />
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    Factura / Comprobante (opcional: PDF, JPG, PNG)
                </label>
                <input
                    ref="fileInputRef"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                    @change="handleFileChange"
                />
            </div>
            <div class="flex items-end">
                <button
                    type="submit"
                    :disabled="saving || !selectedEquipmentId"
                    class="w-full rounded-lg bg-[#0A0E27] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1A1F3A] disabled:opacity-50 transition"
                >
                    {{ saving ? 'Guardando...' : 'Registrar mantención' }}
                </button>
            </div>
        </form>
    </section>
</template>
