@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-admin.page-header title="Customer complaints" subtitle="Shops, products, and what still needs a reply.">
        <x-slot:actions>
            <a href="{{ route('admin.crm.index') }}" class="erp-btn-secondary">CRM</a>
            <a href="{{ route('admin.complaints.create') }}" class="erp-btn-primary">Log complaint</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</div>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <a href="{{ route('admin.complaints.index', ['status' => 'open']) }}" class="erp-form-card p-4">
            <p class="text-sm text-gray-500">Open</p>
            <p class="mt-1 text-2xl font-semibold">{{ number_format($openCount) }}</p>
        </a>
        <a href="{{ route('admin.complaints.index', ['status' => 'in_progress']) }}" class="erp-form-card p-4">
            <p class="text-sm text-gray-500">In progress</p>
            <p class="mt-1 text-2xl font-semibold">{{ number_format($progressCount) }}</p>
        </a>
        <a href="{{ route('admin.complaints.index', ['status' => 'resolved']) }}" class="erp-form-card p-4">
            <p class="text-sm text-gray-500">Resolved</p>
            <p class="mt-1 text-2xl font-semibold">{{ number_format($resolvedCount) }}</p>
        </a>
    </div>

    <div class="erp-table-card">
        <table class="erp-table w-full text-sm">
            <thead>
                <tr>
                    <th class="text-left">Opened</th>
                    <th class="text-left">Subject</th>
                    <th class="text-left">Shop</th>
                    <th class="text-left">Product</th>
                    <th class="text-left">Logged by</th>
                    <th class="text-left">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($complaints as $complaint)
                    <tr>
                        <td>{{ $complaint->opened_at?->format('d M Y') }}</td>
                        <td>
                            <div class="font-medium">{{ $complaint->subject }}</div>
                            @if($complaint->category)
                                <div class="mt-1 text-xs text-gray-500">{{ $complaint->category }}</div>
                            @endif
                            @if($complaint->details)
                                <div class="mt-1 max-w-md text-xs text-gray-500">{{ $complaint->details }}</div>
                            @endif
                        </td>
                        <td>{{ $complaint->agent?->name ?? '—' }}</td>
                        <td>{{ $complaint->product?->name ?? '—' }}</td>
                        <td>{{ $complaint->employee?->name ?? '—' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.complaints.update', $complaint) }}">
                                @csrf
                                @method('PATCH')
                                <select name="status" onchange="this.form.submit()"
                                        class="rounded-lg border border-gray-300 bg-white px-2 py-1.5 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    @foreach(\App\Models\CustomerComplaint::statuses() as $value => $label)
                                        <option value="{{ $value }}" @selected($complaint->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-gray-500">No complaints{{ $status ? ' in this status' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $complaints->links() }}</div>
    </div>
</div>
@endsection
