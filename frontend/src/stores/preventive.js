import { defineStore } from 'pinia';
import api from '@/services/api';

export const usePreventiveStore = defineStore('preventive', {
  state: () => ({
    schedules: [],
    summary: {
      total: 0,
      safe: 0,
      due: 0,
      overdue: 0,
    },
    isLoading: false,
  }),
  actions: {
    async fetchSchedules(params = {}) {
      this.isLoading = true;
      try {
        const response = await api.get('/preventive-schedules', { params });
        this.schedules = response.data || [];
        if (response.summary) {
          this.summary = response.summary;
        }
        return response;
      } finally {
        this.isLoading = false;
      }
    },
    async createSchedule(payload) {
      this.isLoading = true;
      try {
        const response = await api.post('/preventive-schedules', payload);
        return response;
      } finally {
        this.isLoading = false;
      }
    },
    async updateSchedule(id, payload) {
      this.isLoading = true;
      try {
        const response = await api.put(`/preventive-schedules/${id}`, payload);
        return response;
      } finally {
        this.isLoading = false;
      }
    },
    async deleteSchedule(id) {
      this.isLoading = true;
      try {
        const response = await api.delete(`/preventive-schedules/${id}`);
        return response;
      } finally {
        this.isLoading = false;
      }
    },
    async triggerService(id) {
      this.isLoading = true;
      try {
        const response = await api.post(`/preventive-schedules/${id}/trigger-service`);
        if (typeof window !== 'undefined') {
          window.dispatchEvent(new CustomEvent('siparas:refresh-notifications'));
        }
        return response;
      } finally {
        this.isLoading = false;
      }
    }
  }
});
