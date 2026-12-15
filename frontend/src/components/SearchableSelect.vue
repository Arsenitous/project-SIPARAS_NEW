<template>
  <div
    ref="wrapperRef"
    class="ss-wrapper"
    :class="[
      `ss--${size}`,
      {
        'is-open': isOpen,
        'is-disabled': disabled,
        'is-invalid': isInvalidState,
        'has-prefix': hasPrefixSlot,
      },
    ]"
  >
    <div class="ss-control" @mousedown="onControlMouseDown">
      <span v-if="hasPrefixSlot" class="ss-prefix" aria-hidden="true">
        <slot name="prefix" />
      </span>

      <input
        ref="inputRef"
        type="text"
        class="ss-input"
        :value="displayText"
        :placeholder="placeholder"
        :disabled="disabled"
        :required="required"
        :title="errorMessage || undefined"
        autocomplete="off"
        role="combobox"
        aria-autocomplete="list"
        :aria-expanded="isOpen ? 'true' : 'false'"
        @focus="onFocus"
        @mouseup="onMouseUp"
        @input="onInput"
        @blur="onBlur"
        @keydown.down.prevent="moveHighlight(1)"
        @keydown.up.prevent="moveHighlight(-1)"
        @keydown.enter="onEnterKey"
        @keydown.esc.prevent="onEscapeKey"
      />

      <button
        v-if="showClearButton"
        type="button"
        class="ss-clear-btn"
        tabindex="-1"
        aria-label="Hapus pilihan"
        title="Hapus & ketik ulang"
        @mousedown.prevent="clearSelection"
      >
        <X :size="12" :stroke-width="2" />
      </button>

      <button
        type="button"
        class="ss-chevron-btn"
        tabindex="-1"
        :disabled="disabled"
        aria-label="Buka daftar pilihan"
        @mousedown.prevent="toggleDropdown"
      >
        <ChevronDown :size="14" :stroke-width="1.75" />
      </button>
    </div>

    <p v-if="showErrorMessage && errorMessage" class="ss-error-msg" role="alert">
      <AlertTriangle :size="13" :stroke-width="1.75" />
      <span>{{ errorMessage }}</span>
    </p>

    <teleport to="body">
      <div
        v-if="isOpen && !disabled"
        ref="menuRef"
        class="ss-menu"
        :class="{ 'is-above': openAbove, 'is-compact': size === 'compact' || size === 'table' || size === 'xs' }"
        :style="menuStyle"
        role="listbox"
        @mousedown="onMenuMouseDown"
      >
        <div v-if="filteredOptions.length === 0" class="ss-empty-state">
          <AlertCircle :size="15" :stroke-width="1.75" class="ss-empty-icon" />
          <div class="ss-empty-copy">
            <strong>Data "{{ activeQueryTrimmed }}" tidak ditemukan</strong>
            <span>Ketik kata kunci lain yang valid dari daftar.</span>
          </div>
        </div>

        <template v-else>
          <template v-for="(item, idx) in renderList" :key="item.key">
            <div v-if="item.isGroupHeader" class="ss-group-label">
              {{ item.label }}
            </div>
            <button
              v-else
              type="button"
              class="ss-option"
              :class="{
                'is-selected': isOptionSelected(item.option),
                'is-highlighted': item.flatIndex === highlightedIndex,
                'is-disabled': item.option.disabled,
              }"
              :disabled="item.option.disabled"
              role="option"
              :aria-selected="isOptionSelected(item.option) ? 'true' : 'false'"
              @mouseenter="highlightedIndex = item.flatIndex"
              @mousedown.prevent="selectOption(item.option)"
            >
              <span class="ss-option-label">{{ item.option.label }}</span>
              <Check v-if="isOptionSelected(item.option)" :size="14" :stroke-width="2" class="ss-option-check" />
            </button>
          </template>
        </template>
      </div>
    </teleport>
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick, useSlots, onMounted, onUnmounted } from 'vue';
import { X, ChevronDown, AlertTriangle, AlertCircle, Check } from 'lucide-vue-next';

const props = defineProps({
  modelValue: { type: [String, Number, Boolean], default: '' },
  options: { type: Array, default: () => [] },
  placeholder: { type: String, default: '— Ketik untuk cari atau pilih —' },
  disabled: { type: Boolean, default: false },
  required: { type: Boolean, default: false },
  clearable: { type: Boolean, default: true },
  emptyResetValue: { type: [String, Number, Boolean], default: undefined },
  clearModelOnInvalid: { type: Boolean, default: true },
  size: { type: String, default: 'default' }, // default | sm | xs | table | compact
  menuMinWidth: { type: String, default: '' },
  maxMenuHeight: { type: Number, default: 250 },
  noDataText: { type: String, default: 'Data tidak ditemukan' },
  showErrorMessage: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue', 'change']);
const slots = useSlots();
const hasPrefixSlot = computed(() => !!slots.prefix);

const wrapperRef = ref(null);
const inputRef = ref(null);
const menuRef = ref(null);

const isOpen = ref(false);
const isEditingQuery = ref(false);
const queryText = ref('');
const invalidText = ref('');
const invalidReason = ref('');
const highlightedIndex = ref(0);
const justFocusedByMouse = ref(false);
const pointerInMenu = ref(false);
const internalEmitting = ref(false);

const openAbove = ref(false);
const menuCoords = ref({ top: 0, left: 0, width: 200 });

const normalizedOptions = computed(() =>
  (props.options || []).map((raw) => {
    if (raw !== null && typeof raw === 'object') {
      return {
        value: raw.value,
        label: String(raw.label ?? raw.value ?? ''),
        keywords: String(raw.keywords ?? ''),
        group: String(raw.group ?? ''),
        disabled: Boolean(raw.disabled),
      };
    }
    return {
      value: raw,
      label: String(raw ?? ''),
      keywords: '',
      group: '',
      disabled: false,
    };
  })
);

function valuesMatch(a, b) {
  if (a === b) return true;
  const aEmpty = a === '' || a === null || a === undefined;
  const bEmpty = b === '' || b === null || b === undefined;
  if (aEmpty || bEmpty) return aEmpty && bEmpty;
  return String(a) === String(b);
}

const selectedOption = computed(() =>
  normalizedOptions.value.find((opt) => valuesMatch(opt.value, props.modelValue)) || null
);

const resetTargetOption = computed(() => {
  if (props.emptyResetValue !== undefined) {
    return normalizedOptions.value.find((opt) => valuesMatch(opt.value, props.emptyResetValue)) || null;
  }
  return normalizedOptions.value.find((opt) => (opt.value === '' || opt.value === null) && !opt.disabled) || null;
});

const activeQueryTrimmed = computed(() => queryText.value.trim());

const filteredOptions = computed(() => {
  if (!isEditingQuery.value) {
    return normalizedOptions.value;
  }
  const q = activeQueryTrimmed.value.toLowerCase();
  if (!q) {
    return normalizedOptions.value;
  }
  const tokens = q.split(/\s+/).filter(Boolean);
  return normalizedOptions.value.filter((opt) => {
    const haystack = `${opt.label} ${opt.keywords} ${opt.group}`.toLowerCase();
    return tokens.every((tok) => haystack.includes(tok));
  });
});

const renderList = computed(() => {
  const rows = [];
  let lastGroup = '';
  filteredOptions.value.forEach((opt, idx) => {
    if (opt.group && opt.group !== lastGroup) {
      rows.push({
        isGroupHeader: true,
        key: `grp-${idx}-${opt.group}`,
        label: opt.group,
      });
      lastGroup = opt.group;
    }
    rows.push({
      isGroupHeader: false,
      key: `opt-${idx}-${String(opt.value)}`,
      option: opt,
      flatIndex: idx,
    });
  });
  return rows;
});

const displayText = computed(() => {
  if (isEditingQuery.value) return queryText.value;
  if (invalidText.value) return invalidText.value;
  return selectedOption.value ? selectedOption.value.label : '';
});

const isLiveNoMatch = computed(
  () => isEditingQuery.value && activeQueryTrimmed.value !== '' && filteredOptions.value.length === 0
);

const errorMessage = computed(() => {
  if (isLiveNoMatch.value) {
    return `${props.noDataText}: "${activeQueryTrimmed.value}"`;
  }
  return invalidReason.value;
});

const isInvalidState = computed(() => isLiveNoMatch.value || Boolean(invalidReason.value));

const showClearButton = computed(() => {
  if (props.disabled || !props.clearable) return false;
  if (invalidText.value) return true;
  if (isEditingQuery.value && queryText.value.length > 0) return true;
  if (props.emptyResetValue !== undefined && selectedOption.value && valuesMatch(selectedOption.value.value, props.emptyResetValue)) {
    return false;
  }
  return Boolean(selectedOption.value && selectedOption.value.value !== '');
});

const menuStyle = computed(() => {
  const minW = props.menuMinWidth || `${Math.max(menuCoords.value.width, 160)}px`;
  return {
    top: `${menuCoords.value.top}px`,
    left: `${menuCoords.value.left}px`,
    width: `${menuCoords.value.width}px`,
    minWidth: minW,
    maxWidth: 'calc(100vw - 16px)',
    maxHeight: `${props.maxMenuHeight}px`,
  };
});

function isOptionSelected(opt) {
  return selectedOption.value ? valuesMatch(opt.value, selectedOption.value.value) : false;
}

function setNativeValidity(msg) {
  if (inputRef.value && typeof inputRef.value.setCustomValidity === 'function') {
    inputRef.value.setCustomValidity(msg || '');
  }
}

function updateMenuPosition() {
  if (!isOpen.value || !wrapperRef.value) return;
  const controlEl = wrapperRef.value.querySelector('.ss-control');
  if (!controlEl) return;
  const rect = controlEl.getBoundingClientRect();
  const margin = 6;
  const estHeight = Math.min(props.maxMenuHeight, Math.max(84, filteredOptions.value.length * 36 + 16));
  const spaceBelow = window.innerHeight - rect.bottom - margin;
  const spaceAbove = rect.top - margin;

  openAbove.value = spaceBelow < estHeight && spaceAbove > spaceBelow;

  const requestedMinW = Math.max(rect.width, parseInt(props.menuMinWidth || '0', 10) || 160);
  const menuW = Math.min(requestedMinW, Math.max(160, window.innerWidth - 16));
  let left = rect.left;
  if (left + menuW > window.innerWidth - 8) {
    left = Math.max(8, window.innerWidth - menuW - 8);
  }

  let top = openAbove.value
    ? Math.max(8, rect.top - Math.min(estHeight, spaceAbove) - 4)
    : rect.bottom + 4;

  // When flipped above, measure actual rendered height once mounted
  if (openAbove.value && menuRef.value) {
    const actualH = menuRef.value.offsetHeight || estHeight;
    top = Math.max(8, rect.top - actualH - 4);
  }

  menuCoords.value = {
    top: Math.round(top),
    left: Math.round(left),
    width: Math.round(rect.width),
  };
}

function emitSelection(val) {
  const changed = !valuesMatch(props.modelValue, val);
  internalEmitting.value = true;
  emit('update:modelValue', val);
  nextTick(() => {
    if (changed) {
      emit('change', val);
    }
    internalEmitting.value = false;
  });
}

function openDropdown() {
  if (props.disabled) return;
  isOpen.value = true;
  const selectedIdx = filteredOptions.value.findIndex((o) => isOptionSelected(o) && !o.disabled);
  highlightedIndex.value = selectedIdx >= 0 ? selectedIdx : 0;
  nextTick(() => {
    updateMenuPosition();
    scrollHighlightedIntoView();
  });
}

function scrollHighlightedIntoView() {
  if (!menuRef.value) return;
  const el = menuRef.value.querySelector('.ss-option.is-highlighted');
  if (el && typeof el.scrollIntoView === 'function') {
    el.scrollIntoView({ block: 'nearest' });
  }
}

function onControlMouseDown(e) {
  if (props.disabled) return;
  // Let clear/chevron handle themselves; otherwise focus input cleanly
  if (e.target !== inputRef.value && !e.target.closest('button')) {
    e.preventDefault();
    inputRef.value?.focus();
  } else if (e.target === inputRef.value && document.activeElement !== inputRef.value) {
    justFocusedByMouse.value = true;
  }
}

function onFocus() {
  if (props.disabled) return;
  queryText.value = invalidText.value
    ? invalidText.value
    : (selectedOption.value ? selectedOption.value.label : '');
  openDropdown();
  nextTick(() => {
    if (queryText.value) {
      inputRef.value?.select();
    }
  });
}

function onMouseUp(e) {
  if (justFocusedByMouse.value) {
    justFocusedByMouse.value = false;
    e.preventDefault();
  }
}

function toggleDropdown() {
  if (props.disabled) return;
  if (isOpen.value) {
    commitOrValidateOnLeave();
    isOpen.value = false;
    inputRef.value?.blur();
  } else {
    inputRef.value?.focus();
  }
}

function onInput(e) {
  isEditingQuery.value = true;
  invalidText.value = '';
  invalidReason.value = '';
  queryText.value = e.target.value;
  highlightedIndex.value = 0;

  if (!isOpen.value) {
    isOpen.value = true;
  }

  const trimmed = queryText.value.trim();
  if (trimmed !== '' && filteredOptions.value.length === 0) {
    setNativeValidity(`${props.noDataText}: "${trimmed}". Pilih salah satu data valid dari daftar.`);
  } else {
    setNativeValidity('');
  }

  nextTick(updateMenuPosition);
}

function selectOption(opt) {
  if (!opt || opt.disabled) return;
  isEditingQuery.value = false;
  invalidText.value = '';
  invalidReason.value = '';
  queryText.value = opt.label;
  isOpen.value = false;
  setNativeValidity('');
  emitSelection(opt.value);
}

function clearSelection() {
  if (props.disabled) return;
  isEditingQuery.value = false;
  invalidText.value = '';
  invalidReason.value = '';
  queryText.value = '';
  setNativeValidity('');

  if (props.emptyResetValue !== undefined) {
    emitSelection(props.emptyResetValue);
  } else if (resetTargetOption.value) {
    emitSelection(resetTargetOption.value.value);
  } else {
    emitSelection('');
  }

  nextTick(() => {
    inputRef.value?.focus();
    openDropdown();
  });
}

function moveHighlight(step) {
  if (!isOpen.value) {
    openDropdown();
    return;
  }
  const opts = filteredOptions.value;
  if (!opts.length) return;
  let nextIdx = highlightedIndex.value;
  for (let i = 0; i < opts.length; i++) {
    nextIdx = (nextIdx + step + opts.length) % opts.length;
    if (!opts[nextIdx].disabled) {
      highlightedIndex.value = nextIdx;
      nextTick(scrollHighlightedIntoView);
      break;
    }
  }
}

function onEnterKey(e) {
  if (!isOpen.value) return;
  e.preventDefault();
  const opts = filteredOptions.value;
  if (opts.length === 0) {
    const trimmed = activeQueryTrimmed.value;
    invalidText.value = trimmed;
    invalidReason.value = `${props.noDataText}: "${trimmed}"`;
    setNativeValidity(invalidReason.value);
    inputRef.value?.reportValidity?.();
    return;
  }
  const picked = opts[highlightedIndex.value] && !opts[highlightedIndex.value].disabled
    ? opts[highlightedIndex.value]
    : opts.find((o) => !o.disabled);
  if (picked) {
    selectOption(picked);
  }
}

function onEscapeKey() {
  isEditingQuery.value = false;
  invalidText.value = '';
  invalidReason.value = '';
  queryText.value = selectedOption.value ? selectedOption.value.label : '';
  setNativeValidity('');
  isOpen.value = false;
  inputRef.value?.blur();
}

function commitOrValidateOnLeave() {
  if (!isEditingQuery.value) {
    isOpen.value = false;
    return;
  }
  const trimmed = activeQueryTrimmed.value;
  isEditingQuery.value = false;

  if (trimmed === '') {
    invalidText.value = '';
    invalidReason.value = '';
    setNativeValidity('');
    if (props.emptyResetValue !== undefined) {
      emitSelection(props.emptyResetValue);
    } else if (resetTargetOption.value) {
      emitSelection(resetTargetOption.value.value);
    } else if (props.clearModelOnInvalid) {
      emitSelection('');
    }
    isOpen.value = false;
    return;
  }

  const exact = normalizedOptions.value.find(
    (opt) => !opt.disabled && opt.label.trim().toLowerCase() === trimmed.toLowerCase()
  );
  if (exact) {
    selectOption(exact);
    return;
  }

  // Input tidak valid / tidak ditemukan di daftar
  const reason = filteredOptions.value.length === 0
    ? `${props.noDataText}: "${trimmed}". Silakan pilih dari daftar.`
    : `Data belum dipilih dari daftar untuk "${trimmed}".`;

  if (props.clearModelOnInvalid) {
    emitSelection(props.emptyResetValue !== undefined ? props.emptyResetValue : '');
  }
  invalidText.value = trimmed;
  invalidReason.value = reason;
  setNativeValidity(reason);
  isOpen.value = false;
}

function onMenuMouseDown() {
  pointerInMenu.value = true;
}

function onBlur() {
  justFocusedByMouse.value = false;
  if (pointerInMenu.value) {
    return;
  }
  commitOrValidateOnLeave();
}

function onDocumentMouseUp() {
  if (pointerInMenu.value) {
    pointerInMenu.value = false;
    if (isOpen.value && inputRef.value && document.activeElement !== inputRef.value) {
      inputRef.value.focus();
    }
  }
}

function onDocumentMouseDown(e) {
  if (!isOpen.value) return;
  const inWrapper = wrapperRef.value?.contains(e.target);
  const inMenu = menuRef.value?.contains(e.target);
  if (!inWrapper && !inMenu) {
    pointerInMenu.value = false;
    commitOrValidateOnLeave();
  }
}

watch(
  () => props.modelValue,
  () => {
    if (internalEmitting.value) return;
    invalidText.value = '';
    invalidReason.value = '';
    isEditingQuery.value = false;
    queryText.value = selectedOption.value ? selectedOption.value.label : '';
    setNativeValidity('');
  }
);

watch(
  () => props.options,
  () => {
    if (isOpen.value) {
      nextTick(updateMenuPosition);
    }
  },
  { deep: true }
);

onMounted(() => {
  window.addEventListener('scroll', updateMenuPosition, true);
  window.addEventListener('resize', updateMenuPosition);
  document.addEventListener('mousedown', onDocumentMouseDown);
  document.addEventListener('mouseup', onDocumentMouseUp);
});

onUnmounted(() => {
  window.removeEventListener('scroll', updateMenuPosition, true);
  window.removeEventListener('resize', updateMenuPosition);
  document.removeEventListener('mousedown', onDocumentMouseDown);
  document.removeEventListener('mouseup', onDocumentMouseUp);
});
</script>

<style scoped>
.ss-wrapper {
  position: relative;
  width: 100%;
  min-width: 0;
}

.ss--compact {
  width: auto;
  min-width: 92px;
}

.ss-control {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  width: 100%;
  min-height: 38px;
  padding: 0 0.5rem 0 0.7rem;
  background: var(--bg-input, #ffffff);
  border: 1px solid var(--border-input, #cbd5e1);
  border-radius: var(--radius-sm, 4px);
  transition: border-color 0.12s ease, box-shadow 0.12s ease, background-color 0.12s ease;
  cursor: text;
}

.ss--sm .ss-control {
  min-height: 34px;
  padding: 0 0.45rem 0 0.6rem;
  border-radius: var(--radius-sm, 4px);
}

.ss--xs .ss-control {
  min-height: 30px;
  padding: 0 0.35rem 0 0.5rem;
  border-radius: var(--radius-sm, 4px);
}

.ss--table .ss-control {
  min-height: 30px;
  padding: 0 0.35rem 0 0.5rem;
  border-radius: var(--radius-sm, 4px);
  border-width: 1px;
}

.ss--compact .ss-control {
  min-height: 28px;
  padding: 0 0.3rem 0 0.45rem;
  border-radius: var(--radius-sm, 4px);
}

.ss-wrapper.is-open .ss-control,
.ss-control:focus-within {
  border-color: var(--color-primary, #1a3a6b);
  box-shadow: 0 0 0 3px rgba(26, 58, 107, 0.12);
}

.ss-wrapper.is-invalid .ss-control {
  border-color: var(--color-error, #dc2626);
  background: var(--color-error-bg, #fef2f2);
}

.ss-wrapper.is-invalid.is-open .ss-control,
.ss-wrapper.is-invalid .ss-control:focus-within {
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.14);
}

.ss-wrapper.is-disabled .ss-control {
  opacity: 0.65;
  cursor: not-allowed;
  background: var(--bg-page, #f1f5f9);
}

.ss-prefix {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted, #94a3b8);
  flex-shrink: 0;
}

.ss-input {
  flex: 1 1 auto;
  width: 100%;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  color: var(--text-primary, #0f172a);
  font-family: inherit;
  font-size: 0.875rem;
  font-weight: 500;
  line-height: 1.4;
  padding: 0.4rem 0;
}

.ss--sm .ss-input {
  font-size: 0.82rem;
  padding: 0.3rem 0;
}

.ss--xs .ss-input,
.ss--table .ss-input {
  font-size: 0.8125rem;
  padding: 0.22rem 0;
}

.ss--compact .ss-input {
  font-size: 0.78rem;
  font-weight: 600;
  padding: 0.2rem 0;
}

.ss-input::placeholder {
  color: var(--text-muted, #94a3b8);
  font-weight: 400;
}

.ss-input:disabled {
  cursor: not-allowed;
}

.ss-clear-btn {
  flex-shrink: 0;
  width: 18px;
  height: 18px;
  border: none;
  border-radius: 4px;
  background: rgba(100, 116, 139, 0.12);
  color: var(--text-secondary, #475569);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background 0.12s ease, color 0.12s ease;
}

.ss-clear-btn:hover {
  background: var(--color-error-bg, #fef2f2);
  color: var(--color-error, #dc2626);
}

.ss-chevron-btn {
  flex-shrink: 0;
  border: none;
  background: transparent;
  padding: 0.1rem;
  color: var(--text-muted, #64748b);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: transform 0.15s ease, color 0.15s ease;
}

.ss-chevron-btn svg {
  width: 15px;
  height: 15px;
}

.ss--compact .ss-chevron-btn svg,
.ss--table .ss-chevron-btn svg {
  width: 13px;
  height: 13px;
}

.ss-wrapper.is-open .ss-chevron-btn {
  transform: rotate(180deg);
  color: var(--color-primary, #1a3a6b);
}

.ss-error-msg {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  margin: 0.28rem 0 0;
  font-size: 0.74rem;
  font-weight: 600;
  color: var(--color-error, #dc2626);
  line-height: 1.3;
}
</style>

<style>
.ss-menu {
  position: fixed;
  z-index: 10500;
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--border-color, #cbd5e1);
  border-radius: 6px;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.14);
  overflow-y: auto;
  padding: 0.25rem;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.ss-group-label {
  font-size: 0.7rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--text-muted, #64748b);
  padding: 0.45rem 0.6rem 0.2rem;
  user-select: none;
}

.ss-option {
  width: 100%;
  border: none;
  background: transparent;
  color: var(--text-primary, #0f172a);
  font-family: inherit;
  font-size: 0.85rem;
  font-weight: 500;
  text-align: left;
  padding: 0.42rem 0.6rem;
  border-radius: 4px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  transition: background 0.1s ease, color 0.1s ease;
}

.ss-menu.is-compact .ss-option {
  font-size: 0.8rem;
  padding: 0.4rem 0.55rem;
}

.ss-option-label {
  flex: 1 1 auto;
  word-break: break-word;
}

.ss-option-check {
  flex-shrink: 0;
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--color-primary, #1a3a6b);
}

.ss-option.is-highlighted {
  background: var(--color-info-bg, #eff6ff);
  color: var(--color-primary, #1a3a6b);
}

.ss-option.is-selected {
  background: rgba(26, 58, 107, 0.1);
  color: var(--color-primary, #1a3a6b);
  font-weight: 700;
}

.ss-option.is-disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.ss-empty-state {
  display: flex;
  align-items: flex-start;
  gap: 0.5rem;
  padding: 0.65rem 0.75rem;
  border-radius: 8px;
  background: var(--color-error-bg, #fef2f2);
  color: var(--color-error, #dc2626);
  font-size: 0.8rem;
}

.ss-empty-icon {
  font-size: 0.9rem;
  line-height: 1.3;
}

.ss-empty-copy {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.ss-empty-copy strong {
  font-weight: 700;
}

.ss-empty-copy span {
  font-size: 0.74rem;
  opacity: 0.88;
}

.dark .ss-menu {
  background: var(--bg-card, #18191c);
  border-color: var(--border-color, #2a303c);
}

.dark .ss-option.is-selected {
  background: rgba(59, 130, 246, 0.18);
  color: #93c5fd;
}

.dark .ss-option.is-highlighted {
  background: rgba(59, 130, 246, 0.12);
  color: #e2e8f0;
}

.dark .ss-option-check {
  color: #93c5fd;
}
</style>
