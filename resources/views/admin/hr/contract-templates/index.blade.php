@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-admin.page-header
        title="Contract templates"
        subtitle="The wording of the paperless employment contract, in English and Bangla. A contract prints the template it uses. Change the template and those papers change. Names, dates, and pay still come from each contract."
        eyebrow="HR & Employee"
        icon="default"
    >
        <x-slot:actions>
            <a href="{{ route('admin.contract-templates.create') }}" class="erp-btn-primary">New template</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ session('error') }}</div>
    @endif

    <section class="erp-table-card">
        <div class="erp-table-wrap">
            <table class="erp-table w-full">
                <thead>
                    <tr>
                        <th>Template</th>
                        <th class="is-right">Used</th>
                        <th class="is-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($templates as $template)
                        @php $used = $template->usageCount(); @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $template->name }}</p>
                                @if($template->is_default)
                                    <p class="mt-1 text-xs text-gray-500">Default for a new contract</p>
                                @endif
                            </td>
                            <td class="is-right px-4 py-3 text-sm font-semibold tabular-nums">{{ number_format($used) }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.contract-templates.edit', $template) }}" class="erp-btn-action">Edit</a>
                                    <button type="submit" form="template-delete-{{ $template->id }}" class="erp-btn-action-danger" @disabled($used > 0)>Delete</button>
                                </div>
                                <form id="template-delete-{{ $template->id }}" method="POST" action="{{ route('admin.contract-templates.destroy', $template) }}" class="hidden">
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
</div>
@endsection
