import api from '@/services/api';

/**
 * Download a binary file (PDF / XLSX) from an authenticated API endpoint
 * and trigger browser file download.
 */
export async function downloadApiFile(endpoint, params = {}, filename = 'document.pdf') {
  try {
    const blob = await api.get(endpoint, {
      params,
      responseType: 'blob',
    });

    if (blob instanceof Blob && blob.type === 'application/json') {
      const text = await blob.text();
      const parsed = JSON.parse(text);
      throw new Error(parsed?.message || 'Gagal mengunduh dokumen.');
    }

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
  } catch (err) {
    const payload = err?.response?.data ?? err;
    if (payload instanceof Blob) {
      try {
        const parsed = JSON.parse(await payload.text());
        throw new Error(parsed?.message || 'Gagal mengunduh dokumen.');
      } catch (inner) {
        if (inner instanceof SyntaxError) {
          throw new Error('Gagal mengunduh dokumen.');
        }
        throw inner;
      }
    }
    throw new Error(err?.response?.data?.message || err?.message || 'Gagal mengunduh dokumen.');
  }
}

