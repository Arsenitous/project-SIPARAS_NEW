import { defineStore } from 'pinia';
import api from '@/services/api';

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('access_token') || null,
    user: (() => {
      try {
        return JSON.parse(localStorage.getItem('auth_user') || 'null');
      } catch {
        return null;
      }
    })(),
  }),
  getters: {
    isAuthenticated: (state) => !!state.token,
    isKepsek: (state) => state.user?.role === 'kepsek',
    isDeptYGPKB: (state) => state.user?.role === 'dept_ygpkb',
    isASP: (state) => state.user?.role === 'asp_wilayah',
    isKD: (state) => state.user?.role === 'kd_sarpras',
    isAdmin: (state) => state.user?.role === 'admin_sarpras',
    isKoordinatorSKI: (state) => state.user?.role === 'koordinator_ski',
    isKoordinatorUtama: (state) => state.user?.role === 'koordinator_utama',
  },
  actions: {
    async login(credentials) {
      const response = await api.post('/auth/login', credentials);
      this.token = response.data.access_token;
      this.user = response.data.user;
      localStorage.setItem('access_token', this.token);
      localStorage.setItem('auth_user', JSON.stringify(this.user));
      return response;
    },
    async fetchUserProfile() {
      if (!this.token) return;
      try {
        const response = await api.get('/auth/me');
        this.user = response.data;
        localStorage.setItem('auth_user', JSON.stringify(this.user));
      } catch (error) {
        await this.logout();
      }
    },
    async logout() {
      const currentToken = this.token;
      this.token = null;
      this.user = null;
      localStorage.removeItem('access_token');
      localStorage.removeItem('auth_user');
      try {
        if (currentToken) {
          await api.post('/auth/logout', {}, {
            headers: { Authorization: `Bearer ${currentToken}` }
          });
        }
      } catch {
        // Abaikan error saat logout (mis. token sudah kedaluwarsa atau server restart)
      }
    }
  }
});
