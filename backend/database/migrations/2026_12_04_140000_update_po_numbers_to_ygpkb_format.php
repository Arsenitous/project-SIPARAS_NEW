<?php

use App\Models\PurchaseOrder;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbarui seluruh nomor PO lama (format PO-YYYY-NNNN) menjadi format resmi YGPKB:
     * [Nomor]/PO/YGPKB/[Romawi Bulan]/[Tahun] (contoh: 001/PO/YGPKB/XII/2026).
     */
    public function up(): void
    {
        $rows = DB::table('purchase_orders')
            ->whereNotNull('po_number')
            ->orderBy('year')
            ->orderBy('sequence_number')
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            if (preg_match('/^\d+\/PO\/YGPKB\/(I|II|III|IV|V|VI|VII|VIII|IX|X|XI|XII)\/\d{4}$/', (string) $row->po_number)) {
                continue;
            }

            $seq = (int) ($row->sequence_number ?? 0);
            if ($seq <= 0 && preg_match('/^PO-\d{4}-(\d+)$/', (string) $row->po_number, $m)) {
                $seq = (int) $m[1];
            }
            if ($seq <= 0) {
                $seq = (int) $row->id;
            }

            $dateRef = $row->approved_at ?? $row->created_at ?? now();
            $carbon  = Carbon::parse($dateRef);
            $year    = (int) ($row->year ?: $carbon->year);
            $month   = (int) $carbon->month;

            $newPoNumber = PurchaseOrder::formatPoNumber($seq, $month, $year);
            while (
                DB::table('purchase_orders')
                    ->where('po_number', $newPoNumber)
                    ->where('id', '!=', $row->id)
                    ->exists()
            ) {
                $seq++;
                $newPoNumber = PurchaseOrder::formatPoNumber($seq, $month, $year);
            }

            DB::table('purchase_orders')
                ->where('id', $row->id)
                ->update([
                    'year'            => $year,
                    'sequence_number' => $seq,
                    'po_number'       => $newPoNumber,
                ]);
        }
    }

    /**
     * Kembalikan format nomor PO ke PO-{TAHUN}-{SEQ 4 DIGIT} bila migrasi di-rollback.
     */
    public function down(): void
    {
        $rows = DB::table('purchase_orders')
            ->whereNotNull('po_number')
            ->whereNotNull('sequence_number')
            ->get();

        foreach ($rows as $row) {
            if (!preg_match('/^\d+\/PO\/YGPKB\/(I|II|III|IV|V|VI|VII|VIII|IX|X|XI|XII)\/(\d{4})$/', (string) $row->po_number, $m)) {
                continue;
            }

            $year = (int) ($row->year ?: $m[2]);
            $seq  = (int) $row->sequence_number;

            DB::table('purchase_orders')
                ->where('id', $row->id)
                ->update([
                    'po_number' => sprintf('PO-%d-%04d', $year, $seq),
                ]);
        }
    }
};
