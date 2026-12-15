<template>
  <div class="login-page">
    <div class="login-container">
      <!-- Left Panel — Branding -->
      <div class="login-panel login-panel--brand">
        <div class="brand-content">
          <img src="/logo-ygpkb.png" alt="Logo YGPKB" class="brand-logo" />
          <h1 class="brand-title">SIPARAS</h1>
          <p class="brand-subtitle">Sistem Informasi Prasarana &amp; Sarana</p>
          <div class="brand-divider"></div>
          <p class="brand-org">Yayasan Gereja Protestan Kampung Bali</p>
          <div class="brand-features">
            <div class="brand-feature">
              <span class="brand-feature-icon"><ClipboardList :size="16" :stroke-width="1.75" /></span>
              <span>Manajemen Tiket Terpadu</span>
            </div>
            <div class="brand-feature">
              <span class="brand-feature-icon"><CheckSquare :size="16" :stroke-width="1.75" /></span>
              <span>Alur Persetujuan 4 Jalur</span>
            </div>
            <div class="brand-feature">
              <span class="brand-feature-icon"><FileText :size="16" :stroke-width="1.75" /></span>
              <span>Penerbitan PO &amp; BAST Digital</span>
            </div>
            <div class="brand-feature">
              <span class="brand-feature-icon"><BarChart3 :size="16" :stroke-width="1.75" /></span>
              <span>Laporan Eksekutif Real-Time</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Panel — Form -->
      <div class="login-panel login-panel--form">
        <!-- Mobile logo (di luar card agar tidak pernah menutupi form input) -->
        <div class="login-mobile-brand">
          <img src="/logo-ygpkb.png" alt="YGPKB" class="login-mobile-logo" />
          <div>
            <h2 class="login-mobile-title">SIPARAS</h2>
            <p class="login-mobile-sub">YGPKB</p>
          </div>
        </div>

        <div class="login-form-card">
          <div class="login-form-header">
            <h2 class="login-form-title">Selamat Datang</h2>
            <p class="login-form-sub">Masuk ke akun SIPARAS Anda</p>
          </div>

          <!-- Session Expired Alert -->
          <div v-if="sessionExpired" class="login-alert login-alert--warning" style="margin-bottom: 1rem;">
            <AlertTriangle :size="16" :stroke-width="1.75" />
            <span>Sesi Anda telah berakhir. Silakan masuk kembali.</span>
          </div>

          <form @submit.prevent="handleLogin" class="login-form" novalidate>
            <!-- Username -->
            <div class="form-group">
              <label for="login-username" class="form-label">Username atau Email</label>
              <div class="input-wrapper">
                <span class="input-icon">
                  <User :size="16" :stroke-width="1.75" />
                </span>
                <input
                  id="login-username"
                  v-model="form.username"
                  type="text"
                  class="form-input input-with-icon"
                  placeholder="Masukkan username atau email"
                  autocomplete="username"
                  required
                  :disabled="isLoading"
                />
              </div>
              <p v-if="errors.username" class="field-error">{{ errors.username }}</p>
            </div>

            <!-- Password -->
            <div class="form-group">
              <label for="login-password" class="form-label">Password</label>
              <div class="input-wrapper">
                <span class="input-icon">
                  <Lock :size="16" :stroke-width="1.75" />
                </span>
                <input
                  id="login-password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  class="form-input input-with-icon input-with-icon-right"
                  placeholder="Masukkan password"
                  autocomplete="current-password"
                  required
                  :disabled="isLoading"
                />
                <!-- Eye Toggle -->
                <button
                  type="button"
                  class="input-eye-toggle"
                  @click="showPassword = !showPassword"
                  :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                  :disabled="isLoading"
                >
                  <EyeOff v-if="showPassword" :size="16" :stroke-width="1.75" />
                  <Eye v-else :size="16" :stroke-width="1.75" />
                </button>
              </div>
              <p v-if="errors.password" class="field-error">{{ errors.password }}</p>
            </div>

            <!-- Error alert -->
            <div v-if="errorMsg" class="login-alert login-alert--error">
              <AlertCircle :size="16" :stroke-width="1.75" />
              <span>{{ errorMsg }}</span>
            </div>

            <!-- Submit -->
            <button type="submit" class="login-btn" :disabled="isLoading">
              <span v-if="isLoading" class="login-spinner"></span>
              <LogIn v-else :size="16" :stroke-width="1.75" />
              <span>{{ isLoading ? 'Sedang Masuk...' : 'Masuk ke SIPARAS' }}</span>
            </button>
          </form>

          <p class="login-footer-note">
            Butuh bantuan? Hubungi Admin Sarpras YGPKB
          </p>
        </div>
      </div>
    </div>

    <!-- Global Toast -->
    <ToastNotification />
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import {
  ClipboardList, CheckSquare, FileText, BarChart3,
  AlertTriangle, User, Lock, Eye, EyeOff, AlertCircle, LogIn,
} from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import ToastNotification from '@/components/ToastNotification.vue';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const toast = useToast();

const form = ref({ username: '', password: '' });
const isLoading = ref(false);
const showPassword = ref(false);
const errorMsg = ref('');
const errors = ref({});

const sessionExpired = computed(() => route.query.session === 'expired');

const handleLogin = async () => {
  errorMsg.value = '';
  errors.value = {};

  if (!form.value.username.trim()) {
    errors.value.username = 'Username atau email wajib diisi.';
    return;
  }
  if (!form.value.password) {
    errors.value.password = 'Password wajib diisi.';
    return;
  }

  isLoading.value = true;
  try {
    const payload = form.value.username.includes('@')
      ? { email: form.value.username.trim(), password: form.value.password }
      : { username: form.value.username.trim(), password: form.value.password };

    await authStore.login(payload);
    toast.success(`Selamat datang, ${authStore.user?.name}!`, 'Login Berhasil');
    const redirect = route.query.redirect || '/dashboard';
    router.push(redirect);
  } catch (error) {
    const msg =
      error?.message ||
      error?.errors?.login?.[0] ||
      error?.response?.data?.message ||
      'Terjadi kesalahan. Periksa koneksi atau hubungi admin.';
    errorMsg.value = msg;
    toast.error(msg, 'Login Gagal');
  } finally {
    isLoading.value = false;
  }
};
</script>

<style scoped>
/* ── PAGE ── */
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: stretch;
  position: relative;
  overflow: hidden;
  background: #0f2347;
  padding: 1.25rem;
}

/* ── CONTAINER ── */
.login-container {
  position: relative;
  z-index: 1;
  display: flex;
  width: 100%;
  max-width: 960px;
  margin: auto;
  border-radius: 6px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  overflow: hidden;
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.42);
  min-height: 560px;
}

/* ── PANELS ── */
.login-panel { flex: 1; }
.login-panel--brand {
  background: #1a3a6b;
  padding: 2.75rem 2.25rem;
  display: flex;
  align-items: center;
  justify-content: center;
  border-right: 1px solid rgba(255, 255, 255, 0.1);
}
.login-panel--form {
  background: var(--bg-card, #ffffff);
  padding: 2.75rem 2.25rem;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* ── BRAND PANEL ── */
.brand-content { text-align: center; color: #fff; max-width: 310px; }
.brand-logo { width: 140px; height: 90px; object-fit: contain; margin: 0 auto 1rem; filter: brightness(0) invert(1); }
.brand-title { font-size: 2rem; font-weight: 800; letter-spacing: 0.12em; color: #fff; }
.brand-subtitle { font-size: 0.85rem; color: rgba(255,255,255,0.72); margin-top: 0.25rem; }
.brand-divider { width: 44px; height: 2px; background: var(--color-accent, #c8a84b); margin: 1.15rem auto; border-radius: 2px; }
.brand-org { font-size: 0.84rem; color: var(--color-accent, #c8a84b); font-weight: 600; }
.brand-features { margin-top: 1.75rem; display: flex; flex-direction: column; gap: 0.75rem; text-align: left; }
.brand-feature {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  font-size: 0.84rem;
  color: rgba(255,255,255,0.86);
}
.brand-feature-icon {
  width: 28px;
  height: 28px;
  border-radius: 4px;
  background: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.14);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #e2e8f0;
  flex-shrink: 0;
}

/* ── FORM CARD ── */
.login-form-card { width: 100%; max-width: 360px; }
.login-mobile-brand {
  display: none;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1.25rem;
}
.login-mobile-logo { width: 40px; height: 40px; object-fit: contain; }
.login-mobile-title { font-size: 1.25rem; font-weight: 800; color: var(--color-primary, #1a3a6b); letter-spacing: 0.08em; }
.login-mobile-sub { font-size: 0.75rem; color: #64748b; }

.login-form-header { margin-bottom: 1.5rem; }
.login-form-title { font-size: 1.45rem; font-weight: 700; color: var(--text-primary, #0f172a); }
.login-form-sub { font-size: 0.85rem; color: var(--text-muted, #64748b); margin-top: 0.25rem; }

/* ── FORM ── */
.login-form { display: flex; flex-direction: column; gap: 1rem; }
.form-group { display: flex; flex-direction: column; gap: 0.35rem; }
.form-label { font-size: 0.76rem; font-weight: 700; color: var(--text-secondary, #475569); text-transform: uppercase; letter-spacing: 0.04em; }

.input-wrapper { position: relative; }
.input-icon {
  position: absolute;
  left: 0.8rem;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted, #94a3b8);
  display: flex;
  align-items: center;
}

.form-input {
  width: 100%;
  padding: 0.68rem 0.9rem;
  font-family: inherit;
  font-size: 0.9rem;
  color: var(--text-primary, #0f172a);
  background: var(--bg-input, #f8fafc);
  border: 1px solid var(--border-color, #cbd5e1);
  border-radius: 5px;
  outline: none;
  transition: border-color 0.15s, box-shadow 0.15s;
}
.form-input:focus { border-color: var(--color-primary, #1a3a6b); box-shadow: 0 0 0 2px rgba(26,58,107,0.12); background: var(--bg-card, #fff); }
.form-input::placeholder { color: var(--text-muted, #94a3b8); }
.input-with-icon { padding-left: 2.55rem; }
.input-with-icon-right { padding-right: 2.55rem; }

.input-eye-toggle {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  color: var(--text-muted, #94a3b8);
  display: flex;
  align-items: center;
  padding: 0.25rem;
  border-radius: 4px;
  transition: color 0.15s;
}
.input-eye-toggle:hover { color: var(--color-primary, #1a3a6b); }
.input-eye-toggle:disabled { opacity: 0.4; cursor: not-allowed; }

.field-error { font-size: 0.76rem; color: #dc2626; margin-top: 0.2rem; }

/* ── ALERTS ── */
.login-alert {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 0.85rem;
  border-radius: 5px;
  font-size: 0.84rem;
  font-weight: 500;
}
.login-alert--error  { background: var(--color-error-bg, #fef2f2); border: 1px solid var(--color-error-border, #fecaca); color: var(--color-error, #dc2626); }
.login-alert--warning{ background: var(--color-warning-bg, #fffbeb); border: 1px solid var(--color-warning-border, #fde68a); color: var(--color-warning, #b45309); }

/* ── SUBMIT BUTTON ── */
.login-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  width: 100%;
  padding: 0.75rem;
  background: var(--color-primary, #1a3a6b);
  color: #fff;
  font-family: inherit;
  font-size: 0.94rem;
  font-weight: 600;
  border: 1px solid var(--color-primary, #1a3a6b);
  border-radius: 5px;
  cursor: pointer;
  transition: background 0.15s;
  margin-top: 0.35rem;
}
.login-btn:hover:not(:disabled) {
  background: var(--color-primary-dark, #132c52);
  border-color: var(--color-primary-dark, #132c52);
}
.login-btn:disabled { opacity: 0.6; cursor: not-allowed; }
.login-footer-note { margin-top: 1.25rem; font-size: 0.78rem; color: var(--text-muted, #64748b); text-align: center; }
.login-spinner {
  width: 16px; height: 16px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ── RESPONSIVE ── */
@media (max-width: 720px) {
  .login-page {
    align-items: flex-start;
    overflow-y: auto;
    padding: 0;
  }

  /* WAJIB: override overflow:hidden dari desktop agar gradient kelihatan */
  .login-container {
    flex-direction: column;
    border-radius: 0;
    border: none;
    overflow: visible;
    box-shadow: none;
    margin: 0;
    max-width: 100%;
    min-height: 100vh;
    display: flex;
  }

  .login-panel--brand { display: none; }

  /* Panel form: stack brand header di atas card secara normal flow (anti-overlap) */
  .login-panel--form {
    flex: 1;
    padding: 0;
    background: transparent;
    align-items: stretch;
    justify-content: flex-start;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    min-height: 100dvh;
    position: relative;
  }

  /* Brand: normal flow di atas area biru, tidak pernah menutup form */
  .login-mobile-brand {
    display: flex;
    position: static;
    width: 100%;
    padding: 1.5rem 1.25rem 1.25rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    flex-shrink: 0;
    text-align: center;
  }

  .login-mobile-logo {
    width: 48px;
    height: 48px;
    object-fit: contain;
    filter: brightness(0) invert(1);
  }

  .login-mobile-title {
    font-size: 1.4rem;
    font-weight: 800;
    color: #fff;
    letter-spacing: 0.12em;
    line-height: 1;
  }

  .login-mobile-sub {
    font-size: 0.75rem;
    color: rgba(255, 255, 255, 0.72);
  }

  /* Card: mulai tepat di bawah brand, mengisi sisa tinggi viewport */
  .login-form-card {
    max-width: 100%;
    width: 100%;
    flex: 1;
    background: var(--bg-card, #fff);
    border-radius: 10px 10px 0 0;
    padding: 1.5rem 1.25rem 2rem;
    box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.25);
    position: relative;
    z-index: 2;
  }

  .login-form-header { margin-bottom: 1.15rem; }
  .login-form-title  { font-size: 1.3rem; }
  .login-form-sub    { font-size: 0.84rem; margin-top: 0.2rem; }
  .login-form        { gap: 0.9rem; }

  .login-btn {
    padding: 0.8rem;
    font-size: 0.95rem;
    border-radius: 5px;
  }

  .login-footer-note { margin-top: 1.15rem; font-size: 0.75rem; }
}

/* Layar sangat kecil (< 380px) */
@media (max-width: 380px) {
  .login-mobile-brand { padding: 1.2rem 1rem 1rem; }
  .login-mobile-title { font-size: 1.22rem; }
  .login-form-card { padding: 1.35rem 1rem 1.65rem; }
}
</style>
