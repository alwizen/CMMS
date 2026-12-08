<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HsseInspectionItemResource;
use App\Http\Resources\HsseInspectionResource;
use App\Models\HsseChecklistItem;
use App\Models\HsseInspectionItem;
use App\Models\HsseMonthlyInspection;
use App\Support\HsseVisibility;
use App\Support\ImageCompressor;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class HsseInspectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = HsseMonthlyInspection::query()
            ->withProgressCounts()
            ->orderByDesc('period');

        HsseVisibility::scopeInspections($query, $request->user());

        if ($request->filled('period')) {
            $query->where('period', $request->period);
        }

        $inspections = $query->paginate($this->perPage($request));

        $user = $request->user();
        $regu = $user?->regu;

        return response()->json([
            'success' => true,
            'data' => HsseInspectionResource::collection($inspections),
            'meta' => [
                'current_page' => $inspections->currentPage(),
                'last_page' => $inspections->lastPage(),
                'per_page' => $inspections->perPage(),
                'total' => $inspections->total(),
                // Konteks untuk aplikasi: periode berjalan & regu user, agar
                // tampilan kosong bisa dibedakan (belum ada inspection vs
                // akun belum ditugaskan ke regu).
                'current_period' => now()->format('Y-m'),
                'regu' => $regu ? ['id' => $regu->id, 'name' => $regu->name] : null,
            ],
        ]);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $inspection = $this->findAccessible($request, (int) $id);

        $user = $request->user();

        $inspection->load([
            'approvedBy:id,name',
            'finalApprovedBy:id,name',
            'items' => function ($query) use ($user): void {
                if (! HsseVisibility::hasFullAccess($user)) {
                    $query->where('regu_id', $user?->regu_id);
                }
            },
            'items.equipment.equipmentType',
            'items.equipment.area',
            'items.checklistItem',
            'items.regu',
        ]);

        return response()->json([
            'success' => true,
            'data' => new HsseInspectionResource($inspection),
        ]);
    }

    /**
     * Simpan hasil satu item checklist (As Found / As Left).
     */
    public function updateItem(Request $request, $inspectionId, $itemId): JsonResponse
    {
        $inspection = $this->findAccessible($request, (int) $inspectionId);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->findOrFail($itemId);

        abort_unless(
            HsseVisibility::canFillItem($item, $request->user()),
            403,
            'Anda tidak berhak mengisi item ini.',
        );

        $request->validate(array_merge([
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ], $this->answerRules($item)));

        $item->update($request->only(['as_found', 'as_left', 'note']));

        $item->load(['equipment.equipmentType', 'equipment.area', 'checklistItem', 'regu']);

        return response()->json([
            'success' => true,
            'message' => 'Item checklist disimpan.',
            'data' => new HsseInspectionItemResource($item),
        ]);
    }

    /**
     * Unggah foto dokumentasi opsional untuk satu item checklist (maks. 3).
     */
    public function uploadPhotos(Request $request, $inspectionId, $itemId): JsonResponse
    {
        $item = $this->findFillableItem($request, (int) $inspectionId, (int) $itemId);

        $existing = $item->photos ?? [];
        $remaining = max(0, 3 - count($existing));

        if ($remaining === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Maksimal 3 foto per item. Hapus salah satu foto terlebih dahulu.',
            ], 422);
        }

        $request->validate([
            'photos' => 'required|array|min:1|max:'.$remaining,
            'photos.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $paths = $existing;

        foreach ($request->file('photos', []) as $file) {
            $paths[] = ImageCompressor::storeAsWebp($file, 'hsse-inspection-items');
        }

        $item->update(['photos' => $paths]);

        $item->load(['equipment.equipmentType', 'equipment.area', 'checklistItem', 'regu']);

        return response()->json([
            'success' => true,
            'message' => 'Foto berhasil diunggah.',
            'data' => new HsseInspectionItemResource($item),
        ]);
    }

    /**
     * Hapus satu foto dokumentasi item checklist.
     */
    public function deletePhoto(Request $request, $inspectionId, $itemId): JsonResponse
    {
        $item = $this->findFillableItem($request, (int) $inspectionId, (int) $itemId);

        $request->validate([
            'path' => 'required|string',
        ]);

        $path = Media::pathFromUrl((string) $request->query('path', $request->input('path')));

        $photos = collect($item->photos ?? [])
            ->reject(fn (string $photo): bool => $photo === $path)
            ->values()
            ->all();

        $item->update(['photos' => $photos]);

        Storage::disk(Media::disk())->delete($path);

        $item->load(['equipment.equipmentType', 'equipment.area', 'checklistItem', 'regu']);

        return response()->json([
            'success' => true,
            'message' => 'Foto berhasil dihapus.',
            'data' => new HsseInspectionItemResource($item),
        ]);
    }

    /**
     * Aturan validasi jawaban sesuai tipe checklist item: kualitatif memakai
     * skala 0/1/4, kuantitatif memakai angka bebas (boleh di luar ambang).
     *
     * @return array<string, array<int, mixed>>
     */
    protected function answerRules(HsseInspectionItem $item): array
    {
        if ($item->isQuantitative()) {
            return [
                'as_found' => ['sometimes', 'nullable', 'numeric'],
                'as_left' => ['sometimes', 'nullable', 'numeric'],
            ];
        }

        return [
            'as_found' => ['sometimes', 'nullable', Rule::in(array_keys(HsseChecklistItem::SCALE_OPTIONS))],
            'as_left' => ['sometimes', 'nullable', Rule::in(array_keys(HsseChecklistItem::SCALE_OPTIONS))],
        ];
    }

    /**
     * Ambil item checklist yang boleh diubah user (akses regu + periode aktif).
     */
    protected function findFillableItem(Request $request, int $inspectionId, int $itemId): HsseInspectionItem
    {
        $inspection = $this->findAccessible($request, $inspectionId);

        $item = HsseInspectionItem::query()
            ->where('hsse_monthly_inspection_id', $inspection->id)
            ->findOrFail($itemId);

        abort_unless(
            HsseVisibility::canFillItem($item, $request->user()),
            403,
            $item->inspection?->isCurrentPeriod() === false
                ? 'Inspection hanya dapat diisi pada bulan berjalan.'
                : 'Anda tidak berhak mengisi item ini.',
        );

        return $item;
    }

    protected function findAccessible(Request $request, int $id): HsseMonthlyInspection
    {
        $inspection = HsseMonthlyInspection::query()->findOrFail($id);

        abort_unless(
            HsseVisibility::canViewInspection($inspection, $request->user()),
            403,
            'Anda tidak memiliki akses untuk inspection ini.',
        );

        return $inspection;
    }
}
