@php
    $rows = $log->diffRows();
@endphp

<div class="space-y-4 text-sm">
    <div class="flex flex-wrap gap-x-6 gap-y-1 text-gray-500">
        <span>{{ $log->eventLabel() }}</span>
        <span>{{ $log->created_at?->format('d M Y H:i') }}</span>
        <span>Oleh: {{ $log->user_name ?: 'Sistem' }}</span>
        @if ($log->ip_address)
            <span>IP: {{ $log->ip_address }}</span>
        @endif
    </div>

    @if ($rows === [])
        <p class="text-gray-500">Tidak ada detail atribut untuk aktivitas ini.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-gray-200 dark:divide-white/10">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                        <th class="py-2 pr-4">Field</th>
                        <th class="py-2 pr-4">Sebelum</th>
                        <th class="py-2">Sesudah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($rows as $row)
                        <tr class="align-top">
                            <td class="py-2 pr-4 font-medium">{{ $row['field'] }}</td>
                            <td class="py-2 pr-4 break-all text-gray-500">{{ $row['old'] !== '' ? $row['old'] : '-' }}</td>
                            <td class="py-2 break-all">{{ $row['new'] !== '' ? $row['new'] : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
