import { ref, computed, watch, toValue } from 'vue';

/**
 * Shared client-side table sorting and pagination state.
 * Matches SIPARAS standard page sizes (10, 25, 50, 100).
 */
export function useTableControls(itemsSource, options = {}) {
  const {
    defaultSortBy = '',
    defaultSortDir = 'asc',
    defaultPerPage = 25,
    descByDefaultCols = [],
    sorters = {},
    resetWatchers = [],
  } = options;

  const sortBy = ref(defaultSortBy);
  const sortDir = ref(defaultSortDir);
  const currentPage = ref(1);
  const perPage = ref(defaultPerPage);

  function compareValues(a, b, key) {
    if (typeof sorters[key] === 'function') {
      return sorters[key](a, b);
    }
    const rawA = a?.[key];
    const rawB = b?.[key];
    if (typeof rawA === 'boolean' || typeof rawB === 'boolean') {
      return Number(Boolean(rawB)) - Number(Boolean(rawA));
    }
    if (typeof rawA === 'number' && typeof rawB === 'number') {
      return rawA - rawB;
    }
    const strA = (rawA ?? '').toString();
    const strB = (rawB ?? '').toString();
    return strA.localeCompare(strB, 'id-ID', { numeric: true, sensitivity: 'base' });
  }

  function toggleSort(col) {
    if (sortBy.value === col) {
      sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
    } else {
      sortBy.value = col;
      sortDir.value = descByDefaultCols.includes(col) ? 'desc' : 'asc';
    }
    currentPage.value = 1;
  }

  function getSortIcon(col) {
    if (sortBy.value !== col) return '⇅';
    return sortDir.value === 'asc' ? '▲' : '▼';
  }

  const sortedItems = computed(() => {
    const list = [...(toValue(itemsSource) || [])];
    if (!sortBy.value) return list;

    const key = sortBy.value;
    const dir = sortDir.value === 'asc' ? 1 : -1;
    list.sort((a, b) => compareValues(a, b, key) * dir);
    return list;
  });

  const totalItems = computed(() => sortedItems.value.length);
  const totalPages = computed(() => Math.max(1, Math.ceil(totalItems.value / perPage.value)));
  const safePage = computed(() => Math.min(Math.max(1, currentPage.value), totalPages.value));

  const pageStart = computed(() =>
    totalItems.value === 0 ? 0 : (safePage.value - 1) * perPage.value + 1
  );
  const pageEnd = computed(() =>
    Math.min(safePage.value * perPage.value, totalItems.value)
  );

  const paginatedItems = computed(() => {
    const start = (safePage.value - 1) * perPage.value;
    return sortedItems.value.slice(start, start + perPage.value);
  });

  function resetPage() {
    currentPage.value = 1;
  }

  watch([totalPages, perPage], () => {
    if (currentPage.value > totalPages.value) {
      currentPage.value = totalPages.value;
    }
  });

  if (resetWatchers.length > 0) {
    watch(resetWatchers, () => {
      currentPage.value = 1;
    });
  }

  return {
    sortBy,
    sortDir,
    currentPage,
    perPage,
    sortedItems,
    totalItems,
    totalPages,
    pageStart,
    pageEnd,
    paginatedItems,
    toggleSort,
    getSortIcon,
    resetPage,
  };
}
