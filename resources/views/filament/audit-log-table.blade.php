@php($rows = $log->diffRows())

@if ($rows === [])
    <p class="fi-in-placeholder text-sm text-gray-500 dark:text-gray-400">
        Tidak ada detail atribut untuk aktivitas ini.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="fi-ta-table">
            <thead>
                <tr>
                    <th class="fi-ta-header-cell">Field</th>
                    <th class="fi-ta-header-cell">Sebelum</th>
                    <th class="fi-ta-header-cell">Sesudah</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                @foreach ($rows as $row)
                    <tr class="fi-ta-row">
                        <td class="px-3 py-2 text-sm font-medium text-gray-950 dark:text-white">
                            {{ $row['field'] }}
                        </td>
                        <td class="break-all px-3 py-2 text-sm text-gray-500 dark:text-gray-400">
                            {{ $row['old'] !== '' ? $row['old'] : '-' }}
                        </td>
                        <td class="break-all px-3 py-2 text-sm text-gray-950 dark:text-white">
                            {{ $row['new'] !== '' ? $row['new'] : '-' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
