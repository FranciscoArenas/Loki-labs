import axios from 'axios';

const TOKEN_STORAGE_KEY = 'constructkit_token';

const apiClient = axios.create({
    baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

apiClient.interceptors.request.use((config) => {
    const token = localStorage.getItem(TOKEN_STORAGE_KEY);
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

export function getStoredToken() {
    return localStorage.getItem(TOKEN_STORAGE_KEY);
}

export function setStoredToken(token) {
    if (token) {
        localStorage.setItem(TOKEN_STORAGE_KEY, token);
    } else {
        localStorage.removeItem(TOKEN_STORAGE_KEY);
    }
}

export async function login(email, password) {
    const { data } = await apiClient.post('/auth/login', {
        email,
        password,
        device_name: 'web-dashboard',
    });
    setStoredToken(data.token);
    return data;
}

export async function logout() {
    try {
        await apiClient.post('/auth/logout');
    } finally {
        setStoredToken(null);
    }
}

export async function fetchCurrentUser() {
    const { data } = await apiClient.get('/auth/me');
    return data.user;
}

export async function fetchEquipments() {
    const { data } = await apiClient.get('/equipments');
    return data.data;
}

export async function createEquipment(payload) {
    const { data } = await apiClient.post('/equipments', payload);
    return data.data;
}

export async function updateEquipment(equipmentId, payload) {
    const { data } = await apiClient.put(`/equipments/${equipmentId}`, payload);
    return data.data;
}

export async function deleteEquipment(equipmentId) {
    await apiClient.delete(`/equipments/${equipmentId}`);
}

export async function fetchEquipmentReport(equipmentId, desde, hasta) {
    const { data } = await apiClient.get(`/equipments/${equipmentId}/report`, {
        params: { desde, hasta },
    });
    return data.data;
}

export async function fetchPreventiveAlerts() {
    const { data } = await apiClient.get('/equipments/preventive-alerts');
    return data.data;
}

function toFormData(payload) {
    const formData = new FormData();
    Object.entries(payload).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
            formData.append(key, value);
        }
    });
    return formData;
}

export async function registerFuelLog(equipmentId, payload) {
    const body = payload instanceof FormData ? payload : toFormData(payload);
    const { data } = await apiClient.post(`/equipments/${equipmentId}/fuel-logs`, body, {
        headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data.data;
}

export async function registerMaintenance(equipmentId, payload) {
    const body = payload instanceof FormData ? payload : toFormData(payload);
    const { data } = await apiClient.post(`/equipments/${equipmentId}/maintenances`, body, {
        headers: { 'Content-Type': 'multipart/form-data' },
    });
    return data.data;
}
