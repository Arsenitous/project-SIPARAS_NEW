<template>
  <!-- Mobile Overlay Backdrop -->
  <transition name="overlay-fade">
    <div
      v-if="isMobileOpen"
      class="sidebar-overlay"
      @click="$emit('close')"
    />
  </transition>

  <aside class="sidebar" :class="{ 'sidebar--collapsed': effectiveCollapsed, 'sidebar--mobile-open': isMobileOpen }">
    <!-- Floating Edge Toggle Button (HANYA tampil di desktop saat sidebar di-minimize) -->
    <button
      v-if="effectiveCollapsed"
      class="sidebar-collapse-btn"
      @click="toggleCollapse"
      title="Perluas Sidebar"
      aria-label="Perluas Sidebar"
    >
      <ChevronRight :size="15" :stroke-width="1.75" />
    </button>

    <!-- Logo Area -->
    <div
      class="sidebar-logo"
      :class="{ 'sidebar-logo--collapsed': effectiveCollapsed, 'cursor-pointer': effectiveCollapsed }"
      @click="effectiveCollapsed && toggleCollapse()"
      :title="effectiveCollapsed ? 'Klik untuk memperluas sidebar' : ''"
    >
      <div class="sidebar-logo-inner">
        <img src="/logo-ygpkb.png" alt="YGPKB Logo" class="sidebar-logo-img" />
        <transition name="fade-text">
          <div v-if="!effectiveCollapsed" class="sidebar-logo-text">
            <span class="sidebar-appname">SIPARAS</span>
            <span class="sidebar-tagline">Sarpras YGPKB</span>
          </div>
        </transition>
      </div>

      <transition name="fade-text">
        <button v-if="!effectiveCollapsed && !isMobileViewport" class="sidebar-collapse-btn-header" @click.stop="toggleCollapse" title="Ciutkan Sidebar">
          <ChevronLeft :size="16" :stroke-width="1.75" />
        </button>
      </transition>

      <button v-if="isMobileViewport" class="sidebar-mobile-close-btn" @click.stop="$emit('close')" title="Tutup Menu" aria-label="Tutup Menu">
        <X :size="16" :stroke-width="1.75" />
      </button>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav">
      <div class="sidebar-nav-section">
        <p v-if="!effectiveCollapsed" class="sidebar-section-label">Menu Utama</p>

        <template v-for="item in menuItems" :key="item.to">
          <button
            v-if="item.requiresConfirm"
            type="button"
            class="sidebar-link sidebar-link--confirm"
            :class="{ active: isActive(item.to) }"
            :title="effectiveCollapsed ? item.label : ''"
            @click="handleManualBookClick"
          >
            <span class="sidebar-link-icon">
              <component :is="item.icon" :size="16" :stroke-width="1.75" />
            </span>
            <transition name="fade-text">
              <span v-if="!effectiveCollapsed" class="sidebar-link-label">{{ item.label }}</span>
            </transition>
          </button>

          <router-link
            v-else
            :to="item.to"
            class="sidebar-link"
            :class="{ active: isActive(item.to) }"
            :title="effectiveCollapsed ? item.label : ''"
          >
            <span class="sidebar-link-icon">
              <component :is="item.icon" :size="16" :stroke-width="1.75" />
            </span>
            <transition name="fade-text">
              <span v-if="!effectiveCollapsed" class="sidebar-link-label">{{ item.label }}</span>
            </transition>
            <!-- Badge -->
            <transition name="fade-text">
              <span v-if="!effectiveCollapsed && item.badge" class="sidebar-badge tabular-nums">{{ item.badge }}</span>
            </transition>
            <span v-if="effectiveCollapsed && item.badge" class="sidebar-badge-dot"></span>
          </router-link>
        </template>
      </div>

      <!-- Admin Section -->
      <div v-if="hasMasterAccess || hasUserMgmtAccess" class="sidebar-nav-section">
        <p v-if="!effectiveCollapsed" class="sidebar-section-label">Administrasi</p>

        <!-- Master Data Dropdown -->
        <div v-if="hasMasterAccess">
          <button
            class="sidebar-link sidebar-group-btn"
            :class="{ active: isMasterActive }"
            @click="toggleMasterGroup"
            :title="effectiveCollapsed ? 'Master Data' : ''"
          >
            <span class="sidebar-link-icon">
              <Database :size="16" :stroke-width="1.75" />
            </span>
            <transition name="fade-text">
              <span v-if="!effectiveCollapsed" class="sidebar-link-label">Master Data</span>
            </transition>
            <transition name="fade-text">
              <span v-if="!effectiveCollapsed" class="sidebar-group-chevron" :class="{ rotated: masterOpen }">
                <ChevronDown :size="14" :stroke-width="1.75" />
              </span>
            </transition>
          </button>

          <!-- Sub items -->
          <transition name="sub-expand">
            <div v-if="!effectiveCollapsed && masterOpen" class="sidebar-sub-group">
              <router-link to="/master-data/units" class="sidebar-sub-link" :class="{ active: isActive('/master-data/units') }">
                <span class="sub-icon">
                  <Building2 :size="15" :stroke-width="1.75" />
                </span>
                <span>Unit Operasional</span>
              </router-link>
              <router-link to="/master-data/rooms" class="sidebar-sub-link" :class="{ active: isActive('/master-data/rooms') }">
                <span class="sub-icon">
                  <DoorOpen :size="15" :stroke-width="1.75" />
                </span>
                <span>Ruangan &amp; Area</span>
              </router-link>
              <router-link to="/master-data/vendors" class="sidebar-sub-link" :class="{ active: isActive('/master-data/vendors') }">
                <span class="sub-icon">
                  <Factory :size="15" :stroke-width="1.75" />
                </span>
                <span>Mitra Vendor</span>
              </router-link>
              <router-link to="/master-data/slo" class="sidebar-sub-link" :class="{ active: isActive('/master-data/slo') }">
                <span class="sub-icon">
                  <Clock :size="15" :stroke-width="1.75" />
                </span>
                <span>Target SLO Tiket</span>
              </router-link>
            </div>
          </transition>

          <!-- Collapsed: show direct links with icons only (desktop only) -->
          <template v-if="effectiveCollapsed">
            <router-link to="/master-data/units" class="sidebar-link" :class="{ active: isActive('/master-data/units') }" title="Unit Operasional">
              <span class="sidebar-link-icon">
                <Building2 :size="16" :stroke-width="1.75" />
              </span>
            </router-link>
            <router-link to="/master-data/rooms" class="sidebar-link" :class="{ active: isActive('/master-data/rooms') }" title="Ruangan & Area">
              <span class="sidebar-link-icon">
                <DoorOpen :size="16" :stroke-width="1.75" />
              </span>
            </router-link>
            <router-link to="/master-data/vendors" class="sidebar-link" :class="{ active: isActive('/master-data/vendors') }" title="Mitra Vendor">
              <span class="sidebar-link-icon">
                <Factory :size="16" :stroke-width="1.75" />
              </span>
            </router-link>
            <router-link to="/master-data/slo" class="sidebar-link" :class="{ active: isActive('/master-data/slo') }" title="Target SLO Tiket">
              <span class="sidebar-link-icon">
                <Clock :size="16" :stroke-width="1.75" />
              </span>
            </router-link>
          </template>
        </div>

        <!-- Manajemen Pengguna -->
        <router-link
          v-if="hasUserMgmtAccess"
          to="/admin/users"
          class="sidebar-link"
          :class="{ active: isActive('/admin/users') }"
          :title="effectiveCollapsed ? 'Manajemen Pengguna' : ''"
        >
          <span class="sidebar-link-icon">
            <Users :size="16" :stroke-width="1.75" />
          </span>
          <transition name="fade-text">
            <span v-if="!effectiveCollapsed" class="sidebar-link-label">Manajemen Pengguna</span>
          </transition>
        </router-link>
      </div>
    </nav>

    <!-- Dark Mode Toggle -->
    <div class="sidebar-darkmode">
      <button class="sidebar-darkmode-btn" @click="$emit('toggle-dark')" :title="isDark ? 'Mode Terang' : 'Mode Gelap'">
        <Sun v-if="isDark" :size="15" :stroke-width="1.75" />
        <Moon v-else :size="15" :stroke-width="1.75" />
        <transition name="fade-text">
          <span v-if="!effectiveCollapsed">{{ isDark ? 'Mode Terang' : 'Mode Gelap' }}</span>
        </transition>
      </button>
    </div>

    <!-- User Profile Card -->
    <div class="sidebar-profile" :class="{ 'sidebar-profile--collapsed': effectiveCollapsed }">
      <template v-if="!effectiveCollapsed">
        <div class="sidebar-profile-avatar">
          {{ userInitials }}
        </div>
        <div class="sidebar-profile-info">
          <p class="sidebar-profile-name">{{ formatRole(authStore.user?.role) }}</p>
          <p class="sidebar-profile-role">{{ authStore.user?.username || authStore.user?.email }}</p>
          <p v-if="authStore.user?.unit" class="sidebar-profile-unit">{{ authStore.user.unit?.name }}</p>
        </div>
        <button class="sidebar-logout-btn" @click="handleLogout" title="Keluar">
          <LogOut :size="15" :stroke-width="1.75" />
        </button>
      </template>

      <!-- Collapsed Mode: Avatar Centered, and Centered Logout Button Below -->
      <template v-else>
        <div
          class="sidebar-profile-avatar"
          :title="`${authStore.user?.name || authStore.user?.username} (${formatRole(authStore.user?.role)})`"
        >
          {{ userInitials }}
        </div>
        <button
          class="sidebar-logout-btn sidebar-logout-btn--collapsed"
          @click="handleLogout"
          title="Keluar"
        >
          <LogOut :size="15" :stroke-width="1.75" />
        </button>
      </template>
    </div>
  </aside>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
  LayoutDashboard,
  FilePlus2,
  ClipboardList,
  ClipboardCheck,
  CheckCircle2,
  FileText,
  CalendarCheck,
  BarChart3,
  Bell,
  BookOpen,
  Database,
  Users,
  Building2,
  DoorOpen,
  Factory,
  Clock,
  ChevronLeft,
  ChevronRight,
  ChevronDown,
  X,
  Sun,
  Moon,
  LogOut,
} from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';

const props = defineProps({
  pendingCount: { type: Number, default: 0 },
  notifNewCount: { type: Number, default: 0 },
  isDark: { type: Boolean, default: false },
  isMobileOpen: { type: Boolean, default: false },
});
const emit = defineEmits(['toggle-dark', 'toggle-collapse', 'close']);

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();
const toast = useToast();
const { confirm } = useConfirm();
const isCollapsed = ref(false);
const isMobileViewport = ref(typeof window !== 'undefined' ? window.innerWidth <= 768 : false);
let mobileMq = null;

const syncViewport = (e) => {
  isMobileViewport.value = e ? e.matches : window.innerWidth <= 768;
};

onMounted(() => {
  if (typeof window !== 'undefined' && window.matchMedia) {
    mobileMq = window.matchMedia('(max-width: 768px)');
    syncViewport(mobileMq);
    if (mobileMq.addEventListener) mobileMq.addEventListener('change', syncViewport);
    else if (mobileMq.addListener) mobileMq.addListener(syncViewport);
  }
});

onUnmounted(() => {
  if (mobileMq) {
    if (mobileMq.removeEventListener) mobileMq.removeEventListener('change', syncViewport);
    else if (mobileMq.removeListener) mobileMq.removeListener(syncViewport);
  }
});

// Drawer mobile selalu full-width tanpa mode collapsed agar semua label terbaca jelas
const effectiveCollapsed = computed(() => !isMobileViewport.value && isCollapsed.value);

const toggleCollapse = () => {
  if (isMobileViewport.value) return;
  isCollapsed.value = !isCollapsed.value;
  emit('toggle-collapse', isCollapsed.value);
};
const isActive = (path) => {
  if (route.path === path) return true;

  if (path === '/dashboard') {
    return route.path === '/' || route.path === '/dashboard';
  }

  if (path === '/tickets') {
    if (route.path === '/tickets/create' || route.path === '/tickets/asp-review') {
      return false;
    }
    return route.path.startsWith('/tickets');
  }

  return route.path.startsWith(path + '/');
};

const userInitials = computed(() => {
  const role = authStore.user?.role || '';
  const abbr = {
    superadmin: 'SA', kepsek: 'KS', dept_ygpkb: 'DY',
    asp_wilayah: 'AS', kd_sarpras: 'KD', admin_sarpras: 'AD',
    koordinator_ski: 'SK', koordinator_utama: 'KU',
  };
  return abbr[role] || role.slice(0, 2).toUpperCase() || '?';
});

const formatRole = (role) => {
  if (!role) return '';
  const map = {
    kepsek: 'Kepala Sekolah',
    dept_ygpkb: 'Departemen YGPKB',
    asp_wilayah: 'ASP Wilayah',
    kd_sarpras: 'Kepala Divisi Sarpras',
    admin_sarpras: 'Admin Sarpras',
    koordinator_ski: 'Koordinator SKI',
    koordinator_utama: 'Koordinator Utama',
  };
  return map[role] || role;
};

const menuItems = computed(() => {
  const role = authStore.user?.role;
  const items = [
    { to: '/dashboard', label: 'Beranda', icon: LayoutDashboard },
  ];

  if (['superadmin', 'kepsek', 'dept_ygpkb', 'asp_wilayah', 'kd_sarpras'].includes(role)) {
    items.push({ to: '/tickets/create', label: 'Buat Tiket', icon: FilePlus2 });
  }

  items.push({ to: '/tickets', label: 'Daftar Tiket', icon: ClipboardList });

  if (role === 'asp_wilayah') {
    items.push({
      to: '/tickets/asp-review',
      label: 'Antrean Tinjauan ASP',
      icon: ClipboardCheck,
      badge: props.pendingCount > 0 ? props.pendingCount : null,
    });
  }

  if (role === 'kd_sarpras') {
    items.push({
      to: '/approval-desk',
      label: 'Persetujuan KD',
      icon: CheckCircle2,
      badge: props.pendingCount > 0 ? props.pendingCount : null,
    });
  }

  if (['admin_sarpras', 'kd_sarpras', 'asp_wilayah', 'koordinator_utama', 'koordinator_ski'].includes(role)) {
    items.push({ to: '/purchase-orders', label: 'Manajemen PO & BAST', icon: FileText });
  }

  if (['superadmin', 'admin_sarpras', 'kd_sarpras', 'asp_wilayah', 'kepsek', 'koordinator_ski', 'koordinator_utama'].includes(role)) {
    items.push({ to: '/preventive', label: 'Jadwal Preventif', icon: CalendarCheck });
  }

  if (role === 'kepsek') {
    items.push({ to: '/reports', label: 'Laporan Unit', icon: BarChart3 });
  } else if (role === 'asp_wilayah') {
    items.push({ to: '/reports', label: 'Laporan Wilayah', icon: BarChart3 });
  } else if (role === 'kd_sarpras') {
    items.push({ to: '/reports', label: 'Laporan Sarpras', icon: BarChart3 });
  } else if (['koordinator_ski', 'koordinator_utama'].includes(role)) {
    items.push({ to: '/reports', label: 'Laporan Eksekutif', icon: BarChart3 });
  } else if (['superadmin', 'admin_sarpras'].includes(role)) {
    items.push({ to: '/reports', label: 'Laporan Sarpras', icon: BarChart3 });
  }

  items.push({
    to: '/notifications',
    label: 'Inbox Notifikasi',
    icon: Bell,
    badge: props.notifNewCount > 0 ? props.notifNewCount : null,
  });

  items.push({
    to: '/manual-book',
    label: 'Manual Book',
    icon: BookOpen,
    requiresConfirm: true,
  });

  return items;
});

const hasMasterAccess = computed(() => ['superadmin', 'admin_sarpras', 'kd_sarpras'].includes(authStore.user?.role));
const hasUserMgmtAccess = computed(() => ['superadmin', 'kd_sarpras', 'admin_sarpras'].includes(authStore.user?.role));
const isMasterActive = computed(() => route.path.startsWith('/master-data'));

const masterOpen = ref(false);
const toggleMasterGroup = () => {
  if (!effectiveCollapsed.value) masterOpen.value = !masterOpen.value;
  else router.push('/master-data/units');
};

watch(() => route.path, (p) => {
  if (p.startsWith('/master-data')) masterOpen.value = true;
  emit('close');
}, { immediate: true });

const handleManualBookClick = async () => {
  const ok = await confirm({
    title: 'Buka Halaman Manual Book SIPARAS?',
    message: 'Anda akan diarahkan ke halaman khusus Manual Book (tampilan penuh tanpa sidebar agar lebih mudah dibaca). Pastikan pengisian form yang belum disimpan sudah selesai, atau tekan Batal jika tidak sengaja menekan menu ini.',
    confirmLabel: 'Ya, Buka Manual Book',
    cancelLabel: 'Batal',
    type: 'info',
  });
  if (ok) {
    emit('close');
    router.push('/manual-book');
  }
};

const handleLogout = async () => {
  try {
    await authStore.logout();
    toast.success('Anda telah keluar dari sistem.', 'Keluar Berhasil');
    router.push('/login');
  } catch {
    router.push('/login');
  }
};
</script>

<style scoped>
/* ── MOBILE OVERLAY ── */
.sidebar-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.55);
  z-index: 99;
}
.overlay-fade-enter-active { transition: opacity 0.2s ease; }
.overlay-fade-leave-active { transition: opacity 0.15s ease; }
.overlay-fade-enter-from, .overlay-fade-leave-to { opacity: 0; }

/* ── SIDEBAR BASE ── */
.sidebar {
  position: fixed;
  top: 0;
  left: 0;
  height: 100vh;
  width: var(--sidebar-width, 236px);
  background: var(--bg-sidebar, #0f2347);
  border-right: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  flex-direction: column;
  z-index: 100;
  transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: var(--shadow-sidebar, 2px 0 10px rgba(15, 23, 42, 0.12));
  overflow: visible;
}
.sidebar > *:not(.sidebar-collapse-btn):not(.sidebar-nav) { overflow: hidden; flex-shrink: 0; }
.sidebar--collapsed {
  width: var(--sidebar-collapsed, 64px);
}

/* ── MOBILE DRAWER MODE ── */
@media (max-width: 768px) {
  .sidebar {
    width: 268px !important;
    transform: translateX(-100%);
    transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    z-index: 200;
  }
  .sidebar--mobile-open {
    transform: translateX(0);
    box-shadow: 4px 0 28px rgba(0, 0, 0, 0.4);
  }
}

/* ── COLLAPSE / EXPAND FLOATING EDGE BUTTON ── */
.sidebar-collapse-btn {
  position: absolute;
  top: 14px;
  right: -13px;
  width: 26px;
  height: 26px;
  border-radius: 5px;
  background: var(--bg-sidebar, #0f2347);
  border: 1px solid rgba(255, 255, 255, 0.28);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.28);
  transition: background-color 0.15s ease, border-color 0.15s ease;
  z-index: 120;
}
.sidebar-collapse-btn:hover {
  background: var(--color-primary, #1a3a6b);
  border-color: #ffffff;
}
@media (max-width: 768px) {
  .sidebar-collapse-btn,
  .sidebar-collapse-btn-header {
    display: none !important;
  }
}

/* ── LOGO ── */
.sidebar-logo {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.25rem;
  padding: 0 0.65rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  height: var(--topbar-height, 54px);
  min-height: 54px;
  transition: background 0.15s;
}
.sidebar-logo.cursor-pointer { cursor: pointer; }
.sidebar-logo.cursor-pointer:hover { background: rgba(255, 255, 255, 0.04); }

.sidebar-logo-inner {
  display: flex;
  align-items: center;
  gap: 0.625rem;
  min-width: 0;
}

.sidebar--collapsed .sidebar-logo {
  justify-content: center !important;
  padding: 0 !important;
}

.sidebar--collapsed .sidebar-logo-inner {
  justify-content: center !important;
  width: 100% !important;
  gap: 0 !important;
}

.sidebar-logo-img {
  width: 32px;
  height: 32px;
  object-fit: contain;
  flex-shrink: 0;
  filter: brightness(0) invert(1);
  border-radius: 4px;
}

.sidebar--collapsed .sidebar-logo-img {
  margin: 0 auto;
}
.sidebar-logo-text { overflow: hidden; white-space: nowrap; }
.sidebar-appname {
  display: block;
  font-size: 0.875rem;
  font-weight: 700;
  color: #fff;
  letter-spacing: 0.04em;
  line-height: 1.2;
}
.sidebar-tagline {
  display: block;
  font-size: 0.65rem;
  color: var(--text-sidebar-muted, rgba(255, 255, 255, 0.52));
  letter-spacing: 0.03em;
  margin-top: 1px;
}

/* ── COLLAPSE TOGGLE BUTTON IN HEADER ── */
.sidebar-collapse-btn-header {
  width: 28px;
  height: 28px;
  border-radius: 4px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  color: rgba(255, 255, 255, 0.75);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.15s, color 0.15s;
  flex-shrink: 0;
}
.sidebar-collapse-btn-header:hover {
  background: rgba(255, 255, 255, 0.15);
  color: #fff;
}

.sidebar-mobile-close-btn {
  display: none;
  width: 28px;
  height: 28px;
  border-radius: 4px;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.14);
  color: rgba(255, 255, 255, 0.85);
  cursor: pointer;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: background 0.15s, color 0.15s;
}
.sidebar-mobile-close-btn:hover {
  background: rgba(255, 255, 255, 0.18);
  color: #fff;
}
@media (max-width: 768px) {
  .sidebar-mobile-close-btn {
    display: inline-flex;
  }
}

/* ── NAV ── */
.sidebar-nav {
  flex: 1;
  min-height: 0;
  display: flex;
  flex-direction: column;
  gap: 0.125rem;
  padding: 0.25rem 0.5rem 0.5rem;
  overflow-y: auto;
  overflow-x: hidden;
  scrollbar-width: thin;
  scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
}
.sidebar-nav::-webkit-scrollbar { width: 4px; }
.sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 2px; }
.sidebar-nav::-webkit-scrollbar-track { background: transparent; }
.sidebar-nav-section { margin-bottom: 0.35rem; }
.sidebar-section-label {
  font-size: 0.65rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--text-sidebar-muted, rgba(255, 255, 255, 0.45));
  padding: 0.6rem 0.5rem 0.25rem;
}

.sidebar-link {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.48rem 0.65rem;
  border-radius: 5px;
  text-decoration: none;
  color: var(--text-sidebar, rgba(255, 255, 255, 0.82));
  transition: background-color 0.15s, color 0.15s;
  position: relative;
  white-space: nowrap;
  overflow: hidden;
  margin-bottom: 1px;
}
.sidebar-link--confirm {
  width: 100%;
  cursor: pointer;
  border: none;
  background: none;
  font-family: inherit;
  text-align: left;
}
.sidebar--collapsed .sidebar-link {
  justify-content: center;
  padding-left: 0;
  padding-right: 0;
}
.sidebar-link:hover { background: var(--bg-sidebar-item, rgba(255, 255, 255, 0.07)); color: #fff; }
.sidebar-link.active { background: var(--bg-sidebar-active, rgba(255, 255, 255, 0.14)); color: #fff; font-weight: 600; }
.sidebar-link.active::before {
  content: '';
  position: absolute;
  left: 0;
  top: 18%;
  height: 64%;
  width: 3px;
  background: var(--color-accent, #c8a84b);
  border-radius: 0 2px 2px 0;
}

.sidebar-link-icon {
  width: 18px;
  height: 18px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}
.sidebar-link-label {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  font-size: 0.8125rem;
}

.sidebar-badge {
  background: var(--color-error, #dc2626);
  color: #fff;
  font-size: 0.68rem;
  font-weight: 700;
  padding: 0.1rem 0.38rem;
  border-radius: 4px;
  min-width: 20px;
  line-height: 1.25;
  text-align: center;
  flex-shrink: 0;
  margin-left: auto;
}
.sidebar-badge-dot {
  width: 7px;
  height: 7px;
  background: var(--color-error, #dc2626);
  border-radius: 50%;
  position: absolute;
  top: 6px;
  right: 8px;
}

/* ── DARK MODE TOGGLE ── */
.sidebar-darkmode { padding: 0.4rem 0.5rem; }
.sidebar-darkmode-btn {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  width: 100%;
  padding: 0.45rem 0.65rem;
  border-radius: 5px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  color: rgba(255, 255, 255, 0.72);
  font-size: 0.8rem;
  font-family: inherit;
  cursor: pointer;
  transition: background-color 0.15s, color 0.15s;
  white-space: nowrap;
  overflow: hidden;
}
.sidebar--collapsed .sidebar-darkmode-btn {
  justify-content: center;
  padding-left: 0;
  padding-right: 0;
}
.sidebar-darkmode-btn:hover { background: rgba(255, 255, 255, 0.11); color: #fff; }

/* ── PROFILE ── */
.sidebar-profile {
  display: flex;
  align-items: center;
  gap: 0.625rem;
  padding: 0.7rem 0.75rem;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  min-height: 62px;
  overflow: hidden;
}

.sidebar--collapsed .sidebar-profile {
  flex-direction: column !important;
  justify-content: center !important;
  align-items: center !important;
  gap: 0.45rem !important;
  padding: 0.65rem 0 !important;
  min-height: 78px !important;
}

.sidebar-logout-btn--collapsed {
  margin: 0 auto !important;
}
.sidebar-profile-avatar {
  width: 32px;
  height: 32px;
  border-radius: 5px;
  background: var(--color-primary, #1a3a6b);
  border: 1px solid rgba(200, 168, 75, 0.45);
  color: #fff;
  font-size: 0.75rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.sidebar-profile-info { flex: 1; min-width: 0; overflow: hidden; }
.sidebar-profile-name { font-size: 0.78rem; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sidebar-profile-role { font-size: 0.68rem; color: var(--color-accent, #c8a84b); font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sidebar-profile-unit { font-size: 0.64rem; color: rgba(255, 255, 255, 0.45); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 1px; }

.sidebar-logout-btn {
  width: 30px;
  height: 30px;
  border-radius: 5px;
  background: rgba(220, 38, 38, 0.14);
  border: 1px solid rgba(220, 38, 38, 0.28);
  color: #fca5a5;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background-color 0.15s, color 0.15s;
  flex-shrink: 0;
}
.sidebar-logout-btn:hover { background: rgba(220, 38, 38, 0.32); color: #fff; }

/* ── TEXT FADE TRANSITION ── */
.fade-text-enter-active,
.fade-text-leave-active { transition: opacity 0.15s ease; }
.fade-text-enter-from,
.fade-text-leave-to { opacity: 0; }

/* ── Sidebar Group / Dropdown ── */
.sidebar-group-btn {
  width: 100%;
  cursor: pointer;
  border: none;
  background: none;
  text-align: left;
  font-family: inherit;
}
.sidebar-group-chevron {
  margin-left: auto;
  display: flex;
  align-items: center;
  color: var(--text-sidebar-muted);
  transition: transform 0.2s ease;
  flex-shrink: 0;
}
.sidebar-group-chevron.rotated { transform: rotate(-180deg); }

/* Sub-items */
.sidebar-sub-group {
  overflow: hidden;
  margin-left: 0.7rem;
  border-left: 1px solid rgba(255, 255, 255, 0.14);
  margin-bottom: 0.25rem;
  padding-left: 0;
}
.sidebar-sub-link {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.42rem 0.65rem 0.42rem 0.8rem;
  font-size: 0.78rem;
  font-weight: 500;
  color: var(--text-sidebar, rgba(255, 255, 255, 0.8));
  text-decoration: none;
  border-radius: 0 5px 5px 0;
  transition: background 0.15s, color 0.15s;
  white-space: nowrap;
}
.sidebar-sub-link:hover {
  background: rgba(255, 255, 255, 0.06);
  color: #fff;
}
.sidebar-sub-link.active {
  background: rgba(255, 255, 255, 0.12);
  color: #fff;
  font-weight: 600;
}
.sub-icon {
  width: 15px; height: 15px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  opacity: 0.85;
}

/* Sub-expand transition */
.sub-expand-enter-active { animation: sub-in 0.18s ease; }
.sub-expand-leave-active { animation: sub-in 0.14s ease reverse; }
@keyframes sub-in { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
</style>
