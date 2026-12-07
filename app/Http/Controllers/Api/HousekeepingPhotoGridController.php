<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HousekeepingPlan;
use App\Support\HousekeepingVisibility;
use App\Support\Report\HousekeepingPhotoGridReport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class HousekeepingPhotoGridController extends Controller
{
    /**
     * Grid foto before/after resolusi penuh untuk satu fasilitas atau satu
     * item checklist pada sebuah plan.
     *
     * Query:
     * - task_ids[] : batasi ke item checklist tertentu (mis. satu fasilitas
     *                atau satu checklist). Kosong berarti semua task plan.
     * - label      : nama fasilitas yang ditampilkan di judul gambar.
     *
     * Hanya user yang boleh melihat plan tersebut yang bisa mengunduh.
     */
    public function show(Request $request, HousekeepingPlan $plan): Response
    {
        abort_unless(
            HousekeepingVisibility::canViewPlan($request->user(), $plan->id),
            403,
            'Anda tidak berhak membuka foto laporan ini.',
        );

        $plan->loadMissing(['area', 'area.supervisor']);

        $taskIds = collect((array) $request->query('task_ids', []))
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        $query = $plan->tasks()->with('facility');

        if ($taskIds !== []) {
            $query->whereIn('id', $taskIds);
        }

        $tasks = $query
            ->orderBy('housekeeping_facility_id')
            ->orderBy('id')
            ->get()
            ->filter(fn ($task): bool => ! empty($task->photo_before) || ! empty($task->photo_after))
            ->values();

        $label = trim(strip_tags((string) $request->query('label', '')));

        if ($label === '') {
            $facilities = $tasks->map(fn ($task): ?string => $task->facility?->name)->filter()->unique();
            $label = $facilities->count() === 1 ? (string) $facilities->first() : '';
        }

        $label = Str::limit($label, 120, '');

        $contents = (new HousekeepingPhotoGridReport)->render([
            'plan' => $plan,
            'label' => $label !== '' ? $label : null,
            'tasks' => $tasks,
        ]);

        $slug = $label !== '' ? Str::slug($label) : 'fasilitas';
        $filename = 'foto-grid-'.Str::slug((string) ($plan->plan_number ?: $plan->id))
            .'-'.$slug.'-'.date('YmdHis').'.jpg';

        return response($contents, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($contents),
        ]);
    }
}
