<section class="erp-table-card">
    <div class="erp-table-card-header">
        <h2 class="erp-h3">{{ $title }}</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $hint }}</p>
    </div>
    <form method="POST" action="{{ route('admin.crm-master.store') }}" class="flex gap-2 border-b border-gray-100 px-4 py-4 dark:border-gray-800">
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
                    <th class="is-right">Used</th>
                    <th class="is-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td class="px-4 py-3">
                            <input form="option-{{ $row->id }}" name="name" value="{{ $row->name }}" required class="erp-input w-full">
                            <input form="option-{{ $row->id }}" type="hidden" name="kind" value="{{ $kind }}">
                        </td>
                        <td class="is-right px-4 py-3 text-sm font-semibold tabular-nums">{{ number_format($row->usageCount()) }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex justify-end gap-2">
                                <button form="option-{{ $row->id }}" type="submit" class="erp-btn-action">Save</button>
                                <button type="submit" form="option-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled($row->usageCount() > 0)>Delete</button>
                            </div>
                            <form id="option-{{ $row->id }}" method="POST" action="{{ route('admin.crm-master.update', $row) }}" class="hidden">
                                @csrf
                                @method('PATCH')
                            </form>
                            <form id="option-delete-{{ $row->id }}" method="POST" action="{{ route('admin.crm-master.destroy', $row) }}" class="hidden">
                                @csrf
                                @method('DELETE')
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">None yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
