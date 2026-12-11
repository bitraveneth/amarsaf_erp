@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">
                    {{ $agent->name }}
                </h1>
                @if($agent->code)
                    <span class="inline-flex items-center rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700 dark:bg-brand-500/20 dark:text-brand-400">
                        Code: {{ $agent->code }}
                    </span>
                @endif
                @if($agent->is_active)
                    <span class="inline-flex items-center gap-1 rounded-full bg-success-100 px-3 py-1 text-xs font-medium text-success-700 dark:bg-success-500/20 dark:text-success-400">
                        <svg class="h-1.5 w-1.5 fill-current" viewBox="0 0 6 6">
                            <circle cx="3" cy="3" r="3" />
                        </svg>
                        Active
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-error-100 px-3 py-1 text-xs font-medium text-error-700 dark:bg-error-500/20 dark:text-error-400">
                        <svg class="h-1.5 w-1.5 fill-current" viewBox="0 0 6 6">
                            <circle cx="3" cy="3" r="3" />
                        </svg>
                        Suspended
                    </span>
                @endif
            </div>
            <div class="mt-2 flex items-center gap-2">
                <div class="flex items-center gap-1 text-sm text-gray-600 dark:text-gray-400">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>
                        {{ $agent->categoryLabel() }}
                        @if($agent->special_code) · {{ $agent->special_code }} @endif
                        @if($agent->area) · {{ $agent->area }} @endif
                        @if($agent->zone) · {{ $agent->zone }} @endif
                    </span>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                <span>Created {{ \Carbon\Carbon::parse($agent->created_at)->format('d M Y') }}</span>
                <span class="inline-flex h-1 w-1 rounded-full bg-gray-300 dark:bg-gray-700"></span>
                <span>Updated {{ \Carbon\Carbon::parse($agent->updated_at)->diffForHumans() }}</span>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.agents.show', ['agent' => $agent, 'tab' => 'commission']) }}"
               class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/50">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Commission
            </a>
            <a href="{{ route('admin.agents.edit', $agent) }}" 
               class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Edit Agent
            </a>
            <a href="{{ route('admin.agents.index') }}" 
               class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Agents
            </a>
        </div>
    </div>

    <nav class="flex gap-6 border-b border-gray-200 dark:border-gray-800">
        <a href="{{ route('admin.agents.show', $agent) }}"
           class="-mb-px border-b-2 pb-3 text-sm font-medium transition-colors {{ $tab === 'profile' ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' }}">
            Profile
        </a>
        <a href="{{ route('admin.agents.show', ['agent' => $agent, 'tab' => 'commission']) }}"
           class="-mb-px border-b-2 pb-3 text-sm font-medium transition-colors {{ $tab === 'commission' ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' }}">
            Commission &amp; credit
        </a>
    </nav>

    @if(session('status'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-800 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">
            {{ session('status') }}
        </div>
    @endif

    @if($tab === 'commission')
        @include('admin.agents.partials.commercial_summary')
    @else
    <!-- Profile Content -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Main Content - Left Column (2/3 width) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Contact Section -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-500/10">
                            <svg class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Contact Information</h3>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Email</p>
                            @if($agent->email)
                                <a href="mailto:{{ $agent->email }}" class="mt-1 text-sm text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">
                                    {{ $agent->email }}
                                </a>
                            @else
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">—</p>
                            @endif
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Phone</p>
                            @if($agent->phone)
                                <a href="tel:{{ $agent->phone }}" class="mt-1 text-sm text-gray-900 dark:text-white">
                                    {{ $agent->phone }}
                                </a>
                            @else
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">—</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Location Section -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-500/10">
                            <svg class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Location & Territory</h3>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Category</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $agent->categoryLabel() }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Agent number</p>
                            <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $agent->special_code ?: '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Area</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $agent->area ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Zone</p>
                            <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $agent->zone ?? '—' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Financial & KYC Section -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-500/10">
                            <svg class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Financial & KYC</h3>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Credit Limit</p>
                            <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">
                                BDT {{ number_format($agent->credit_limit ?? 0, 2) }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Withholding Tax Rate</p>
                            @if($agent->withholding_rate)
                                <span class="mt-1 inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                    {{ number_format($agent->withholding_rate, 2) }}%
                                </span>
                            @else
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">—</p>
                            @endif
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Parent Agent</p>
                            @if($agent->parent)
                                <div class="mt-1 flex items-center gap-2">
                                    <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                                        <span class="text-xs font-medium text-brand-700 dark:text-brand-400">
                                            {{ substr($agent->parent->name, 0, 1) }}
                                        </span>
                                    </div>
                                    <span class="text-sm text-gray-900 dark:text-white">{{ $agent->parent->name }}</span>
                                </div>
                            @else
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">—</p>
                            @endif
                        </div>
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Status</p>
                            @if($agent->is_active)
                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-success-100 px-2.5 py-0.5 text-xs font-medium text-success-700 dark:bg-success-500/20 dark:text-success-400">
                                    <svg class="h-1.5 w-1.5 fill-current" viewBox="0 0 6 6">
                                        <circle cx="3" cy="3" r="3" />
                                    </svg>
                                    Active
                                </span>
                            @else
                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-error-100 px-2.5 py-0.5 text-xs font-medium text-error-700 dark:bg-error-500/20 dark:text-error-400">
                                    <svg class="h-1.5 w-1.5 fill-current" viewBox="0 0 6 6">
                                        <circle cx="3" cy="3" r="3" />
                                    </svg>
                                    Suspended
                                </span>
                            @endif
                        </div>
                        
                        @php $bank = $agent->bankForm(); @endphp
                        <div class="sm:col-span-2">
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Bank account</p>
                            @if($agent->bank_details)
                                <dl class="mt-2 grid gap-3 rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-800/50 sm:grid-cols-2">
                                    <div>
                                        <dt class="text-xs text-gray-500">Account name</dt>
                                        <dd class="text-gray-900 dark:text-white">{{ $bank['account_name'] ?: '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Account number</dt>
                                        <dd class="text-gray-900 dark:text-white">{{ $bank['account_number'] ?: '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Bank</dt>
                                        <dd class="text-gray-900 dark:text-white">{{ $bank['bank_name'] ?: '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Branch</dt>
                                        <dd class="text-gray-900 dark:text-white">{{ $bank['branch'] ?: '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-gray-500">Routing number</dt>
                                        <dd class="text-gray-900 dark:text-white">{{ $bank['routing'] ?: '—' }}</dd>
                                    </div>
                                    @if(filled($bank['notes']))
                                        <div class="sm:col-span-2">
                                            <dt class="text-xs text-gray-500">Note</dt>
                                            <dd class="whitespace-pre-line text-gray-900 dark:text-white">{{ $bank['notes'] }}</dd>
                                        </div>
                                    @endif
                                </dl>
                            @else
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">—</p>
                            @endif
                        </div>
                        
                        <!-- KYC Documents -->
                        <div class="sm:col-span-2">
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">KYC Documents</p>
                            @if(empty($kycDocuments))
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">—</p>
                            @else
                                <div class="mt-2 space-y-2">
                                    @foreach($kycDocuments as $doc)
                                        <div class="flex flex-col gap-1 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800/50 sm:flex-row sm:items-center sm:justify-between">
                                            <div>
                                                <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700 dark:bg-brand-500/20 dark:text-brand-400">
                                                    {{ $doc['type_name'] }}
                                                </span>
                                                @if(! empty($doc['size']))
                                                    <span class="ml-2 text-xs text-gray-500 dark:text-gray-400">{{ \App\Support\AgentKycDocuments::formatBytes($doc['size']) }}</span>
                                                @endif
                                            </div>
                                            @if(! empty($doc['path']))
                                                <a href="{{ asset('storage/'.$doc['path']) }}" target="_blank"
                                                   class="inline-flex items-center gap-1 text-sm text-brand-600 hover:text-brand-700 dark:text-brand-400">
                                                    {{ $doc['original_name'] ?? basename($doc['path']) }}
                                                </a>
                                            @else
                                                <span class="text-sm text-gray-600 dark:text-gray-400">No file attached</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar - Right Column (1/3 width) -->
        <div class="space-y-6">
            <!-- Account Snapshot Card -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-500/10">
                            <svg class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Account Snapshot</h3>
                    </div>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Credit Limit</span>
                            <span class="text-sm font-semibold text-gray-900 dark:text-white">BDT {{ number_format($agent->credit_limit ?? 0, 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Status</span>
                            @if($agent->is_active)
                                <span class="inline-flex items-center gap-1 rounded-full bg-success-100 px-2.5 py-0.5 text-xs font-medium text-success-700 dark:bg-success-500/20 dark:text-success-400">
                                    Active
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-error-100 px-2.5 py-0.5 text-xs font-medium text-error-700 dark:bg-error-500/20 dark:text-error-400">
                                    Suspended
                                </span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Advance balance</span>
                            <span class="text-sm font-semibold text-gray-900 dark:text-white">BDT {{ number_format($credit['open_advance'] ?? 0, 0) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Commission</span>
                            <a href="{{ route('admin.agents.show', ['agent' => $agent, 'tab' => 'commission']) }}"
                               class="text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300">
                                {{ $commercial['commission_label'] ?? 'Not set' }}
                            </a>
                        </div>
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-800">
                            <a href="{{ route('admin.agents.ledger.show', $agent) }}" 
                               class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                                View Ledger
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Links Card -->
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-500/10">
                            <svg class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Quick Links</h3>
                    </div>
                </div>
                <div class="p-6">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                        Jump into detailed views for this agent.
                    </p>
                    <div class="space-y-2">
                        <a href="{{ route('admin.agents.show', ['agent' => $agent, 'tab' => 'commission']) }}"
                           class="flex w-full items-center justify-between rounded-lg border border-brand-200 bg-brand-50 px-4 py-2.5 text-sm font-medium text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300 dark:hover:bg-brand-500/15">
                            <span>Commission &amp; credit</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                        <a href="{{ route('admin.agents.pricing.edit', $agent) }}"
                           class="flex w-full items-center justify-between rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-300 dark:hover:bg-gray-800">
                            <span>Commercial terms (prices &amp; rules)</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                        
                        @if(Route::has('admin.agents.ledger.show'))
                        <a href="{{ route('admin.agents.ledger.show', $agent) }}" 
                           class="flex w-full items-center justify-between rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-300 dark:hover:bg-gray-800">
                            <span>Ledger</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                        @endif
                        
                        @if(Route::has('admin.gifts.index'))
                        <a href="{{ route('admin.gifts.index', ['agent_id' => $agent->id]) }}" 
                           class="flex w-full items-center justify-between rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-300 dark:hover:bg-gray-800">
                            <span>Customer Gifts</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                        @endif
                        
                        @if(Route::has('admin.orders.index'))
                        <a href="{{ route('admin.orders.index', ['agent_id' => $agent->id]) }}" 
                           class="flex w-full items-center justify-between rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800/50 dark:text-gray-300 dark:hover:bg-gray-800">
                            <span>Orders (Filtered)</span>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Agent Stats Card (Optional) -->
            @if(isset($agent->orders_count) || isset($agent->total_sales))
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-500/10">
                            <svg class="h-4 w-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Performance</h3>
                    </div>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @if(isset($agent->orders_count))
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Total Orders</span>
                            <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $agent->orders_count }}</span>
                        </div>
                        @endif
                        @if(isset($agent->total_sales))
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Total Sales</span>
                            <span class="text-sm font-semibold text-gray-900 dark:text-white">BDT {{ number_format($agent->total_sales, 2) }}</span>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection