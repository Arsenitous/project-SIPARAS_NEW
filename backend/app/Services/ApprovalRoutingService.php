<?php

namespace App\Services;

/**
 * ApprovalRoutingService
 *
 * Menentukan jalur routing tiket (Jalur 1–4) berdasarkan
 * prosedur dan role pemohon, sesuai dokumen Project_KP-SIPARAS.
 *
 * ┌──────────────────────────────────────────────────────────────┐
 * │ Jalur 1 (jalur_1_sekolah):                                  │
 * │   Pemohon = kepsek (12 Unit Sekolah SKI + Kampus ITBSS)     │
 * │   Semua prosedur: Perbaikan, Pemeliharaan, Pengadaan,       │
 * │   Mutasi, Pemutihan                                         │
 * │   Alur: Submit → ASP Review (Cek Lapangan) → KD Approve     │
 * │                                                              │
 * │ Jalur 2 (jalur_2_kantor_pusat):                             │
 * │   Pemohon = dept_ygpkb (Kantor Pusat Yayasan - Non-ASP)     │
 * │   Alur: Submit → KD Approve langsung (bypass ASP)           │
 * │                                                              │
 * │ Jalur 3 (jalur_3_temuan_asp):                               │
 * │   Pemohon = asp_wilayah (temuan mandiri patroli lapangan)   │
 * │   Alur: ASP Submit → KD Approve (bypass review ulang)       │
 * │                                                              │
 * │ Jalur 4 (jalur_4_direct_kd):                                │
 * │   Pemohon = kd_sarpras (top-down inisiatif pimpinan)        │
 * │   Alur: KD Submit → Langsung In-Progress                    │
 * └──────────────────────────────────────────────────────────────┘
 */
class ApprovalRoutingService
{
    /**
     * Tentukan routing_path dan status awal tiket.
     *
     * @param  string $role           Role pemohon
     * @param  string $procedureType  Tipe prosedur tiket
     * @return array  ['routing_path' => ..., 'status' => ..., 'asp_approval_status' => ..., 'kd_approval_status' => ...]
     */
    public function determine(string $role, string $procedureType): array
    {
        // Jalur 4: KD Sarpras membuat tiket secara top-down
        if ($role === 'kd_sarpras') {
            return [
                'routing_path'       => 'jalur_4_direct_kd',
                'status'             => 'in_progress',
                'asp_approval_status'=> 'bypass',
                'kd_approval_status' => 'approved',
            ];
        }

        // Jalur 3: ASP Wilayah menemukan & membuat tiket dari lapangan
        if ($role === 'asp_wilayah') {
            return [
                'routing_path'       => 'jalur_3_temuan_asp',
                'status'             => 'submitted_to_kd',
                'asp_approval_status'=> 'bypass',
                'kd_approval_status' => 'pending',
            ];
        }

        // Jalur 2: Pengajuan dari Kantor Pusat Yayasan (dept_ygpkb)
        // Kantor Pusat tidak dinaungi oleh ASP Wilayah sekolah, sehingga langsung ke KD Sarpras
        if ($role === 'dept_ygpkb') {
            return [
                'routing_path'       => 'jalur_2_kantor_pusat',
                'status'             => 'submitted_to_kd',
                'asp_approval_status'=> 'bypass',
                'kd_approval_status' => 'pending',
            ];
        }

        // Jalur 1: Default — Seluruh pengajuan Kepsek (12 Sekolah SKI + Kampus ITBSS)
        // Semua prosedur (Perbaikan, Pengadaan, Mutasi, Pemutihan, Pemeliharaan)
        // wajib melalui Review Level 1 oleh ASP Wilayah terlebih dahulu untuk kontrol fisik lapangan.
        return [
            'routing_path'       => 'jalur_1_sekolah',
            'status'             => 'submitted_to_asp',
            'asp_approval_status'=> 'pending',
            'kd_approval_status' => 'pending',
        ];
    }
}
