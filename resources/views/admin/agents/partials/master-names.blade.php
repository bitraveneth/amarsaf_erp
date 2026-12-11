<section class="erp-table-card">
    <div class="erp-table-card-header">
        <h2 class="erp-h3">{{ $title }}</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $hint }}</p>
    </div>
    <form method="POST" action="{{ route('admin.agent-master.store') }}" class="flex gap-2 border-b border-gray-100 px-4 py-4 dark:border-gray-800">
        @csrf
        <input type="hidden" name="kind" value="{{ $kind }}">
        <input name="name" required class="erp-input w-full" placeholder="{{ $placeholder }}">
        <button type="submit" class="erp-btn-primary erp-btn--sm shrink-0">Add</button>
    </form>
    <div class="erp-table-wrap">
        <table class="erp-table w-full">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Code</th>
                    <th class="is-right">Used</th>
                    <th class="is-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    @php $used = $row->usageCount(); @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <input form="agent-option-{{ $row->id }}" name="name" value="{{ $row->name }}" required class="erp-input w-full">
                            <input form="agent-option-{{ $row->id }}" type="hidden" name="kind" value="{{ $kind }}">
                        </td>
                        <td class="px-4 py-3 text-sm font-medium tabular-nums text-gray-700 dark:text-gray-300">{{ $row->code }}</td>
                        <td class="is-right px-4 py-3 text-sm font-semibold tabular-nums">{{ number_format($used) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-2">
                                <button form="agent-option-{{ $row->id }}" type="submit" class="erp-btn-action">Save</button>
                                <button type="submit" form="agent-option-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled($used > 0)>Delete</button>
                            </div>
                            <form id="agent-option-{{ $row->id }}" method="POST" action="{{ route('admin.agent-master.update', $row) }}" class="hidden">
                                @csrf
                                @method('PATCH')
                            </form>
                            <form id="agent-option-delete-{{ $row->id }}" method="POST" action="{{ route('admin.agent-master.destroy', $row) }}" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">None yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
