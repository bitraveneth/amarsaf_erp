@foreach($rows as $row)
    @php
        $code = trim((string) ($row['code'] ?? ''));
        $isGroup = ! empty($row['is_subtotal']);
        $indent = 1 + (($row['level'] ?? 0) * 1.25);
    @endphp
    <tr class="{{ $isGroup ? 'font-semibold bg-gray-50/80 dark:bg-gray-800/40' : 'hover:bg-white dark:hover:bg-gray-800/50 transition-colors' }}">
        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300" style="padding-left: {{ $indent }}rem">
            <span class="inline-flex min-w-0 items-center gap-2">
                @if($code !== '')
                    <span class="shrink-0 rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $code }}</span>
                @endif
                <span class="min-w-0">{{ $row['name'] ?? '' }}</span>
            </span>
        </td>
        <td class="px-4 py-3 text-right text-sm font-medium tabular-nums text-gray-900 dark:text-white">{{ number_format($row['amount'] ?? 0, 2) }}</td>
    </tr>
@endforeach
