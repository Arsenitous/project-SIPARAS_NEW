<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Unit;
use App\Models\Vendor;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MasterDataController extends Controller
{
    public function __construct(
        protected AuditLogService $audit,
    ) {}

    // ────────────────────────────── UNITS ──────────────────────────────

    public function getUnits(Request $request)
    {
        $query = Unit::query();

        // Isolasi data: Koordinator SKI hanya berwenang melihat 12 unit persekolahan
        if ($request->user() && $request->user()->role === 'koordinator_ski') {
            $query->where('category', 'persekolahan');
        }

        if ($request->has('category'))      $query->where('category', $request->category);
        if ($request->has('asp_territory')) $query->where('asp_territory', $request->asp_territory);
        if ($request->has('search')) {
            $q = $request->search;
            $query->where(function ($qb) use ($q) {
                $qb->where('name', 'like', '%' . $q . '%')
                    ->orWhere('unit_code', 'like', '%' . $q . '%');
            });
        }
        return response()->json(['success' => true, 'data' => $query->orderBy('name')->get()]);
    }

    public function storeUnit(Request $request)
    {
        $validated = $request->validate([
            'unit_code'     => 'required|string|max:30|unique:units,unit_code',
            'name'          => 'required|string|max:100',
            'category'      => 'required|string|max:60',
            'asp_territory' => 'nullable|string|max:60',
        ]);
        $unit = Unit::create($validated);
        return response()->json(['success' => true, 'message' => 'Unit berhasil ditambahkan', 'data' => $unit], 201);
    }

    public function updateUnit(Request $request, $id)
    {
        $unit = Unit::findOrFail($id);
        $validated = $request->validate([
            'unit_code'     => 'required|string|max:30|unique:units,unit_code,' . $id,
            'name'          => 'required|string|max:100',
            'category'      => 'required|string|max:60',
            'asp_territory' => 'nullable|string|max:60',
        ]);
        $unit->update($validated);
        return response()->json(['success' => true, 'message' => 'Unit berhasil diperbarui', 'data' => $unit]);
    }

    public function deleteUnit($id)
    {
        $unit = Unit::findOrFail($id);
        if ($unit->users()->exists()) {
            return response()->json(['success' => false, 'message' => 'Unit tidak bisa dihapus karena masih memiliki pengguna terdaftar.'], 422);
        }
        $unit->delete();
        return response()->json(['success' => true, 'message' => 'Unit berhasil dihapus']);
    }

    // ────────────────────────────── ROOMS ──────────────────────────────

    /**
     * GET /api/v1/master/rooms — Daftar master ruangan & area luar lintas unit dengan filter
     */
    public function getRooms(Request $request)
    {
        $user = $request->user();
        $query = Room::with(['unit:id,unit_code,name,category,asp_territory', 'createdBy:id,name']);

        if ($user) {
            match ($user->role) {
                'kepsek', 'dept_ygpkb' => $query->where('unit_id', $user->unit_id),
                'asp_wilayah'          => $query->whereHas('unit', fn ($q) => $q->where('asp_territory', $user->asp_territory)),
                'koordinator_ski'      => $query->whereHas('unit', fn ($q) => $q->where('category', 'persekolahan')),
                default                => null,
            };
        }

        if ($request->filled('unit_id')) {
            $query->where('unit_id', (int) $request->unit_id);
        }
        if ($request->filled('area_category') && in_array($request->area_category, ['ruangan', 'area_luar'], true)) {
            $query->where('area_category', $request->area_category);
        }
        if ($request->filled('origin_location')) {
            $query->where('origin_location', $request->origin_location);
        }
        if ($request->has('is_active') && $request->is_active !== '' && $request->is_active !== null) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        } elseif ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->search);
            $query->where(function ($qb) use ($s) {
                $qb->where('name', 'like', "%{$s}%")
                    ->orWhere('origin_location', 'like', "%{$s}%")
                    ->orWhere('floor_level', 'like', "%{$s}%")
                    ->orWhere('notes', 'like', "%{$s}%")
                    ->orWhereHas('unit', fn ($uq) => $uq->where('name', 'like', "%{$s}%"));
            });
        }

        $rooms = $query
            ->orderBy('unit_id')
            ->orderBy('area_category')
            ->orderBy('name')
            ->get();

        return response()->json(['success' => true, 'data' => $rooms]);
    }

    /**
     * GET /api/v1/master/units/{id}/rooms — Daftar ruangan milik unit tertentu (untuk form Tiket/Preventif)
     */
    public function getRoomsByUnit(Request $request, $id)
    {
        $query = Room::where('unit_id', (int) $id);
        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        $rooms = $query
            ->orderBy('area_category')
            ->orderBy('name')
            ->get();

        return response()->json(['success' => true, 'data' => $rooms]);
    }

    /**
     * GET /api/v1/master/room-origins — Pilihan dropdown Lokasi Asal (preset + dinamis per unit)
     */
    public function getRoomOrigins(Request $request)
    {
        $savedQuery = Room::query();
        if ($request->filled('unit_id')) {
            $savedQuery->where('unit_id', (int) $request->unit_id);
        }

        $savedOrigins = $savedQuery
            ->whereNotNull('origin_location')
            ->where('origin_location', '!=', '')
            ->distinct()
            ->pluck('origin_location')
            ->all();

        $merged = array_values(array_unique(array_merge(Room::PRESET_ORIGINS, $savedOrigins)));

        return response()->json([
            'success' => true,
            'data'    => $merged,
        ]);
    }

    /**
     * POST /api/v1/master/rooms — Tambah 1 ruangan/area langsung
     */
    public function addRoom(Request $request)
    {
        $validated = $request->validate([
            'unit_id'          => 'required|exists:units,id',
            'area_category'    => 'required|in:ruangan,area_luar',
            'origin_location'  => 'nullable|string|max:120',
            'is_custom_origin' => 'boolean',
            'name'             => 'required|string|max:120',
            'floor_level'      => 'nullable|string|max:40',
            'notes'            => 'nullable|string|max:255',
            'is_active'        => 'boolean',
        ]);

        $user = $request->user();
        $room = Room::create([
            'unit_id'          => (int) $validated['unit_id'],
            'area_category'    => $validated['area_category'],
            'origin_location'  => !empty($validated['origin_location']) ? trim($validated['origin_location']) : null,
            'is_custom_origin' => (bool) ($validated['is_custom_origin'] ?? false),
            'name'             => trim($validated['name']),
            'floor_level'      => isset($validated['floor_level']) ? trim($validated['floor_level']) : null,
            'notes'            => isset($validated['notes']) ? trim($validated['notes']) : null,
            'is_active'        => $validated['is_active'] ?? true,
            'created_by'       => $user?->id,
        ]);

        if ($user) {
            $this->audit->log([
                'module'      => 'master_room',
                'record_id'   => $room->id,
                'user_id'     => $user->id,
                'role'        => $user->role,
                'action'      => 'CREATE_ROOM',
                'description' => "{$user->name} menambahkan master lokasi '{$room->name}'.",
                'new_values'  => $room->toArray(),
            ], $request);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ruangan/area berhasil ditambahkan.',
            'data'    => $room->load(['unit:id,unit_code,name,category,asp_territory', 'createdBy:id,name']),
        ], 201);
    }

    /**
     * POST /api/v1/master/rooms/batch — Simpan banyak ruangan & area luar sekaligus untuk 1 unit
     */
    public function storeRoomBatch(Request $request)
    {
        $validated = $request->validate([
            'unit_id'                  => 'required|exists:units,id',
            'items'                    => 'required|array|min:1|max:100',
            'items.*.area_category'    => 'required|in:ruangan,area_luar',
            'items.*.origin_location'  => 'nullable|string|max:120',
            'items.*.is_custom_origin' => 'boolean',
            'items.*.name'             => 'required|string|max:120',
            'items.*.floor_level'      => 'nullable|string|max:40',
            'items.*.notes'            => 'nullable|string|max:255',
        ], [
            'unit_id.required'                  => 'Unit kerja wajib dipilih.',
            'items.required'                    => 'Minimal harus ada 1 baris ruangan/area.',
            'items.*.area_category.required'    => 'Kategori area wajib dipilih di setiap baris.',
            'items.*.name.required'             => 'Nama Ruangan/Area wajib diisi di setiap baris.',
        ]);

        $user = $request->user();
        $unit = Unit::findOrFail((int) $validated['unit_id']);

        $created = DB::transaction(function () use ($validated, $user, $unit, $request) {
            $rows = [];
            foreach ($validated['items'] as $row) {
                $rows[] = Room::create([
                    'unit_id'          => $unit->id,
                    'area_category'    => $row['area_category'],
                    'origin_location'  => !empty($row['origin_location']) ? trim((string) $row['origin_location']) : null,
                    'is_custom_origin' => (bool) ($row['is_custom_origin'] ?? false),
                    'name'             => trim((string) $row['name']),
                    'floor_level'      => !empty($row['floor_level']) ? trim((string) $row['floor_level']) : null,
                    'notes'            => !empty($row['notes']) ? trim((string) $row['notes']) : null,
                    'is_active'        => true,
                    'created_by'       => $user?->id,
                ]);
            }

            if ($user && !empty($rows)) {
                $this->audit->log([
                    'module'      => 'master_room',
                    'record_id'   => $unit->id,
                    'user_id'     => $user->id,
                    'role'        => $user->role,
                    'action'      => 'BATCH_CREATE_ROOMS',
                    'description' => "{$user->name} mendaftarkan " . count($rows) . " ruangan/area untuk unit {$unit->name}.",
                    'new_values'  => [
                        'unit_id' => $unit->id,
                        'count'   => count($rows),
                        'names'   => array_map(fn ($r) => $r->name, $rows),
                    ],
                ], $request);
            }

            return $rows;
        });

        $ids = array_map(fn ($r) => $r->id, $created);
        $loaded = Room::with(['unit:id,unit_code,name,category,asp_territory', 'createdBy:id,name'])
            ->whereIn('id', $ids)
            ->orderBy('area_category')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'message' => count($loaded) . " ruangan/area untuk {$unit->name} berhasil disimpan.",
            'data'    => $loaded,
        ], 201);
    }

    /**
     * PUT /api/v1/master/rooms/{id}
     */
    public function updateRoom(Request $request, $id)
    {
        $room = Room::findOrFail($id);
        $validated = $request->validate([
            'unit_id'          => 'sometimes|required|exists:units,id',
            'area_category'    => 'required|in:ruangan,area_luar',
            'origin_location'  => 'nullable|string|max:120',
            'is_custom_origin' => 'boolean',
            'name'             => 'required|string|max:120',
            'floor_level'      => 'nullable|string|max:40',
            'notes'            => 'nullable|string|max:255',
            'is_active'        => 'boolean',
        ]);

        $old = $room->toArray();
        $room->update([
            'unit_id'          => $validated['unit_id'] ?? $room->unit_id,
            'area_category'    => $validated['area_category'],
            'origin_location'  => array_key_exists('origin_location', $validated)
                ? (!empty($validated['origin_location']) ? trim($validated['origin_location']) : null)
                : $room->origin_location,
            'is_custom_origin' => (bool) ($validated['is_custom_origin'] ?? false),
            'name'             => trim($validated['name']),
            'floor_level'      => isset($validated['floor_level']) ? trim($validated['floor_level']) : null,
            'notes'            => isset($validated['notes']) ? trim($validated['notes']) : null,
            'is_active'        => $validated['is_active'] ?? $room->is_active,
        ]);

        $user = $request->user();
        if ($user) {
            $this->audit->log([
                'module'      => 'master_room',
                'record_id'   => $room->id,
                'user_id'     => $user->id,
                'role'        => $user->role,
                'action'      => 'UPDATE_ROOM',
                'description' => "{$user->name} memperbarui master lokasi '{$room->name}'.",
                'old_values'  => $old,
                'new_values'  => $room->toArray(),
            ], $request);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data ruangan/area berhasil diperbarui.',
            'data'    => $room->load(['unit:id,unit_code,name,category,asp_territory', 'createdBy:id,name']),
        ]);
    }

    /**
     * POST /api/v1/master/rooms/{id}/toggle-active
     */
    public function toggleRoomActive(Request $request, $id)
    {
        $room = Room::findOrFail($id);
        $room->update(['is_active' => !$room->is_active]);
        $label = $room->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $user = $request->user();
        if ($user) {
            $this->audit->log([
                'module'      => 'master_room',
                'record_id'   => $room->id,
                'user_id'     => $user->id,
                'role'        => $user->role,
                'action'      => 'TOGGLE_ROOM_ACTIVE',
                'description' => "{$user->name} mengubah status ruangan '{$room->name}' menjadi {$label}.",
                'new_values'  => ['is_active' => $room->is_active],
            ], $request);
        }

        return response()->json([
            'success' => true,
            'message' => "Ruangan/area berhasil {$label}.",
            'data'    => $room->load(['unit:id,unit_code,name,category,asp_territory', 'createdBy:id,name']),
        ]);
    }

    /**
     * DELETE /api/v1/master/rooms/{id}
     */
    public function deleteRoom(Request $request, $id)
    {
        $room = Room::findOrFail($id);
        if ($room->tickets()->exists() || $room->targetTickets()->exists() || $room->preventiveSchedules()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Ruangan/area ini sudah dipakai pada data tiket atau jadwal preventif. Gunakan tombol Nonaktifkan agar riwayat lama tetap terjaga.',
            ], 422);
        }

        $name = $room->name;
        $room->delete();

        $user = $request->user();
        if ($user) {
            $this->audit->log([
                'module'      => 'master_room',
                'record_id'   => (int) $id,
                'user_id'     => $user->id,
                'role'        => $user->role,
                'action'      => 'DELETE_ROOM',
                'description' => "{$user->name} menghapus master lokasi '{$name}'.",
            ], $request);
        }

        return response()->json(['success' => true, 'message' => 'Ruangan/area berhasil dihapus.']);
    }

    // ────────────────────────────── VENDORS ──────────────────────────────

    public function getVendors(Request $request)
    {
        $query = Vendor::query();
        if ($request->has('search') && $request->search !== '') {
            $q = $request->search;
            $query->where(function ($qb) use ($q) {
                $qb->where('name', 'like', '%' . $q . '%')
                    ->orWhere('pic_name', 'like', '%' . $q . '%');
            });
        }
        if ($request->has('is_active') && $request->is_active !== '') {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }
        return response()->json(['success' => true, 'data' => $query->orderBy('name')->get()]);
    }

    public function addVendor(Request $request)
    {
        $validated = $request->validate([
            'name'      => 'required|string|max:150',
            'pic_name'  => 'nullable|string|max:100',
            'phone'     => 'nullable|string|max:40',
            'email'     => 'nullable|email|max:100',
            'address'   => 'nullable|string',
            'specialty' => 'nullable|string|max:100',
        ]);
        $validated['is_active'] = true;
        $vendor = Vendor::create($validated);
        return response()->json(['success' => true, 'message' => 'Vendor berhasil ditambahkan', 'data' => $vendor], 201);
    }

    public function updateVendor(Request $request, $id)
    {
        $vendor = Vendor::findOrFail($id);
        $validated = $request->validate([
            'name'      => 'required|string|max:150',
            'pic_name'  => 'nullable|string|max:100',
            'phone'     => 'nullable|string|max:40',
            'email'     => 'nullable|email|max:100',
            'address'   => 'nullable|string',
            'specialty' => 'nullable|string|max:100',
            'is_active' => 'boolean',
        ]);
        $vendor->update($validated);
        return response()->json(['success' => true, 'message' => 'Vendor berhasil diperbarui', 'data' => $vendor]);
    }

    public function toggleVendorActive($id)
    {
        $vendor = Vendor::findOrFail($id);
        $vendor->update(['is_active' => !$vendor->is_active]);
        $label = $vendor->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return response()->json(['success' => true, 'message' => "Vendor berhasil $label", 'data' => $vendor]);
    }

    public function deleteVendor($id)
    {
        $vendor = Vendor::findOrFail($id);
        $vendor->delete();
        return response()->json(['success' => true, 'message' => 'Vendor berhasil dihapus']);
    }

    public function getVendorHistory($id)
    {
        return response()->json(['success' => true, 'data' => []]);
    }
}
