<?php

namespace App\Exports;

use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TicketsReportExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithColumnFormatting
{
    protected ?EloquentBuilder $customQuery = null;
    protected array $filters;
    protected $user;

    public function __construct(array $filters = [], ?EloquentBuilder $customQuery = null, $user = null)
    {
        $this->filters = $filters;
        $this->customQuery = $customQuery;
        $this->user = $user;
    }

    public static function buildFilteredQuery(array $filters, $user = null): EloquentBuilder
    {
        return Ticket::query()
            ->with(['unit', 'room', 'user', 'purchaseOrders', 'bastDocument'])
            ->when($user && $user->role === 'koordinator_ski', fn ($q) => $q->whereHas('unit', fn ($sub) => $sub->where('category', 'persekolahan')))
            ->when($filters['year'] ?? null, fn ($q, $year) => $q->whereYear('created_at', (int) $year))
            ->when($filters['month'] ?? null, fn ($q, $month) => $q->whereMonth('created_at', (int) $month))
            ->when($filters['unit_id'] ?? null, fn ($q, $uid) => $q->where('unit_id', $uid))
            ->when($filters['procedure_type'] ?? null, fn ($q, $type) => $q->where('procedure_type', $type))
            ->when($filters['urgency_level'] ?? null, fn ($q, $urg) => $q->where('urgency_level', $urg))
            ->when($filters['status'] ?? null, fn ($q, $st) => is_array($st) ? $q->whereIn('status', $st) : $q->where('status', $st))
            ->when($filters['start_date'] ?? null, fn ($q, $start) => $q->whereDate('created_at', '>=', $start))
            ->when($filters['end_date'] ?? null, fn ($q, $end) => $q->whereDate('created_at', '<=', $end))
            ->orderBy('id', 'asc');
    }

    public function query(): Builder|EloquentBuilder|Relation
    {
        if ($this->customQuery) {
            return $this->customQuery;
        }
        return self::buildFilteredQuery($this->filters, $this->user);
    }

    public function headings(): array
    {
        return [
            'ID Tiket',
            'Tanggal Pengajuan',
            'Unit Kerja',
            'Ruangan / Lokasi',
            'Kategori Prosedur',
            'Judul Kendala / Kebutuhan',
            'Tingkat Urgensi',
            'Nomor PO Resmi',
            'Estimasi Anggaran (Rp)',
            'Realisasi Nota Riil (Rp)',
            'Status Akhir',
        ];
    }

    public function map(mixed $ticket): array
    {
        $poNumbers = $ticket->purchaseOrders->pluck('po_number')->filter()->implode(', ');
        $location = $ticket->location_name ?: ($ticket->specific_location ?: 'Non-Permanen');
        if ($ticket->location_name && $ticket->specific_location) {
            $location .= ' (' . $ticket->specific_location . ')';
        }

        return [
            'Tiket #' . str_pad((string) $ticket->id, 4, '0', STR_PAD_LEFT),
            $ticket->created_at?->format('Y-m-d H:i') ?? '-',
            $ticket->unit?->name ?? '-',
            $location,
            strtoupper((string) $ticket->procedure_type),
            $ticket->title,
            ucfirst(str_replace('_', ' ', (string) $ticket->urgency_level)),
            $poNumbers ?: '-',
            (float) ($ticket->estimated_cost ?? 0),
            (float) ($ticket->bastDocument?->actual_cost ?? $ticket->actual_cost ?? 0),
            strtoupper(str_replace('_', ' ', (string) $ticket->status)),
        ];
    }

    public function columnFormats(): array
    {
        return [
            'I' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
            'J' => NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        // Styling Header (Baris 1): Background Biru Tua YGPKB + Teks Putih Bold
        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'], // Tailwind Blue-900
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Border tipis ke seluruh sel data
        $sheet->getStyle('A1:K' . ($sheet->getHighestRow()))->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CCCCCC'],
                ],
            ],
        ]);

        return [];
    }

    /**
     * Kembalikan XLSX melalui streamDownload (menghindari BinaryFileResponse::isReadable() di Windows).
     */
    public static function streamResponse(self $export, string $filename)
    {
        $binary = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);

        return response()->streamDownload(function () use ($binary) {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
