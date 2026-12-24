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

export function formatTipo(tipo) {
    return TIPO_LABELS[tipo] || tipo;
}

export function formatEstado(estado) {
    return ESTADO_LABELS[estado] || estado;
}
