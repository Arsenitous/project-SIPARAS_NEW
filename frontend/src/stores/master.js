import { defineStore } from 'pinia';
import api from '@/services/api';

export const useMasterStore = defineStore('master', {
  state: () => ({
    units: [],
    rooms: [],
    roomOrigins: [],
    vendors: [],
    isLoading: false,
    isSubmitting: false,
  }),
  actions: {
    // ── Units ──────────────────────────────────────────
    async fetchUnits(params = {}) {
      this.isLoading = true;
      try {
        const response = await api.get('/master/units', { params });
        this.units = response.data || [];
      } finally {
        this.isLoading = false;
      }
    },

    async createUnit(payload) {
      this.isSubmitting = true;
      try {
        const response = await api.post('/master/units', payload);
        this.units.push(response.data);
        return response.data;
      } finally {
        this.isSubmitting = false;
      }
    },

    async updateUnit(id, payload) {
      this.isSubmitting = true;
      try {
        const response = await api.put(`/master/units/${id}`, payload);
        const idx = this.units.findIndex(u => u.id === id);
        if (idx !== -1) this.units[idx] = response.data;
        return response.data;
      } finally {
        this.isSubmitting = false;
      }
    },

    async deleteUnit(id) {
      await api.delete(`/master/units/${id}`);
      this.units = this.units.filter(u => u.id !== id);
    },

    // ── Rooms & Area Luar ──────────────────────────────
    async fetchRooms(params = {}) {
      this.isLoading = true;
      try {
        const response = await api.get('/master/rooms', { params });
        this.rooms = response.data || [];
        return this.rooms;
      } finally {
        this.isLoading = false;
      }
    },

    async fetchRoomOrigins(unitId = null) {
      const params = unitId ? { unit_id: unitId } : {};
      const response = await api.get('/master/room-origins', { params });
      this.roomOrigins = response.data || [];
      return this.roomOrigins;
    },

    async createRoomBatch(payload) {
      this.isSubmitting = true;
      try {
        const response = await api.post('/master/rooms/batch', payload);
        const created = response.data || [];
        this.rooms = [...created, ...this.rooms];
        return response;
      } finally {
        this.isSubmitting = false;
      }
    },

    async updateRoom(id, payload) {
      this.isSubmitting = true;
      try {
        const response = await api.put(`/master/rooms/${id}`, payload);
        const idx = this.rooms.findIndex(r => r.id === id);
        if (idx !== -1) this.rooms[idx] = response.data;
        return response.data;
      } finally {
        this.isSubmitting = false;
      }
    },

    async toggleRoomActive(id) {
      const response = await api.post(`/master/rooms/${id}/toggle-active`);
      const idx = this.rooms.findIndex(r => r.id === id);
      if (idx !== -1) this.rooms[idx] = response.data;
      return response.data;
    },

    async deleteRoom(id) {
      await api.delete(`/master/rooms/${id}`);
      this.rooms = this.rooms.filter(r => r.id !== id);
    },

    // ── Vendors ────────────────────────────────────────
    async fetchVendors(params = {}) {
      this.isLoading = true;
      try {
        const response = await api.get('/master/vendors', { params });
        this.vendors = response.data;
      } finally {
        this.isLoading = false;
      }
    },

    async createVendor(payload) {
      this.isSubmitting = true;
      try {
        const response = await api.post('/master/vendors', payload);
        this.vendors.push(response.data);
        return response.data;
      } finally {
        this.isSubmitting = false;
      }
    },

    async updateVendor(id, payload) {
      this.isSubmitting = true;
      try {
        const response = await api.put(`/master/vendors/${id}`, payload);
        const idx = this.vendors.findIndex(v => v.id === id);
        if (idx !== -1) this.vendors[idx] = response.data;
        return response.data;
      } finally {
        this.isSubmitting = false;
      }
    },

    async toggleVendorActive(id) {
      const response = await api.post(`/master/vendors/${id}/toggle-active`);
      const idx = this.vendors.findIndex(v => v.id === id);
      if (idx !== -1) this.vendors[idx] = response.data;
      return response.data;
    },

    async deleteVendor(id) {
      await api.delete(`/master/vendors/${id}`);
      this.vendors = this.vendors.filter(v => v.id !== id);
    },
  },
});
