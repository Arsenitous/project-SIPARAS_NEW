<?php

namespace Tests\Feature;

use App\Models\BastDocument;
use App\Models\PoItem;
use App\Models\PreventiveSchedule;
use App\Models\PurchaseOrder;
use App\Models\SloConfiguration;
use App\Models\Ticket;
use App\Models\TicketItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentExportTest extends TestCase
{
    private Unit $unitA;
    private Unit $unitB;
    private User $kdUser;
    private User $adminUser;
    private User $kepsekA;
    private User $kepsekB;
    private User $koorUtama;
    private Vendor $vendor;
    private Ticket $ticket;
    private PurchaseOrder $po;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createInMemorySchema();
        $this->seedTestData();
    }

    private function createInMemorySchema(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('unit_code')->unique();
            $table->string('name');
            $table->string('category');
            $table->string('asp_territory')->default('none');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id');
            $table->string('area_category')->default('ruangan');
            $table->string('name');
            $table->string('floor_level')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('password_changed_at')->nullable();
            $table->boolean('password_must_change')->default(false);
            $table->string('role');
            $table->string('asp_territory')->default('none');
            $table->string('phone_number')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('pic_name')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('specialty')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('preventive_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id');
            $table->string('location_name')->nullable();
            $table->string('facility_name');
            $table->unsignedTinyInteger('frequency_months')->default(3);
            $table->date('last_service_date');
            $table->date('next_due_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('location_name')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('preventive_schedule_id')->nullable();
            $table->string('procedure_type');
            $table->string('routing_path');
            $table->string('target_object_category')->nullable();
            $table->string('specific_location')->nullable();
            $table->string('item_name')->nullable();
            $table->string('inventory_code')->nullable();
            $table->unsignedBigInteger('target_unit_id')->nullable();
            $table->string('target_location_name')->nullable();
            $table->string('disposal_action')->nullable();
            $table->text('disposal_destination_or_notes')->nullable();
            $table->decimal('estimated_salvage_value', 15, 2)->nullable();
            $table->string('title');
            $table->string('urgency_level')->default('sedang');
            $table->text('problem_cause')->nullable();
            $table->text('action_plan')->nullable();
            $table->decimal('estimated_cost', 15, 2)->default(0);
            $table->string('asp_approval_status')->default('pending');
            $table->unsignedBigInteger('asp_approval_by')->nullable();
            $table->timestamp('asp_approval_at')->nullable();
            $table->text('asp_notes')->nullable();
            $table->string('kd_approval_status')->default('pending');
            $table->unsignedBigInteger('kd_approval_by')->nullable();
            $table->timestamp('kd_approval_at')->nullable();
            $table->text('kd_notes')->nullable();
            $table->string('status')->default('submitted_to_asp');
            $table->decimal('actual_cost', 15, 2)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('completed_by')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->string('inventory_code')->nullable();
            $table->string('item_description');
            $table->integer('quantity')->default(1);
            $table->string('unit_metric')->default('Unit');
            $table->string('condition_status')->nullable();
            $table->decimal('estimated_unit_price', 15, 2)->default(0);
            $table->decimal('estimated_subtotal', 15, 2)->default(0);
            $table->string('item_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_photos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->string('photo_type');
            $table->string('file_path');
            $table->unsignedInteger('file_size_kb')->default(0);
            $table->string('caption')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id')->nullable();
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('vendor_id')->nullable();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence_number')->nullable();
            $table->string('po_number')->nullable()->unique();
            $table->string('vendor_name_snapshot');
            $table->string('vendor_pic_snapshot')->nullable();
            $table->string('vendor_phone_snapshot')->nullable();
            $table->text('vendor_address_snapshot')->nullable();
            $table->boolean('is_incidental_vendor')->default(false);
            $table->boolean('is_new_vendor_proposal')->default(false);
            $table->string('proposed_vendor_specialty')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('ppn_percent', 5, 2)->default(0);
            $table->decimal('ppn_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->text('terbilang_text');
            $table->json('notes')->nullable();
            $table->string('po_status')->default('draft');
            $table->string('scan_document_path')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('po_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id');
            $table->string('item_description');
            $table->integer('order_quantity')->default(1);
            $table->string('unit_metric')->default('Unit');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('item_subtotal', 15, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('bast_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id')->unique();
            $table->string('bast_type');
            $table->date('handover_date');
            $table->string('executor_or_vendor_name')->nullable();
            $table->boolean('is_executor_manual')->default(false);
            $table->decimal('actual_cost', 15, 2)->nullable();
            $table->text('work_details')->nullable();
            $table->string('result_status', 100)->nullable();
            $table->decimal('actual_salvage_value', 15, 2)->nullable();
            $table->string('disposal_recipient')->nullable();
            $table->text('general_notes')->nullable();
            $table->string('location_override')->nullable();
            $table->json('items_snapshot')->nullable();
            $table->string('scan_document_path')->nullable();
            $table->string('status')->default('draft');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_slo_stages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->string('stage_key', 40);
            $table->string('holder_role', 40);
            $table->unsignedBigInteger('holder_user_id')->nullable();
            $table->unsignedInteger('target_hours')->default(24);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('action_taken', 40)->nullable();
            $table->string('outcome', 30)->default('active');
            $table->timestamps();
        });

        Schema::create('slo_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('procedure_type', 40);
            $table->string('urgency_level', 40);
            $table->unsignedInteger('target_hours')->default(72);
            $table->unsignedInteger('asp_target_hours')->default(24);
            $table->unsignedInteger('kd_target_hours')->default(48);
            $table->unsignedInteger('revision_target_hours')->default(24);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('module');
            $table->unsignedBigInteger('record_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role');
            $table->string('action');
            $table->string('description');
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    private function seedTestData(): void
    {
        $this->unitA = Unit::create([
            'unit_code'     => 'SD-1',
            'name'          => 'SD 1',
            'category'      => 'persekolahan',
            'asp_territory' => 'kota',
        ]);

        $this->unitB = Unit::create([
            'unit_code'     => 'SMP-2',
            'name'          => 'SMP 2',
            'category'      => 'persekolahan',
            'asp_territory' => 'kubu_raya',
        ]);

        $pass = Hash::make('password');

        $this->kdUser = User::create([
            'name'     => 'Benny (KD Sarpras)',
            'username' => 'kd_sarpras',
            'email'    => 'kdsarpras@ygpkb.ac.id',
            'password' => $pass,
            'role'     => 'kd_sarpras',
        ]);

        $this->adminUser = User::create([
            'name'     => 'Admin Sarpras',
            'username' => 'admin',
            'email'    => 'admin@ygpkb.ac.id',
            'password' => $pass,
            'role'     => 'admin_sarpras',
        ]);

        $this->kepsekA = User::create([
            'unit_id'  => $this->unitA->id,
            'name'     => 'Kepsek SD 1',
            'username' => 'kepsek_sd1',
            'email'    => 'kepsek.sd1@ygpkb.ac.id',
            'password' => $pass,
            'role'     => 'kepsek',
        ]);

        $this->kepsekB = User::create([
            'unit_id'  => $this->unitB->id,
            'name'     => 'Kepsek SMP 2',
            'username' => 'kepsek_smp2',
            'email'    => 'kepsek.smp2@ygpkb.ac.id',
            'password' => $pass,
            'role'     => 'kepsek',
        ]);

        $this->koorUtama = User::create([
            'name'     => 'Christiana Kwee',
            'username' => 'koor_utama',
            'email'    => 'koorutama@ygpkb.ac.id',
            'password' => $pass,
            'role'     => 'koordinator_utama',
        ]);

        $this->vendor = Vendor::create([
            'name'      => 'PT. Sarana Mandiri',
            'pic_name'  => 'Budi Santoso',
            'phone'     => '081234567890',
            'address'   => 'Jl. Ayani No. 99, Pontianak',
            'specialty' => 'Perbaikan Sipil & Atap',
        ]);

        $this->ticket = Ticket::create([
            'unit_id'             => $this->unitA->id,
            'location_name'       => 'Aula Tiranus Lt. 1',
            'specific_location'   => 'Talang air sisi kanan',
            'user_id'             => $this->kepsekA->id,
            'procedure_type'      => 'perbaikan',
            'routing_path'        => 'jalur_1_sekolah',
            'title'               => 'Perbaikan talang air bocor',
            'urgency_level'       => 'tinggi_darurat',
            'problem_cause'       => 'Talang korosi dan bocor saat hujan deras.',
            'action_plan'         => 'Penggantian pelat talang dan waterproofing.',
            'estimated_cost'      => 800000,
            'asp_approval_status' => 'approved',
            'kd_approval_status'  => 'approved',
            'kd_approval_by'      => $this->kdUser->id,
            'status'              => 'approved',
        ]);

        TicketItem::create([
            'ticket_id'            => $this->ticket->id,
            'inventory_code'       => '-',
            'item_description'     => 'Jasa perbaikan talang air',
            'quantity'             => 1,
            'unit_metric'          => 'Paket',
            'estimated_unit_price' => 800000,
            'estimated_subtotal'   => 800000,
        ]);

        $this->po = PurchaseOrder::create([
            'ticket_id'               => $this->ticket->id,
            'unit_id'                 => $this->unitA->id,
            'vendor_id'               => $this->vendor->id,
            'year'                    => now()->year,
            'sequence_number'         => 1,
            'po_number'               => PurchaseOrder::formatPoNumber(1, now()->month, now()->year),
            'vendor_name_snapshot'    => $this->vendor->name,
            'vendor_pic_snapshot'     => $this->vendor->pic_name,
            'vendor_phone_snapshot'   => $this->vendor->phone,
            'vendor_address_snapshot' => $this->vendor->address,
            'subtotal'                => 800000,
            'discount_amount'         => 0,
            'grand_total'             => 800000,
            'terbilang_text'          => '(Delapan Ratus Ribu Rupiah)',
            'po_status'               => 'pending_approval',
            'created_by'              => $this->adminUser->id,
            'approved_by'             => $this->kdUser->id,
            'approved_at'             => now(),
        ]);

        PoItem::create([
            'purchase_order_id' => $this->po->id,
            'item_description'  => 'Jasa perbaikan talang air bocor',
            'order_quantity'    => 1,
            'unit_metric'       => 'Paket',
            'unit_price'        => 800000,
            'item_subtotal'     => 800000,
        ]);
    }

    public function test_purchase_order_pdf_downloads_valid_pdf_and_enforces_unit_isolation(): void
    {
        // Authorized unit kepsek can download PO PDF
        $res = $this->actingAs($this->kepsekA)->get("/api/v1/purchase-orders/{$this->po->id}/pdf");
        $res->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $res->getContent());

        // Another unit kepsek is blocked with 403
        $forbidden = $this->actingAs($this->kepsekB)->get("/api/v1/purchase-orders/{$this->po->id}/pdf");
        $forbidden->assertStatus(403);
    }

    public function test_purchase_order_scan_upload_download_and_lock_workflow(): void
    {
        Storage::fake('public');

        // Sebelum scan diunggah -> GET scan mengembalikan 404
        $this->actingAs($this->kepsekA)->get("/api/v1/purchase-orders/{$this->po->id}/scan")->assertStatus(404);

        // Terbitkan nomor PO terlebih dahulu (po_status = pending_approval), lalu upload scan
        $this->po->update(['po_number' => '001/PO/YGPKB/XII/2026', 'po_status' => 'pending_approval']);

        $scan = UploadedFile::fake()->create('po-signed.pdf', 120, 'application/pdf');
        $uploadRes = $this->actingAs($this->adminUser)->postJson("/api/v1/purchase-orders/{$this->po->id}/upload-scan", [
            'scan' => $scan,
        ]);
        $uploadRes->assertStatus(200)->assertJsonPath('data.po_status', 'signed_archived');

        // Cek Scan PO berhasil diunduh oleh unit pemilik & ditolak 403 untuk unit lain
        $scanRes = $this->actingAs($this->kepsekA)->get("/api/v1/purchase-orders/{$this->po->id}/scan");
        $scanRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $scanRes->headers->get('content-type'));

        $this->actingAs($this->kepsekB)->get("/api/v1/purchase-orders/{$this->po->id}/scan")->assertStatus(403);

        // Re-upload scan ditolak 422 karena sudah Arsip Scan (terkunci)
        $scan2 = UploadedFile::fake()->create('po-signed-2.pdf', 120, 'application/pdf');
        $this->actingAs($this->adminUser)->postJson("/api/v1/purchase-orders/{$this->po->id}/upload-scan", [
            'scan' => $scan2,
        ])->assertStatus(422);
    }

    public function test_bast_generate_download_pdf_and_upload_scan_workflow(): void
    {
        Storage::fake('public');

        $schedule = PreventiveSchedule::create([
            'unit_id'           => $this->unitA->id,
            'location_name'     => 'Ruang Server',
            'facility_name'     => 'AC Split 2 PK',
            'frequency_months'  => 3,
            'last_service_date' => '2026-01-01',
        ]);
        $this->ticket->update(['preventive_schedule_id' => $schedule->id]);

        // 1. Generate BAST (tiket ini punya PO di setUp -> memakai vendor PO)
        $gen = $this->actingAs($this->adminUser)->postJson('/api/v1/bast-documents/generate', [
            'ticket_id'     => $this->ticket->id,
            'handover_date' => '2026-11-11',
            'actual_cost'   => 750000,
        ]);
        $gen->assertStatus(201)->assertJsonPath('success', true);
        $this->assertDatabaseHas('bast_documents', [
            'ticket_id'               => $this->ticket->id,
            'bast_type'               => 'perbaikan',
            'status'                  => 'pending_signature',
            'executor_or_vendor_name' => $this->vendor->name,
            'actual_cost'             => 750000,
        ]);

        // 2. Download BAST PDF
        $pdfRes = $this->actingAs($this->kepsekA)->get("/api/v1/bast-documents/{$this->ticket->id}/pdf");
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Cross-unit isolation check
        $this->actingAs($this->kepsekB)->get("/api/v1/bast-documents/{$this->ticket->id}/pdf")->assertStatus(403);

        // 3. Upload signed scan BAST tanpa mengirim biaya/catatan ulang — harus ikut data BA final
        $scan = UploadedFile::fake()->create('bast-signed.pdf', 120, 'application/pdf');
        $uploadRes = $this->actingAs($this->adminUser)->postJson("/api/v1/bast-documents/{$this->ticket->id}/upload-scan", [
            'scan'        => $scan,
            'actual_cost' => 9999999, // harus diabaikan, tetap pakai 750000 dari BA
        ]);
        $uploadRes->assertStatus(200)
            ->assertJsonPath('data.status', 'signed_archived');
        $this->assertSame(750000.0, (float) $uploadRes->json('data.actual_cost'));

        $this->ticket->refresh();
        $schedule->refresh();
        $this->assertSame('signed_archived', $this->ticket->status);
        $this->assertSame(750000.0, (float) $this->ticket->actual_cost);
        $this->assertSame('2026-11-11', $schedule->last_service_date->toDateString());
    }

    public function test_report_export_excel_and_pdf_return_valid_binary_files(): void
    {
        $year = now()->year;

        // Excel Export
        $excelRes = $this->actingAs($this->koorUtama)->get("/api/v1/reports/export-excel?year={$year}");
        $excelRes->assertStatus(200);
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            (string) $excelRes->headers->get('content-type')
        );
        // BinaryFileResponse uses getFile() instead of getContent()
        $xlsxBytes = file_get_contents($excelRes->getFile()->getPathname());
        $this->assertStringStartsWith('PK', $xlsxBytes);

        // PDF Export (A4 Landscape)
        $pdfRes = $this->actingAs($this->kdUser)->get("/api/v1/reports/export-pdf?year={$year}");
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Kepsek cannot access executive report exports
        $this->actingAs($this->kepsekA)->get("/api/v1/reports/export-excel?year={$year}")->assertStatus(403);
        $this->actingAs($this->kepsekA)->get("/api/v1/reports/export-pdf?year={$year}")->assertStatus(403);

        // Month filter with zero matching tickets still exports valid XLSX and PDF
        $emptyXlsx = $this->actingAs($this->koorUtama)->get('/api/v1/reports/export-excel?year=2020&month=1');
        $emptyXlsx->assertStatus(200);
        $this->assertStringStartsWith('PK', file_get_contents($emptyXlsx->getFile()->getPathname()));

        $emptyPdf = $this->actingAs($this->kdUser)->get('/api/v1/reports/export-pdf?year=2020&month=1');
        $emptyPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $emptyPdf->getContent());
    }

    public function test_po_store_draft_with_items_issue_number_and_mutasi_bast_preview_pdf(): void
    {
        // Create PO draft with items (auto-computing totals and terbilang)
        $draftRes = $this->actingAs($this->adminUser)->postJson('/api/v1/purchase-orders/draft', [
            'ticket_id'            => $this->ticket->id,
            'unit_id'              => $this->unitA->id,
            'vendor_id'            => $this->vendor->id,
            'vendor_name_snapshot' => $this->vendor->name,
            'discount_amount'      => 50000,
            'items'                => [
                ['item_description' => 'Seng Talang', 'order_quantity' => 2, 'unit_metric' => 'Lembar', 'unit_price' => 200000],
                ['item_description' => 'Cat Waterproof', 'order_quantity' => 1, 'unit_metric' => 'Kaleng', 'unit_price' => 150000],
            ],
        ]);
        $draftRes->assertStatus(201)
            ->assertJsonPath('data.subtotal', '550000.00')
            ->assertJsonPath('data.grand_total', '500000.00');

        $poId = $draftRes->json('data.id');

        // Issue official number and download PDF
        $this->actingAs($this->kdUser)->postJson("/api/v1/purchase-orders/{$poId}/issue-number")
            ->assertStatus(200);
        $poPdf = $this->actingAs($this->kdUser)->get("/api/v1/purchase-orders/{$poId}/pdf");
        $poPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $poPdf->getContent());

        // Mutasi ticket preview BAST PDF (without prior POST /generate) + missing physical photo fallback
        $mutasiTicket = Ticket::create([
            'unit_id'              => $this->unitA->id,
            'location_name'        => 'Gudang SD 1',
            'user_id'              => $this->kepsekA->id,
            'procedure_type'       => 'mutasi',
            'routing_path'         => 'jalur_1_sekolah',
            'target_unit_id'       => $this->unitB->id,
            'target_location_name' => 'Lab Komputer SMP 2',
            'title'                => 'Mutasi Proyektor',
            'urgency_level'        => 'sedang',
            'status'               => 'approved',
        ]);
        $mutasiTicket->photos()->create([
            'photo_type'   => 'photo_evidence',
            'file_path'    => 'ticket-photos/nonexistent/sample.jpg',
            'file_size_kb' => 100,
        ]);

        $bastPreview = $this->actingAs($this->kepsekB)->get("/api/v1/bast-documents/{$mutasiTicket->id}/pdf");
        $bastPreview->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $bastPreview->getContent());

        // Ticket detail PDF
        $ticketPdf = $this->actingAs($this->kepsekA)->get("/api/v1/tickets/{$this->ticket->id}/pdf");
        $ticketPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $ticketPdf->getContent());
    }

    public function test_asp_review_kd_approval_and_revision_workflow(): void
    {
        $aspKota = User::create([
            'name'          => 'ASP Wilayah Kota',
            'username'      => 'asp_kota',
            'email'         => 'asp.kota@ygpkb.ac.id',
            'password'      => Hash::make('password'),
            'role'          => 'asp_wilayah',
            'asp_territory' => 'kota',
        ]);

        $aspKubuRaya = User::create([
            'name'          => 'ASP Wilayah Kubu Raya',
            'username'      => 'asp_kubu_raya',
            'email'         => 'asp.kuburaya@ygpkb.ac.id',
            'password'      => Hash::make('password'),
            'role'          => 'asp_wilayah',
            'asp_territory' => 'kubu_raya',
        ]);

        $ticket = Ticket::create([
            'unit_id'             => $this->unitA->id, // territory: kota
            'location_name'       => 'Ruang Guru',
            'user_id'             => $this->kepsekA->id,
            'procedure_type'      => 'perbaikan',
            'routing_path'        => 'jalur_1_sekolah',
            'title'               => 'AC Bocor',
            'urgency_level'       => 'tinggi_darurat',
            'problem_cause'       => 'Pipa pembuangan tersumbat',
            'estimated_cost'      => 100000,
            'asp_approval_status' => 'pending',
            'kd_approval_status'  => 'pending',
            'status'              => 'submitted_to_asp',
        ]);

        // ASP outside territory is blocked (403)
        $this->actingAs($aspKubuRaya)->postJson("/api/v1/tickets/{$ticket->id}/review-asp", [
            'decision' => 'approved',
        ])->assertStatus(403);

        // ASP Kota requesting revision without notes fails validation (422)
        $this->actingAs($aspKota)->postJson("/api/v1/tickets/{$ticket->id}/review-asp", [
            'decision' => 'revision_required',
            'notes'    => '',
        ])->assertStatus(422)->assertJsonValidationErrors('notes');

        // ASP Kota requests revision WITH reason
        $this->actingAs($aspKota)->postJson("/api/v1/tickets/{$ticket->id}/review-asp", [
            'decision' => 'revision_required',
            'notes'    => 'Mohon lampirkan merk dan PK AC.',
        ])->assertStatus(200)
          ->assertJsonPath('data.status', 'revision_required')
          ->assertJsonPath('data.asp_notes', 'Mohon lampirkan merk dan PK AC.');

        // Kepsek submits revision -> returns to submitted_to_asp
        $this->actingAs($this->kepsekA)->putJson("/api/v1/tickets/{$ticket->id}/revision", [
            'title'          => 'AC Daikin 1 PK Bocor',
            'problem_cause'  => 'Pipa drainase tersumbat lumut',
            'estimated_cost' => 150000,
        ])->assertStatus(200)
          ->assertJsonPath('data.status', 'submitted_to_asp')
          ->assertJsonPath('data.asp_approval_status', 'pending');

        // ASP Kota approves -> forwards to KD Sarpras
        $this->actingAs($aspKota)->postJson("/api/v1/tickets/{$ticket->id}/review-asp", [
            'decision' => 'approved',
            'notes'    => 'Kondisi fisik sudah dicek di lokasi.',
        ])->assertStatus(200)
          ->assertJsonPath('data.status', 'submitted_to_kd')
          ->assertJsonPath('data.asp_approval_status', 'approved');

        // KD Sarpras rejecting without notes fails validation (422)
        $this->actingAs($this->kdUser)->postJson("/api/v1/tickets/{$ticket->id}/approval-kd", [
            'decision' => 'rejected',
        ])->assertStatus(422)->assertJsonValidationErrors('notes');

        // KD Sarpras requests revision -> Kepsek revises -> returns directly to submitted_to_kd
        $this->actingAs($this->kdUser)->postJson("/api/v1/tickets/{$ticket->id}/approval-kd", [
            'decision' => 'revision_required',
            'notes'    => 'Mohon sesuaikan estimasi biaya cuci AC.',
        ])->assertStatus(200)->assertJsonPath('data.status', 'revision_required');

        $this->actingAs($this->kepsekA)->putJson("/api/v1/tickets/{$ticket->id}/revision", [
            'estimated_cost' => 120000,
        ])->assertStatus(200)
          ->assertJsonPath('data.status', 'submitted_to_kd')
          ->assertJsonPath('data.kd_approval_status', 'pending');

        // KD Sarpras approves -> final status approved
        $this->actingAs($this->kdUser)->postJson("/api/v1/tickets/{$ticket->id}/approval-kd", [
            'decision' => 'approved',
            'notes'    => 'Disetujui untuk segera dikerjakan.',
        ])->assertStatus(200)
          ->assertJsonPath('data.status', 'approved')
          ->assertJsonPath('data.kd_approval_status', 'approved');
    }

    public function test_ticket_photo_stream_serves_image_and_enforces_unit_isolation(): void
    {
        Storage::fake('public');
        $img = UploadedFile::fake()->image('ac-bocor.jpg', 300, 300);
        $storedPath = $img->store('ticket-photos/' . $this->ticket->id, 'public');

        $photo = $this->ticket->photos()->create([
            'photo_type'   => 'photo_before',
            'file_path'    => $storedPath,
            'file_size_kb' => 12,
            'caption'      => 'Kondisi awal AC',
        ]);

        // Authorized unit user can stream photo
        $res = $this->actingAs($this->kepsekA)->get("/api/v1/tickets/{$this->ticket->id}/photos/{$photo->id}");
        $res->assertStatus(200);
        $this->assertStringContainsString('image/', (string) $res->headers->get('content-type'));

        // Cross-unit user is blocked with 403
        $this->actingAs($this->kepsekB)
            ->get("/api/v1/tickets/{$this->ticket->id}/photos/{$photo->id}")
            ->assertStatus(403);
    }

    public function test_po_draft_updates_ticket_to_in_progress_supports_multi_po_and_blocks_unapproved(): void
    {
        $pendingTicket = Ticket::create([
            'unit_id'             => $this->unitA->id,
            'location_name'       => 'Kelas 1A',
            'user_id'             => $this->kepsekA->id,
            'procedure_type'      => 'pengadaan',
            'routing_path'        => 'jalur_2_kantor_pusat',
            'title'               => 'Meja Siswa Baru',
            'urgency_level'       => 'sedang',
            'estimated_cost'      => 2000000,
            'asp_approval_status' => 'bypass',
            'kd_approval_status'  => 'pending',
            'status'              => 'submitted_to_kd',
        ]);

        // Unapproved ticket cannot have PO draft created (422)
        $this->actingAs($this->adminUser)->postJson('/api/v1/purchase-orders/draft', [
            'ticket_id'            => $pendingTicket->id,
            'unit_id'              => $this->unitA->id,
            'vendor_name_snapshot' => 'Toko Mebel Jaya',
            'items'                => [
                ['item_description' => 'Meja Kayu', 'order_quantity' => 5, 'unit_metric' => 'Unit', 'unit_price' => 400000],
            ],
        ])->assertStatus(422);

        // Approved ticket transitions to in_progress on 1st PO draft
        $firstPo = $this->actingAs($this->adminUser)->postJson('/api/v1/purchase-orders/draft', [
            'ticket_id'            => $this->ticket->id,
            'unit_id'              => $this->unitA->id,
            'vendor_name_snapshot' => 'Toko Besi A',
            'is_incidental_vendor' => true,
            'items'                => [
                ['item_description' => 'Plat Besi', 'order_quantity' => 1, 'unit_metric' => 'Paket', 'unit_price' => 300000],
            ],
        ])->assertStatus(201);

        $this->ticket->refresh();
        $this->assertSame('in_progress', $this->ticket->status);

        // Second Multi-PO can still be created while ticket is in_progress
        $secondPoId = $this->actingAs($this->kdUser)->postJson('/api/v1/purchase-orders/draft', [
            'ticket_id'            => $this->ticket->id,
            'unit_id'              => $this->unitA->id,
            'vendor_name_snapshot' => 'Toko Cat B',
            'is_new_vendor_proposal'=> true,
            'proposed_vendor_specialty' => 'Material Bangunan',
            'items'                => [
                ['item_description' => 'Cat Pelapis', 'order_quantity' => 2, 'unit_metric' => 'Kaleng', 'unit_price' => 150000],
            ],
        ])->assertStatus(201)->json('data.id');

        // GET /purchase-orders/{id} works and enforces isolation
        $this->actingAs($this->kepsekA)->get("/api/v1/purchase-orders/{$secondPoId}")->assertStatus(200);
        $this->actingAs($this->kepsekB)->get("/api/v1/purchase-orders/{$secondPoId}")->assertStatus(403);

        // Comma-separated status filter returns in_progress tickets
        $listRes = $this->actingAs($this->kdUser)->get('/api/v1/tickets?status=approved,in_progress');
        $listRes->assertStatus(200);
        $ids = collect($listRes->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($this->ticket->id));
    }

    public function test_bast_uses_po_vendor_only_when_po_exists_and_reverts_when_draft_po_deleted(): void
    {
        $schedule = PreventiveSchedule::create([
            'unit_id'           => $this->unitA->id,
            'location_name'     => 'Ruang Guru',
            'facility_name'     => 'AC Split Panasonic 2 PK',
            'frequency_months'  => 3,
            'last_service_date' => '2026-01-01',
        ]);

        $prevTicket = Ticket::create([
            'unit_id'                => $this->unitA->id,
            'location_name'          => 'Ruang Guru',
            'user_id'                => $this->kepsekA->id,
            'preventive_schedule_id' => $schedule->id,
            'procedure_type'         => 'pemeliharaan',
            'routing_path'           => 'jalur_3_temuan_asp',
            'title'                  => 'Servis Rutin AC Split',
            'urgency_level'          => 'sedang',
            'estimated_cost'         => 650000,
            'asp_approval_status'    => 'bypass',
            'kd_approval_status'     => 'approved',
            'kd_approval_by'         => $this->kdUser->id,
            'status'                 => 'approved',
        ]);

        // Simulasikan BAST yang sempat menyimpan defaultVendor usang saat belum ada PO: downloadPdf wajib memulihkan ke Tim Internal Sarpras
        $bast = BastDocument::create([
            'ticket_id'               => $prevTicket->id,
            'bast_type'               => 'pemeliharaan',
            'handover_date'           => '2026-12-02',
            'executor_or_vendor_name' => $this->vendor->name,
            'actual_cost'             => 650000,
            'status'                  => 'pending_signature',
            'created_by'              => $this->kdUser->id,
        ]);

        $this->actingAs($this->kdUser)->get("/api/v1/bast-documents/{$prevTicket->id}/pdf")->assertStatus(200);
        $this->assertSame('Tim Internal Sarpras', $bast->fresh()->executor_or_vendor_name);

        // Buat draf PO -> pastikan saat draf PO dihapus, BAST kembali ke Tim Internal Sarpras
        $po = PurchaseOrder::create([
            'ticket_id'            => $prevTicket->id,
            'unit_id'              => $this->unitA->id,
            'year'                 => now()->year,
            'vendor_name_snapshot' => 'CV. Mitra Servis AC',
            'is_incidental_vendor' => true,
            'subtotal'             => 600000,
            'discount_amount'      => 0,
            'grand_total'          => 600000,
            'terbilang_text'       => '(Enam Ratus Ribu Rupiah)',
            'po_status'            => 'draft',
            'created_by'           => $this->kdUser->id,
        ]);

        // Generate ulang saat ada PO aktif -> mengikuti vendor PO
        $this->actingAs($this->kdUser)->postJson('/api/v1/bast-documents/generate', [
            'ticket_id' => $prevTicket->id,
        ])->assertStatus(201);
        $this->assertSame('CV. Mitra Servis AC', $bast->fresh()->executor_or_vendor_name);

        // Hapus draf PO -> BAST otomatis kembali ke Tim Internal Sarpras
        $this->actingAs($this->kdUser)->deleteJson("/api/v1/purchase-orders/{$po->id}")->assertStatus(200);
        $this->assertSame('Tim Internal Sarpras', $bast->fresh()->executor_or_vendor_name);
    }

    public function test_bast_category_titles_editable_fields_collapse_draft_lock_and_permissions(): void
    {
        Storage::fake('public');

        // 1. Kepsek tidak boleh isi/edit form BAST (403)
        $this->actingAs($this->kepsekA)->postJson('/api/v1/bast-documents/generate', [
            'ticket_id'    => $this->ticket->id,
            'work_details' => 'Dicoba kepsek',
        ])->assertStatus(403);

        // 2. Pengajuan awal estimasi 650.000 & item awal, tetapi user edit BAST jadi 800.000 + pelaksana manual + Collapse item
        $this->ticket->update(['estimated_cost' => 650000, 'actual_cost' => null]);
        TicketItem::create([
            'ticket_id'        => $this->ticket->id,
            'inventory_code'   => 'INV-01',
            'item_description' => 'MCB Awal',
            'quantity'         => 1,
            'unit_metric'      => 'Unit',
            'condition_status' => 'rusak_berat',
        ]);

        $gen = $this->actingAs($this->adminUser)->postJson('/api/v1/bast-documents/generate', [
            'ticket_id'               => $this->ticket->id,
            'handover_date'           => '2026-12-03',
            'executor_or_vendor_name' => 'Teknisi Budi (Manual)',
            'is_executor_manual'      => true,
            'actual_cost'             => 800000,
            'work_details'            => 'Ganti MCB 16A + tambah kabel NYM 10m.',
            'result_status'           => 'Selesai — Berfungsi Normal',
            'general_notes'           => 'Nota tambahan dilampirkan.',
            'location_override'       => 'Ruang Kelas 8B — Panel Sisi Barat',
            'items_snapshot'          => [
                [
                    'inventory_code'   => 'INV-01-REV',
                    'item_description' => 'MCB Schneider 16A + Kabel NYM',
                    'quantity'         => 2,
                    'unit_metric'      => 'Set',
                    'condition_status' => 'baik',
                    'item_notes'       => 'Terpasang rapi',
                ],
            ],
        ]);
        $gen->assertStatus(201);

        // Belum di-upload scan -> dicatat sebagai Draf BAST (tickets.actual_cost masih null)
        $this->ticket->refresh();
        $this->assertNull($this->ticket->actual_cost);

        $bast = BastDocument::where('ticket_id', $this->ticket->id)->first();
        $this->assertTrue((bool) $bast->is_executor_manual);
        $this->assertSame('Teknisi Budi (Manual)', $bast->executor_or_vendor_name);
        $this->assertSame(800000.0, (float) $bast->actual_cost);

        // Download PDF: pelaksana manual tidak tertimpa balik ke vendor PO, & judul Perbaikan sesuai baru
        $this->actingAs($this->adminUser)->get("/api/v1/bast-documents/{$this->ticket->id}/pdf")->assertStatus(200);
        $this->assertSame('Teknisi Budi (Manual)', $bast->fresh()->executor_or_vendor_name);

        // Reset custom details -> kembali ke null (ikut tiket asli)
        $this->actingAs($this->adminUser)->postJson('/api/v1/bast-documents/generate', [
            'ticket_id'            => $this->ticket->id,
            'work_details'         => 'Update detail sebelum scan.',
            'reset_custom_details' => true,
        ])->assertStatus(201);
        $bast->refresh();
        $this->assertNull($bast->items_snapshot);
        $this->assertNull($bast->location_override);

        // Upload scan -> wajib sudah ada BA sebelumnya; mengambil biaya & catatan final dari BA (bukan input ulang di modal scan)
        $scan = UploadedFile::fake()->create('bast-signed.pdf', 120, 'application/pdf');
        $this->actingAs($this->adminUser)->postJson("/api/v1/bast-documents/{$this->ticket->id}/upload-scan", [
            'scan' => $scan,
        ])->assertStatus(200)->assertJsonPath('data.status', 'signed_archived');
        $this->assertSame(800000.0, (float) $this->ticket->fresh()->actual_cost);

        // Laporan ASP harus mengikuti data final BAST (cost 800.000, bukan PO 800/atau pelaksana dari BA)
        $aspRes = $this->actingAs($this->adminUser)->getJson('/api/v1/reports/asp?year=' . now()->year);
        $aspRes->assertStatus(200);
        $reported = collect($aspRes->json('tickets'))->firstWhere('id', $this->ticket->id);
        $this->assertNotNull($reported);
        $this->assertSame(800000.0, (float) ($reported['cost_meta']['amount'] ?? -1));
        $this->assertSame('Teknisi Budi (Manual)', $reported['bast_document']['executor_or_vendor_name'] ?? null);

        // Tiket tanpa BastDocument harus ditolak 422 bila langsung mencoba upload scan tanpa isi BA dulu
        $noBastTicket = Ticket::create([
            'unit_id'        => $this->unitA->id,
            'location_name'  => 'Ruang Baru',
            'user_id'        => $this->kepsekA->id,
            'procedure_type' => 'perbaikan',
            'routing_path'   => 'jalur_1_sekolah',
            'title'          => 'Tiket Belum Isi BA',
            'urgency_level'  => 'rendah',
            'status'         => 'approved',
        ]);
        $this->actingAs($this->adminUser)->postJson("/api/v1/bast-documents/{$noBastTicket->id}/upload-scan", [
            'scan' => UploadedFile::fake()->create('no-ba.pdf', 100, 'application/pdf'),
        ])->assertStatus(422);

        // Setelah signed_archived -> TIDAK BISA diedit / ditambah foto handover oleh siapa pun (termasuk admin/kd)
        $this->actingAs($this->adminUser)->postJson('/api/v1/bast-documents/generate', [
            'ticket_id'    => $this->ticket->id,
            'work_details' => 'Coba ubah setelah arsip',
        ])->assertStatus(422);

        $extraPhoto = UploadedFile::fake()->image('after.jpg');
        $this->actingAs($this->adminUser)->post("/api/v1/tickets/{$this->ticket->id}/photos", [
            'photo_type' => 'photo_after',
            'photos'     => [$extraPhoto],
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Pemutihan seragam judul BERITA ACARA HASIL PEMUTIHAN + override hasil jual & pembeli
        $pemutihanTicket = Ticket::create([
            'unit_id'                       => $this->unitA->id,
            'location_name'                 => 'Gudang SMA',
            'user_id'                       => $this->kepsekA->id,
            'procedure_type'                => 'pemutihan',
            'routing_path'                  => 'jalur_1_sekolah',
            'disposal_action'               => 'dijual',
            'disposal_destination_or_notes' => 'Penampung Awal',
            'estimated_salvage_value'       => 1000000,
            'title'                         => 'Penjualan PC Afkir',
            'urgency_level'                 => 'rendah',
            'status'                        => 'approved',
        ]);
        $this->actingAs($this->kdUser)->postJson('/api/v1/bast-documents/generate', [
            'ticket_id'            => $pemutihanTicket->id,
            'work_details'         => 'Dijual lelang terbatas ke UD Logam Jaya.',
            'actual_salvage_value' => 2500000,
            'disposal_recipient'   => 'UD Logam Jaya',
        ])->assertStatus(201);

        $this->assertDatabaseHas('bast_documents', [
            'ticket_id'            => $pemutihanTicket->id,
            'bast_type'            => 'pemutihan',
            'actual_salvage_value' => 2500000,
            'disposal_recipient'   => 'UD Logam Jaya',
        ]);
        $this->actingAs($this->kdUser)->get("/api/v1/bast-documents/{$pemutihanTicket->id}/pdf")->assertStatus(200);
    }

    public function test_bast_photo_after_managed_only_by_ba_editors(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->image('hasil-ba.jpg', 400, 300);

        // Kepsek unit pemilik tidak boleh upload photo_after secara langsung (hanya view-only di detail tiket)
        $this->actingAs($this->kepsekA)->post("/api/v1/tickets/{$this->ticket->id}/photos", [
            'photo_type' => 'photo_after',
            'photos'     => [$photo],
        ], ['Accept' => 'application/json'])->assertStatus(403);

        // Admin / BA editor boleh upload photo_after pada tiket yang sudah disetujui
        $upRes = $this->actingAs($this->adminUser)->post("/api/v1/tickets/{$this->ticket->id}/photos", [
            'photo_type' => 'photo_after',
            'photos'     => [$photo],
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $photoId = $upRes->json('data.0.id');
        $this->assertNotNull($photoId);

        // Kepsek pemilik tiket boleh melihat (stream) photo_after dan melihat Detail BA via API show
        $this->actingAs($this->kepsekA)->get("/api/v1/tickets/{$this->ticket->id}/photos/{$photoId}")
            ->assertStatus(200);

        // Kepsek tidak boleh menghapus photo_after
        $this->actingAs($this->kepsekA)->deleteJson("/api/v1/tickets/{$this->ticket->id}/photos/{$photoId}")
            ->assertStatus(403);

        // Admin Sarpras boleh menghapus photo_after sebelum BAST signed_archived
        $this->actingAs($this->adminUser)->deleteJson("/api/v1/tickets/{$this->ticket->id}/photos/{$photoId}")
            ->assertStatus(200);

        // Tiket yang belum disetujui (masih submitted_to_asp) tidak boleh menerima photo_after BAST
        $pendingTicket = Ticket::create([
            'unit_id'        => $this->unitA->id,
            'location_name'  => 'Ruang Guru',
            'user_id'        => $this->kepsekA->id,
            'procedure_type' => 'perbaikan',
            'routing_path'   => 'jalur_1_sekolah',
            'title'          => 'Tiket Belum Disetujui',
            'urgency_level'  => 'rendah',
            'status'         => 'submitted_to_asp',
        ]);

        $this->actingAs($this->adminUser)->post("/api/v1/tickets/{$pendingTicket->id}/photos", [
            'photo_type' => 'photo_after',
            'photos'     => [UploadedFile::fake()->image('too-early.jpg')],
        ], ['Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_purchase_order_issue_number_uses_ygpkb_roman_month_format_and_increments_atomically(): void
    {
        $this->assertSame('001/PO/YGPKB/I/2026', PurchaseOrder::formatPoNumber(1, 1, 2026));
        $this->assertSame('006/PO/YGPKB/XII/2026', PurchaseOrder::formatPoNumber(6, 12, 2026));
        $this->assertSame('1161/PO/YGPKB/VI/2026', PurchaseOrder::formatPoNumber(1161, 6, 2026));

        $expectedRoman = PurchaseOrder::toRomanMonth(now()->month);
        $expectedYear  = now()->year;

        // Buat 2 draf PO berurutan (setUp sudah memakai sequence_number = 1)
        $draft1 = $this->actingAs($this->adminUser)->postJson('/api/v1/purchase-orders/draft', [
            'unit_id'              => $this->unitA->id,
            'vendor_id'            => $this->vendor->id,
            'vendor_name_snapshot' => $this->vendor->name,
            'subtotal'             => 250000,
            'grand_total'          => 250000,
        ]);
        $draft1->assertStatus(201);
        $poId1 = $draft1->json('data.id');

        $draft2 = $this->actingAs($this->adminUser)->postJson('/api/v1/purchase-orders/draft', [
            'unit_id'              => $this->unitA->id,
            'vendor_id'            => $this->vendor->id,
            'vendor_name_snapshot' => $this->vendor->name,
            'subtotal'             => 500000,
            'grand_total'          => 500000,
        ]);
        $draft2->assertStatus(201);
        $poId2 = $draft2->json('data.id');

        $issue1 = $this->actingAs($this->kdUser)->postJson("/api/v1/purchase-orders/{$poId1}/issue-number");
        $issue1->assertStatus(200)
            ->assertJsonPath('data.sequence_number', 2)
            ->assertJsonPath('data.po_number', "002/PO/YGPKB/{$expectedRoman}/{$expectedYear}");

        $issue2 = $this->actingAs($this->kdUser)->postJson("/api/v1/purchase-orders/{$poId2}/issue-number");
        $issue2->assertStatus(200)
            ->assertJsonPath('data.sequence_number', 3)
            ->assertJsonPath('data.po_number', "003/PO/YGPKB/{$expectedRoman}/{$expectedYear}");
    }

    public function test_dept_ygpkb_can_only_access_own_tickets_and_is_blocked_from_preventive(): void
    {
        $unitYgpkb = Unit::create([
            'unit_code'     => 'YGPKB-PUSAT',
            'name'          => 'YGPKB',
            'category'      => 'kantor_pusat',
            'asp_territory' => 'none',
        ]);

        $deptGa = User::create([
            'unit_id'  => $unitYgpkb->id,
            'name'     => 'Kepala Dept GA',
            'username' => 'dept_ga_test',
            'email'    => 'deptga@ygpkb.ac.id',
            'password' => Hash::make('secret'),
            'role'     => 'dept_ygpkb',
        ]);

        $deptKeuangan = User::create([
            'unit_id'  => $unitYgpkb->id,
            'name'     => 'Kepala Dept Keuangan',
            'username' => 'dept_keu_test',
            'email'    => 'deptkeu@ygpkb.ac.id',
            'password' => Hash::make('secret'),
            'role'     => 'dept_ygpkb',
        ]);

        $ticketGa = Ticket::create([
            'unit_id'             => $unitYgpkb->id,
            'location_name'       => 'Ruang GA Lantai 1',
            'user_id'             => $deptGa->id,
            'procedure_type'      => 'perbaikan',
            'routing_path'        => 'jalur_2_kantor_pusat',
            'title'               => 'Perbaikan Pintu Ruang GA',
            'urgency_level'       => 'sedang',
            'asp_approval_status' => 'bypass',
            'kd_approval_status'  => 'approved',
            'status'              => 'approved',
        ]);

        $ticketKeu = Ticket::create([
            'unit_id'             => $unitYgpkb->id,
            'location_name'       => 'Ruang Keuangan Lantai 2',
            'user_id'             => $deptKeuangan->id,
            'procedure_type'      => 'pengadaan',
            'routing_path'        => 'jalur_2_kantor_pusat',
            'title'               => 'Pengadaan Brankas Keuangan',
            'urgency_level'       => 'sedang',
            'asp_approval_status' => 'bypass',
            'kd_approval_status'  => 'pending',
            'status'              => 'submitted_to_kd',
        ]);

        $poKeu = PurchaseOrder::create([
            'ticket_id'               => $ticketKeu->id,
            'unit_id'                 => $unitYgpkb->id,
            'vendor_id'               => $this->vendor->id,
            'year'                    => now()->year,
            'sequence_number'         => 99,
            'po_number'               => PurchaseOrder::formatPoNumber(99, now()->month, now()->year),
            'vendor_name_snapshot'    => $this->vendor->name,
            'subtotal'                => 100000,
            'discount_amount'         => 0,
            'grand_total'             => 100000,
            'terbilang_text'          => '(Seratus Ribu Rupiah)',
            'po_status'               => 'pending_approval',
            'created_by'              => $this->adminUser->id,
        ]);

        // 1. Index hanya menampilkan tiket dan PO milik user masing-masing
        $gaList = $this->actingAs($deptGa)->getJson('/api/v1/tickets')->assertStatus(200);
        $gaIds  = collect($gaList->json('data'))->pluck('id')->all();
        $this->assertSame([$ticketGa->id], $gaIds);

        $gaPoList = $this->actingAs($deptGa)->getJson('/api/v1/purchase-orders')->assertStatus(200);
        $this->assertSame([], $gaPoList->json('data'));

        // 2. Detail, PDF, Timeline, PO, BAST milik dept lain harus ditolak 403; milik sendiri 200
        $this->actingAs($deptGa)->getJson("/api/v1/tickets/{$ticketGa->id}")->assertStatus(200);
        $this->actingAs($deptGa)->getJson("/api/v1/tickets/{$ticketKeu->id}")->assertStatus(403);
        $this->actingAs($deptGa)->get("/api/v1/tickets/{$ticketKeu->id}/pdf")->assertStatus(403);
        $this->actingAs($deptGa)->getJson("/api/v1/audit-logs/timeline/{$ticketKeu->id}")->assertStatus(403);
        $this->actingAs($deptGa)->getJson("/api/v1/bast-documents/{$ticketKeu->id}")->assertStatus(403);
        $this->actingAs($deptGa)->get("/api/v1/purchase-orders/{$poKeu->id}/pdf")->assertStatus(403);

        // 3. dept_ygpkb diblokir total dari modul pemeliharaan preventif & prosedur pemeliharaan
        $this->actingAs($deptGa)->getJson('/api/v1/preventive-schedules')->assertStatus(403);
        $this->actingAs($deptGa)->postJson('/api/v1/tickets', [
            'procedure_type'     => 'pemeliharaan',
            'urgency_level'      => 'sedang',
            'title'              => 'Servis AC Gedung YGPKB',
            'unit_id'            => $unitYgpkb->id,
            'is_custom_location' => true,
            'location_name'      => 'Ruang GA',
            'problem_cause'      => 'Rutin',
            'item_name'          => 'AC Split',
        ])->assertStatus(403);
    }

    public function test_all_authenticated_roles_can_read_live_master_slo_configurations_and_see_updates(): void
    {
        $cfg = SloConfiguration::create([
            'procedure_type'        => 'perbaikan',
            'urgency_level'         => 'tinggi_darurat',
            'target_hours'          => 72,
            'asp_target_hours'      => 24,
            'kd_target_hours'       => 48,
            'revision_target_hours' => 24,
            'is_active'             => true,
        ]);

        // Role pemohon biasa (Kepsek) dapat membaca /api/v1/master/slos untuk Manual Book
        $this->actingAs($this->kepsekA)
            ->getJson('/api/v1/master/slos')
            ->assertStatus(200)
            ->assertJsonPath('data.0.asp_target_hours', 24)
            ->assertJsonPath('data.0.kd_target_hours', 48)
            ->assertJsonPath('data.0.revision_target_hours', 24);

        // Setelah Master Data SLO diubah oleh KD Sarpras, endpoint pembacaan langsung tersinkron
        $this->actingAs($this->kdUser)
            ->putJson("/api/v1/master/slos/{$cfg->id}", [
                'asp_target_hours'      => 12,
                'kd_target_hours'       => 36,
                'revision_target_hours' => 18,
                'description'           => 'Penyesuaian Darurat',
            ])
            ->assertStatus(200);

        $this->actingAs($this->kepsekA)
            ->getJson('/api/v1/master/slos')
            ->assertStatus(200)
            ->assertJsonPath('data.0.asp_target_hours', 12)
            ->assertJsonPath('data.0.kd_target_hours', 36)
            ->assertJsonPath('data.0.revision_target_hours', 18);
    }

    public function test_manual_book_pdf_downloads_real_pdf_synced_with_master_slo(): void
    {
        SloConfiguration::create([
            'procedure_type'        => 'perbaikan',
            'urgency_level'         => 'tinggi_darurat',
            'target_hours'          => 54,
            'asp_target_hours'      => 18,
            'kd_target_hours'       => 36,
            'revision_target_hours' => 12,
            'is_active'             => true,
        ]);

        // Unauthenticated blocked
        $this->getJson('/api/v1/manual-book/pdf')->assertStatus(401);

        // Authenticated download returns real %PDF binary attachment
        $res = $this->actingAs($this->kepsekA)->get('/api/v1/manual-book/pdf');
        $res->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('Content-Type'));
        $this->assertStringContainsString('Manual-Book-SIPARAS-YGPKB.pdf', (string) $res->headers->get('Content-Disposition'));
        $pdfBytes = $res->getContent();
        $this->assertStringStartsWith('%PDF-1.', $pdfBytes);
        $this->assertGreaterThan(5000, strlen($pdfBytes));

        // Rendered Blade view reflects live Master SLO durations & flowchart images
        $rendered = view('pdf.manual_book_pdf', [
            'activeRole'      => 'kepsek',
            'activeRoleLabel' => 'Kepala Sekolah / PIC Unit',
            'printedBy'       => 'Kepsek SD 1',
            'printedAt'       => '04 Desember 2026, 15:45 WIB',
            'isLiveSynced'    => true,
            'sloUpdatedAt'    => '04 Des 2026, 15:40 WIB',
            'mainFlowSvgUri'  => 'data:image/svg+xml;base64,test1',
            'part2FlowSvgUri' => 'data:image/svg+xml;base64,test2',
            'sloGrouped'      => [
                'perbaikan' => [
                    'label' => 'Perbaikan',
                    'rows'  => [[
                        'urgency_label' => 'Darurat / Segera',
                        'asp'           => '18 Jam',
                        'kd'            => '1 Hari 12 Jam (36 Jam)',
                        'revision'      => '12 Jam',
                        'is_active'     => true,
                    ]],
                ],
            ],
        ])->render();

        $this->assertStringContainsString('Yayasan Gereja Protestan Kampung Bali', $rendered);
        $this->assertStringContainsString('18 Jam', $rendered);
        $this->assertStringContainsString('1 Hari 12 Jam (36 Jam)', $rendered);
        $this->assertStringContainsString('12 Jam', $rendered);
    }
}

