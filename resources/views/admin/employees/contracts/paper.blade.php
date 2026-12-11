@php
    $forPdf = false;
    $title = $lang === 'bn' ? 'চাকরির চুক্তি' : 'Employment contract';
    $generatedLabel = now()->timezone('Asia/Dhaka')->format('d M Y, h:i A');
    $payload = ['subtitle' => null, 'copy_count' => 1];
    $iconUri = function (string $name): ?string {
        $path = public_path('images/brand/icon-'.$name.'.png');

        return is_file($path) ? asset('images/brand/icon-'.$name.'.png') : null;
    };
    $contactLines = [];
    foreach ([
        'phone' => $company['phone'] ?? null,
        'email' => $company['email'] ?? null,
        'pin' => $company['address'] ?? null,
    ] as $icon => $text) {
        if (is_string($text) && trim($text) !== '') {
            $contactLines[] = ['icon' => $iconUri($icon), 'text' => trim($text)];
        }
    }
    $fullMark = public_path('images/brand/saf-logo-full-purple.png');
    $usingDefaultLogo = ! empty($company['logo_path'])
        && is_file($fullMark)
        && realpath((string) $company['logo_path']) === realpath(public_path('images/brand/saf-logo.png'));
    $logoSrc = $usingDefaultLogo
        ? asset('images/brand/saf-logo-full-purple.png')
        : ($company['logo_url'] ?? null);
    $employee = $contract->employee;
    $blocks = \App\Models\ContractTemplate::documentBlocks($body);
    $labels = $lang === 'bn'
        ? ['employee' => 'কর্মচারী', 'code' => 'কোড', 'post' => 'পদ', 'reference' => 'চুক্তি নম্বর', 'period' => 'মেয়াদ', 'schedule' => 'সময়সূচি', 'pay' => 'মাসিক বিল', 'company' => 'কোম্পানির পক্ষে', 'signed' => 'কর্মচারী', 'unset' => 'নির্ধারিত নয়']
        : ['employee' => 'Employee', 'code' => 'Code', 'post' => 'Post', 'reference' => 'Contract number', 'period' => 'Period', 'schedule' => 'Schedule', 'pay' => 'Monthly bill', 'company' => 'For the Company', 'signed' => 'Employee', 'unset' => 'Not set'];
    $paperUrl = route('admin.contracts.paper', $contract);
    $schedule = trim((string) $contract->working_schedule);
    $paperBrand = \App\Helpers\SystemSettings::sanitizeHexColor($company['primary'] ?? null) ?? '#5F4BFF';
@endphp
<!DOCTYPE html>
<html lang="{{ $lang === 'bn' ? 'bn' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $contract->reference }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Noto+Sans+Bengali:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/document-print.css') }}?v={{ @filemtime(public_path('css/document-print.css')) ?: 1 }}">
    @include('documents.partials.styles', compact('company'))
    @include('documents.invoice.styles')
    <style>
        :root { --color-brand-500: {{ $paperBrand }}; }
        .ct-sheet {
            font-family: Inter, "Noto Sans Bengali", "Bangla MN", "Nirmala UI", sans-serif;
        }
        .ct-sheet .inv-title { font-size: 34px; line-height: 1.02; letter-spacing: 0; }
        .ct-intro { margin-top: 16px; }
        .ct-intro .inv-meta { width: auto; margin-top: 20px; margin-left: auto; }
        .ct-intro .inv-meta .lbl { width: auto; padding-right: 18px; white-space: nowrap; }
        .ct-intro .inv-meta .val { white-space: nowrap; }
        .ct-body { margin-top: 18px; }
        .ct-prose, .ct-close {
            margin: 0 0 14px;
            font-size: 13px;
            line-height: 1.65;
            color: #1f2937;
            text-align: justify;
        }
        .ct-close { margin-top: 18px; text-align: center; }
        .ct-clause { display: table; width: 100%; margin: 0 0 12px; }
        .ct-num {
            display: table-cell;
            width: 28px;
            padding-top: 1px;
            font-size: 13px;
            font-weight: 700;
            color: var(--color-brand-500, #5F4BFF);
            vertical-align: top;
        }
        .ct-main { display: table-cell; vertical-align: top; }
        .ct-clause-title {
            margin: 0 0 3px;
            font-size: 13px;
            font-weight: 700;
            color: #111827;
        }
        .ct-main .ct-prose { margin-bottom: 8px; }
        .ct-rows { width: 100%; margin: 4px 0 8px; border-collapse: collapse; }
        .ct-rows td {
            padding: 6px 10px;
            border-bottom: 1px solid #eadff8;
            font-size: 13px;
            vertical-align: middle;
        }
        .ct-rows td.lbl { color: #4b5563; text-align: left; }
        .ct-rows td.val { width: 34%; color: #111827; font-weight: 700; text-align: right; white-space: nowrap; }
        .ct-rows tr:nth-child(odd) td { background: #f6f0ff; }
        .ct-rows tr.ct-total td { background: var(--color-brand-500, #5F4BFF); color: #ffffff; font-weight: 700; }
        .ct-signs { width: 100%; margin-top: 28px; border-collapse: collapse; page-break-inside: avoid; }
        .ct-signs td { width: 50%; padding: 0 28px; text-align: center; vertical-align: bottom; }
        .ct-sign-line { height: 46px; margin: 0 8px; border-bottom: 1px solid #111827; }
        .ct-sign-role {
            padding-top: 8px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #6b7280;
        }
        .ct-sign-who { margin-top: 2px; font-size: 13px; font-weight: 700; color: #111827; }
        .ct-sign-meta { margin-top: 2px; font-size: 11px; color: #6b7280; }
    </style>
</head>
<body class="doc-preview-body">
    <div class="doc-toolbar print-hidden">
        <div class="doc-toolbar-inner">
            <div>
                <div class="doc-toolbar-title">{{ $title }}</div>
                <div class="doc-toolbar-subtitle">{{ $contract->reference }} · {{ $template?->name }}</div>
            </div>
            <div class="doc-toolbar-actions">
                <a href="{{ route('admin.contracts.show', $contract) }}" class="doc-btn doc-btn-secondary">{{ $lang === 'bn' ? 'ফিরে যান' : 'Back' }}</a>
                <a href="{{ $paperUrl }}?lang=en" class="doc-btn doc-btn-secondary">English</a>
                <a href="{{ $paperUrl }}?lang=bn" class="doc-btn doc-btn-secondary">বাংলা</a>
                <button type="button" class="doc-btn doc-btn-primary" onclick="window.print()">{{ $lang === 'bn' ? 'ছাপান' : 'Print' }}</button>
            </div>
        </div>
    </div>

    <div class="doc-preview-page">
        <div class="inv ct-sheet">
            @include('documents.invoice.letterhead')

            <table class="inv-intro ct-intro">
                <tr>
                    <td style="width: 56%;">
                        <div class="inv-kicker">{{ $labels['employee'] }}</div>
                        <div class="inv-bill-name">{{ $employee?->name ?? '—' }}</div>
                        <table class="inv-bill">
                            <tr>
                                <td class="lbl">{{ $labels['code'] }}</td>
                                <td>{{ $employee?->employee_code ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">{{ $labels['post'] }}</td>
                                <td>{{ $employee?->job_position ?: '—' }}@if($employee?->department) · {{ $employee->department }}@endif</td>
                            </tr>
                        </table>
                    </td>
                    <td style="width: 44%;">
                        <table class="inv-meta">
                            <tr>
                                <td class="lbl">{{ $labels['reference'] }}</td>
                                <td class="val">{{ $contract->reference }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">{{ $labels['period'] }}</td>
                                <td class="val">{{ $contract->start_date?->format('d M Y') }} – {{ $contract->end_date?->format('d M Y') ?? ($lang === 'bn' ? 'মেয়াদ উন্মুক্ত' : 'Open-ended') }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">{{ $labels['schedule'] }}</td>
                                <td class="val">{{ $schedule !== '' ? $schedule : $labels['unset'] }}</td>
                            </tr>
                            <tr>
                                <td class="lbl">{{ $labels['pay'] }}</td>
                                <td class="val">BDT {{ number_format($contract->monthlyBill(), 2) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <div class="ct-body">
                @foreach($blocks as $block)
                    @if($block['type'] === 'clause')
                        <div class="ct-clause">
                            <div class="ct-num">{{ $block['number'] }}</div>
                            <div class="ct-main">
                                <div class="ct-clause-title">{{ $block['title'] }}</div>
                                @foreach($block['parts'] as $part)
                                    @if($part['type'] === 'table')
                                        @include('admin.employees.contracts.partials.paper-rows', ['rows' => $part['rows']])
                                    @else
                                        <p class="ct-prose">{{ $part['text'] }}</p>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @elseif($block['type'] === 'table')
                        @include('admin.employees.contracts.partials.paper-rows', ['rows' => $block['rows']])
                    @else
                        <p class="{{ $block['type'] === 'close' ? 'ct-close' : 'ct-prose' }}">{{ $block['text'] }}</p>
                    @endif
                @endforeach
            </div>

            <table class="ct-signs">
                <tr>
                    <td>
                        <div class="ct-sign-line"></div>
                        <div class="ct-sign-role">{{ $labels['company'] }}</div>
                        <div class="ct-sign-who">{{ $company['legal_name'] ?? '' }}</div>
                    </td>
                    <td>
                        <div class="ct-sign-line"></div>
                        <div class="ct-sign-role">{{ $labels['signed'] }}</div>
                        <div class="ct-sign-who">{{ $employee?->name }}</div>
                        <div class="ct-sign-meta">{{ $employee?->employee_code }} · {{ $contract->reference }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
