<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\SloConfigurationController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\PurchaseOrderController;
use App\Http\Controllers\Api\V1\BastDocumentController;
use App\Http\Controllers\Api\V1\PreventiveScheduleController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\AspReportController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ManualBookController;
use App\Http\Controllers\Api\V1\UserController;

/*
|--------------------------------------------------------------------------
| SIPARAS API Routes — Version 1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // 1. Modul Autentikasi & Profil Pengguna
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->name('auth.login');
        
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('me', [AuthController::class, 'me'])->name('auth.me');
            Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
        });
    });

    // Rute yang membutuhkan otentikasi Sanctum
    Route::middleware('auth:sanctum')->group(function () {

        // Notifikasi Pergerakan Gaya Gmail (Hapus Permanen & Tandai Sudah Dilihat)
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/seen', [NotificationController::class, 'markSeen']);
        Route::delete('notifications/{id}', [NotificationController::class, 'destroy']);
        Route::delete('notifications', [NotificationController::class, 'destroyAll']);
        // Alias kompatibilitas endpoint lama (aksi Hapus = delete)
        Route::post('notifications/{id}/read', [NotificationController::class, 'destroy']);
        Route::post('notifications/read-all', [NotificationController::class, 'destroyAll']);

        // 2. Modul Pengelolaan Master Data
        Route::prefix('master')->group(function () {
            // Units
            Route::get('units', [MasterDataController::class, 'getUnits']);
            Route::post('units', [MasterDataController::class, 'storeUnit'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::put('units/{id}', [MasterDataController::class, 'updateUnit'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::delete('units/{id}', [MasterDataController::class, 'deleteUnit'])
                ->middleware('role:superadmin,admin_sarpras');

            Route::get('units/{id}/rooms', [MasterDataController::class, 'getRoomsByUnit']);

            // Rooms & Area Luar (Read semua user, CRUD khusus Admin Sarpras / KD Sarpras / Superadmin)
            Route::get('rooms', [MasterDataController::class, 'getRooms']);
            Route::post('rooms', [MasterDataController::class, 'addRoom'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::post('rooms/batch', [MasterDataController::class, 'storeRoomBatch'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::put('rooms/{id}', [MasterDataController::class, 'updateRoom'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::post('rooms/{id}/toggle-active', [MasterDataController::class, 'toggleRoomActive'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::delete('rooms/{id}', [MasterDataController::class, 'deleteRoom'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');

            // Vendors
            Route::get('vendors', [MasterDataController::class, 'getVendors']);
            Route::get('vendors/{id}/history', [MasterDataController::class, 'getVendorHistory']);
            Route::post('vendors', [MasterDataController::class, 'addVendor'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::put('vendors/{id}', [MasterDataController::class, 'updateVendor'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::post('vendors/{id}/toggle-active', [MasterDataController::class, 'toggleVendorActive'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::delete('vendors/{id}', [MasterDataController::class, 'deleteVendor'])
                ->middleware('role:superadmin,admin_sarpras');

            // SLO Configurations
            Route::get('slos', [SloConfigurationController::class, 'index']);
            Route::put('slos/{id}', [SloConfigurationController::class, 'update'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
            Route::patch('slos/{id}/toggle-active', [SloConfigurationController::class, 'toggleActive'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
        });

        // Master Data Fallback/Alias
        Route::prefix('master-data')->group(function () {
            Route::get('units', [MasterDataController::class, 'getUnits']);
            Route::get('vendors', [MasterDataController::class, 'getVendors']);
        });

        // 3. Modul Transaksi Tiket 5 Prosedur
        Route::prefix('tickets')->group(function () {
            Route::get('/', [TicketController::class, 'index']);
            Route::get('/export-excel', [TicketController::class, 'exportExcel']);
            Route::get('/{id}', [TicketController::class, 'show']);
            
            Route::post('/', [TicketController::class, 'store'])
                ->middleware('role:superadmin,kepsek,dept_ygpkb,asp_wilayah,kd_sarpras');
            
            Route::post('/{id}/photos', [TicketController::class, 'uploadPhotos']);
            Route::get('/{id}/photos/{photoId}', [TicketController::class, 'showPhoto']);
            Route::delete('/{id}/photos/{photoId}', [TicketController::class, 'deletePhoto']);

            Route::get('/{id}/pdf', [TicketController::class, 'downloadPdf']);

            
            Route::put('/{id}/revision', [TicketController::class, 'submitRevision'])
                ->middleware('role:kepsek,dept_ygpkb,asp_wilayah,superadmin,admin_sarpras');
            
            // 4. Modul Alur Persetujuan Tiket (Approval Engine)
            Route::post('/{id}/review-asp', [TicketController::class, 'reviewAsp'])
                ->middleware('role:asp_wilayah');
            
            Route::post('/{id}/approval-kd', [TicketController::class, 'approvalKd'])
                ->middleware('role:kd_sarpras');

            Route::delete('/{id}', [TicketController::class, 'destroy'])
                ->middleware('role:superadmin,admin_sarpras,kepsek,dept_ygpkb,asp_wilayah,kd_sarpras');
        });

        // 5. Modul Mesin Purchase Order / PO Engine
        Route::prefix('purchase-orders')->group(function () {
            Route::get('/', [PurchaseOrderController::class, 'index']);
            Route::get('/{id}', [PurchaseOrderController::class, 'show']);
            
            Route::post('/draft', [PurchaseOrderController::class, 'storeDraft'])
                ->middleware('role:superadmin,asp_wilayah,admin_sarpras,kd_sarpras');
            
            Route::post('/{id}/issue-number', [PurchaseOrderController::class, 'issueNumber'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
                
            Route::get('/{id}/pdf', [PurchaseOrderController::class, 'downloadPdf']);
            Route::get('/{id}/scan', [PurchaseOrderController::class, 'downloadScan']);
            
            Route::post('/{id}/upload-scan', [PurchaseOrderController::class, 'uploadScan'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras,asp_wilayah');

            Route::delete('/{id}', [PurchaseOrderController::class, 'destroy'])
                ->middleware('role:superadmin,asp_wilayah,admin_sarpras,kd_sarpras');
        });

        // 6. Modul Mesin Berita Acara / BAST Engine
        Route::prefix('bast-documents')->group(function () {
            Route::get('/', [BastDocumentController::class, 'index']);
            Route::get('/{ticket_id}', [BastDocumentController::class, 'show']);
            
            Route::post('/generate', [BastDocumentController::class, 'generate'])
                ->middleware('role:superadmin,asp_wilayah,admin_sarpras,kd_sarpras');
                
            Route::get('/{ticket_id}/pdf', [BastDocumentController::class, 'downloadPdf']);
            Route::get('/{ticket_id}/scan', [BastDocumentController::class, 'downloadScan']);
            
            Route::post('/{ticket_id}/upload-scan', [BastDocumentController::class, 'uploadScan'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras,asp_wilayah');
        });

        // 7. Modul Pemeliharaan Preventif
        Route::prefix('preventive-schedules')->group(function () {
            Route::get('/', [PreventiveScheduleController::class, 'index'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras,asp_wilayah,kepsek,koordinator_ski,koordinator_utama');
            
            Route::post('/', [PreventiveScheduleController::class, 'store'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras,asp_wilayah');

            Route::put('/{id}', [PreventiveScheduleController::class, 'update'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras,asp_wilayah');

            Route::delete('/{id}', [PreventiveScheduleController::class, 'destroy'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras');
                
            Route::post('/{id}/trigger-service', [PreventiveScheduleController::class, 'triggerService'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras,asp_wilayah,kepsek');
        });

        // 8. Modul Rekam Jejak Audit & Ekspor Laporan
        Route::prefix('audit-logs')->group(function () {
            Route::get('/timeline/{record_id}', [ReportController::class, 'timeline']);
            Route::get('/system', [ReportController::class, 'auditSystem'])
                ->middleware('role:admin_sarpras,kd_sarpras,koordinator_utama');
        });

        Route::prefix('reports')->group(function () {
            Route::get('/recap', [ReportController::class, 'recap'])
                ->middleware('role:superadmin,kd_sarpras,koordinator_ski,koordinator_utama');
                
            Route::get('/export-excel', [ReportController::class, 'exportExcel'])
                ->middleware('role:superadmin,kd_sarpras,koordinator_ski,koordinator_utama');
                
            Route::get('/export-pdf', [ReportController::class, 'exportPdf'])
                ->middleware('role:superadmin,kd_sarpras,koordinator_ski,koordinator_utama');

            // Laporan Terpadu Realisasi Sarpras (Semua Role Berwenang)
            Route::get('/asp',              [AspReportController::class, 'index'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras,koordinator_ski,koordinator_utama,asp_wilayah,kepsek');
            Route::get('/asp/export-pdf',   [AspReportController::class, 'exportPdf'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras,koordinator_ski,koordinator_utama,asp_wilayah,kepsek');
            Route::get('/asp/export-excel', [AspReportController::class, 'exportExcel'])
                ->middleware('role:superadmin,admin_sarpras,kd_sarpras,koordinator_ski,koordinator_utama,asp_wilayah,kepsek');
        });

        // 9. Modul Manajemen Pengguna & Access Control
        Route::prefix('users')->group(function () {
            Route::get('/',                [UserController::class, 'index']);
            Route::get('/available-roles', [UserController::class, 'availableRoles']);
            Route::get('/{id}',            [UserController::class, 'show']);

            Route::post('/',               [UserController::class, 'store'])
                ->middleware('role:superadmin,kd_sarpras,admin_sarpras');

            Route::put('/{id}',            [UserController::class, 'update'])
                ->middleware('role:superadmin,kd_sarpras,admin_sarpras');

            Route::post('/{id}/change-password', [UserController::class, 'changePassword']);

            Route::post('/{id}/toggle-active',   [UserController::class, 'toggleActive'])
                ->middleware('role:superadmin,kd_sarpras,admin_sarpras');
        });

        // 10. Manual Book SIPARAS (Unduh PDF Template Resmi)
        Route::get('/manual-book/pdf', [ManualBookController::class, 'exportPdf']);

    });
});
