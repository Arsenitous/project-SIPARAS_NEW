<template>
  <div v-if="loading && items.length === 0" class="gmail-state">
    <p>Memuat notifikasi pergerakan…</p>
  </div>

  <div v-else-if="!loading && items.length === 0" class="gmail-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="gmail-empty-icon">
      <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
      <path d="M13.73 21a2 2 0 01-3.46 0"/>
    </svg>
    <p class="gmail-empty-title">{{ emptyTitle }}</p>
    <p class="gmail-empty-sub">{{ emptySub }}</p>
  </div>

  <div v-else class="gmail-rows">
    <div
      v-for="item in items"
      :key="item.id"
      class="gmail-row"
      :class="isSeenRow(item) ? 'gmail-row--seen' : 'gmail-row--unread'"
      @click="$emit('open', item)"
    >
      <!-- Kolom 1: Indikator Baru + Aktor Penggerak -->
      <div class="gmail-col-actor">
        <span
          class="gmail-seen-dot"
          :class="isSeenRow(item) ? 'dot-seen' : `dot-unseen dot-${item.severity || 'info'}`"
          :title="isSeenRow(item) ? 'Sudah dilihat' : 'Belum dilihat'"
        ></span>
        <div class="gmail-actor-meta">
          <span class="gmail-actor-name">{{ item.actor_name || 'Sistem' }}</span>
          <span class="gmail-actor-role">{{ item.actor_role_label || item.actor_role || 'Pengguna' }}</span>
        </div>
      </div>

      <!-- Kolom 2: Kode Tiket + Judul + Ringkasan Aksi + Catatan + Tag SLO -->
      <div class="gmail-col-subject">
        <div class="gmail-subject-top">
          <span v-if="item.ticket_code" class="gmail-ticket-code">{{ item.ticket_code }}</span>
          <span class="gmail-ticket-title">{{ item.ticket_title || item.title }}</span>
          <span class="gmail-action-chip" :class="`chip-${item.severity || 'info'}`">
            {{ item.action_summary || item.title }}
          </span>
          <span v-if="item.slo_label" class="gmail-slo-tag" :class="`slo-${item.severity || 'info'}`">
            {{ item.slo_label }}
          </span>
        </div>
        <p class="gmail-notes-line">{{ item.movement_notes || item.message }}</p>
      </div>

      <!-- Kolom 3: Waktu + Tombol Hapus -->
      <div class="gmail-col-actions">
        <span class="gmail-time">{{ formatTime(item.created_at) }}</span>
        <button
          type="button"
          class="gmail-delete-btn"
          :disabled="deletingId === (item.notification_id || item.id)"
          @click.stop="$emit('delete', item)"
          title="Hapus notifikasi ini dari inbox"
        >
          {{ deletingId === (item.notification_id || item.id) ? 'Menghapus…' : 'Hapus' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  items: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  deletingId: { type: [Number, String], default: null },
  emptyTitle: { type: String, default: 'Inbox notifikasi kosong.' },
  emptySub: { type: String, default: 'Belum ada pergerakan tiket baru atau semua notifikasi sudah dihapus.' },
});

defineEmits(['open', 'delete']);

const isSeenRow = (item) => {
  if (typeof item.is_seen === 'boolean') return item.is_seen;
  return !item.is_unread;
};

const formatTime = (iso) => {
  if (!iso) return 'Aktif';
  const dt = new Date(iso);
  if (Number.isNaN(dt.getTime())) return '—';
  const now = new Date();
  const sameDay =
    dt.getFullYear() === now.getFullYear() &&
    dt.getMonth() === now.getMonth() &&
    dt.getDate() === now.getDate();

  if (sameDay) {
    return dt.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
  }
  return dt.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
};
</script>

<style scoped>
.gmail-state {
  padding: 2.25rem 1.5rem;
  text-align: center;
  color: var(--text-muted);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.45rem;
}
.gmail-empty-icon { width: 38px; height: 38px; opacity: 0.3; margin-bottom: 0.2rem; }
.gmail-empty-title { font-size: 0.88rem; font-weight: 700; color: var(--text-primary); }
.gmail-empty-sub { font-size: 0.78rem; color: var(--text-muted); max-width: 360px; line-height: 1.45; }

.gmail-rows {
  display: flex;
  flex-direction: column;
}
.gmail-row {
  display: grid;
  grid-template-columns: 165px 1fr auto;
  align-items: center;
  gap: 0.85rem;
  padding: 0.72rem 1rem;
  border-bottom: 1px solid var(--border-color);
  cursor: pointer;
  transition: background 0.14s ease;
}
.gmail-row:last-child { border-bottom: none; }

.gmail-row--unread {
  background: var(--bg-card);
  box-shadow: inset 3px 0 0 var(--color-info);
}
.gmail-row--unread:hover {
  background: rgba(37, 99, 235, 0.05);
}
.gmail-row--seen {
  background: var(--bg-surface-subtle, var(--bg-page));
}
.gmail-row--seen:hover {
  background: var(--bg-hover, rgba(148, 163, 184, 0.12));
}

/* Actor column */
.gmail-col-actor {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  min-width: 0;
}
.gmail-seen-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}
.dot-unseen.dot-info    { background: #2563eb; }
.dot-unseen.dot-success { background: #16a34a; }
.dot-unseen.dot-danger  { background: #dc2626; box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15); }
.dot-seen { background: transparent; border: 1px solid var(--border-color); }

.gmail-actor-meta {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.gmail-actor-name {
  font-size: 0.8rem;
  color: var(--text-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.gmail-row--unread .gmail-actor-name { font-weight: 700; }
.gmail-row--seen .gmail-actor-name { font-weight: 500; color: var(--text-secondary); }

.gmail-actor-role {
  font-size: 0.72rem;
  color: var(--text-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* Subject column */
.gmail-col-subject {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.22rem;
}
.gmail-subject-top {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.35rem;
  min-width: 0;
}
.gmail-ticket-code {
  font-size: 0.72rem;
  font-weight: 700;
  font-family: var(--font-mono);
  font-variant-numeric: tabular-nums;
  padding: 1px 6px;
  border-radius: 5px;
  background: var(--bg-page);
  border: 1px solid var(--border-color);
  color: var(--text-primary);
  flex-shrink: 0;
}
.gmail-ticket-title {
  font-size: 0.81rem;
  color: var(--text-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 260px;
}
.gmail-row--unread .gmail-ticket-title { font-weight: 700; }
.gmail-row--seen .gmail-ticket-title { font-weight: 500; color: var(--text-secondary); }

.gmail-action-chip {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 1px 7px;
  border-radius: 4px;
  border: 1px solid transparent;
  white-space: nowrap;
  flex-shrink: 0;
}
.chip-info    { background: var(--color-info-bg); color: var(--color-info); border-color: var(--color-info-border); }
.chip-success { background: var(--color-success-bg); color: var(--color-success); border-color: var(--color-success-border); }
.chip-danger  { background: var(--color-error-bg); color: var(--color-error); border-color: var(--color-error-border); }

.gmail-slo-tag {
  font-size: 0.69rem;
  font-weight: 700;
  padding: 1px 7px;
  border-radius: 4px;
  border: 1px solid var(--border-color);
  white-space: nowrap;
  flex-shrink: 0;
}
.slo-info    { color: var(--color-info); background: var(--color-info-bg); border-color: var(--color-info-border); }
.slo-success { color: var(--color-success); background: var(--color-success-bg); border-color: var(--color-success-border); }
.slo-danger  { color: var(--color-error); background: var(--color-error-bg); border-color: var(--color-error-border); }

.gmail-notes-line {
  font-size: 0.75rem;
  color: var(--text-secondary);
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* Time + Hapus button column */
.gmail-col-actions {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  flex-shrink: 0;
}
.gmail-time {
  font-size: 0.73rem;
  color: var(--text-muted);
  white-space: nowrap;
}
.gmail-row--unread .gmail-time {
  font-weight: 700;
  color: var(--text-primary);
}
.gmail-delete-btn {
  padding: 0.25rem 0.6rem;
  border-radius: 6px;
  border: 1px solid var(--color-error-border, #fecaca);
  background: var(--bg-card);
  color: var(--color-error, #dc2626);
  font-size: 0.73rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.14s ease;
  white-space: nowrap;
}
.gmail-delete-btn:hover:not(:disabled) {
  background: var(--color-error-bg);
  border-color: var(--color-error);
  color: var(--color-error);
}
.gmail-delete-btn:disabled {
  opacity: 0.55;
  cursor: wait;
}

@media (max-width: 720px) {
  .gmail-row {
    grid-template-columns: 1fr;
    gap: 0.45rem;
    padding: 0.75rem 0.85rem;
  }
  .gmail-ticket-title {
    max-width: 100%;
    white-space: normal;
  }
  .gmail-notes-line {
    white-space: normal;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
  }
  .gmail-col-actions {
    justify-content: space-between;
    padding-top: 0.15rem;
  }
}
</style>
