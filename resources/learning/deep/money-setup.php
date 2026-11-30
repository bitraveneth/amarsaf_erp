<?php

/**
 * Merged into Learning Hub "Money setup (go-live)" course.
 */
return [
    'audience' => [
        'en' => 'Owners and accounts officers standing up a fresh live company',
        'bn' => 'নতুন লাইভ কোম্পানি চালু করা মালিক ও অ্যাকাউন্টস অফিসার',
    ],
    'deep_sections' => [
        [
            'id' => 'order',
            'icon' => 'shield',
            'title' => [
                'en' => 'Do it in this order',
                'bn' => 'এই ক্রমে করুন',
            ],
            'type' => 'checklist',
            'items' => [
                ['en' => '**Foundation** — company, currency, open accounting period.', 'bn' => '**ভিত্তি** — কোম্পানি, মুদ্রা, খোলা অ্যাকাউন্টিং পিরিয়ড।'],
                ['en' => '**COA money homes** — every bank, cash, wallet as a postable leaf.', 'bn' => '**COA টাকার ঘর** — প্রতিটি ব্যাংক/নগদ/ওয়ালেট leaf।'],
                ['en' => '**Payment methods** — instruments linked to those leaves + one default bank.', 'bn' => '**Payment methods** — leaf-এর সাথে instrument + একটি ডিফল্ট ব্যাংক।'],
                ['en' => '**Documents** — Received into / Paid from on receipts, advances, bills, expenses, payroll.', 'bn' => '**ডকুমেন্ট** — রসিদ/অ্যাডভান্স/বিল/খরচ/বেতনে Received into / Paid from।'],
                ['en' => '**Reconcile** — match the same account on the bank statement.', 'bn' => '**রিকন** — একই অ্যাকাউন্ট স্টেটমেন্টের সাথে মেলান।'],
            ],
        ],
        [
            'id' => 'one-choice',
            'icon' => 'journal',
            'title' => [
                'en' => 'One money choice — not two',
                'bn' => 'টাকার একটাই পছন্দ — দুটো নয়',
            ],
            'type' => 'checklist',
            'items' => [
                ['en' => '**Received into / Paid from** picks the ledger (BRAC, Cash in hand, bKash…).', 'bn' => '**Received into / Paid from** লেজার বেছে নেয়।'],
                ['en' => 'Do **not** also pick a separate “Bank transfer / Cash / bKash” method — that was a confusing second label and did not post.', 'bn' => 'আলাদা “Bank transfer / Cash / bKash” মেথড আর বেছে নেবেন না — সেটা শুধু বিভ্রান্তিকর লেবেল ছিল।'],
                ['en' => 'Use **Reference / notes** for cheque number or txn ID when you need a paper trail.', 'bn' => 'চেক নম্বর বা txn ID লাগলে **Reference / notes** ব্যবহার করুন।'],
            ],
        ],
        [
            'id' => 'common-mistakes',
            'icon' => 'warning',
            'title' => [
                'en' => 'Common go-live mistakes',
                'bn' => 'সাধারণ গো-লাইভ ভুল',
            ],
            'type' => 'checklist',
            'items' => [
                ['en' => 'Posting receipts before Payment methods exist → everything lands on default bank.', 'bn' => 'Payment methods ছাড়া রসিদ → সব ডিফল্ট ব্যাংকে পড়ে।'],
                ['en' => 'Creating only a group under Cash & Bank (not a leaf) → posting fails or is blocked.', 'bn' => 'শুধু গ্রুপ তৈরি (leaf নয়) → পোস্টিং ব্যর্থ।'],
                ['en' => 'Closed accounting period → save looks OK in ops but journal cannot post.', 'bn' => 'বন্ধ পিরিয়ড → অপস সেভ হলেও জার্নাল পোস্ট হয় না।'],
            ],
        ],
    ],
    'report_links' => [
        ['title' => ['en' => 'Chart of accounts', 'bn' => 'চার্ট অফ অ্যাকাউন্টস'], 'path' => '/admin/accounts', 'desc' => ['en' => 'Create money-home leaves', 'bn' => 'টাকার ঘর leaf তৈরি']],
        ['title' => ['en' => 'Payment methods', 'bn' => 'Payment methods'], 'path' => '/admin/payment-methods', 'desc' => ['en' => 'Link banks & cash to COA', 'bn' => 'ব্যাংক ও নগদ COA-তে যুক্ত']],
        ['title' => ['en' => 'Accounting periods', 'bn' => 'অ্যাকাউন্টিং পিরিয়ড'], 'path' => '/admin/accounting-periods', 'desc' => ['en' => 'Keep the current month open', 'bn' => 'চলতি মাস খোলা রাখুন']],
        ['title' => ['en' => 'Customer invoices', 'bn' => 'গ্রাহক ইনভয়েস'], 'path' => '/admin/finance', 'desc' => ['en' => 'First live receipt — Received into', 'bn' => 'প্রথম লাইভ রসিদ — Received into']],
        ['title' => ['en' => 'Bank reconciliation', 'bn' => 'ব্যাংক মিলকরণ'], 'path' => '/admin/finance/reconciliation', 'desc' => ['en' => 'Match statement lines', 'bn' => 'স্টেটমেন্ট মেলান']],
    ],
    'faqs' => [
        [
            'q' => ['en' => 'Why did we remove “How paid”?', 'bn' => '“How paid” কেন সরিয়েছি?'],
            'a' => [
                'en' => 'It duplicated Received into / Paid from. Choosing “Bank transfer” while also picking BRAC did not change the journal — only the instrument does. Reference holds cheque/txn detail when needed.',
                'bn' => 'এটা Received into / Paid from-এর ডুপ্লিকেট ছিল। “Bank transfer” বেছে নিলেও জার্নাল বদলায় না — শুধু instrument বদলায়। চেক/txn বিস্তারিত Reference-এ রাখুন।',
            ],
        ],
        [
            'q' => ['en' => 'Can I skip Payment methods if COA already has BRAC?', 'bn' => 'COA-তে BRAC থাকলে Payment methods বাদ দেওয়া যায়?'],
            'a' => [
                'en' => 'No. Staff pick instruments from Payment methods. COA alone does not fill the dropdown. Create the instrument and link it to the BRAC leaf.',
                'bn' => 'না। স্টাফ Payment methods থেকে বেছে নেয়। শুধু COA ড্রপডাউন ভরায় না। Instrument তৈরি করে BRAC leaf-এর সাথে যুক্ত করুন।',
            ],
        ],
    ],
];
