/**
 * Metadata resmi & konfigurasi UI untuk 5 kategori Berita Acara (BAST) SIPARAS.
 */
export const AFTER_PHOTO_TYPES = ['photo_after', 'photo_handover', 'sesudah', 'serah_terima'];

export function isAfterPhotoType(photoType) {
  return AFTER_PHOTO_TYPES.includes(photoType);
}

export function getBastCategoryMeta(procedureType) {
  const map = {
    pengadaan: {
      title: 'BERITA ACARA SERAH TERIMA PENGADAAN',
      shortTitle: 'BA Serah Terima Pengadaan',
      iconKey: 'shopping-cart',
      workLabel: 'Keterangan Serah Terima Barang Pengadaan',
      workPlaceholder: 'Catat kondisi barang saat tiba, kesesuaian spesifikasi, kelengkapan garansi/manual, atau nomor surat jalan...',
      resultOptions: [
        'Lengkap & Sesuai Spesifikasi',
        'Diterima dengan Catatan',
        'Sebagian Diterima',
      ],
      showCost: true,
      showExecutor: true,
    },
    perbaikan: {
      title: 'BERITA ACARA HASIL PERBAIKAN',
      shortTitle: 'BA Hasil Perbaikan',
      iconKey: 'wrench',
      workLabel: 'Detail Pekerjaan Perbaikan yang Dilakukan',
      workPlaceholder: 'Jelaskan tindakan perbaikan yang dikerjakan, komponen/suku cadang yang diganti, serta hasil uji coba...',
      resultOptions: [
        'Selesai — Berfungsi Normal',
        'Berfungsi Sementara (Perlu Pantau)',
        'Perlu Penggantian Unit Baru',
      ],
      showCost: true,
      showExecutor: true,
    },
    pemeliharaan: {
      title: 'BERITA ACARA HASIL PEMELIHARAAN',
      shortTitle: 'BA Hasil Pemeliharaan',
      iconKey: 'settings',
      workLabel: 'Detail Pengerjaan Pemeliharaan / Servis',
      workPlaceholder: 'Uraikan pekerjaan servis/perawatan yang dilakukan (mis. cuci AC, ganti oli, pengecekan tekanan/listrik)...',
      resultOptions: [
        'Selesai — Kondisi Prima / Normal',
        'Perlu Perbaikan Lanjutan',
        'Rekomendasi Penggantian Komponen',
      ],
      showCost: true,
      showExecutor: true,
    },
    mutasi: {
      title: 'BERITA ACARA SERAH TERIMA MUTASI',
      shortTitle: 'BA Serah Terima Mutasi',
      iconKey: 'truck',
      workLabel: 'Keterangan Serah Terima Mutasi Aset',
      workPlaceholder: 'Catat proses pemindahan dan kondisi fisik aset saat diterima di unit/ruangan tujuan...',
      resultOptions: [
        'Diterima Lengkap & Baik di Unit Tujuan',
        'Diterima dengan Catatan',
      ],
      showCost: true,
      showExecutor: true,
    },
    pemutihan: {
      title: 'BERITA ACARA HASIL PEMUTIHAN',
      shortTitle: 'BA Hasil Pemutihan',
      iconKey: 'trash',
      workLabel: 'Detail Pelaksanaan Pemutihan Aset',
      workPlaceholder: 'Uraikan pelaksanaan pemutihan/penghapusan aset, pencabutan label inventaris, dan kondisi saat pelaksanaan...',
      resultOptions: [
        'Tuntas — Dihapusbukukan dari Aset Aktif',
        'Selesai Sebagian / Bertahap',
      ],
      showCost: false,
      showExecutor: false,
    },
  };

  return map[procedureType] || {
    title: 'BERITA ACARA SERAH TERIMA',
    shortTitle: 'Berita Acara',
    iconKey: 'file-text',
    workLabel: 'Detail Pelaksanaan Berita Acara',
    workPlaceholder: 'Uraikan hasil pelaksanaan pekerjaan atau serah terima...',
    resultOptions: ['Selesai & Baik', 'Selesai dengan Catatan'],
    showCost: true,
    showExecutor: true,
  };
}

export function getDisposalContextMeta(disposalAction) {
  switch (disposalAction) {
    case 'dijual':
      return {
        badge: 'Dijual / Dilelang',
        recipientLabel: 'Pembeli / Pemenang Lelang',
        recipientPlaceholder: 'Contoh: UD Berkah Jaya Logam (Bpk. Hendra)',
        showSalvage: true,
      };
    case 'dialihkan_disumbangkan':
      return {
        badge: 'Dialihkan / Disumbangkan',
        recipientLabel: 'Pihak / Lembaga Penerima Hibah',
        recipientPlaceholder: 'Contoh: Panti Asuhan Kasih Bapa Pontianak',
        showSalvage: false,
      };
    case 'dimusnahkan':
    default:
      return {
        badge: 'Dimusnahkan',
        recipientLabel: 'Lokasi & Metode Pemusnahan',
        recipientPlaceholder: 'Contoh: Dibongkar di gudang belakang kompleks sekolah',
        showSalvage: false,
      };
  }
}

export function formatBastStatusLabel(status) {
  return {
    draft: 'Draf',
    pending_signature: 'Menunggu TTD',
    signed_archived: 'Arsip TTD',
  }[status] || status || 'Draf';
}

function formatRupiahSimple(val) {
  return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
}

/**
 * Bangun konfigurasi ringkasan modal Upload Scan untuk Purchase Order (PO).
 */
export function buildPoScanModalProps(po, ticketOverride = null) {
  if (!po) return { show: false };
  const t = ticketOverride || po.ticket || null;
  const unitName = po.unit?.name || t?.unit?.name || '-';
  const vendorName = po.vendor_name_snapshot || po.vendor?.name || '-';
  const ticketRef = po.ticket_id
    ? `Tiket #${String(po.ticket_id).padStart(4, '0')}${t?.title ? ` — ${t.title}` : ''}`
    : 'PO Langsung (Di Luar Tiket)';

  return {
    show: true,
    type: 'po',
    title: po.po_number || `PO #${po.id}`,
    subtitle: `Unit: ${unitName} | Vendor: ${vendorName}`,
    amountLabel: 'Grand Total PO:',
    amountText: formatRupiahSimple(po.grand_total),
    amountColor: 'var(--color-primary)',
    note: `Referensi: ${ticketRef}`,
    warning: '',
    showEditBaButton: false,
  };
}

/**
 * Bangun konfigurasi ringkasan modal Upload Scan untuk Berita Acara (BAST).
 */
export function buildBastScanModalProps(bast, ticketOverride = null, purchaseOrdersOverride = null) {
  if (!bast) return { show: false };
  const t = ticketOverride || bast.ticket || {};
  const ticketId = bast.ticket_id || t.id || 0;
  const bastType = bast.bast_type || t.procedure_type || 'perbaikan';
  const unitName = t.unit?.name || '-';

  const actorLabel = bastType === 'pemutihan' ? 'Pihak/Lokasi' : 'Pelaksana';
  const actorValue = bastType === 'pemutihan'
    ? (bast.disposal_recipient || t.disposal_destination_or_notes || 'Panitia / Internal Sarpras')
    : (bast.executor_or_vendor_name || 'Tim Internal Sarpras');

  let amountLabel = 'Biaya BA:';
  let amountText = Number(bast.actual_cost || 0) > 0
    ? formatRupiahSimple(bast.actual_cost)
    : 'Rp 0 (Non-Biaya)';
  let amountColor = 'var(--color-primary)';

  if (bastType === 'pemutihan' && t.disposal_action === 'dijual') {
    amountLabel = 'Hasil Penjualan / Lelang (BA):';
    amountText = formatRupiahSimple(bast.actual_salvage_value);
    amountColor = 'var(--color-success, #15803d)';
  } else if (bastType !== 'pemutihan' && bastType !== 'mutasi') {
    amountLabel = 'Realisasi Biaya (BA):';
    amountText = formatRupiahSimple(bast.actual_cost);
  }

  let warning = '';
  if (bastType !== 'pemutihan') {
    const pos = (purchaseOrdersOverride || t.purchase_orders || t.purchaseOrders || [])
      .filter((po) => po.po_status !== 'rejected');
    if (pos.length > 0) {
      const poTotal = pos.reduce((sum, po) => sum + Number(po.grand_total || 0), 0);
      const baCost = Number(bast.actual_cost || 0);
      if (poTotal > 0 && poTotal !== baCost) {
        warning = `Total PO aktif (${formatRupiahSimple(poTotal)}) berbeda dengan biaya di BA (${formatRupiahSimple(baCost)}). Pastikan sudah sesuai atau ubah lewat Edit BA sebelum arsip.`;
      }
    }
  }

  return {
    show: true,
    type: 'bast',
    title: `BAST Tiket #${String(ticketId).padStart(4, '0')}`,
    subtitle: `Unit: ${unitName} | ${actorLabel}: ${actorValue}`,
    amountLabel,
    amountText,
    amountColor,
    note: bast.general_notes ? `Catatan BA: ${bast.general_notes}` : '',
    warning,
    showEditBaButton: true,
  };
}
