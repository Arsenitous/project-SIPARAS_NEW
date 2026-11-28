<template>
  <div class="app-shell" :class="{ dark: isDark }">
    <!-- Sidebar -->
    <AppSidebar
      :pending-count="pendingCount"
      :is-dark="isDark"
      :is-mobile-open="isMobileOpen"
      @toggle-dark="toggleDark"
      @toggle-collapse="sidebarCollapsed = $event"
      @close="isMobileOpen = false"
    />

    <!-- Main Content Wrapper -->
    <div class="main-wrapper" :class="{ 'main-wrapper--collapsed': sidebarCollapsed }">
      <!-- Top Bar -->
      <header class="topbar">
        <div class="topbar-left">
          <!-- Hamburger Menu (Mobile Only) -->
          <button class="topbar-hamburger" @click="isMobileOpen = !isMobileOpen" aria-label="Buka Menu" id="hamburger-menu-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
              <line x1="3" y1="6" x2="21" y2="6"/>
              <line x1="3" y1="12" x2="21" y2="12"/>
              <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
          </button>
          <h1 class="topbar-title">{{ pageTitle }}</h1>
        </div>
        <div class="topbar-right">
          <!-- Bell Notification -->
          <div style="position:relative;">
            <button
              class="topbar-icon-btn"
              @click.stop="toggleNotifPanel"
              title="Notifikasi & Peringatan SLO"
              id="notif-bell-btn"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
              <span v-if="totalAlertsCount > 0" class="topbar-badge">
                {{ totalAlertsCount > 99 ? '99+' : totalAlertsCount }}
              </span>
            </button>

            <!-- Notification Panel Dropdown -->
            <transition name="notif-drop">
              <div v-if="showNotifPanel" class="notif-panel" @click.stop>
                <div class="notif-header">
                  <div>
                    <h3>🔔 Notifikasi & SLO</h3>
                    <p class="notif-sub" v-if="totalAlertsCount > 0">
                      {{ totalAlertsCount }} pengingat aktif
                    </p>
                  </div>
                  <div style="display:flex;align-items:center;gap:0.25rem;">
                    <button
                      class="btn btn-ghost btn-sm"
                      @click="fetchNotifications"
                      :disabled="notifLoading"
                      title="Segarkan Notifikasi"
                      style="font-size:0.9rem;padding:0.2rem 0.45rem;"
                    >
                      <span :class="{ 'notif-spin': notifLoading }">↺</span>
                    </button>
                    <button class="btn btn-ghost btn-sm" @click="showNotifPanel = false" style="font-size:1rem;line-height:1;">✕</button>
                  </div>
                </div>

                <!-- Summary Strip -->
                <div v-if="hasSloOrRevSummary" class="notif-summary-strip">
                  <span v-if="notifSummary.slo_breached_count > 0" class="notif-sum-pill notif-sum--danger">
                    🔴 {{ notifSummary.slo_breached_count }} Lewat SLO
                  </span>
                  <span v-if="notifSummary.slo_warning_count > 0" class="notif-sum-pill notif-sum--warning">
                    🟡 {{ notifSummary.slo_warning_count }} Waspada
                  </span>
                  <span v-if="notifSummary.revision_count > 0" class="notif-sum-pill notif-sum--purple">
                    🔄 {{ notifSummary.revision_count }} Revisi
                  </span>
                  <span v-if="notifSummary.preventive_overdue_count > 0" class="notif-sum-pill notif-sum--danger">
                    🛠️ {{ notifSummary.preventive_overdue_count }} Preventif
                  </span>
                </div>

                <!-- Quick Tabs -->
                <div v-if="notifItems.length > 0" class="notif-tabs">
                  <button
                    type="button"
                    class="notif-tab"
                    :class="{ active: notifTab === 'all' }"
                    @click="notifTab = 'all'"
                  >
                    Semua ({{ notifItems.length }})
                  </button>
                  <button
                    type="button"
                    class="notif-tab"
                    :class="{ active: notifTab === 'slo' }"
                    @click="notifTab = 'slo'"
                  >
                    SLO & Kritis ({{ sloNotifCount }})
                  </button>
                  <button
                    type="button"
                    class="notif-tab"
                    :class="{ active: notifTab === 'other' }"
                    @click="notifTab = 'other'"
                  >
                    Antrean & Lain ({{ otherNotifCount }})
                  </button>
                </div>

                <!-- Empty State -->
                <div v-if="!notifLoading && filteredNotifItems.length === 0" class="notif-empty">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:36px;height:36px;opacity:0.3"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/></svg>
                  <p>Semua aman, tidak ada notifikasi baru.</p>
                </div>

                <!-- Items -->
                <div v-else class="notif-list">
                  <div
                    v-for="item in filteredNotifItems"
                    :key="item.id"
                    class="notif-item"
                    @click="openNotifTarget(item)"
                  >
                    <div class="notif-dot" :class="`notif-dot--${item.severity}`"></div>
                    <div class="notif-content">
                      <div class="notif-item-top">
                        <p class="notif-title">{{ item.title }}</p>
                        <span v-if="item.slo_label" class="notif-slo-tag" :class="`notif-slo--${item.severity}`">
                          {{ item.slo_label }}
                        </span>
                      </div>
                      <p class="notif-text">{{ item.message }}</p>
                      <p class="notif-time">{{ formatNotifTime(item.created_at) }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </transition>
          </div>

          <!-- User greeting -->
          <div class="topbar-user" v-if="authStore.user">
            <span class="topbar-user-name">{{ formatRole(authStore.user?.role) }}</span>
          </div>
        </div>
      </header>


      <!-- Page Content -->
      <main class="page-content">
        <router-view v-slot="{ Component }">
          <transition name="fade" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </main>

      <!-- Footer -->
      <footer class="app-footer">
        <span>© 2026 Yayasan Gereja Protestan Kampung Bali (YGPKB)</span>
        <span class="footer-sep">·</span>
        <span>Sistem Informasi Prasarana & Sarana (SIPARAS)</span>
      </footer>
    </div>

    <!-- Global UI Layers -->
    <ToastNotification />
    <ConfirmModal />
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import api from '@/services/api';
import AppSidebar from '@/components/AppSidebar.vue';
import ToastNotification from '@/components/ToastNotification.vue';
import ConfirmModal from '@/components/ConfirmModal.vue';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

// Dark mode
const isDark = ref(localStorage.getItem('siparas-dark') === 'true');
const toggleDark = () => {
  isDark.value = !isDark.value;
  localStorage.setItem('siparas-dark', isDark.value);
};

// Sidebar state
const sidebarCollapsed = ref(false);

// Mobile sidebar drawer state
const isMobileOpen = ref(false);

// Notification & Action Queue state
const showNotifPanel = ref(false);
const notifLoading = ref(false);
const notifTab = ref('all');
const notifItems = ref([]);
const notifSummary = ref({
  total_alerts: 0,
  action_queue_count: 0,
  slo_breached_count: 0,
  slo_warning_count: 0,
  revision_count: 0,
  preventive_overdue_count: 0,
});

const pendingCount = computed(() => Number(notifSummary.value.action_queue_count || 0));
const totalAlertsCount = computed(() => Number(notifSummary.value.total_alerts || notifItems.value.length || 0));
const hasSloOrRevSummary = computed(() => {
  const s = notifSummary.value;
  return (s.slo_breached_count + s.slo_warning_count + s.revision_count + s.preventive_overdue_count) > 0;
});

const isSloCriticalType = (type) => ['slo_breached', 'slo_warning', 'preventive_overdue'].includes(type);
const sloNotifCount = computed(() => notifItems.value.filter(i => isSloCriticalType(i.type)).length);
const otherNotifCount = computed(() => notifItems.value.filter(i => !isSloCriticalType(i.type)).length);
const filteredNotifItems = computed(() => {
  if (notifTab.value === 'slo') return notifItems.value.filter(i => isSloCriticalType(i.type));
  if (notifTab.value === 'other') return notifItems.value.filter(i => !isSloCriticalType(i.type));
  return notifItems.value;
});

const fetchNotifications = async () => {
  if (!authStore.token) return;
  notifLoading.value = true;
  try {
    const res = await api.get('/notifications');
    if (res?.data) {
      notifSummary.value = res.data.summary || notifSummary.value;
      notifItems.value = res.data.items || [];
    }
  } catch {
    // Abaikan error polling latar belakang agar UI tetap responsif
  } finally {
    notifLoading.value = false;
  }
};

const toggleNotifPanel = () => {
  showNotifPanel.value = !showNotifPanel.value;
  if (showNotifPanel.value) {
    fetchNotifications();
  }
};

const openNotifTarget = (item) => {
  showNotifPanel.value = false;
  if (item?.route) {
    router.push(item.route);
  }
};

const formatNotifTime = (iso) => {
  if (!iso) return 'Aktif';
  const diffMin = Math.floor((Date.now() - new Date(iso).getTime()) / 60000);
  if (diffMin < 1) return 'Baru saja';
  if (diffMin < 60) return `${diffMin} menit lalu`;
  const diffHr = Math.floor(diffMin / 60);
  if (diffHr < 24) return `${diffHr} jam lalu`;
  const diffDay = Math.floor(diffHr / 24);
  return `${diffDay} hari lalu`;
};

// Page title from route meta or name
const pageTitle = computed(() => {
  const titles = {
    'dashboard': 'Dashboard',
    'all-tickets': 'Daftar Semua Tiket',
    'ticket-create': 'Buat Tiket Baru',
    'ticket-detail': 'Detail Tiket',
    'asp-review-queue': 'Antrean Review ASP',
    'kd-approval-desk': 'Meja Approval KD',
    'po-management': 'Manajemen PO & BAST',
    'preventive-schedules': 'Jadwal Pemeliharaan Preventif',
    'master-units': 'Master Unit Operasional',
    'master-vendors': 'Master Mitra Vendor',
    'master-slo': 'Target SLO Tiket',
    'executive-reports': 'Laporan Eksekutif',
    'asp-reports': authStore.user?.role === 'kepsek' ? 'Laporan Unit Sekolah' : 'Laporan Wilayah ASP',
    'reports': (() => {
      const r = authStore.user?.role;
      if (r === 'kepsek') return 'Laporan Unit Sekolah';
      if (r === 'asp_wilayah') return 'Laporan Wilayah ASP';
      if (r === 'kd_sarpras') return 'Laporan Realisasi Sarpras';
      if (['koordinator_ski', 'koordinator_utama'].includes(r)) return 'Laporan Eksekutif Sarpras';
      return 'Laporan Rekapitulasi Sarpras';
    })(),
    'master-data': 'Master Data',
    'user-management': 'Manajemen Pengguna',
  };
  return titles[route.name] || 'SIPARAS';
});

const formatRole = (role) => {
  const map = {
    superadmin: 'Super Admin',
    kepsek: 'Kepala Sekolah',
    dept_ygpkb: 'Departemen YGPKB',
    asp_wilayah: 'ASP Wilayah',
    kd_sarpras: 'KD Sarpras',
    admin_sarpras: 'Admin Sarpras',
    koordinator_ski: 'Koordinator SKI',
    koordinator_utama: 'Koordinator Utama',
  };
  return map[role] || role || '—';
};

let pollTimer = null;
const handleOutsideClick = () => { showNotifPanel.value = false; };
const handleRefreshEvent = () => { fetchNotifications(); };

watch(() => authStore.user?.id, (newId) => {
  if (newId) fetchNotifications();
});

onMounted(() => {
  document.addEventListener('click', handleOutsideClick);
  window.addEventListener('siparas:refresh-notifications', handleRefreshEvent);
  fetchNotifications();
  pollTimer = setInterval(fetchNotifications, 60000);
});

onUnmounted(() => {
  document.removeEventListener('click', handleOutsideClick);
  window.removeEventListener('siparas:refresh-notifications', handleRefreshEvent);
  if (pollTimer) clearInterval(pollTimer);
});
</script>

<style>
/* ── APP SHELL ── */
.app-shell {
  min-height: 100vh;
  display: flex;
  background: var(--bg-page);
  transition: background var(--transition-base);
}

/* ── MAIN WRAPPER ── */
.main-wrapper {
  flex: 1;
  margin-left: var(--sidebar-width, 180px);
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  min-width: 0;
}
.main-wrapper--collapsed {
  margin-left: var(--sidebar-collapsed, 68px);
}

/* ── TOPBAR ── */
.topbar {
  position: sticky;
  top: 0;
  z-index: 50;
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: var(--topbar-height, 64px);
  padding: 0 1.75rem;
  background: var(--bg-card);
  border-bottom: 1px solid var(--border-color);
  backdrop-filter: blur(8px);
  box-shadow: var(--shadow-sm);
}
.topbar-title {
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--text-primary);
}
.topbar-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

/* Hamburger — hidden on desktop, shown on mobile via media query */
.topbar-hamburger {
  display: none;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  cursor: pointer;
  color: var(--text-secondary);
  transition: all 0.2s;
  flex-shrink: 0;
}
.topbar-hamburger:hover { background: var(--color-info-bg); color: var(--color-info); border-color: var(--color-info-border); }
.topbar-hamburger svg { width: 18px; height: 18px; }

.topbar-right {
  display: flex;
  align-items: center;
  gap: 1rem;
}
.topbar-icon-btn {
  position: relative;
  width: 38px;
  height: 38px;
  border-radius: 10px;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: var(--text-secondary);
  transition: all 0.2s;
}
.topbar-icon-btn:hover { background: var(--color-info-bg); color: var(--color-info); border-color: var(--color-info-border); }
.topbar-icon-btn svg { width: 18px; height: 18px; }
.topbar-badge {
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 18px;
  height: 18px;
  background: var(--color-error);
  color: #fff;
  font-size: 0.65rem;
  font-weight: 700;
  border-radius: 999px;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0 4px;
  border: 2px solid var(--bg-card);
}
.topbar-user-name {
  font-size: 0.875rem;
  font-weight: 600;
  color: var(--text-secondary);
}

/* ── NOTIFICATION PANEL ── */
.notif-panel {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: 370px;
  max-width: calc(100vw - 24px);
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  box-shadow: 0 16px 48px rgba(0,0,0,0.18);
  z-index: 300;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}
.notif-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid var(--border-color);
}
.notif-header h3 { font-size: 0.9rem; font-weight: 700; margin: 0; }
.notif-sub { font-size: 0.72rem; color: var(--text-muted); margin-top: 2px; }
.notif-spin { display: inline-block; animation: spinNotif 0.8s linear infinite; }
@keyframes spinNotif { to { transform: rotate(360deg); } }

.notif-summary-strip {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  padding: 0.5rem 1rem;
  background: var(--bg-page);
  border-bottom: 1px solid var(--border-color);
}
.notif-sum-pill {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.14rem 0.5rem;
  border-radius: 999px;
}
.notif-sum--danger  { background: #fee2e2; color: #b91c1c; }
.notif-sum--warning { background: #fef3c7; color: #92400e; }
.notif-sum--purple  { background: #f3e8ff; color: #7e22ce; }

.notif-tabs {
  display: flex;
  gap: 0.25rem;
  padding: 0.45rem 0.75rem;
  border-bottom: 1px solid var(--border-color);
}
.notif-tab {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 0.72rem;
  font-weight: 600;
  color: var(--text-muted);
  padding: 0.3rem 0.4rem;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.15s;
}
.notif-tab.active {
  background: rgba(26, 58, 107, 0.1);
  color: var(--color-primary);
}
.notif-empty {
  padding: 2rem 1.5rem;
  text-align: center;
  color: var(--text-muted);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.65rem;
}
.notif-empty p { font-size: 0.84rem; }
.notif-list {
  max-height: 360px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
}
.notif-item {
  display: flex;
  gap: 0.7rem;
  padding: 0.78rem 1rem;
  align-items: flex-start;
  border-bottom: 1px solid var(--border-color);
  cursor: pointer;
  transition: background 0.14s;
}
.notif-item:last-child { border-bottom: none; }
.notif-item:hover { background: var(--bg-page); }
.notif-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--color-primary); margin-top: 6px; flex-shrink: 0; }
.notif-dot--danger  { background: #dc2626; box-shadow: 0 0 0 3px rgba(220,38,38,0.16); }
.notif-dot--warning { background: #d97706; box-shadow: 0 0 0 3px rgba(217,119,6,0.16); }
.notif-dot--success { background: #16a34a; }
.notif-dot--info    { background: #2563eb; }

.notif-content { flex: 1; min-width: 0; }
.notif-item-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.4rem;
}
.notif-title {
  font-size: 0.79rem;
  font-weight: 700;
  color: var(--text-primary);
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.notif-slo-tag {
  font-size: 0.67rem;
  font-weight: 700;
  padding: 1px 7px;
  border-radius: 999px;
  white-space: nowrap;
  flex-shrink: 0;
}
.notif-slo--danger  { background: #fee2e2; color: #991b1b; }
.notif-slo--warning { background: #fef3c7; color: #92400e; }
.notif-slo--info    { background: #dbeafe; color: #1e40af; }
.notif-slo--success { background: #dcfce7; color: #15803d; }

.notif-text {
  font-size: 0.76rem;
  color: var(--text-secondary);
  line-height: 1.4;
  margin-top: 2px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.notif-time { font-size: 0.69rem; color: var(--text-muted); margin-top: 3px; }

/* ── PAGE CONTENT ── */
.page-content {
  flex: 1;
  padding: 1.75rem;
  max-width: 1280px;
  width: 100%;
  margin: 0 auto;
}

/* ── FOOTER ── */
.app-footer {
  padding: 1rem 1.75rem;
  border-top: 1px solid var(--border-color);
  display: flex;
  gap: 0.5rem;
  align-items: center;
  font-size: 0.75rem;
  color: var(--text-muted);
  flex-wrap: wrap;
}
.footer-sep { opacity: 0.4; }

/* ── MAIN WRAPPER (MOBILE) ── */
@media (max-width: 768px) {
  .main-wrapper {
    margin-left: 0 !important;
    width: 100%;
  }
  .topbar {
    padding: 0 1rem;
  }
  .topbar-hamburger {
    display: flex;
  }
  .topbar-user-name {
    display: none;
  }
  .page-content {
    padding: 1rem;
  }
  .app-footer {
    padding: 0.75rem 1rem;
    font-size: 0.7rem;
  }
}

/* ── PAGE TRANSITIONS ── */
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

/* ── NOTIF DROP ANIMATION ── */
.notif-drop-enter-active { animation: notif-in 0.22s cubic-bezier(0.34,1.56,0.64,1); }
.notif-drop-leave-active { animation: notif-out 0.16s ease forwards; }
@keyframes notif-in  { from { opacity:0; transform:translateY(-10px) scale(0.95); } to { opacity:1; transform:translateY(0) scale(1); } }
@keyframes notif-out { from { opacity:1; transform:scale(1); } to { opacity:0; transform:translateY(-6px) scale(0.97); } }
</style>
