<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        * { box-sizing: border-box; }
        body { font-family: sans-serif; font-size: 9px; color: #111827; margin: 0; }
        h1 { font-size: 15px; margin: 0 0 2px; color: #111827; }
        h2 { font-size: 11px; margin: 12px 0 4px; color: #111827; border-bottom: 1px solid #d1d5db; padding-bottom: 2px; }
        .meta { font-size: 8px; color: #374151; margin-bottom: 8px; }
        .header { border-bottom: 3px solid #015E4E; padding-bottom: 6px; margin-bottom: 8px; }
        .header-table { width: 100%; border-collapse: collapse; margin: 0; }
        .header-table td { border: 0; padding: 0; vertical-align: middle; }
        .header-logo { text-align: right; width: 120px; }
        .header-logo img { height: 40px; width: auto; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th, td { border: 1px solid #d1d5db; padding: 2px 4px; text-align: left; vertical-align: middle; }
        th { background: #f3f4f6; font-weight: 600; }
        td.center, th.center { text-align: center; }
        .val { display: inline-block; min-width: 14px; padding: 0 4px; border-radius: 4px; font-weight: 600; }
        .v0 { background: #e5e7eb; }
        .v1 { background: #dcfce7; color: #166534; }
        .v4 { background: #fee2e2; color: #991b1b; }
        .v- { color: #9ca3af; }
        .legend { font-size: 8px; color: #374151; margin: 4px 0 8px; }
        .legend span { margin-right: 12px; }
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 22px; }
        .sign-table td { border: 0; text-align: center; vertical-align: top; padding-top: 8px; }
        .sign-line { border-top: 1px solid #111827; margin: 34px auto 2px; width: 70%; }
        .footer { margin-top: 14px; font-size: 7px; color: #6b7280; text-align: right; }
        .draft { position: fixed; top: 40%; left: 20%; font-size: 60px; color: rgba(220,38,38,0.15); transform: rotate(-30deg); font-weight: 700; }
        .type-block { page-break-inside: auto; }
        .empty { text-align: center; color: #6b7280; padding: 6px; }
    </style>
</head>
<body>
    @if($isPreview)
        <div class="draft">PREVIEW / DRAFT</div>
    @endif

    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <h1>Laporan Bulanan HSSE</h1>
                    <div class="meta">
                        Periode: <strong>{{ $inspection->periodLabel() }}</strong> &nbsp;|&nbsp;
                        No. Inspection: <strong>{{ $inspection->inspection_number }}</strong> &nbsp;|&nbsp;
                        Dicetak: {{ now()->format('d M Y H:i') }}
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

    <div class="legend">
        <span><span class="val v0">0</span> Tidak dapat dilakukan (proses maintenance / tidak tersedia)</span>
        <span><span class="val v1">1</span> Visual baik, fungsi normal, kondisi bersih</span>
        <span><span class="val v4">4</span> Ditemukan kondisi/fungsi abnormal atau kotoran</span>
    </div>

    @forelse($grouped as $typeName => $items)
        <div class="type-block">
            <h2>{{ $typeName }}</h2>
            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:26px;">No</th>
                        <th style="width:22%;">Equipment</th>
                        <th style="width:14%;">Area</th>
                        <th style="width:10%;">Regu</th>
                        <th style="width:18%;">Item Pemeriksaan</th>
                        <th class="center" style="width:8%;">As Found</th>
                        <th class="center" style="width:8%;">As Left</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $lastEquipment = null;
                        $counter = 0;
                    @endphp
                    @foreach($items->sortBy([['equipment.code', 'asc'], ['checklistItem.sort_order', 'asc']]) as $item)
                        @php
                            $equipment = $item->equipment;
                            $sameEquipment = $lastEquipment === $equipment?->id;
                            $lastEquipment = $equipment?->id;
                            $counter++;
                        @endphp
                        <tr>
                            <td class="center">{{ $counter }}</td>
                            <td>{{ $equipment?->code ?? '-' }}@if($equipment?->description) <span style="color:#6b7280;">({{ $equipment->description }})</span>@endif</td>
                            <td>{{ $equipment?->area?->name ?? '-' }}</td>
                            <td class="center">{{ $item->regu?->name ?? '-' }}</td>
                            <td>{{ $item->checklistItem?->name ?? '-' }}</td>
                            <td class="center"><span class="val {{ $item->as_found !== null ? 'v'.$item->as_found : 'v-' }}">{{ $item->as_found ?? '-' }}</span></td>
                            <td class="center"><span class="val {{ $item->as_left !== null ? 'v'.$item->as_left : 'v-' }}">{{ $item->as_left ?? '-' }}</span></td>
                            <td>{{ $item->note ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <p class="empty">Belum ada item checklist pada inspection ini.</p>
    @endforelse

    <table class="sign-table">
        <tr>
            <td>
                <div>Pelaksana</div>
                <div style="font-size:8px; color:#6b7280;">Operator HSSE</div>
                <div class="sign-line"></div>
                <div>{{ $inspection->generatedBy?->name ?? '..............................' }}</div>
            </td>
            <td>
                <div>Disetujui</div>
                <div style="font-size:8px; color:#6b7280;">Spv. HSSE</div>
                <div class="sign-line"></div>
                <div>{{ $inspection->approvedBy?->name ?? '..............................' }}</div>
            </td>
            <td>
                <div>Mengetahui</div>
                <div style="font-size:8px; color:#6b7280;">FTM</div>
                <div class="sign-line"></div>
                <div>{{ $inspection->finalApprovedBy?->name ?? '..............................' }}</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dicetak otomatis oleh sistem RUMAT &mdash; {{ now()->format('d M Y H:i') }}
    </div>
</body>
</html>
