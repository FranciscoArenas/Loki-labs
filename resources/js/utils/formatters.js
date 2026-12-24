const TIPO_LABELS = {
    camion: 'Camión',
    excavadora: 'Excavadora',
    generador: 'Generador',
};

const ESTADO_LABELS = {
    operativo: 'Operativo',
    en_mantencion: 'En mantención',
    fuera_de_servicio: 'Fuera de servicio',
};

const ESTADO_BADGE_CLASSES = {
    operativo: 'bg-emerald-100 text-emerald-800',
    en_mantencion: 'bg-amber-100 text-amber-800',
    fuera_de_servicio: 'bg-red-100 text-red-700',
};

export function formatTipo(tipo) {
    return TIPO_LABELS[tipo] || tipo;
}

export function formatEstado(estado) {
    return ESTADO_LABELS[estado] || estado;
}

export function estadoBadgeClass(estado) {
    return ESTADO_BADGE_CLASSES[estado] || 'bg-slate-100 text-slate-800';
}
