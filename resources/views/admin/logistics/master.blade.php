@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <x-admin.page-header
        title="Logistics master"
        subtitle="Districts, the areas under them, and delivery statuses. Any truck can run any route. Vehicles stay in the vehicle registry."
        eyebrow="Logistics & Delivery"
        icon="default"
    />

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <section class="erp-table-card">
        <div class="erp-table-card-header">
            <h2 class="erp-h3">Districts</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">The wider place, such as Dhaka North. Areas sit under a district. A district that already has an area or a route cannot be deleted. Renaming it updates the routes that use it.</p>
        </div>
        <form method="POST" action="{{ route('admin.logistics-master.store') }}" class="flex gap-2 border-b border-gray-100 px-4 py-4 dark:border-gray-800">
            @csrf
            <input type="hidden" name="kind" value="district">
            <input name="name" required class="erp-input w-full" placeholder="e.g. Gazipur">
            <button type="submit" class="erp-btn-primary erp-btn--sm shrink-0">Add</button>
        </form>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($districts as $row)
                @php $used = $row->usageCount(); @endphp
                <article class="grid gap-4 px-4 py-4 lg:grid-cols-[1fr_auto] lg:items-center" x-data="{ editing: false }">
                    <form id="district-{{ $row->id }}" method="POST" action="{{ route('admin.logistics-master.update', $row) }}" class="hidden">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="kind" value="district">
                    </form>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-show="!editing">{{ $row->name }}</p>
                        <input form="district-{{ $row->id }}" x-show="editing" x-cloak name="name" value="{{ $row->name }}" required class="erp-input w-full">
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
                        <p class="text-sm tabular-nums text-gray-500">{{ number_format($used) }} in use</p>
                        <div class="flex gap-2">
                            <button type="button" class="erp-btn-action" x-show="!editing" @click="editing = true">Edit</button>
                            <button type="submit" form="district-{{ $row->id }}" class="erp-btn-action" x-show="editing" x-cloak>Save</button>
                            <button type="button" class="erp-btn-action" x-show="editing" x-cloak @click="editing = false; document.getElementById('district-{{ $row->id }}').reset()">Cancel</button>
                            <button type="submit" form="district-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled($used > 0)>Delete</button>
                        </div>
                    </div>
                    <form id="district-delete-{{ $row->id }}" method="POST" action="{{ route('admin.logistics-master.destroy', $row) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                </article>
            @empty
                <p class="px-4 py-8 text-center text-sm text-gray-500">None yet.</p>
            @endforelse
        </div>
    </section>

    <section class="erp-table-card">
        <div class="erp-table-card-header">
            <h2 class="erp-h3">Areas</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Choose the district first, then the area, such as Gulshan under Dhaka North. An area already used on a route cannot be deleted.</p>
        </div>
        <form method="POST" action="{{ route('admin.logistics-master.store') }}" class="grid gap-3 border-b border-gray-100 px-4 py-4 dark:border-gray-800 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            @csrf
            <input type="hidden" name="kind" value="area">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="area_district">District</label>
                <select id="area_district" name="parent_id" required class="erp-input w-full">
                    <option value="">Select district</option>
                    @foreach($districts as $district)
                        <option value="{{ $district->id }}">{{ $district->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="area_name">New area</label>
                <input id="area_name" name="name" required class="erp-input w-full" placeholder="e.g. Gulshan">
            </div>
            <button type="submit" class="erp-btn-primary">Add</button>
        </form>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($areas as $row)
                @php $used = $row->usageCount(); @endphp
                <article class="grid gap-4 px-4 py-4 lg:grid-cols-[1fr_1fr_auto] lg:items-center" x-data="{ editing: false }">
                    <form id="area-{{ $row->id }}" method="POST" action="{{ route('admin.logistics-master.update', $row) }}" class="hidden">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="kind" value="area">
                    </form>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-show="!editing">{{ $row->name }}</p>
                        <input form="area-{{ $row->id }}" x-show="editing" x-cloak name="name" value="{{ $row->name }}" required class="erp-input w-full">
                    </div>
                    <div>
                        <p class="text-sm text-gray-600 dark:text-gray-300" x-show="!editing">{{ $row->parent?->name ?? '—' }}</p>
                        <select form="area-{{ $row->id }}" x-show="editing" x-cloak name="parent_id" required class="erp-input w-full">
                            @foreach($districts as $district)
                                <option value="{{ $district->id }}" @selected($row->parent_id === $district->id)>{{ $district->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
                        <p class="text-sm tabular-nums text-gray-500">{{ number_format($used) }} {{ $used === 1 ? 'route' : 'routes' }}</p>
                        <div class="flex gap-2">
                            <button type="button" class="erp-btn-action" x-show="!editing" @click="editing = true">Edit</button>
                            <button type="submit" form="area-{{ $row->id }}" class="erp-btn-action" x-show="editing" x-cloak>Save</button>
                            <button type="button" class="erp-btn-action" x-show="editing" x-cloak @click="editing = false; document.getElementById('area-{{ $row->id }}').reset()">Cancel</button>
                            <button type="submit" form="area-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled($used > 0)>Delete</button>
                        </div>
                    </div>
                    <form id="area-delete-{{ $row->id }}" method="POST" action="{{ route('admin.logistics-master.destroy', $row) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                </article>
            @empty
                <p class="px-4 py-8 text-center text-sm text-gray-500">None yet.</p>
            @endforelse
        </div>
    </section>

    <section class="erp-table-card">
        <div class="erp-table-card-header">
            <h2 class="erp-h3">Delivery statuses</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Scheduled, in transit, delivered, and exception stay, because the warehouse uses them. A new status picks one of those jobs. On the road marks the order dispatched. Delivered records the proof of delivery and the stock as sold.</p>
        </div>
        <form method="POST" action="{{ route('admin.logistics-master.store') }}" class="grid gap-3 border-b border-gray-100 px-4 py-4 dark:border-gray-800 sm:grid-cols-[1fr_16rem_auto] sm:items-end">
            @csrf
            <input type="hidden" name="kind" value="status">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="status_name">New status</label>
                <input id="status_name" name="name" required class="erp-input w-full" placeholder="e.g. Held at gate">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="status_behavior">What it does</label>
                <select id="status_behavior" name="behavior" required class="erp-input w-full">
                    @foreach($behaviors as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="erp-btn-primary">Add</button>
        </form>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @foreach($statuses as $row)
                @php $used = $row->usageCount(); @endphp
                <article class="grid gap-4 px-4 py-4 lg:grid-cols-[14rem_1fr_auto] lg:items-center" x-data="{ editing: false }">
                    <form id="status-{{ $row->id }}" method="POST" action="{{ route('admin.logistics-master.update', $row) }}" class="hidden">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="kind" value="status">
                    </form>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white" x-show="!editing">{{ $row->name }}</p>
                        <input form="status-{{ $row->id }}" x-show="editing" x-cloak name="name" value="{{ $row->name }}" required class="erp-input w-full">
                    </div>
                    <div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300" x-show="!editing">{{ $row->behaviorLabel() }}</span>
                        <select form="status-{{ $row->id }}" x-show="editing" x-cloak name="behavior" class="erp-input w-full" @disabled($row->is_locked)>
                            @foreach($behaviors as $value => $label)
                                <option value="{{ $value }}" @selected($row->behavior === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 lg:justify-end">
                        <p class="text-sm tabular-nums text-gray-500">{{ number_format($used) }} {{ $used === 1 ? 'delivery' : 'deliveries' }}</p>
                        <div class="flex gap-2">
                            <button type="button" class="erp-btn-action" x-show="!editing" @click="editing = true">Edit</button>
                            <button type="submit" form="status-{{ $row->id }}" class="erp-btn-action" x-show="editing" x-cloak>Save</button>
                            <button type="button" class="erp-btn-action" x-show="editing" x-cloak @click="editing = false; document.getElementById('status-{{ $row->id }}').reset()">Cancel</button>
                            <button type="submit" form="status-delete-{{ $row->id }}" class="erp-btn-action-danger" @disabled($row->is_locked || $used > 0)>Delete</button>
                        </div>
                    </div>
                    <form id="status-delete-{{ $row->id }}" method="POST" action="{{ route('admin.logistics-master.destroy', $row) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
