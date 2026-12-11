<?php

namespace App\Models;

use App\Support\Documents\CompanyDocumentContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContractTemplate extends Model
{
    protected $fillable = [
        'name',
        'body_en',
        'body_bn',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function contracts(): HasMany
    {
        return $this->hasMany(EmployeeContract::class);
    }

    public function usageCount(): int
    {
        return $this->contracts()->count();
    }

    public function render(EmployeeContract $contract, string $locale): string
    {
        $body = $locale === 'bn' ? (string) $this->body_bn : (string) $this->body_en;
        if (trim($body) === '') {
            $body = $locale === 'bn' ? (string) $this->body_en : (string) $this->body_bn;
        }

        return strtr($body, self::placeholders($contract, $locale));
    }

    /**
     * Turn template text into aligned print blocks.
     * A paragraph that starts with "1. Title" is a clause.
     * A line containing " | " is one row of an aligned table.
     *
     * @return list<array<string, mixed>>
     */
    public static function documentBlocks(string $body): array
    {
        $body = str_replace(["\r\n", "\r"], "\n", trim($body));
        if ($body === '') {
            return [];
        }

        $blocks = [];
        foreach (preg_split("/\n\s*\n/", $body) ?: [] as $paragraph) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $paragraph)), fn ($line) => $line !== ''));
            if ($lines === []) {
                continue;
            }

            if (preg_match('/^((?:\d+|[০-৯]+)\.)\s+(.+)$/u', $lines[0], $match)) {
                $blocks[] = [
                    'type' => 'clause',
                    'number' => $match[1],
                    'title' => $match[2],
                    'parts' => self::clauseParts(array_slice($lines, 1)),
                ];
                continue;
            }

            if (self::everyLineIsRow($lines)) {
                $blocks[] = ['type' => 'table', 'rows' => self::pipeRows($lines)];
                continue;
            }

            $blocks[] = ['type' => 'prose', 'text' => implode(' ', $lines)];
        }

        $last = array_key_last($blocks);
        $hasClause = false;
        foreach ($blocks as $block) {
            if ($block['type'] === 'clause') {
                $hasClause = true;
                break;
            }
        }
        if ($hasClause && $last !== null && ($blocks[$last]['type'] ?? '') === 'prose' && mb_strlen($blocks[$last]['text']) <= 180) {
            $blocks[$last]['type'] = 'close';
        }

        return $blocks;
    }

    /**
     * @param  list<string>  $lines
     * @return list<array<string, mixed>>
     */
    private static function clauseParts(array $lines): array
    {
        $parts = [];
        $prose = [];
        $rows = [];

        $flushProse = function () use (&$parts, &$prose): void {
            if ($prose === []) {
                return;
            }
            $parts[] = ['type' => 'prose', 'text' => implode(' ', $prose)];
            $prose = [];
        };
        $flushRows = function () use (&$parts, &$rows): void {
            if ($rows === []) {
                return;
            }
            $parts[] = ['type' => 'table', 'rows' => $rows];
            $rows = [];
        };

        foreach ($lines as $line) {
            if (str_contains($line, ' | ')) {
                $flushProse();
                $rows[] = self::pipeRow($line);
                continue;
            }
            $flushRows();
            $prose[] = $line;
        }

        $flushProse();
        $flushRows();

        return $parts;
    }

    /**
     * @param  list<string>  $lines
     */
    private static function everyLineIsRow(array $lines): bool
    {
        foreach ($lines as $line) {
            if (! str_contains($line, ' | ')) {
                return false;
            }
        }

        return $lines !== [];
    }

    /**
     * @param  list<string>  $lines
     * @return list<array{label: string, value: string, total: bool}>
     */
    private static function pipeRows(array $lines): array
    {
        return array_map(fn (string $line) => self::pipeRow($line), $lines);
    }

    /**
     * @return array{label: string, value: string, total: bool}
     */
    private static function pipeRow(string $line): array
    {
        [$label, $value] = array_pad(explode(' | ', $line, 2), 2, '');
        $label = trim($label);
        $normalized = mb_strtolower($label);

        return [
            'label' => $label,
            'value' => trim($value),
            'total' => in_array($normalized, ['monthly bill', 'মাসিক বিল'], true),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function placeholders(EmployeeContract $contract, string $locale = 'en'): array
    {
        $employee = $contract->employee;
        $company = CompanyDocumentContext::letterhead();
        $openEnded = $locale === 'bn' ? 'মেয়াদ উন্মুক্ত' : 'Open-ended';
        $money = fn ($amount) => number_format((float) $amount, 2);

        return [
            '{{company_name}}' => $company['legal_name'],
            '{{employee_name}}' => $employee?->name ?: '—',
            '{{employee_code}}' => $employee?->employee_code ?: '—',
            '{{job_position}}' => $employee?->job_position ?: '—',
            '{{department}}' => $employee?->department ?: '—',
            '{{work_zone}}' => $employee?->work_zone ?: '—',
            '{{reference}}' => $contract->reference ?: '—',
            '{{start_date}}' => $contract->start_date?->format('d M Y') ?: '—',
            '{{end_date}}' => $contract->end_date?->format('d M Y') ?: $openEnded,
            '{{working_schedule}}' => $contract->working_schedule ?: '—',
            '{{gross_salary}}' => $money($contract->gross_salary),
            '{{basic_salary}}' => $money($contract->salary_amount),
            '{{house_allowance}}' => $money($contract->house_allowance),
            '{{medical_allowance}}' => $money($contract->medical_allowance),
            '{{travel_allowance}}' => $money($contract->travel_allowance),
            '{{dearness_allowance}}' => $money($contract->dearness_allowance),
            '{{monthly_bill}}' => $money($contract->monthlyBill()),
            '{{today}}' => now()->timezone('Asia/Dhaka')->format('d M Y'),
        ];
    }

    public static function placeholderHelp(): array
    {
        return [
            '{{company_name}}',
            '{{employee_name}}',
            '{{employee_code}}',
            '{{job_position}}',
            '{{department}}',
            '{{work_zone}}',
            '{{reference}}',
            '{{start_date}}',
            '{{end_date}}',
            '{{working_schedule}}',
            '{{gross_salary}}',
            '{{basic_salary}}',
            '{{house_allowance}}',
            '{{medical_allowance}}',
            '{{travel_allowance}}',
            '{{dearness_allowance}}',
            '{{monthly_bill}}',
            '{{today}}',
        ];
    }

    public static function defaultEnglish(): string
    {
        return <<<'TEXT'
This employment contract is the Company's paperless record. It is made on {{today}} between {{company_name}} ("the Company") and {{employee_name}} ("the Employee").

1. Appointment
The Company appoints the Employee as {{job_position}} in the {{department}} department. The employee code is {{employee_code}}. The usual place of work is {{work_zone}}.

2. Period
This contract starts on {{start_date}} and continues until {{end_date}}. Working hours follow the schedule shown on this paper.

3. Pay
The gross monthly salary is BDT {{gross_salary}}. Daily allowance is paid on top of that split. Yearly bonuses are paid separately and are not part of the monthly bill. Pay is made from the Company's bank or cash account after the month is approved.
Basic salary | BDT {{basic_salary}}
House allowance | BDT {{house_allowance}}
Medical allowance | BDT {{medical_allowance}}
Conveyance (TA) | BDT {{travel_allowance}}
Daily allowance (DA) | BDT {{dearness_allowance}}
Monthly bill | BDT {{monthly_bill}}

4. Duties
The Employee will do the work of the post, follow the Company's rules, and keep stock, sales, delivery, and accounts information confidential.

5. Leave
Leave follows the leave types kept in the Company's HR master. Leave is requested in Saf ERP and is taken after it is approved.

6. Ending the contract
Either side may end this contract by notice recorded in Saf ERP. The Company may end it at once for serious misconduct. On the last working day the Employee returns company equipment, and the Company pays the amount still due.

7. This record
This contract is stored in Saf ERP and may be printed. Changing this template changes the wording of every contract that uses it. The employee's name, dates, and amounts always come from the saved contract, number {{reference}}.

Signed for the Company and by the Employee.
TEXT;
    }

    public static function defaultBengali(): string
    {
        return <<<'TEXT'
এই চাকরির চুক্তি কোম্পানির কাগজবিহীন রেকর্ড। এটি {{today}} তারিখে {{company_name}} ("কোম্পানি") এবং {{employee_name}} ("কর্মচারী")-এর মধ্যে হয়েছে।

১. নিয়োগ
কোম্পানি কর্মচারীকে {{department}} বিভাগে {{job_position}} পদে নিয়োগ দিচ্ছে। কর্মচারী কোড {{employee_code}}। স্বাভাবিক কাজের জায়গা {{work_zone}}।

২. মেয়াদ
এই চুক্তি {{start_date}} থেকে শুরু হয়ে {{end_date}} পর্যন্ত চলবে। কাজের সময় এই কাগজে দেখানো সময়সূচি অনুসারে।

৩. বেতন
মাসিক মোট বেতন {{gross_salary}} টাকা। দৈনিক ভাতা এই ভাগের ওপর আলাদা। বার্ষিক বোনাস আলাদা দেওয়া হয় এবং মাসিক বিলের অংশ নয়। মাস অনুমোদনের পর কোম্পানির ব্যাংক বা নগদ হিসাব থেকে বেতন দেওয়া হয়।
মূল বেতন | {{basic_salary}} টাকা
বাড়ি ভাড়া ভাতা | {{house_allowance}} টাকা
চিকিৎসা ভাতা | {{medical_allowance}} টাকা
যাতায়াত ভাতা (TA) | {{travel_allowance}} টাকা
দৈনিক ভাতা (DA) | {{dearness_allowance}} টাকা
মাসিক বিল | {{monthly_bill}} টাকা

৪. দায়িত্ব
কর্মচারী পদের কাজ করবেন, কোম্পানির নিয়ম মানবেন, এবং মজুদ, বিক্রয়, ডেলিভারি ও হিসাবের তথ্য গোপন রাখবেন।

৫. ছুটি
ছুটি কোম্পানির এইচআর মাস্টারে রাখা ছুটির ধরন অনুসারে। ছুটি Saf ERP-তে আবেদন করতে হয় এবং অনুমোদনের পর নেওয়া হয়।

৬. চুক্তি শেষ
যেকোনো পক্ষ Saf ERP-তে নোটিশ রেখে এই চুক্তি শেষ করতে পারে। গুরুতর অসদাচরণে কোম্পানি সাথে সাথে চুক্তি শেষ করতে পারে। শেষ কাজের দিনে কর্মচারী কোম্পানির সরঞ্জাম ফিরিয়ে দেবেন, এবং কোম্পানি বকেয়া টাকা পরিশোধ করবে।

৭. এই রেকর্ড
এই চুক্তি Saf ERP-তে থাকে এবং ছাপানো যায়। এই টেমপ্লেট বদলালে যেসব চুক্তি এটি ব্যবহার করে সেগুলোর লেখাও বদলায়। কর্মচারীর নাম, তারিখ ও টাকার অঙ্ক সবসময় সংরক্ষিত চুক্তি থেকে আসে। চুক্তি নম্বর {{reference}}।

কোম্পানির পক্ষে এবং কর্মচারী স্বাক্ষর করবেন।
TEXT;
    }
}
