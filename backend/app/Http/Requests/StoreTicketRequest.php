<?php

namespace App\Http\Requests;

use App\Models\Room;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by route middleware
    }

    protected function prepareForValidation(): void
    {
        $roomId = $this->input('room_id');
        $targetRoomId = $this->input('target_room_id');

        $this->merge([
            'room_id'                   => ($roomId === '' || $roomId === null) ? null : (int) $roomId,
            'target_room_id'            => ($targetRoomId === '' || $targetRoomId === null) ? null : (int) $targetRoomId,
            'is_custom_location'        => $this->normalizeBool($this->input('is_custom_location')),
            'is_custom_target_location' => $this->normalizeBool($this->input('is_custom_target_location')),
        ]);
    }

    private function normalizeBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int) $value === 1;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }
        return false;
    }

    public function rules(): array
    {
        $base = [
            'procedure_type'            => 'required|in:perbaikan,pemeliharaan,pengadaan,mutasi,pemutihan',
            'urgency_level'             => 'required|in:rendah,sedang,tinggi_darurat',
            'title'                     => 'required|string|max:200',
            'action_plan'               => 'nullable|string|max:2000',
            'photos.*'                  => 'nullable|file|image|max:5120',
            'unit_id'                   => 'required|exists:units,id',
            'room_id'                   => 'nullable|integer|exists:rooms,id',
            'is_custom_location'        => 'boolean',
            'location_name'             => 'nullable|string|max:150',
        ];

        $type = $this->input('procedure_type');

        if ($type === 'perbaikan') {
            return array_merge($base, [
                'specific_location'      => 'nullable|string|max:255',
                'problem_cause'          => 'required|string|max:2000',
                'target_object_category' => 'required|in:fasilitas_ruangan,barang_inventaris',
                'item_name'              => 'nullable|string|max:150',
                'inventory_code'         => 'nullable|string|max:80',
                'estimated_cost'         => 'nullable|numeric|min:0',
            ]);
        }

        if ($type === 'pemeliharaan') {
            return array_merge($base, [
                'specific_location'      => 'nullable|string|max:255',
                'problem_cause'          => 'required|string|max:2000',
                'item_name'              => 'required|string|max:150',
                'inventory_code'         => 'nullable|string|max:80',
                'estimated_cost'         => 'nullable|numeric|min:0',
                'preventive_schedule_id' => 'nullable|exists:preventive_schedules,id',
            ]);
        }

        if ($type === 'pengadaan') {
            return array_merge($base, [
                'specific_location'           => 'nullable|string|max:255',
                'problem_cause'               => 'required|string|max:2000',
                'items'                       => 'required|array|min:1',
                'items.*.item_description'    => 'required|string|max:255',
                'items.*.quantity'            => 'required|integer|min:1',
                'items.*.unit_metric'         => 'required|string|max:30',
                'items.*.estimated_unit_price'=> 'required|numeric|min:0',
                'items.*.estimated_subtotal'  => 'nullable|numeric|min:0',
                'items.*.item_notes'          => 'nullable|string|max:255',
            ]);
        }

        if ($type === 'mutasi') {
            return array_merge($base, [
                'target_unit_id'            => 'required|exists:units,id|different:unit_id',
                'target_room_id'            => 'nullable|integer|exists:rooms,id',
                'is_custom_target_location' => 'boolean',
                'target_location_name'      => 'nullable|string|max:150',
                'problem_cause'             => 'required|string|max:2000',
                'items'                     => 'required|array|min:1',
                'items.*.item_description'  => 'required|string|max:255',
                'items.*.quantity'          => 'required|integer|min:1',
                'items.*.condition_status'  => 'nullable|in:baik,rusak_ringan,rusak_berat,afkir',
                'items.*.inventory_code'    => 'nullable|string|max:80',
                'items.*.item_notes'        => 'nullable|string|max:255',
            ]);
        }

        if ($type === 'pemutihan') {
            return array_merge($base, [
                'specific_location'               => 'nullable|string|max:255',
                'problem_cause'                   => 'required|string|max:2000',
                'disposal_action'                 => 'required|in:dimusnahkan,dijual,dialihkan_disumbangkan',
                'disposal_destination_or_notes'   => 'nullable|string|max:1000',
                'estimated_salvage_value'         => 'nullable|numeric|min:0',
            ]);
        }

        return $base;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->has('unit_id')) {
                return;
            }

            $unitId = (int) $this->input('unit_id');
            $isCustom = (bool) $this->input('is_custom_location');
            $roomId = $this->input('room_id');
            $locName = trim((string) $this->input('location_name'));

            if ($isCustom) {
                if ($locName === '') {
                    $v->errors()->add('location_name', 'Nama ruangan/lokasi wajib diketik saat memilih Di Luar Ruangan Terdaftar (Lain-lain).');
                }
            } else {
                if (!$roomId) {
                    $v->errors()->add('room_id', 'Silakan pilih Ruangan Terdaftar atau pilih Di Luar Ruangan Terdaftar (Lain-lain).');
                } else {
                    $room = Room::find((int) $roomId);
                    if (!$room || (int) $room->unit_id !== $unitId || !$room->is_active) {
                        $v->errors()->add('room_id', 'Ruangan yang dipilih tidak aktif atau bukan milik unit kerja yang dipilih.');
                    }
                }
            }

            if ($this->input('procedure_type') === 'mutasi' && !$v->errors()->has('target_unit_id')) {
                $targetUnitId = (int) $this->input('target_unit_id');
                $isCustomTarget = (bool) $this->input('is_custom_target_location');
                $targetRoomId = $this->input('target_room_id');
                $targetLocName = trim((string) $this->input('target_location_name'));

                if ($isCustomTarget) {
                    if ($targetLocName === '') {
                        $v->errors()->add('target_location_name', 'Ruangan/lokasi tujuan wajib diketik saat memilih Di Luar Ruangan Terdaftar (Lain-lain).');
                    }
                } else {
                    if (!$targetRoomId) {
                        $v->errors()->add('target_room_id', 'Silakan pilih Ruangan Tujuan Terdaftar atau pilih Di Luar Ruangan Terdaftar (Lain-lain).');
                    } else {
                        $tRoom = Room::find((int) $targetRoomId);
                        if (!$tRoom || (int) $tRoom->unit_id !== $targetUnitId || !$tRoom->is_active) {
                            $v->errors()->add('target_room_id', 'Ruangan tujuan tidak aktif atau bukan milik unit tujuan.');
                        }
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'procedure_type.required' => 'Kategori prosedur wajib dipilih.',
            'unit_id.required'        => 'Unit / satuan kerja wajib dipilih.',
            'unit_id.exists'          => 'Unit yang dipilih tidak valid.',
            'room_id.exists'          => 'Ruangan terdaftar yang dipilih tidak ditemukan.',
            'target_room_id.exists'   => 'Ruangan tujuan yang dipilih tidak ditemukan.',
            'location_name.max'       => 'Nama ruangan/lokasi maksimal 150 karakter.',
            'title.required'          => 'Judul tiket wajib diisi.',
            'title.max'               => 'Judul tiket maksimal 200 karakter.',
            'problem_cause.required'  => 'Deskripsi / uraian masalah wajib diisi.',
            'item_name.required'      => 'Nama fasilitas / mesin yang dirawat wajib diisi.',
            'urgency_level.required'  => 'Tingkat urgensi wajib dipilih.',
            'items.required'          => 'Daftar item wajib diisi (minimal 1 baris).',
            'items.*.item_description.required'     => 'Nama barang pada baris ke-:position wajib diisi.',
            'items.*.quantity.required'             => 'Jumlah pada baris ke-:position wajib diisi.',
            'items.*.estimated_unit_price.required' => 'Harga satuan pada baris ke-:position wajib diisi.',
            'disposal_action.required'              => 'Tindakan disposal wajib dipilih.',
            'target_unit_id.required'               => 'Unit tujuan mutasi wajib dipilih.',
            'target_unit_id.different'              => 'Unit tujuan tidak boleh sama dengan unit asal.',
            'photos.*.image'                        => 'File lampiran harus berupa gambar (JPG, PNG, WebP).',
            'photos.*.max'                          => 'Ukuran setiap foto maksimal 5 MB.',
        ];
    }

    /**
     * Override to return JSON 422 error instead of redirect
     */
    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validasi gagal. Periksa kembali isian form.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
