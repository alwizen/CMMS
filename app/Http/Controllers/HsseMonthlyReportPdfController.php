<?php

namespace App\Http\Controllers;

use App\Models\HsseMonthlyInspection;
use App\Models\Regu;
use App\Models\User;
use App\Support\HsseVisibility;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HsseMonthlyReportPdfController extends Controller
{
    /**
     * Laporan bulanan HSSE (PDF).
     *
     * Query:
     * - preview=1 : pratinjau (boleh sebelum final approve, diberi tanda DRAFT).
     *
     * Unduhan final hanya tersedia setelah inspection disetujui FTM.
     */
    public function __invoke(Request $request, HsseMonthlyInspection $inspection): Response
    {
        abort_unless(
            HsseVisibility::canViewInspection($inspection, $request->user())
                || $request->user()?->hasAnyRole(['spv_hsse', 'ftm', 'super_admin', 'pengawas']),
            403,
            'Anda tidak berhak mengunduh laporan ini.',
        );

        $isPreview = (bool) $request->boolean('preview');

        if (! $isPreview) {
            abort_unless(
                $inspection->isFinalApproved(),
                422,
                'Laporan final hanya dapat dicetak setelah disetujui FTM.',
            );
        }

        $inspection->load([
            'approvedBy:id,name',
            'finalApprovedBy:id,name',
            'generatedBy:id,name',
            'items' => fn ($query) => $query->orderBy('id'),
            'items.equipment:id,hsse_equipment_type_id,code,area_id',
            'items.equipment.area:id,name',
            'items.equipment.equipmentType:id,name,sort_order',
            'items.checklistItem:id,name,sort_order',
            'items.regu:id,name',
        ]);

        // Satu halaman cetak per regu (A, B, C, D). Dalam satu regu item diurutkan
        // per equipment lalu urutan checklist.
        $grouped = $inspection->items
            ->groupBy(fn ($item) => $item->regu?->name ?? 'Tanpa Regu')
            ->sortKeys();

        // Anggota tiap regu untuk blok tanda tangan (maks. 2 orang per regu).
        $reguUsers = Regu::query()
            ->with(['users' => fn ($query) => $query->orderBy('name')])
            ->get()
            ->mapWithKeys(fn (Regu $regu): array => [$regu->name => $regu->users]);

        // SPV HSSE bisa lebih dari satu orang; yang tampil adalah yang menyetujui.
        $spvUser = $inspection->approvedBy;

        // FTM: pakai user yang approve bila ada, jika belum ambil user role ftm.
        $ftmUser = $inspection->finalApprovedBy ?? User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'ftm'))
            ->orderBy('name')
            ->first();

        $logoPath = public_path('img/ppn.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('pdf.hsse-monthly-report', [
            'inspection' => $inspection,
            'grouped' => $grouped,
            'reguUsers' => $reguUsers,
            'spvUser' => $spvUser,
            'ftmUser' => $ftmUser,
            'logo' => $logo,
            'isPreview' => $isPreview,
        ])->setPaper('a4', 'landscape');

        $filename = 'laporan-hsse-'.str_replace('-', '', $inspection->period).'.pdf';

        return $pdf->stream($isPreview ? 'preview-'.$filename : $filename);
    }
}
