<?php

namespace Tests\Feature;

use App\Models\BastDocument;
use App\Models\PoItem;
use App\Models\PreventiveSchedule;
use App\Models\PurchaseOrder;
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
            $table->string('inventory_code')->nullable();
            $table->unsignedTinyInteger('frequency_months')->default(3);
            $table->date('last_service_date');
            $table->date('next_due_date')->nullable();
            $table->unsignedBigInteger('default_vendor_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id');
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
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->text('terbilang_text');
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
            $table->decimal('actual_cost', 15, 2)->nullable();
            $table->text('general_notes')->nullable();
            $table->string('scan_document_path')->nullable();
            $table->string('status')->default('draft');
            $table->unsignedBigInteger('created_by');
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
            'po_number'               => 'PO-' . now()->year . '-0001',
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

        // 3. Upload signed scan BAST
        $scan = UploadedFile::fake()->create('bast-signed.pdf', 120, 'application/pdf');
        $uploadRes = $this->actingAs($this->adminUser)->postJson("/api/v1/bast-documents/{$this->ticket->id}/upload-scan", [
            'scan'        => $scan,
            'actual_cost' => 750000,
        ]);
        $uploadRes->assertStatus(200)->assertJsonPath('data.status', 'signed_archived');

        $this->ticket->refresh();
        $schedule->refresh();
        $this->assertSame('signed_archived', $this->ticket->status);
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
            'default_vendor_id' => $this->vendor->id,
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
}

