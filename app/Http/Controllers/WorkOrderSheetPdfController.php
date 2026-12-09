<?php

namespace App\Http\Controllers;

use App\Models\WorkOrder;
use App\Support\UserVisibility;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WorkOrderSheetPdfController extends Controller
{
    /**
     * Cetak Work Order (surat perintah kerja).
     *
     * Berbeda dengan laporan hasil pekerjaan, lembar ini bisa dicetak kapan
     * saja (Pending/In Progress/Completed) untuk diberikan ke petugas.
     * Tanpa gambar: hanya teks dan tabel.
     */
    public function __invoke(Request $request, WorkOrder $workOrder): Response
    {
        abort_unless(
            UserVisibility::canAccessWorkOrder($workOrder, $request->user()),
            403,
            'Anda tidak berhak mencetak work order ini.',
        );

        $workOrder->load([
            'equipment.equipmentType',
            'equipment.area',
            'issuedBy',
            'technicianCoordinator',
            'approvedBy',
            'maintenanceRequest',
            'workOrderActivities.activity',
            'workOrderWorkers.user',
        ]);

        $logoPath = public_path('img/ppn.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('pdf.work-order-sheet', [
            'workOrder' => $workOrder,
            'logo' => $logo,
        ])->setPaper('a4', 'portrait');

        $number = preg_replace('/[^0-9A-Za-z-]/', '-', $workOrder->work_order_number);

        return $pdf->stream('WO-'.$number.'.pdf');
    }
}
