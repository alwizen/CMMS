<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { box-sizing: border-box; }
        body { font-family: sans-serif; font-size: 10px; color: #111827; margin: 0; }
        h1 { font-size: 18px; margin: 0 0 2px; color: #111827; }
        h2 { font-size: 12px; margin: 16px 0 6px; color: #111827; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; page-break-after: avoid; break-after: avoid; }
        .meta { font-size: 9px; color: #111827; margin-bottom: 12px; }
        .header { border-bottom: 3px solid #015E4E; padding-bottom: 8px; margin-bottom: 12px; }
        .header-table { width: 100%; border-collapse: collapse; margin: 0; }
        .header-table td { border: 0; padding: 0; vertical-align: middle; }
        .header-logo { text-align: right; width: 140px; }
        .header-logo img { height: 42px; width: auto; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-weight: 600; }
        .info-table td.label { width: 26%; background: #f9fafb; color: #374151; font-weight: 600; }
        .badge { display: inline-block; padding: 1px 6px; border-radius: 8px; font-size: 8px; color: #111827; background: #e5e7eb; border: 1px solid #d1d5db; }
        .b-green { background: #dcfce7; border-color: #86efac; }
        .b-amber { background: #fef3c7; border-color: #fcd34d; }
        .b-red { background: #fee2e2; border-color: #fca5a5; }
        .b-gray { background: #e5e7eb; }
        .muted { color: #6b7280; }
        .empty { text-align: center; color: #6b7280; padding: 8px; }
        .notes { margin-top: 14px; page-break-inside: avoid; }
        .notes-label { font-weight: 600; margin-bottom: 4px; }
        .notes-line { border-bottom: 1px solid #9ca3af; height: 18px; }
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 26px; }
        .sign-table td { border: 0; text-align: center; vertical-align: top; padding-top: 8px; }
        .sign-line { border-top: 1px solid #111827; margin: 44px auto 2px; width: 70%; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; font-size: 8px; color: #6b7280; text-align: center; }
    </style>
</head>
<body>
    @php
        $statusClass = match ($workOrder->status) {
            'Completed' => 'b-green',
            'In Progress' => 'b-amber',
            'Cancelled' => 'b-red',
            default => 'b-gray',
        };
    @endphp

    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <h1>Work Order</h1>
                    <div class="meta">
                        <strong>{{ $workOrder->work_order_number }}</strong>
                    </div>
                </td>
                @if($logo)
                    <td class="header-logo">
                        <img src="{{ $logo }}" alt="PPN">
                    </td>
                @endif
            </tr>
        </table>
    </div>

    <h2>Informasi Work Order</h2>
    <table class="info-table">
        <tr>
            <td class="label">Nomor WO</td>
            <td>{{ $workOrder->work_order_number }}</td>
            <td class="label">Status</td>
            <td><span class="badge {{ $statusClass }}">{{ $workOrder->status }}</span></td>
        </tr>
        <tr>
            <td class="label">Klasifikasi</td>
            <td>{{ $workOrder->classification ?? '-' }}</td>
            <td class="label">Interval</td>
            <td>{{ $workOrder->interval ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Fungsi</td>
            <td>{{ $workOrder->fungsi ?? '-' }}</td>
            <td class="label">Performed By</td>
            <td>{{ $workOrder->technicianCoordinator?->name ?? 'Belum diambil' }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Mulai</td>
            <td>{{ $workOrder->start_at?->format('d M Y H:i') ?? '-' }}</td>
            <td class="label">Tanggal Selesai</td>
            <td>{{ $workOrder->finish_at?->format('d M Y H:i') ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tag Number</td>
            <td>{{ $workOrder->equipment?->tag_number ?? '-' }}</td>
            <td class="label">Tipe</td>
            <td>{{ $workOrder->equipment?->equipmentType?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Area</td>
            <td>{{ $workOrder->equipment?->area?->name ?? '-' }}</td>
            <td class="label">Deskripsi</td>
            <td>{{ $workOrder->equipment?->description ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Sumber</td>
            <td colspan="3">
                @if($workOrder->maintenanceRequest)
                    Maintenance Request {{ $workOrder->maintenanceRequest->request_number ?? '#'.$workOrder->maintenanceRequest->id }}
                @else
                    -
                @endif
            </td>
        </tr>
        @if($workOrder->note)
            <tr>
                <td class="label">Catatan</td>
                <td colspan="3">{{ $workOrder->note }}</td>
            </tr>
        @endif
    </table>

    @if($workOrder->workOrderWorkers->isNotEmpty())
        <h2>Teknisi Pelaksana</h2>
        <table>
            <thead>
                <tr>
                    <th style="width:22px;">#</th>
                    <th>Nama</th>
                    <th>Peran</th>
                    <th>Mulai</th>
                    <th>Selesai</th>
                </tr>
            </thead>
            <tbody>
                @foreach($workOrder->workOrderWorkers as $i => $worker)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $worker->user?->name ?? '-' }}</td>
                        <td>{{ $worker->role ?? '-' }}</td>
                        <td>{{ $worker->started_at?->format('d M Y H:i') ?? '-' }}</td>
                        <td>{{ $worker->finished_at?->format('d M Y H:i') ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Checklist Pekerjaan</h2>
    <table>
        <thead>
            <tr>
                <th style="width:22px;">#</th>
                <th>Aktivitas</th>
                <th>Reference</th>
                <th style="width:14%;">Pre Inspection</th>
                <th style="width:14%;">Final Result</th>
                <th style="width:8%;">Unit</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($workOrder->workOrderActivities as $i => $activity)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $activity->displayName() }}</td>
                    <td>{{ $activity->reference ?? '-' }}</td>
                    <td>{{ $activity->pre_inspection ?? '' }}</td>
                    <td>{{ $activity->final_result ?? '' }}</td>
                    <td>{{ $activity->unit ?? '-' }}</td>
                    <td>{{ $activity->note ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">Tidak ada item checklist.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="notes">
        <div class="notes-label">Catatan:</div>
        <div class="notes-line"></div>
        <div class="notes-line"></div>
    </div>

    <table class="sign-table">
        <tr>
            <td>
                <div>Pelaksana</div>
                <div class="sign-line"></div>
                <div>{{ $workOrder->technicianCoordinator?->name ?? '..............................' }}</div>
            </td>
            <td>
                <div>SPV MOS</div>
                <div class="sign-line"></div>
                <div>{{ $workOrder->approvedBy?->name ?? '..............................' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dicetak otomatis oleh sistem RUMAT &mdash; {{ now()->format('d M Y H:i') }}
    </div>
</body>
</html>
