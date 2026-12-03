<template>
  <div class="inbox-page">
    <div class="card inbox-card">
      <!-- Toolbar Header -->
      <div class="inbox-header">
        <div>
          <div class="inbox-title-row">
            <h2>Inbox Notifikasi Pergerakan</h2>
            <span class="inbox-count-pill">
              {{ summary.new_count }} baru · {{ summary.total_notifications }} total
            </span>
          </div>
          <p class="inbox-subtitle">
            Klik baris notifikasi untuk membuka detail tiket (menandai sudah dilihat tanpa menghapus). Gunakan tombol <strong>Hapus</strong> untuk membersihkan inbox Anda.
          </p>
        </div>

        <div class="inbox-header-actions">
          <button
            type="button"
            class="btn btn-ghost btn-sm"
            :disabled="loading"
            @click="fetchInbox"
          >
            {{ loading ? 'Memuat…' : '↺ Segarkan' }}
          </button>
          <button
            v-if="items.length > 0 || summary.total_notifications > 0"
            type="button"
            class="btn-hapus-semua"
            :disabled="deletingAll"
            @click="handleDeleteAll"
          >
            {{ deletingAll ? 'Menghapus…' : `🗑️ Hapus Semua (${summary.total_notifications})` }}
          </button>
        </div>
      </div>

      <!-- Filter & Search Bar -->
      <div class="inbox-toolbar">
        <div class="inbox-filters">
          <button
            type="button"
            class="filter-tab"
            :class="{ active: activeFilter === 'all' }"
            @click="changeFilter('all')"
          >
            Semua ({{ summary.total_notifications }})
          </button>
          <button
            type="button"
            class="filter-tab"
            :class="{ active: activeFilter === 'unseen' }"
            @click="changeFilter('unseen')"
          >
            Belum Dilihat ({{ summary.new_count }})
          </button>
        </div>

        <div class="inbox-search-wrap">
          <input
            v-model="searchQuery"
            type="search"
            class="inbox-search-input"
            placeholder="Cari kode tiket, judul, aktor, atau catatan…"
            @input="onSearchInput"
          />
        </div>
      </div>

      <!-- Gmail Row List -->
      <GmailNotificationList
        :items="items"
        :loading="loading"
        :deleting-id="deletingId"
        :empty-title="activeFilter === 'unseen' ? 'Tidak ada notifikasi yang belum dilihat.' : 'Inbox notifikasi kosong.'"
        :empty-sub="searchQuery ? 'Coba kata kunci pencarian lain.' : 'Setiap perpindahan tangan tiket antar aktor akan muncul di sini.'"
        @open="openNotification"
        @delete="deleteNotification"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/services/api';
import { useToast } from '@/composables/useToast';
import { useConfirm } from '@/composables/useConfirm';
import GmailNotificationList from '@/components/GmailNotificationList.vue';

const router = useRouter();
const toast = useToast();
const { confirm } = useConfirm();

const loading = ref(false);
const deletingId = ref(null);
const deletingAll = ref(false);
const activeFilter = ref('all');
const searchQuery = ref('');
const items = ref([]);
const summary = ref({
  total_notifications: 0,
  new_count: 0,
  action_queue_count: 0,
});

const emitGlobalRefresh = () => {
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('siparas:refresh-notifications'));
  }
};

const fetchInbox = async () => {
  loading.value = true;
  try {
    const res = await api.get('/notifications', {
      params: {
        filter: activeFilter.value,
        search: searchQuery.value.trim() || undefined,
        limit: 100,
      },
    });
    if (res?.data) {
      items.value = res.data.items || [];
      summary.value = {
        total_notifications: Number(res.data.summary?.total_notifications || 0),
        new_count: Number(res.data.summary?.new_count || 0),
        action_queue_count: Number(res.data.summary?.action_queue_count || 0),
      };
    }
  } catch {
    toast.error('Gagal memuat daftar notifikasi.');
  } finally {
    loading.value = false;
  }
};

let searchTimer = null;
const onSearchInput = () => {
  if (searchTimer) clearTimeout(searchTimer);
  searchTimer = setTimeout(fetchInbox, 260);
};

const changeFilter = (filterVal) => {
  activeFilter.value = filterVal;
  fetchInbox();
};

const openNotification = async (item) => {
  const notifId = item?.notification_id || item?.id;
  if (notifId && !item.is_seen) {
    item.is_seen = true;
    item.is_unread = false;
    if (summary.value.new_count > 0) summary.value.new_count--;
    api.post(`/notifications/${notifId}/seen`)
      .then(() => emitGlobalRefresh())
      .catch(() => {});
  }
  if (item?.route) {
    router.push(item.route);
  }
};

const deleteNotification = async (item) => {
  const notifId = item?.notification_id || item?.id;
  if (!notifId) return;

  deletingId.value = notifId;
  try {
    await api.delete(`/notifications/${notifId}`);
    items.value = items.value.filter(row => (row.notification_id || row.id) !== notifId);
    if (summary.value.total_notifications > 0) summary.value.total_notifications--;
    if (!item.is_seen && summary.value.new_count > 0) summary.value.new_count--;
    emitGlobalRefresh();
    toast.success('Notifikasi dihapus dari inbox.');
  } catch {
    toast.error('Gagal menghapus notifikasi.');
  } finally {
    deletingId.value = null;
  }
};

const handleDeleteAll = async () => {
  const ok = await confirm({
    title: 'Hapus Semua Notifikasi?',
    message: 'Seluruh notifikasi pergerakan di inbox Anda akan dihapus. Riwayat aktivitas pada masing-masing tiket tetap tersimpan permanen.',
    confirmLabel: 'Ya, Hapus Semua',
    cancelLabel: 'Batal',
    type: 'danger',
  });
  if (!ok) return;

  deletingAll.value = true;
  try {
    await api.delete('/notifications');
    items.value = [];
    summary.value.total_notifications = 0;
    summary.value.new_count = 0;
    emitGlobalRefresh();
    toast.success('Seluruh notifikasi inbox berhasil dihapus.');
  } catch {
    toast.error('Gagal menghapus semua notifikasi.');
  } finally {
    deletingAll.value = false;
  }
};

const handleExternalRefresh = () => {
  fetchInbox();
};

onMounted(() => {
  fetchInbox();
  window.addEventListener('siparas:sync-notifications-view', handleExternalRefresh);
});

onUnmounted(() => {
  if (searchTimer) clearTimeout(searchTimer);
  window.removeEventListener('siparas:sync-notifications-view', handleExternalRefresh);
});
</script>

<style scoped>
.inbox-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.inbox-card {
  padding: 0;
  overflow: hidden;
}
.inbox-header {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.15rem 1.25rem;
  border-bottom: 1px solid var(--border-color);
}
.inbox-title-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.6rem;
}
.inbox-title-row h2 {
  font-size: 1.05rem;
  font-weight: 800;
  margin: 0;
  color: var(--text-primary);
}
.inbox-count-pill {
  font-size: 0.74rem;
  font-weight: 700;
  padding: 0.16rem 0.6rem;
  border-radius: 999px;
  background: var(--color-info-bg);
  color: var(--color-info);
  border: 1px solid var(--color-info-border);
}
.inbox-subtitle {
  font-size: 0.78rem;
  color: var(--text-secondary);
  margin-top: 0.3rem;
}
.inbox-header-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}
.btn-hapus-semua {
  padding: 0.42rem 0.85rem;
  border-radius: 8px;
  border: 1px solid var(--color-error-border);
  background: var(--color-error-bg);
  color: var(--color-error);
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.15s ease;
}
.btn-hapus-semua:hover:not(:disabled) {
  background: #fee2e2;
  color: #991b1b;
}
.btn-hapus-semua:disabled {
  opacity: 0.55;
  cursor: wait;
}

.inbox-toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.75rem 1.25rem;
  background: var(--bg-page);
  border-bottom: 1px solid var(--border-color);
}
.inbox-filters {
  display: flex;
  gap: 0.4rem;
}
.filter-tab {
  padding: 0.35rem 0.75rem;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: var(--bg-card);
  color: var(--text-secondary);
  font-size: 0.78rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s ease;
}
.filter-tab.active {
  background: var(--color-info-bg);
  border-color: var(--color-info-border);
  color: var(--color-info);
  font-weight: 700;
}
.inbox-search-wrap {
  flex: 1;
  max-width: 340px;
  min-width: 210px;
}
.inbox-search-input {
  width: 100%;
  padding: 0.42rem 0.75rem;
  border-radius: 8px;
  border: 1px solid var(--border-input);
  background: var(--bg-input);
  color: var(--text-primary);
  font-size: 0.8rem;
}
.inbox-search-input:focus {
  outline: none;
  border-color: var(--color-info);
}

@media (max-width: 640px) {
  .inbox-header {
    padding: 0.9rem 1rem;
    gap: 0.75rem;
  }
  .inbox-header-actions {
    width: 100%;
    justify-content: flex-start;
  }
  .inbox-toolbar {
    padding: 0.75rem 1rem;
  }
  .inbox-filters {
    width: 100%;
    flex-wrap: wrap;
  }
  .inbox-search-wrap {
    min-width: 0;
    max-width: none;
    width: 100%;
    flex: 1 1 100%;
  }
}
</style>
