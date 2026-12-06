<template>
  <div class="app-shell" :class="{ dark: isDark }">
    <!-- Sidebar -->
    <AppSidebar
      :pending-count="pendingCount"
      :notif-new-count="unreadMovementCount"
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

            <!-- Gmail-Style Notification Popover (Opsi A) -->
            <transition name="notif-drop">
              <div v-if="showNotifPanel" class="notif-panel notif-panel--gmail" @click.stop>
                <div class="notif-header">
                  <div>
                    <div class="notif-header-title-row">
                      <h3>🔔 Notifikasi Pergerakan</h3>
                      <span class="notif-count-badge">
                        {{ totalAlertsCount }} item ({{ unreadMovementCount }} baru)
                      </span>
                    </div>
                    <p class="notif-sub">
                      Klik baris untuk membuka tiket (ditandai dilihat) · Klik <strong>Hapus</strong> untuk membersihkan
                    </p>
                  </div>
                  <div class="notif-header-actions">
                    <button
                      v-if="notifItems.length > 0"
                      type="button"
                      class="btn-notif-delete-all"
                      :disabled="deletingAll"
                      @click="deleteAllNotifs"
                      title="Hapus seluruh notifikasi dari inbox"
                    >
                      {{ deletingAll ? 'Menghapus…' : '🗑️ Hapus Semua' }}
                    </button>
                    <button
                      type="button"
                      class="btn-notif-fullpage"
                      @click="goToFullInbox"
                      title="Buka halaman Inbox Notifikasi penuh (/notifications)"
                    >
                      Buka Inbox Penuh ↗
                    </button>
                    <button
                      type="button"
                      class="btn btn-ghost btn-sm"
                      @click="fetchNotifications"
                      :disabled="notifLoading"
                      title="Segarkan Notifikasi"
                      style="font-size:0.9rem;padding:0.2rem 0.45rem;"
                    >
                      <span :class="{ 'notif-spin': notifLoading }">↺</span>
                    </button>
                    <button type="button" class="btn btn-ghost btn-sm" @click="showNotifPanel = false" style="font-size:1rem;line-height:1;">✕</button>
                  </div>
                </div>

                <!-- Gmail Inbox List Body -->
                <div class="notif-list">
                  <GmailNotificationList
                    :items="notifItems"
                    :loading="notifLoading"
                    :deleting-id="deletingNotifId"
                    empty-title="Inbox notifikasi bersih!"
                    empty-sub="Tidak ada notifikasi pergerakan tiket saat ini. Antrean kerja tetap muncul pada badge Sidebar."
                    @open="openNotifTarget"
                    @delete="deleteNotifItem"
                  />
                </div>

                <!-- Footer -->
                <div class="notif-footer">
                  <span>Klik baris → buka tiket tanpa menghapus</span>
                  <span>Riwayat log pada detail tiket tetap tersimpan permanen</span>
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
import GmailNotificationList from '@/components/GmailNotificationList.vue';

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
const deletingNotifId = ref(null);
const deletingAll = ref(false);
const notifItems = ref([]);
const notifSummary = ref({
  total_notifications: 0,
  total_alerts: 0,
  new_count: 0,
  unread_movement_count: 0,
  action_queue_count: 0,
  slo_breached_count: 0,
  revision_count: 0,
  preventive_overdue_count: 0,
});

const pendingCount = computed(() => Number(notifSummary.value.action_queue_count || 0));
const unreadMovementCount = computed(() => Number(notifSummary.value.new_count ?? notifSummary.value.unread_movement_count ?? 0));
const totalAlertsCount = computed(() => Number(notifSummary.value.total_notifications ?? notifSummary.value.total_alerts ?? 0));

const emitExternalSync = () => {
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('siparas:sync-notifications-view'));
  }
};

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

const deleteNotifItem = async (item) => {
  const notifId = item?.notification_id || item?.id;
  if (!notifId) return;

  deletingNotifId.value = notifId;
  try {
    await api.delete(`/notifications/${notifId}`);
    notifItems.value = notifItems.value.filter(row => (row.notification_id || row.id) !== notifId);
    if (notifSummary.value.total_notifications > 0) notifSummary.value.total_notifications--;
    if (notifSummary.value.total_alerts > 0) notifSummary.value.total_alerts--;
    if (!item.is_seen) {
      if (notifSummary.value.new_count > 0) notifSummary.value.new_count--;
      if (notifSummary.value.unread_movement_count > 0) notifSummary.value.unread_movement_count--;
    }
    emitExternalSync();
  } catch {
    // Abaikan
  } finally {
    deletingNotifId.value = null;
  }
};

const deleteAllNotifs = async () => {
  deletingAll.value = true;
  try {
    await api.delete('/notifications');
    notifItems.value = [];
    notifSummary.value.total_notifications = 0;
    notifSummary.value.total_alerts = 0;
    notifSummary.value.new_count = 0;
    notifSummary.value.unread_movement_count = 0;
    emitExternalSync();
  } catch {
    // Abaikan
  } finally {
    deletingAll.value = false;
  }
};

const goToFullInbox = () => {
  showNotifPanel.value = false;
  router.push('/notifications');
};

const toggleNotifPanel = () => {
  showNotifPanel.value = !showNotifPanel.value;
  if (showNotifPanel.value) {
    fetchNotifications();
  }
};

const openNotifTarget = async (item) => {
  const notifId = item?.notification_id || item?.id;
  if (notifId && !item.is_seen) {
    item.is_seen = true;
    item.is_unread = false;
    if (notifSummary.value.new_count > 0) notifSummary.value.new_count--;
    if (notifSummary.value.unread_movement_count > 0) notifSummary.value.unread_movement_count--;
    api.post(`/notifications/${notifId}/seen`)
      .then(() => emitExternalSync())
      .catch(() => {});
  }
  showNotifPanel.value = false;
  if (item?.route) {
    router.push(item.route);
  }
};

// Page title from route meta or name
const pageTitle = computed(() => {
  const titles = {
    'dashboard': 'Dashboard',
    'notifications-inbox': 'Inbox Notifikasi Pergerakan',
    'manual-book': 'Manual Book SIPARAS',
    'all-tickets': 'Daftar Semua Tiket',
    'ticket-create': 'Buat Tiket Baru',
    'ticket-detail': 'Detail Tiket',
    'asp-review-queue': 'Antrean Review ASP',
    'kd-approval-desk': 'Meja Approval KD',
    'po-management': 'Manajemen PO & BAST',
    'preventive-schedules': 'Jadwal Pemeliharaan Preventif',
    'master-units': 'Master Unit Operasional',
    'master-rooms': 'Master Ruangan & Area Lokasi',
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
  min-height: 100dvh;
  display: flex;
  background: var(--bg-page);
  overflow-x: clip;
  max-width: 100%;
  transition: background var(--transition-base);
}

/* ── MAIN WRAPPER ── */
.main-wrapper {
  flex: 1;
  margin-left: var(--sidebar-width, 180px);
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  min-height: 100dvh;
  transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  min-width: 0;
  max-width: 100%;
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
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.topbar-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 0;
  flex: 1;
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
  width: min(720px, calc(100vw - 24px));
  max-height: calc(100dvh - 88px);
  background: var(--bg-card);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  box-shadow: 0 18px 48px rgba(0, 0, 0, 0.2);
  z-index: 300;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}
.notif-header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid var(--border-color);
  flex-shrink: 0;
}
.notif-header-title-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.notif-header h3 { font-size: 0.92rem; font-weight: 800; margin: 0; }
.notif-count-badge {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 0.12rem 0.52rem;
  border-radius: 999px;
  background: var(--color-info-bg);
  color: var(--color-info);
  border: 1px solid var(--color-info-border);
}
.notif-sub { font-size: 0.72rem; color: var(--text-muted); margin-top: 2px; }
.notif-header-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.35rem;
}
.btn-notif-delete-all {
  padding: 0.28rem 0.62rem;
  border-radius: 6px;
  border: 1px solid var(--color-error-border, #fecaca);
  background: var(--color-error-bg, #fef2f2);
  color: var(--color-error, #dc2626);
  font-size: 0.72rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.14s ease;
}
.btn-notif-delete-all:hover:not(:disabled) { background: #fee2e2; color: #991b1b; }
.btn-notif-delete-all:disabled { opacity: 0.55; cursor: wait; }
.btn-notif-fullpage {
  padding: 0.28rem 0.62rem;
  border-radius: 6px;
  border: 1px solid var(--color-info-border, #bfdbfe);
  background: var(--color-info-bg, #eff6ff);
  color: var(--color-info, #2563eb);
  font-size: 0.72rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.14s ease;
}
.btn-notif-fullpage:hover { opacity: 0.88; }
.notif-spin { display: inline-block; animation: spinNotif 0.8s linear infinite; }
@keyframes spinNotif { to { transform: rotate(360deg); } }

.notif-list {
  flex: 1;
  min-height: 0;
  max-height: 440px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
}
.notif-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 0.4rem;
  padding: 0.55rem 1rem;
  background: var(--bg-page);
  border-top: 1px solid var(--border-color);
  font-size: 0.7rem;
  color: var(--text-muted);
  flex-shrink: 0;
}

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
  .topbar-title {
    font-size: 0.98rem;
  }
  .notif-panel {
    position: fixed;
    top: calc(var(--topbar-height, 64px) + 6px);
    left: 0.75rem;
    right: 0.75rem;
    width: auto;
    max-height: calc(100dvh - var(--topbar-height, 64px) - 18px);
  }
  .notif-header {
    padding: 0.7rem 0.85rem;
    gap: 0.45rem;
  }
  .notif-list {
    max-height: none;
  }
  .notif-footer {
    padding: 0.5rem 0.85rem;
    font-size: 0.68rem;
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
