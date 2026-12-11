@extends('layouts.app')

@section('content')
@php
    $isEdit = $template->exists;
@endphp
<div class="space-y-6">
    <x-admin.page-header
        :title="$isEdit ? 'Edit contract template' : 'New contract template'"
        subtitle="Write the contract in English and Bangla. Placeholders are filled from the employee and the saved pay when the paper is opened."
        eyebrow="HR & Employee"
        icon="default"
    />

    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-sm text-error-700">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('admin.contract-templates.update', $template) : route('admin.contract-templates.store') }}" class="erp-table-card space-y-4 p-5">
        @csrf
        @if($isEdit)
            @method('PATCH')
        @endif
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500" for="name">Template name</label>
            <input id="name" name="name" required value="{{ old('name', $template->name) }}" class="erp-input w-full" placeholder="e.g. Standard employment contract">
        </div>
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $template->is_default))>
            Use this template when a new contract does not pick another one
        </label>
        <p class="text-xs text-gray-500">Placeholders: {{ implode(' ', \App\Models\ContractTemplate::placeholderHelp()) }}</p>
        <p class="text-xs text-gray-500">Start each clause as its own paragraph, such as "1. Appointment". A line with a bar, such as Basic salary | BDT &#123;&#123;basic_salary&#125;&#125;, prints as an aligned row. Name that total row Monthly bill or মাসিক বিল.</p>
        <div class="grid gap-4 xl:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="body_en">English</label>
                <textarea id="body_en" name="body_en" required rows="28" class="erp-input w-full font-mono text-sm">{{ old('body_en', $template->body_en) }}</textarea>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-500" for="body_bn">Bangla</label>
                <textarea id="body_bn" name="body_bn" required rows="28" class="erp-input w-full text-sm">{{ old('body_bn', $template->body_bn) }}</textarea>
            </div>
        </div>
        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.contract-templates.index') }}" class="erp-btn-secondary">Cancel</a>
            <button type="submit" class="erp-btn-primary">Save template</button>
        </div>
    </form>
</div>
@endsection
