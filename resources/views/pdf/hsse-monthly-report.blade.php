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
        .legend { font-size: 8px; color: #374151; margin: 4px 0 8px; }
        .legend span { margin-right: 12px; }
        .notes { margin-top: 10px; page-break-inside: avoid; }
        .notes-label { font-weight: 600; margin-bottom: 4px; }
        .notes-line { border-bottom: 1px solid #9ca3af; height: 16px; }
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 22px; }
        .sign-table td { border: 0; text-align: center; vertical-align: top; padding-top: 8px; }
        .sign-line { border-top: 1px solid #111827; margin: 52px auto 2px; width: 80%; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; font-size: 7px; color: #6b7280; text-align: center; }
        .regu-block { page-break-inside: auto; }
        .regu-block + .regu-block { page-break-before: always; }
        .regu-title { font-size: 13px; font-weight: 700; color: #015E4E; margin: 0 0 6px; }
        .empty { text-align: center; color: #6b7280; padding: 6px; }
    </style>
</head>
<body>
    @forelse($grouped as $reguName => $items)
        <div class="regu-block">
            <div class="header">
                <table class="header-table">
                    <tr>
                        <td>
                            <h1>Laporan Bulanan HSSE</h1>
                            <div class="meta">
                                Periode: <strong>{{ $inspection->periodLabel() }}</strong> &nbsp;|&nbsp;
                                No. Inspection: <strong>{{ $inspection->inspection_number }}</strong>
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
                <span>0 = Tidak dapat dilakukan (proses maintenance / tidak tersedia)</span>
                <span>1 = Visual baik, fungsi normal, kondisi bersih</span>
                <span>4 = Ditemukan kondisi/fungsi abnormal atau kotoran</span>
            </div>

            <div class="regu-title">{{ strtoupper($reguName) }}</div>
            <table>
                <thead>
                    <tr>
                        <th class="center" style="width:26px;">No</th>
                        <th style="width:26%;">Equipment</th>
                        <th style="width:14%;">Area</th>
                        <th style="width:22%;">Item Pemeriksaan</th>
                        <th class="center" style="width:8%;">As Found</th>
                        <th class="center" style="width:8%;">As Left</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @php $counter = 0; @endphp
                    @foreach($items->sortBy([['equipment.code', 'asc'], ['checklistItem.sort_order', 'asc']]) as $item)
                        @php
                            $equipment = $item->equipment;
                            $counter++;
                        @endphp
                        <tr>
                            <td class="center">{{ $counter }}</td>
                            <td>{{ $equipment?->code ?? '-' }}@if($equipment?->description) <span style="color:#6b7280;">({{ $equipment->description }})</span>@endif</td>
                            <td>{{ $equipment?->area?->name ?? '-' }}</td>
                            <td>{{ $item->checklistItem?->name ?? '-' }}</td>
                            <td class="center">{{ $item->as_found ?? '-' }}</td>
                            <td class="center">{{ $item->as_left ?? '-' }}</td>
                            <td>{{ $item->note ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="notes">
                <div class="notes-label">Catatan:</div>
                <div class="notes-line"></div>
                <div class="notes-line"></div>
            </div>

            @php
                $members = ($reguUsers[$reguName] ?? collect())->take(2);
            @endphp
            <table class="sign-table">
                <tr>
                    @foreach($members as $member)
                        <td>
                            <div style="font-size:8px; color:#6b7280;">Pelaksana</div>
                            <div class="sign-line"></div>
                            <div>{{ $member->name }}</div>
                        </td>
                    @endforeach
                    @for($i = $members->count(); $i < 2; $i++)
                        <td>
                            <div style="font-size:8px; color:#6b7280;">Pelaksana</div>
                            <div class="sign-line"></div>
                            <div>&nbsp;</div>
                        </td>
                    @endfor
                    <td>
                        <div style="font-size:8px; color:#6b7280;">Spv. HSSE</div>
                        <div class="sign-line"></div>
                        <div>{{ $spvUser?->name ?? '' }}</div>
                    </td>
                </tr>
                <tr>
                    <td colspan="3" style="padding-top: 18px;">
                        <div style="width: 34%; margin: 0 auto;">
                            <div style="font-size:8px; color:#6b7280;">Fuel Terminal Manager</div>
                            <div class="sign-line"></div>
                            <div>{{ $ftmUser?->name ?? '' }}</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    @empty
        <p class="empty">Belum ada item checklist pada inspection ini.</p>
    @endforelse

    <div class="footer">
        Dicetak otomatis oleh sistem RUMAT &mdash; {{ now()->format('d M Y H:i') }}
    </div>
</body>
</html>
