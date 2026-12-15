<template>
  <teleport to="body">
    <transition name="modal">
      <div v-if="confirmState.isOpen" class="modal-overlay">
        <div class="modal-card" role="dialog" aria-modal="true" :aria-labelledby="`modal-title`">
          <button type="button" class="modal-close-x" @click="onCancel" aria-label="Tutup" title="Tutup">
            <X :size="15" :stroke-width="1.75" />
          </button>
          <!-- Icon -->
          <div class="modal-icon-wrap" :class="`modal-icon-${confirmState.type}`">
            <AlertTriangle v-if="confirmState.type === 'danger'" :size="24" :stroke-width="1.75" />
            <AlertCircle v-else-if="confirmState.type === 'warning'" :size="24" :stroke-width="1.75" />
            <Clock v-else :size="24" :stroke-width="1.75" />
          </div>

          <!-- Content -->
          <h2 id="modal-title" class="modal-title">{{ confirmState.title }}</h2>
          <p class="modal-message">{{ confirmState.message }}</p>

          <!-- Actions -->
          <div class="modal-actions">
            <button class="btn btn-outline btn-cancel" @click="onCancel">
              {{ confirmState.cancelLabel }}
            </button>
            <button
              class="btn"
              :class="confirmState.type === 'danger' ? 'btn-danger' : 'btn-primary'"
              @click="onConfirm"
            >
              {{ confirmState.confirmLabel }}
            </button>
          </div>
        </div>
      </div>
    </transition>
  </teleport>
</template>

<script setup>
import { X, AlertTriangle, AlertCircle, Clock } from 'lucide-vue-next';
import { useConfirm } from '@/composables/useConfirm';
const { confirmState, onConfirm, onCancel } = useConfirm();
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 10000;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(15, 23, 42, 0.6);
  backdrop-filter: blur(4px);
  padding: 1rem;
}

.modal-card {
  position: relative;
  background: var(--bg-card, #fff);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg, 6px);
  padding: 1.75rem;
  width: 100%;
  max-width: 420px;
  box-shadow: 0 20px 50px rgba(0,0,0,0.22);
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0;
}

.modal-close-x {
  position: absolute;
  top: 0.875rem;
  right: 0.875rem;
  width: 28px;
  height: 28px;
  border: 1px solid var(--border-color);
  border-radius: 4px;
  background: var(--bg-page, #f1f5f9);
  color: var(--text-muted, #64748b);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.15s ease, color 0.15s ease;
}

.modal-close-x:hover {
  background: var(--bg-hover, #e2e8f0);
  color: var(--text-primary, #0f172a);
}

.modal-icon-wrap {
  width: 48px;
  height: 48px;
  border-radius: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
}
.modal-icon-wrap svg { width: 28px; height: 28px; }
.modal-icon-danger  { background: var(--color-error-bg, #fef2f2); color: var(--color-error, #dc2626); border: 1px solid var(--color-error-border, #fecaca); }
.modal-icon-warning { background: var(--color-warning-bg, #fffbeb); color: var(--color-warning, #d97706); border: 1px solid var(--color-warning-border, #fde68a); }
.modal-icon-info    { background: var(--color-info-bg, #eff6ff); color: var(--color-info, #2563eb); border: 1px solid var(--color-info-border, #bfdbfe); }

.modal-title {
  font-size: 1.125rem;
  font-weight: 700;
  color: var(--text-primary, #0f172a);
  margin-bottom: 0.5rem;
}

.modal-message {
  font-size: 0.9rem;
  color: var(--text-secondary, #475569);
  line-height: 1.6;
  margin-bottom: 1.5rem;
}

.modal-actions {
  display: flex;
  gap: 0.75rem;
  width: 100%;
}
.modal-actions .btn { flex: 1; justify-content: center; }

/* Transition */
.modal-enter-active { animation: modal-in 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); }
.modal-leave-active { animation: modal-out 0.2s ease forwards; }

@keyframes modal-in {
  from { opacity: 0; transform: scale(0.85) translateY(20px); }
  to   { opacity: 1; transform: scale(1) translateY(0); }
}
@keyframes modal-out {
  from { opacity: 1; transform: scale(1); }
  to   { opacity: 0; transform: scale(0.9); }
}

/* ── RESPONSIVE (MOBILE) ── */
@media (max-width: 480px) {
  .modal-card {
    padding: 1.5rem 1.25rem;
    border-radius: var(--radius-lg, 6px);
  }
  /* Tombol aksi ditumpuk vertikal agar lebih mudah ditekan di HP */
  .modal-actions {
    flex-direction: column-reverse;
    gap: 0.625rem;
  }
  .modal-actions .btn {
    width: 100%;
    padding: 0.875rem;
    font-size: 0.95rem;
  }
}
</style>
