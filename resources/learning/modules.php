<?php

/**
 * Bilingual Learning Hub module catalog.
 * Each module: slug, order, icon, title, summary, flowchart (mermaid), steps, examples, tips.
 * Edit here to update in-app Learning Hub + keep docs/ in sync for PDF/export.
 */
return [
    [
        'slug' => 'overview',
        'order' => 0,
        'icon' => 'overview',
        'title' => [
            'en' => 'How the whole system works',
            'bn' => 'পুরো সিস্টেম কীভাবে চলে',
        ],
        'summary' => [
            'en' => 'Saf ERP connects buying, making, storing, selling, delivering, logistics cost, and billing in one flow — then money setup so receipts and payments hit the right bank.',
            'bn' => 'Saf ERP কেনাকাটা, উৎপাদন, মজুদ, বিক্রয়, ডেলিভারি, লজিস্টিক্স খরচ ও হিসাব এক ধারায় জোড়ে — তারপর টাকা সেটআপ যাতে রসিদ/পেমেন্ট সঠিক ব্যাংকে পড়ে।',
        ],
        'flowchart' => [
            'en' => <<<'MERMAID'
flowchart LR
    A["Buy materials"] --> B["Receive GRN"]
    B --> C["Produce with BOM"]
    C --> D["QC and stock"]
    D --> E["Agent order"]
    E --> F["Deliver POD"]
    F --> G["Logistics cost"]
    G --> H["Invoice and receipt"]
MERMAID,
            'bn' => <<<'MERMAID'
flowchart LR
    A["কাঁচামাল কিনুন"] --> B["GRN গ্রহণ"]
    B --> C["BOM দিয়ে উৎপাদন"]
    C --> D["QC ও স্টক"]
    D --> E["এজেন্ট অর্ডার"]
    E --> F["ডেলিভারি POD"]
    F --> G["লজিস্টিক্স খরচ"]
    G --> H["ইনভয়েস ও রসিদ"]
MERMAID,
        ],
        'steps' => [
            [
                'title' => ['en' => 'Set up master data', 'bn' => 'মাস্টার ডেটা সেটআপ'],
                'body' => ['en' => 'Add materials, products, agents, suppliers, and warehouses first.', 'bn' => 'আগে কাঁচামাল, পণ্য, এজেন্ট, সাপ্লায়ার ও গুদাম যোগ করুন।'],
                'path' => '/admin/products',
            ],
            [
                'title' => ['en' => 'Set up money (go-live)', 'bn' => 'টাকা সেটআপ (গো-লাইভ)'],
                'body' => [
                    'en' => 'Before the first live receipt or payment: open fiscal period, confirm COA bank/cash leaves, then Payment methods (one default bank). Open the **Money setup (go-live)** course for the full checklist.',
                    'bn' => 'প্রথম লাইভ রসিদ/পেমেন্টের আগে: ফিসকাল পিরিয়ড খুলুন, COA ব্যাংক/নগদ leaf নিশ্চিত করুন, তারপর Payment methods (একটি ডিফল্ট ব্যাংক)। বিস্তারিত **টাকা সেটআপ (গো-লাইভ)** কোর্সে।',
                ],
                'path' => '/admin/payment-methods',
            ],
            [
                'title' => ['en' => 'Fill the factory', 'bn' => 'কারখানায় মজুদ করুন'],
                'body' => ['en' => 'Purchase order → GRN puts raw materials in stock.', 'bn' => 'ক্রয় অর্ডার → GRN দিয়ে কাঁচামাল স্টকে আসে।'],
                'path' => '/admin/purchase-orders',
            ],
            [
                'title' => ['en' => 'Make finished goods', 'bn' => 'তৈরি পণ্য উৎপাদন'],
                'body' => ['en' => 'BOM → production run → QC → warehouse confirms stock.', 'bn' => 'BOM → উৎপাদন রান → QC → গুদাম স্টক নিশ্চিত করে।'],
                'path' => '/admin/production',
            ],
            [
                'title' => ['en' => 'Sell, deliver, and collect', 'bn' => 'বিক্রি, ডেলিভারি ও আদায়'],
                'body' => [
                    'en' => 'Sales order → delivery POD → logistics cost → invoice → receipt. On money screens pick **Received into** / **Paid from** once (the bank or cash account) — that posts the ledger.',
                    'bn' => 'বিক্রয় অর্ডার → ডেলিভারি POD → লজিস্টিক্স খরচ → ইনভয়েস → রসিদ। টাকার স্ক্রিনে একবার **Received into** / **Paid from** বেছে নিন — সেটাই লেজার পোস্ট করে।',
                ],
                'path' => '/admin/orders',
            ],
        ],
        'examples' => [
            [
                'title' => ['en' => 'Example: one carton of water', 'bn' => 'উদাহরণ: এক কার্টন পানি'],
                'body' => [
                    'en' => 'You buy bottles and caps (PO + GRN). BOM says 12 bottles + 1 carton per output. Production makes SAF-500ML-CTN. Agent orders 100 cartons. You deliver and invoice, then record a receipt into BRAC (or cash) via Received into.',
                    'bn' => 'আপনি বোতল ও ক্যাপ কিনেন (PO + GRN)। BOM বলে প্রতি আউটপুটে ১২ বোতল + ১ কার্টন। উৎপাদনে SAF-500ML-CTN তৈরি। এজেন্ট ১০০ কার্টন অর্ডার দেয়। ডেলিভারি ও ইনভয়েসের পর Received into দিয়ে BRAC (বা নগদ) রসিদ।',
                ],
            ],
        ],
        'tips' => [
            ['en' => 'Every document links to the next: PO → GRN → production → sales → delivery → logistics bill / fleet cost → invoice → receipt.', 'bn' => 'প্রতিটি ডকুমেন্ট পরেরটির সাথে যুক্ত: PO → GRN → উৎপাদন → বিক্রয় → ডেলিভারি → লজিস্টিক্স বিল / ফ্লিট খরচ → ইনভয়েস → রসিদ।'],
            ['en' => 'Fresh live server: finish **Money setup (go-live)** before the first receipt, expense, or bill payment.', 'bn' => 'নতুন লাইভ: প্রথম রসিদ/খরচ/বিল পেমেন্টের আগে **টাকা সেটআপ (গো-লাইভ)** শেষ করুন।'],
            ['en' => 'If stock is wrong, fix master data or GRN before blaming sales.', 'bn' => 'স্টক ভুল হলে বিক্রয় নয়, আগে মাস্টার ডেটা বা GRN ঠিক করুন।'],
        ],
    ],
    [
        'slug' => 'products',
        'order' => 1,
        'icon' => 'products',
        'title' => ['en' => 'Products and materials', 'bn' => 'পণ্য ও কাঁচামাল'],
        'summary' => [
            'en' => 'Materials are what you buy and use. Products are what you sell.',
            'bn' => 'কাঁচামাল যা আপনি কিনে ব্যবহার করেন। পণ্য যা আপনি বিক্রি করেন।',
        ],
        'flowchart' => [
            'en' => "flowchart TD\n    A[\"Add materials\"] --> B[\"Add finished products\"]\n    B --> C[\"Ready for BOM and sales\"]",
            'bn' => "flowchart TD\n    A[\"কাঁচামাল যোগ\"] --> B[\"তৈরি পণ্য যোগ\"]\n    B --> C[\"BOM ও বিক্রয়ের জন্য প্রস্তুত\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Add a material', 'bn' => 'কাঁচামাল যোগ'], 'body' => ['en' => 'Master data → Materials → Add. Set type, UOM, standard cost. SKU is generated automatically and locked.', 'bn' => 'Master data → Materials → Add। ধরন, UOM, স্ট্যান্ডার্ড কস্ট দিন। SKU স্বয়ং তৈরি ও লক।'], 'path' => '/admin/materials/create'],
            ['title' => ['en' => 'Add a product', 'bn' => 'পণ্য যোগ'], 'body' => ['en' => 'Master data → Products → Add. Name, size, packaging, tax class, and MRP. SKU is auto-generated and locked.', 'bn' => 'Master data → Products → Add। নাম, সাইজ, প্যাকেজিং, ট্যাক্স ক্লাস ও MRP। SKU স্বয়ং তৈরি ও লক।'], 'path' => '/admin/products/create'],
            ['title' => ['en' => 'Set or edit MRP', 'bn' => 'MRP সেট/সম্পাদনা'], 'body' => ['en' => 'Enter MRP on the product form, or on the Products catalog list (click MRP / Set MRP). Trade prices stay on Price lists.', 'bn' => 'পণ্য ফর্মে বা Products তালিকায় MRP দিন। ট্রেড মূল্য Price lists-এ।'], 'path' => '/admin/products'],
        ],
        'examples' => [
            ['title' => ['en' => 'SKU example', 'bn' => 'SKU উদাহরণ'], 'body' => ['en' => 'System builds codes like RM-… for materials and SAF-500ML-CTN for finished goods from size/packaging — you do not type them.', 'bn' => 'সিস্টেম সাইজ/প্যাকেজিং থেকে RM-… ও SAF-500ML-CTN তৈরি করে — ম্যানুয়াল টাইপ নয়।']],
        ],
        'tips' => [
            ['en' => 'SKU and packaging codes are auto-only — no manual numbering.', 'bn' => 'SKU ও প্যাকেজিং কোড শুধু স্বয়ং — ম্যানুয়াল নম্বারিং নয়।'],
            ['en' => 'Retail MRP is on the product master. Inventory → MRP is planning (reorder), not retail price.', 'bn' => 'রিটেইল MRP পণ্য মাস্টারে। Inventory → MRP পরিকল্পনা — রিটেইল মূল্য নয়।'],
        ],
    ],
    [
        'slug' => 'agents',
        'order' => 2,
        'icon' => 'agents',
        'title' => ['en' => 'Agents and pricing', 'bn' => 'এজেন্ট ও মূল্য'],
        'summary' => ['en' => 'Register distributors (Agents), set MRP/trade prices and commission rules.', 'bn' => 'ডিস্ট্রিবিউটর (এজেন্ট) নিবন্ধন, MRP/ট্রেড মূল্য ও কমিশন নিয়ম।'],
        'flowchart' => [
            'en' => "flowchart LR\n    A[\"Create agent\"] --> B[\"Price list\"] --> C[\"Sales order\"]",
            'bn' => "flowchart LR\n    A[\"এজেন্ট তৈরি\"] --> B[\"প্রাইস লিস্ট\"] --> C[\"বিক্রয় অর্ডার\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Create agent (distributor)', 'bn' => 'এজেন্ট (ডিস্ট্রিবিউটর) তৈরি'], 'body' => ['en' => 'Master data → Agents → Add. Name, zone, credit limit, phone. This is your sales client / distributor master.', 'bn' => 'Master data → Agents → Add। নাম, জোন, ক্রেডিট, ফোন — এটিই বিক্রয় ক্লায়েন্ট/ডিস্ট্রিবিউটর মাস্টার।'], 'path' => '/admin/agents/create'],
            ['title' => ['en' => 'Price list', 'bn' => 'প্রাইস লিস্ট'], 'body' => ['en' => 'Set trade prices and review MRP per SKU; optional special prices per agent.', 'bn' => 'SKU অনুযায়ী ট্রেড মূল্য ও MRP; প্রয়োজনে এজেন্ট আলাদা মূল্য।'], 'path' => '/admin/products-price-list'],
        ],
        'examples' => [['title' => ['en' => 'Zone pricing', 'bn' => 'জোন ভিত্তিক মূল্য'], 'body' => ['en' => 'Dhaka agent gets base trade price; rural agent may have +5% on transport.', 'bn' => 'ঢাকার এজেন্ট বেস ট্রেড প্রাইস; গ্রামীণ এজেন্টে পরিবহনে +৫% হতে পারে।']]],
        'tips' => [
            ['en' => 'In this ERP, Agent = distributor / dealer / sales client. There is no separate Customer master for sales.', 'bn' => 'এই ERP-তে Agent = ডিস্ট্রিবিউটর/ডিলার/বিক্রয় ক্লায়েন্ট। আলাদা Customer মাস্টার নেই।'],
            ['en' => 'Inactive agents cannot be selected on new orders.', 'bn' => 'নিষ্ক্রিয় এজেন্ট নতুন অর্ডারে আসে না।'],
        ],
    ],
    [
        'slug' => 'procurement',
        'order' => 3,
        'icon' => 'suppliers',
        'title' => ['en' => 'Procurement — PO and GRN', 'bn' => 'ক্রয় — PO ও GRN'],
        'summary' => ['en' => 'Buy from suppliers and receive into warehouse stock.', 'bn' => 'সাপ্লায়ার থেকে কিনে গুদামে স্টকে নিন।'],
        'flowchart' => [
            'en' => "flowchart LR\n    A[\"Draft PO\"] --> B[\"Approve\"] --> C[\"GRN receive\"] --> D[\"Stock in\"]",
            'bn' => "flowchart LR\n    A[\"ড্রাফট PO\"] --> B[\"অনুমোদন\"] --> C[\"GRN গ্রহণ\"] --> D[\"স্টকে প্রবেশ\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Create PO', 'bn' => 'PO তৈরি'], 'body' => ['en' => 'Pick supplier, add material lines, save as draft, then approve.', 'bn' => 'সাপ্লায়ার বেছে লাইন যোগ, ড্রাফটে সেভ, তারপর অনুমোদন।'], 'path' => '/admin/purchase-orders/create'],
            ['title' => ['en' => 'Post GRN', 'bn' => 'GRN পোস্ট'], 'body' => ['en' => 'Receive from PO. Approved QC lines add stock. Partial qty is OK.', 'bn' => 'PO থেকে গ্রহণ। অনুমোদিত QC লাইন স্টক বাড়ায়। আংশিক পরিমাণ চলে।'], 'path' => '/admin/goods-receipts'],
        ],
        'examples' => [['title' => ['en' => 'Partial receipt', 'bn' => 'আংশিক গ্রহণ'], 'body' => ['en' => 'PO 10,000 bottles; first GRN 6,000; second GRN 4,000. PO becomes fully received.', 'bn' => 'PO ১০,০০০ বোতল; প্রথম GRN ৬,০০০; দ্বিতীয় GRN ৪,০০০। PO সম্পূর্ণ গ্রহণ হয়।']]],
        'tips' => [['en' => 'Service lines (labour) confirm without stock quantity.', 'bn' => 'সার্ভিস লাইন (শ্রম) স্টক ছাড়াই নিশ্চিত হয়।']],
    ],
    [
        'slug' => 'warehouses',
        'order' => 4,
        'icon' => 'warehouses',
        'title' => ['en' => 'Warehouses and locations', 'bn' => 'গুদাম ও লোকেশন'],
        'summary' => ['en' => 'Define where stock lives. Vehicles, carriers, and route cost live in Logistics.', 'bn' => 'স্টক কোথায় থাকে তা নির্ধারণ করুন। যান, ক্যারিয়ার ও রুট খরচ Logistics-এ।'],
        'flowchart' => [
            'en' => "flowchart TD\n    A[\"Warehouse\"] --> B[\"Locations / bins\"]\n    B --> C[\"Stock in / out\"]",
            'bn' => "flowchart TD\n    A[\"গুদাম\"] --> B[\"লোকেশন / বিন\"]\n    B --> C[\"স্টক ইন / আউট\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Create warehouse', 'bn' => 'গুদাম তৈরি'], 'body' => ['en' => 'Factory for production; depot for sales area. Open Warehouse dashboard for a snapshot.', 'bn' => 'উৎপাদনের জন্য Factory; বিক্রয় এলাকার জন্য depot। সারাংশের জন্য Warehouse dashboard খুলুন।'], 'path' => '/admin/warehouses/create'],
            ['title' => ['en' => 'Warehouse locations', 'bn' => 'গুদাম লোকেশন'], 'body' => ['en' => 'Bins and aisles inside a warehouse for pick accuracy.', 'bn' => 'পিক সঠিকতার জন্য গুদামের ভিতর বিন ও অ্যাসল।'], 'path' => '/admin/warehouse-locations'],
        ],
        'examples' => [],
        'tips' => [
            ['en' => 'Production usually uses a Factory-type warehouse.', 'bn' => 'উৎপাদন সাধারণত Factory টাইপ গুদাম ব্যবহার করে।'],
            ['en' => 'Fleet, carriers, and logistics bills are in **Logistics**, not Warehouses.', 'bn' => 'ফ্লিট, ক্যারিয়ার ও লজিস্টিক্স বিল **Logistics**-এ — Warehouses-এ নয়।'],
        ],
    ],
    [
        'slug' => 'logistics',
        'order' => 4.5,
        'icon' => 'inventory',
        'title' => ['en' => 'Logistics & fleet', 'bn' => 'লজিস্টিক্স ও ফ্লিট'],
        'summary' => [
            'en' => 'Own trucks vs hired carriers: vehicle loads, fleet spend, logistics bills, and route profitability — separate from Delivery POD.',
            'bn' => 'নিজস্ব ট্রাক বনাম ভাড়া ক্যারিয়ার: যান লোড, ফ্লিট খরচ, লজিস্টিক্স বিল ও রুট লাভজনকতা — Delivery POD থেকে আলাদা।',
        ],
        'flowchart' => [
            'en' => <<<'MERMAID'
flowchart LR
    A["Own fleet"] --> B["Vehicle load"]
    B --> C["Fleet expense"]
    D["Hired carrier"] --> E["Rate card"]
    E --> F["Logistics bill"]
    C --> G["Route cost vs sales"]
    F --> G
MERMAID,
            'bn' => <<<'MERMAID'
flowchart LR
    A["নিজস্ব ফ্লিট"] --> B["যান লোড"]
    B --> C["ফ্লিট খরচ"]
    D["ভাড়া ক্যারিয়ার"] --> E["রেট কার্ড"]
    E --> F["লজিস্টিক্স বিল"]
    C --> G["রুট খরচ বনাম বিক্রয়"]
    F --> G
MERMAID,
        ],
        'steps' => [
            ['title' => ['en' => 'Open logistics dashboard', 'bn' => 'লজিস্টিক্স ড্যাশবোর্ড'], 'body' => ['en' => 'Master data → Logistics → Logistics dashboard. See month-to-date fleet spend, unpaid carrier bills, and active vehicles.', 'bn' => 'Master data → Logistics → Logistics dashboard। মাসের ফ্লিট খরচ, বকেয়া ক্যারিয়ার বিল ও সক্রিয় যান দেখুন।'], 'path' => '/admin/logistics'],
            ['title' => ['en' => 'Register vehicles', 'bn' => 'যান নিবন্ধন'], 'body' => ['en' => 'Vehicle registry: plate, capacity, active flag. Used on vehicle loads and fleet expenses.', 'bn' => 'Vehicle registry: নম্বর প্লেট, ক্যাপাসিটি, Active। Vehicle load ও fleet expense-এ ব্যবহার।'], 'path' => '/admin/vehicles'],
            ['title' => ['en' => 'Plan a vehicle load', 'bn' => 'যান লোড পরিকল্পনা'], 'body' => ['en' => 'Assign confirmed deliveries to a truck trip. Capacity and route help dispatch — this is ops, not yet a GL bill.', 'bn' => 'নিশ্চিত ডেলিভারি একটি ট্রাক ট্রিপে দিন। ক্যাপাসিটি ও রুট ডিসপ্যাচে সাহায্য করে — এখনো GL বিল নয়।'], 'path' => '/admin/vehicle-load'],
            ['title' => ['en' => 'Record fleet expenses', 'bn' => 'ফ্লিট খরচ'], 'body' => ['en' => 'Fuel, maintenance, rent on own trucks. These are operating costs — not the same as a carrier invoice.', 'bn' => 'নিজস্ব ট্রাকে জ্বালানি, রক্ষণাবেক্ষণ, ভাড়া। এটি অপারেটিং খরচ — ক্যারিয়ার ইনভয়েস নয়।'], 'path' => '/admin/fleet-expenses'],
            ['title' => ['en' => 'Add transport carriers', 'bn' => 'ট্রান্সপোর্ট ক্যারিয়ার'], 'body' => ['en' => 'Hired truck/courier vendors live under Logistics — not raw-material Suppliers. Then add a rate card if you quote by route or kg.', 'bn' => 'ভাড়া ট্রাক/কুরিয়ার Logistics-এ — কাঁচামাল Suppliers-এ নয়। রুট বা কেজি অনুযায়ী রেট কার্ড যোগ করুন।'], 'path' => '/admin/logistics/carriers'],
            ['title' => ['en' => 'Post a logistics bill', 'bn' => 'লজিস্টিক্স বিল'], 'body' => ['en' => 'Carrier invoice for hired transport. Record lines (freight, loading, demurrage), VAT, and payments. Outstanding shows on the dashboard.', 'bn' => 'ভাড়া পরিবহনের ক্যারিয়ার ইনভয়েস। লাইন (ফ্রেইট, লোডিং), VAT ও পেমেন্ট। বকেয়া ড্যাশবোর্ডে দেখায়।'], 'path' => '/admin/logistics-bills'],
            ['title' => ['en' => 'Review route cost vs sales', 'bn' => 'রুট খরচ বনাম বিক্রয়'], 'body' => ['en' => 'Reports → Logistics reports → Route cost vs sales. Compare fleet + carrier spend to sales by route.', 'bn' => 'Reports → Logistics reports → Route cost vs sales। রুট অনুযায়ী ফ্লিট + ক্যারিয়ার খরচ বিক্রয়ের সাথে তুলনা।'], 'path' => '/admin/reports/route-costs'],
        ],
        'examples' => [
            [
                'title' => ['en' => 'Own truck vs hired carrier', 'bn' => 'নিজস্ব ট্রাক বনাম ভাড়া ক্যারিয়ার'],
                'body' => [
                    'en' => 'Dhaka city: own van — record fuel as a fleet expense. Chittagong trip: hired XYZ Logistics — create a logistics bill against the carrier, not a purchase bill on a raw-material supplier.',
                    'bn' => 'ঢাকা শহর: নিজস্ব ভ্যান — জ্বালানি fleet expense। চট্টগ্রাম ট্রিপ: XYZ Logistics ভাড়া — logistics bill, কাঁচামাল সাপ্লায়ারের purchase bill নয়।',
                ],
            ],
        ],
        'tips' => [
            ['en' => 'Delivery POD proves goods arrived. Logistics records **how much the trip cost**.', 'bn' => 'Delivery POD পণ্য পৌঁছানোর প্রমাণ। Logistics **ট্রিপ কত খরচ** রেকর্ড করে।'],
            ['en' => 'Do not post the same freight twice (fleet expense + logistics bill) for one trip.', 'bn' => 'এক ট্রিপে একই ফ্রেইট দুবার পোস্ট করবেন না (fleet expense + logistics bill)।'],
        ],
    ],
    [
        'slug' => 'manufacturing',
        'order' => 5,
        'icon' => 'manufacturing',
        'title' => ['en' => 'Manufacturing', 'bn' => 'উৎপাদন'],
        'summary' => ['en' => 'BOM recipe → batch → production run → QC → stock confirm.', 'bn' => 'BOM রেসিপি → ব্যাচ → উৎপাদন রান → QC → স্টক নিশ্চিত।'],
        'flowchart' => [
            'en' => "flowchart TD\n    A[\"BOM\"] --> B[\"Batch\"]\n    B --> C[\"Production run\"]\n    C --> D[\"QC\"]\n    D --> E[\"Confirm stock\"]",
            'bn' => "flowchart TD\n    A[\"BOM\"] --> B[\"ব্যাচ\"]\n    B --> C[\"উৎপাদন রান\"]\n    C --> D[\"QC\"]\n    D --> E[\"স্টক নিশ্চিত\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Create BOM', 'bn' => 'BOM তৈরি'], 'body' => ['en' => 'Finished product + material lines with qty per 1 unit. Unit cost is filled from weighted average (WAC) and locked — you cannot type it.', 'bn' => 'তৈরি পণ্য + প্রতি ১ ইউনিটে পরিমাণ। ইউনিট কস্ট WAC থেকে আসে ও লক — টাইপ করা যায় না।'], 'path' => '/admin/boms/create'],
            ['title' => ['en' => 'Production run', 'bn' => 'উৎপাদন রান'], 'body' => ['en' => 'Select product, batch, qty, line, shift.', 'bn' => 'পণ্য, ব্যাচ, পরিমাণ, লাইন, শিফট বেছে নিন।'], 'path' => '/admin/production/create'],
            ['title' => ['en' => 'QC then stock', 'bn' => 'QC তারপর স্টক'], 'body' => ['en' => 'QC approves → Pending receipts → Confirm stock.', 'bn' => 'QC অনুমোদন → Pending receipts → Confirm stock।'], 'path' => '/admin/production/pending-receipts'],
        ],
        'examples' => [['title' => ['en' => '1 carton BOM', 'bn' => '১ কার্টন BOM'], 'body' => ['en' => '12 bottles + 12 caps + 1 carton + 6L water per SAF-500ML-CTN. Line costs use WAC from stock (or standard cost if no valuation yet).', 'bn' => 'প্রতি SAF-500ML-CTN-এ ১২ বোতল + ১২ ক্যাপ + ১ কার্টন + ৬L পানি। লাইন কস্ট স্টক WAC (বা স্ট্যান্ডার্ড কস্ট)।']]],
        'tips' => [
            ['en' => 'Without active BOM, materials are not consumed on confirm.', 'bn' => 'সক্রিয় BOM না থাকলে নিশ্চিতকরণে কাঁচামাল কাটে না।'],
            ['en' => 'Blank WAC on a BOM line means no stock average and no standard cost — receive the material on GRN/PO or set standard cost.', 'bn' => 'BOM-এ খালি WAC = স্টক অ্যাভারেজ নেই ও স্ট্যান্ডার্ড কস্ট নেই — GRN/PO বা স্ট্যান্ডার্ড কস্ট দিন।'],
        ],
    ],
    [
        'slug' => 'inventory',
        'order' => 6,
        'icon' => 'inventory',
        'title' => ['en' => 'Inventory', 'bn' => 'ইনভেন্টরি'],
        'summary' => ['en' => 'See stock, transfer between warehouses, audit counts.', 'bn' => 'স্টক দেখুন, গুদাম থেকে গুদামে স্থানান্তর, গণনা যাচাই।'],
        'flowchart' => [
            'en' => "flowchart LR\n    A[\"Stock in\"] --> B[\"Warehouse\"]\n    B --> C[\"Transfer or sell\"]",
            'bn' => "flowchart LR\n    A[\"স্টক ইন\"] --> B[\"গুদাম\"]\n    B --> C[\"স্থানান্তর বা বিক্রি\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Check stock', 'bn' => 'স্টক দেখুন'], 'body' => ['en' => 'Inventory dashboard and material stock views.', 'bn' => 'ইনভেন্টরি ড্যাশবোর্ড ও ম্যাটেরিয়াল স্টক।'], 'path' => '/admin/inventory'],
            ['title' => ['en' => 'Transfer', 'bn' => 'স্থানান্তর'], 'body' => ['en' => 'Move qty from one warehouse to another.', 'bn' => 'এক গুদাম থেকে অন্যটিতে পরিমাণ সরান।'], 'path' => '/admin/stock/transfers'],
        ],
        'examples' => [],
        'tips' => [['en' => 'Low stock report helps plan POs.', 'bn' => 'লো স্টক রিপোর্ট PO পরিকল্পনায় সাহায্য করে।']],
    ],
    [
        'slug' => 'sales',
        'order' => 7,
        'icon' => 'sales',
        'title' => ['en' => 'Sales orders', 'bn' => 'বিক্রয় অর্ডার'],
        'summary' => ['en' => 'Agents order finished products; system reserves stock.', 'bn' => 'এজেন্ট তৈরি পণ্য অর্ডার দেয়; সিস্টেম স্টক রিজার্ভ করে।'],
        'flowchart' => [
            'en' => "flowchart LR\n    A[\"Draft order\"] --> B[\"Confirm\"] --> C[\"Pick and deliver\"]",
            'bn' => "flowchart LR\n    A[\"ড্রাফট\"] --> B[\"নিশ্চিত\"] --> C[\"পিক ও ডেলিভার\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Create order', 'bn' => 'অর্ডার তৈরি'], 'body' => ['en' => 'Agent, products, qty, delivery date.', 'bn' => 'এজেন্ট, পণ্য, পরিমাণ, ডেলিভারি তারিখ।'], 'path' => '/admin/orders/create'],
            ['title' => ['en' => 'Confirm', 'bn' => 'নিশ্চিত'], 'body' => ['en' => 'Moves order forward and reserves stock.', 'bn' => 'অর্ডার এগিয়ে যায় ও স্টক রিজার্ভ হয়।'], 'path' => '/admin/orders'],
        ],
        'examples' => [['title' => ['en' => 'Sample order', 'bn' => 'স্যাম্পল অর্ডার'], 'body' => ['en' => 'Use order type Sample for free promotional goods — not billed.', 'bn' => 'পromotional ফ্রি পণ্যের জন্য Sample টাইপ — বিল হয় না।']]],
        'tips' => [['en' => 'Check FG stock before promising delivery date.', 'bn' => 'ডেলিভারি তারিখ দেওয়ার আগে FG স্টক দেখুন।']],
    ],
    [
        'slug' => 'delivery',
        'order' => 8,
        'icon' => 'inventory',
        'title' => ['en' => 'Delivery and POD', 'bn' => 'ডেলিভারি ও POD'],
        'summary' => ['en' => 'Dispatch goods and record proof of delivery.', 'bn' => 'পণ্য পাঠান ও ডেলিভারির প্রমাণ রেকর্ড করুন।'],
        'flowchart' => [
            'en' => "flowchart LR\n    A[\"Pick list\"] --> B[\"Delivery\"] --> C[\"POD\"] --> D[\"Delivered\"]",
            'bn' => "flowchart LR\n    A[\"পিক লিস্ট\"] --> B[\"ডেলিভারি\"] --> C[\"POD\"] --> D[\"ডেলিভার্ড\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Create delivery', 'bn' => 'ডেলিভারি তৈরি'], 'body' => ['en' => 'Link order, route, vehicle.', 'bn' => 'অর্ডার, রুট, যান যুক্ত করুন।'], 'path' => '/admin/deliveries'],
            ['title' => ['en' => 'POD', 'bn' => 'POD'], 'body' => ['en' => 'Record delivered qty, short, damage, receiver name.', 'bn' => 'ডেলিভার্ড পরিমাণ, কমতি, ক্ষতি, গ্রহীতার নাম লিখুন।'], 'path' => '/admin/deliveries/pod'],
        ],
        'examples' => [],
        'tips' => [['en' => 'Invoice usually needs status Delivered.', 'bn' => 'ইনভয়েস সাধারণত Delivered স্ট্যাটাস চায়।']],
    ],
    [
        'slug' => 'accounting',
        'order' => 9,
        'icon' => 'accounting',
        'title' => ['en' => 'Accounting & tax ledger', 'bn' => 'হিসাব ও কর লেজার'],
        'summary' => [
            'en' => 'Money in (agent invoices, receipts), money out (supplier bills, expenses, payroll), and automatic GL journals — with VAT, withholding, and COGS for tax advisors.',
            'bn' => 'টাকা ইন (এজেন্ট ইনভয়েস, রসিদ), টাকা আউট (সাপ্লায়ার বিল, খরচ, পে-রোল), স্বয়ংক্রিয় GL জার্নাল — VAT, উৎসে কর ও COGS সহ।',
        ],
        'flowchart' => [
            'en' => "flowchart LR\n    A[\"Delivered order\"] --> B[\"Sales invoice\"]\n    B --> C[\"GL journal\"]\n    C --> D[\"Receipt\"]\n    D --> E[\"Bank\"]",
            'bn' => "flowchart LR\n    A[\"ডেলিভার্ড অর্ডার\"] --> B[\"বিক্রয় ইনভয়েস\"]\n    B --> C[\"GL জার্নাল\"]\n    C --> D[\"রসিদ\"]\n    D --> E[\"ব্যাংক\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Issue customer invoice', 'bn' => 'গ্রাহক ইনভয়েস ইস্যু'], 'body' => ['en' => 'Accounting → Customer invoices. Create from a delivered sales order. System posts Dr AR, Cr Sales Revenue, Cr VAT Payable. COGS journal fires if inventory GL is on.', 'bn' => 'Accounting → Customer invoices। ডেলিভার্ড অর্ডার থেকে তৈরি। সিস্টেম Dr AR, Cr Sales Revenue, Cr VAT Payable পোস্ট করে।'], 'path' => '/admin/finance'],
            ['title' => ['en' => 'Post customer receipt', 'bn' => 'গ্রাহক রসিদ পোস্ট'], 'body' => ['en' => 'Open invoice → Record receipt: amount, **Received into** (bank/cash), date. Posts Dr that account, Cr AR. Cannot exceed outstanding.', 'bn' => 'ইনভয়েস → Record receipt: পরিমাণ, **Received into**, তারিখ। সেই অ্যাকাউন্টে Dr, AR-এ Cr।'], 'path' => '/admin/finance'],
            ['title' => ['en' => 'Record supplier bill', 'bn' => 'সাপ্লায়ার বিল রেকর্ড'], 'body' => ['en' => 'Link to PO/GRN. Posts Dr Purchases/Inventory, Dr Input VAT, Cr Accounts Payable.', 'bn' => 'PO/GRN যুক্ত করুন। Dr Purchases/Inventory, Dr Input VAT, Cr AP।'], 'path' => '/admin/bills'],
            ['title' => ['en' => 'Pay supplier', 'bn' => 'সাপ্লায়ার পরিশোধ'], 'body' => ['en' => 'Post payment on bill or use batch payment. Dr AP, Cr Bank.', 'bn' => 'বিলে পেমেন্ট বা ব্যাচ পেমেন্ট। Dr AP, Cr Bank।'], 'path' => '/admin/bills'],
            ['title' => ['en' => 'Record expenses', 'bn' => 'খরচ রেকর্ড'], 'body' => ['en' => 'Pick expense category (maps to expense ledger), amount, and payment: bank, cash, or accrued payable. Posts Dr expense, Cr bank/payable.', 'bn' => 'Expense category (expense ledger), পরিমাণ, payment: bank/cash/payable। Dr expense, Cr bank/payable।'], 'path' => '/admin/expenses'],
            ['title' => ['en' => 'Map expense categories', 'bn' => 'Expense category ম্যাপ'], 'body' => ['en' => 'Expenses → Category mapping. Link Utilities, Rent, Marketing, etc. to chart of accounts leaves.', 'bn' => 'Expenses → Category mapping। Utilities, Rent, Marketing COA leaf-এর সাথে যুক্ত করুন।'], 'path' => '/admin/expense-categories'],
            ['title' => ['en' => 'Post payroll', 'bn' => 'পে-রোল পোস্ট'], 'body' => ['en' => 'Salary distributions — not duplicate salary in Expenses. Dr Salaries & wages, Cr bank/cash/salary payable.', 'bn' => 'Salary distributions — Expenses-এ বেতন দ্বিগুণ করবেন না। Dr Salaries & wages, Cr bank/payable।'], 'path' => '/admin/salary-distributions'],
            ['title' => ['en' => 'Review journals & periods', 'bn' => 'জার্নাল ও পিরিয়ড দেখুন'], 'body' => ['en' => 'Journal list for audit. New manual journal has a quick guide (debits must equal credits). Close periods before month-end lock.', 'bn' => 'অডিটের জন্য জার্নাল তালিকা। নতুন ম্যানুয়াল জার্নালে গাইড আছে (ডেবিট = ক্রেডিট)। মাস শেষে পিরিয়ড বন্ধ করুন।'], 'path' => '/admin/journals'],
            ['title' => ['en' => 'Run tax reports', 'bn' => 'কর রিপোর্ট চালান'], 'body' => ['en' => 'VAT report (output − input), AR/AP aging, trial balance, P&L. Export Tally XML for external CA.', 'bn' => 'VAT রিপোর্ট, AR/AP aging, ট্রায়াল ব্যালেন্স, P&L। বাহ্যিক CA-র জন্য Tally XML।'], 'path' => '/admin/reports/vat'],
        ],
        'examples' => [
            [
                'title' => ['en' => 'Invoice with 15% VAT and 3% withholding', 'bn' => '১৫% VAT ও ৩% উৎসে কর সহ ইনভয়েস'],
                'body' => [
                    'en' => 'Agent order delivered: 100 cartons × ৳500 net = ৳50,000 net. VAT 15% = ৳7,500. Invoice posts AR ৳57,500. If agent withholding 3% on net = ৳1,500, cash expectation is ৳56,000; withholding sits in Withholding Tax Receivable until claimed.',
                    'bn' => '১০০ কার্টন × ৳৫০০ নেট = ৳৫০,০০০। VAT ১৫% = ৳৭,৫০০। AR ৳৫৭,৫০০। উৎসে কর ৩% = ৳১,৫০০ হলে নগদ প্রত্যাশা ৳৫৬,০০০।',
                ],
            ],
            [
                'title' => ['en' => 'Month-end VAT check', 'bn' => 'মাস শেষ VAT যাচাই'],
                'body' => [
                    'en' => 'Open VAT report for the month. Output VAT (sales invoices) minus Input VAT (supplier bills) = net payable to NBR for the period. Cross-check VAT Payable (2000) and Input VAT (1150) on trial balance.',
                    'bn' => 'মাসের VAT রিপোর্ট খুলুন। আউটপুট VAT − ইনপুট VAT = নেট প্রদেয়। ট্রায়াল ব্যালেন্সে 2000 ও 1150 যাচাই করুন।',
                ],
            ],
        ],
        'tips' => [
            ['en' => 'Open **How profit & loss is calculated** for a one-unit produce-to-sell example with numbers.', 'bn' => '**লাভ-ক্ষতি কীভাবে হয়** বিষয়ে এক ইউনিট উৎপাদন-থেকে-বিক্রয় উদাহরণ দেখুন।'],
            ['en' => 'Open **Transaction → ledger map** for a client-ready cheat sheet of every posting.', 'bn' => '**Transaction → ledger map** কোর্সে প্রতিটি পোস্টিংয়ের cheat sheet দেখুন।'],
            ['en' => 'Switch to the **Tax & ledger reference** tab for full journal entries, chart of accounts, and advisor FAQs.', 'bn' => '**কর ও লেজার রেফারেন্স** ট্যাবে সম্পূর্ণ জার্নাল, চার্ট অফ অ্যাকাউন্টস ও FAQ দেখুন।'],
            ['en' => 'Never invoice before delivery — revenue and VAT should follow POD.', 'bn' => 'ডেলিভারির আগে ইনভয়েস নয় — আয় ও VAT POD-এর পর।'],
            ['en' => 'Close the accounting period after trial balance matches AR/AP aging.', 'bn' => 'ট্রায়াল ব্যালেন্স AR/AP aging-এর সাথে মিললে পিরিয়ড বন্ধ করুন।'],
            ['en' => 'Open **Money setup (go-live)** before the first live receipt — COA leaves and Payment methods first.', 'bn' => 'লাইভ প্রথম রসিদের আগে **টাকা সেটআপ (গো-লাইভ)** খুলুন — আগে COA leaf ও Payment methods।'],
            ['en' => 'Open **Accounting module test** to manually check expense → profit → cash → journal reverse (pass/fail).', 'bn' => '**অ্যাকাউন্টিং মডিউল টেস্ট** কোর্সে খরচ → লাভ → নগদ → জার্নাল রিভার্স ম্যানুয়ালি চেক করুন (পাস/ফেল)।'],
        ],
    ],
    [
        'slug' => 'money-setup',
        'order' => 8.7,
        'icon' => 'accounting',
        'title' => [
            'en' => 'Money setup (go-live)',
            'bn' => 'টাকা সেটআপ (গো-লাইভ)',
        ],
        'summary' => [
            'en' => 'Fresh live server checklist: company & period → chart of accounts money homes → Payment methods → then receipts, advances, expenses, and reconciliation. Do this once before day-to-day money moves.',
            'bn' => 'নতুন লাইভ সার্ভার চেকলিস্ট: কোম্পানি ও পিরিয়ড → COA টাকার ঘর → Payment methods → তারপর রসিদ, অ্যাডভান্স, খরচ ও রিকনসিলিয়েশন। দৈনন্দিন টাকা চলাচলের আগে একবার করুন।',
        ],
        'flowchart' => [
            'en' => "flowchart TD\n    A[\"1 Foundation\"] --> B[\"2 COA money homes\"]\n    B --> C[\"3 Payment methods\"]\n    C --> D[\"4 Receive / pay documents\"]\n    D --> E[\"5 Reconcile\"]",
            'bn' => "flowchart TD\n    A[\"১ ভিত্তি\"] --> B[\"২ COA টাকার ঘর\"]\n    B --> C[\"৩ Payment methods\"]\n    C --> D[\"৪ রসিদ / পেমেন্ট\"]\n    D --> E[\"৫ রিকনসিলিয়েশন\"]",
        ],
        'steps' => [
            [
                'title' => ['en' => '1. Foundation (once)', 'bn' => '১. ভিত্তি (একবার)'],
                'body' => [
                    'en' => 'Confirm company, currency, and an **open** fiscal period. Open Chart of accounts and confirm the seeded tree exists. Group accounts are folders — only **postable leaf** accounts receive money.',
                    'bn' => 'কোম্পানি, মুদ্রা ও **খোলা** ফিসকাল পিরিয়ড নিশ্চিত করুন। Chart of accounts খুলে সিডেড ট্রি দেখুন। গ্রুপ = ফোল্ডার — শুধু **leaf** অ্যাকাউন্টে টাকা যায়।',
                ],
                'path' => '/admin/accounts',
            ],
            [
                'title' => ['en' => '2. Chart of accounts — money homes', 'bn' => '২. COA — টাকার ঘর'],
                'body' => [
                    'en' => 'Under Cash & Bank (and wallets if needed), create every real place money sits: each bank (BRAC, SCB…), cash in hand / petty cash, mobile wallets. Confirm Trade debtors, Trade creditors, Agent advances, sales/VAT/expense leaves exist. Rule: if money can land there or leave from there, it needs a COA leaf first.',
                    'bn' => 'Cash & Bank-এর নিচে প্রতিটি আসল জায়গা: ব্যাংক, নগদ, মোবাইল ওয়ালেট। Trade debtors/creditors, Agent advances, sales/VAT/expense leaf আছে কিনা দেখুন। নিয়ম: টাকা যেখানে আসে/যায় সেখানে আগে COA leaf লাগে।',
                ],
                'path' => '/admin/accounts',
            ],
            [
                'title' => ['en' => '3. Payment methods (after COA)', 'bn' => '৩. Payment methods (COA-এর পর)'],
                'body' => [
                    'en' => 'Accounting → Payment methods. Categories Bank / Cash / Mobile. Add each real account linked to the matching COA leaf. Mark **one default bank**. This powers **Received into** / **Paid from** dropdowns. Without instruments, money falls back to the default bank.',
                    'bn' => 'Accounting → Payment methods। Bank / Cash / Mobile ক্যাটাগরি। প্রতিটি আসল অ্যাকাউন্ট মিলিয়ে COA leaf-এর সাথে যুক্ত করুন। **একটি ডিফল্ট ব্যাংক** চিহ্নিত করুন। এখান থেকেই **Received into** / **Paid from** আসে।',
                ],
                'path' => '/admin/payment-methods',
            ],
            [
                'title' => ['en' => '4. Then run money in / out', 'bn' => '৪. তারপর টাকা ইন / আউট'],
                'body' => [
                    'en' => 'Only after steps 2–3: Invoice → Record receipt (**Received into**), Agent advance (**Received into**), Expense / supplier / salary / commission (**Paid from**). Pick the bank or cash once — that is the ledger. Use **Reference** for cheque/txn ID if needed.',
                    'bn' => '২–৩-এর পরেই: ইনভয়েস রসিদ (**Received into**), Agent advance, Expense / সাপ্লায়ার / বেতন / কমিশন (**Paid from**)। একবার ব্যাংক/নগদ বেছে নিন — সেটাই লেজার। চেক/txn ID থাকলে **Reference** ব্যবহার করুন।',
                ],
                'path' => '/admin/finance',
            ],
            [
                'title' => ['en' => '5. Reconcile & polish', 'bn' => '৫. রিকন ও পলিশ'],
                'body' => [
                    'en' => 'Bank reconciliation against the same account you chose on documents. Optional: map expense categories to expense ledgers; enter opening balances carefully.',
                    'bn' => 'ডকুমেন্টে যে অ্যাকাউন্ট বেছেছেন সেটার বিপরীতে ব্যাংক রিকন। অপশনাল: expense category ম্যাপিং; opening balance সাবধানে।',
                ],
                'path' => '/admin/finance/reconciliation',
            ],
        ],
        'examples' => [
            [
                'title' => ['en' => 'Memory line', 'bn' => 'মনে রাখার লাইন'],
                'body' => [
                    'en' => '**COA leaf → Payment method instrument → Receive/pay on documents → Reconcile.** Do not create receipts or advances before bank/cash instruments exist — the old “Cash / bKash” label alone does not move the ledger; **Received into / Paid from** does.',
                    'bn' => '**COA leaf → Payment method → ডকুমেন্টে Receive/Pay → Reconcile।** Instrument তৈরির আগে রসিদ/অ্যাডভান্স নয় — শুধু লেবেল লেজার সরায় না; **Received into / Paid from** সরায়।',
                ],
            ],
        ],
        'tips' => [
            ['en' => 'Search Learning Hub for “go-live” or “payment methods”.', 'bn' => 'Learning Hub-এ “go-live” বা “payment methods” খুঁজুন।'],
            ['en' => 'After setup, run **Accounting module test** with a ৳1,000 expense on the live chart (reverse afterwards).', 'bn' => 'সেটআপের পর **অ্যাকাউন্টিং মডিউল টেস্ট**-এ ৳১,০০০ খরচ চালিয়ে দেখুন (পরে রিভার্স)।'],
            ['en' => 'You only choose the account once — no second “How paid / Bank transfer” field.', 'bn' => 'অ্যাকাউন্ট একবারই বেছে নিন — আলাদা “How paid / Bank transfer” লাগে না।'],
        ],
    ],
    [
        'slug' => 'accounting-health-check',
        'order' => 8.9,
        'icon' => 'accounting',
        'title' => [
            'en' => 'Accounting module test',
            'bn' => 'অ্যাকাউন্টিং মডিউল টেস্ট',
        ],
        'summary' => [
            'en' => 'Manual test checklist for the whole accounting module: expense, dashboard net profit, income statement, cash/bank, journal reverse. Search “accounting test”. About 15 minutes.',
            'bn' => 'পুরো অ্যাকাউন্টিং মডিউলের ম্যানুয়াল টেস্ট চেকলিস্ট: খরচ, ড্যাশবোর্ড নিট লাভ, আয় বিবৃতি, নগদ/ব্যাংক, জার্নাল রিভার্স। “অ্যাকাউন্টিং টেস্ট” খুঁজুন। প্রায় ১৫ মিনিট।',
        ],
        'flowchart' => [
            'en' => <<<'MERMAID'
flowchart TD
    A["Note opening numbers"] --> B["Post test expense 1000"]
    B --> C{"Dashboard expenses up and profit down?"}
    C -->|No| X["Fail — check posting"]
    C -->|Yes| D{"P and L and journal posted?"}
    D -->|No| X
    D -->|Yes| E{"Cash or bank down 1000?"}
    E -->|No| X
    E -->|Yes| F["Post then reverse a cash journal"]
    F --> G{"Cash back to before?"}
    G -->|No| X
    G -->|Yes| H["Pass — books are linked"]
MERMAID,
            'bn' => <<<'MERMAID'
flowchart TD
    A["শুরুর সংখ্যা লিখুন"] --> B["টেস্ট খরচ ১০০০ পোস্ট"]
    B --> C{"ড্যাশবোর্ডে খরচ বাড়ে লাভ কমে?"}
    C -->|না| X["ফেল — পোস্টিং দেখুন"]
    C -->|হ্যাঁ| D{"P and L ও জার্নাল পোস্ট?"}
    D -->|না| X
    D -->|হ্যাঁ| E{"নগদ বা ব্যাংক ১০০০ কমে?"}
    E -->|না| X
    E -->|হ্যাঁ| F["জার্নাল পোস্ট করে রিভার্স"]
    F --> G{"নগদ আগের অবস্থায়?"}
    G -->|না| X
    G -->|হ্যাঁ| H["পাস — বই যুক্ত"]
MERMAID,
        ],
        'steps' => [
            [
                'title' => ['en' => 'Write down today’s starting numbers', 'bn' => 'আজকের শুরুর সংখ্যা লিখুন'],
                'body' => [
                    'en' => 'Open Accounting dashboard for **This month**. Note **Expenses** and **Net profit**. Open Chart of accounts → Balances and note **Cash in hand** (or the bank you will pay from).',
                    'bn' => 'Accounting dashboard-এ **This month** খুলুন। **Expenses** ও **Net profit** লিখুন। Chart of accounts → Balances-এ **Cash in hand** (বা যে ব্যাংক দিয়ে পেমেন্ট করবেন) লিখুন।',
                ],
                'path' => '/admin/accounting-dashboard',
            ],
            [
                'title' => ['en' => 'Post one test expense (৳1,000)', 'bn' => 'একটি টেস্ট খরচ পোস্ট করুন (৳১,০০০)'],
                'body' => [
                    'en' => 'Expenses → Add. Date = today. Amount = 1000. Category = any mapped expense. Pay from **Cash** or **Bank**. Save. A journal must post with the save.',
                    'bn' => 'Expenses → Add। তারিখ = আজ। পরিমাণ = ১০০০। ম্যাপ করা ক্যাটাগরি। **Cash** বা **Bank** দিয়ে পেমেন্ট। সেভ করুন। সেভের সাথে জার্নাল পোস্ট হতে হবে।',
                ],
                'path' => '/admin/expenses',
            ],
            [
                'title' => ['en' => 'Check dashboard math', 'bn' => 'ড্যাশবোর্ডের হিসাব দেখুন'],
                'body' => [
                    'en' => 'Refresh Accounting dashboard (same period). **Pass:** Expenses +1,000 and Net profit −1,000. Formula: Net profit ≈ Sales − Expenses − Payroll. If only Expenses moved, refresh or confirm the expense date is inside the selected period.',
                    'bn' => 'একই পিরিয়ডে ড্যাশবোর্ড রিফ্রেশ করুন। **পাস:** Expenses +১,০০০ এবং Net profit −১,০০০। সূত্র: Net profit ≈ Sales − Expenses − Payroll। শুধু Expenses বদলালে পিরিয়ড ও তারিখ মিলিয়ে দেখুন।',
                ],
                'path' => '/admin/accounting-dashboard',
            ],
            [
                'title' => ['en' => 'Check formal P&L + journal', 'bn' => 'আনুষ্ঠানিক P&L ও জার্নাল দেখুন'],
                'body' => [
                    'en' => 'Open Income statement for the same period — OpEx (or that expense account) should include 1,000. Open Journal entries — find a **posted** expense voucher. **Fail** if dashboard moved but P&L did not (use Sync missing expenses / open period).',
                    'bn' => 'একই পিরিয়ডে Income statement — OpEx বা সেই expense অ্যাকাউন্টে ১,০০০ থাকবে। Journal entries-এ **posted** expense ভাউচার খুঁজুন। ড্যাশবোর্ড বদলে P&L না বদলালে **ফেল** (Sync / খোলা মাস)।',
                ],
                'path' => '/admin/reports/pl',
            ],
            [
                'title' => ['en' => 'Check cash / bank on COA', 'bn' => 'COA-তে নগদ / ব্যাংক দেখুন'],
                'body' => [
                    'en' => 'Chart of accounts → Balances. The cash/bank you paid from must be **1,000 lower**. Open General ledger for that account — you should see the expense journal line.',
                    'bn' => 'Chart of accounts → Balances। যে cash/bank দিয়ে পেমেন্ট করেছেন তা **১,০০০ কম** হবে। সেই অ্যাকাউন্টের General ledger-এ expense জার্নাল লাইন দেখা যাবে।',
                ],
                'path' => '/admin/accounts',
            ],
            [
                'title' => ['en' => 'Reverse test (catch bad reverses)', 'bn' => 'রিভার্স পরীক্ষা'],
                'body' => [
                    'en' => 'Journal entries → Create a small balanced journal that touches Cash (e.g. Dr Cash 500 / Cr Equity 500), post it, note cash, then **Reverse**. Cash must return to the amount **before** that journal — not stay negative.',
                    'bn' => 'Journal entries → Cash স্পর্শ করে ছোট ভারসাম্যপূর্ণ জার্নাল (যেমন Dr Cash ৫০০ / Cr Equity ৫০০) পোস্ট করুন, নগদ দেখুন, তারপর **Reverse**। নগদ সেই জার্নালের **আগের** অঙ্কে ফিরবে — নেগেটিভ হয়ে থাকবে না।',
                ],
                'path' => '/admin/journals',
            ],
            [
                'title' => ['en' => 'Optional: sales + receipt', 'bn' => 'ঐচ্ছিক: বিক্রয় + রসিদ'],
                'body' => [
                    'en' => 'Issue a small invoice → Sales up, Trade debtors up. Post a receipt → cash/bank up, debtors down, Cash collected up. This proves AR and bank are linked.',
                    'bn' => 'ছোট ইনভয়েস → Sales ও Trade debtors বাড়ে। রসিদ → নগদ/ব্যাংক বাড়ে, debtors কমে, Cash collected বাড়ে।',
                ],
                'path' => '/admin/finance',
            ],
        ],
        'examples' => [
            [
                'title' => ['en' => 'Pass card (write this down)', 'bn' => 'পাস কার্ড (লিখে রাখুন)'],
                'body' => [
                    'en' => "Expense 1,000 paid from cash today:\n• Dashboard Expenses +1,000\n• Dashboard Net profit −1,000\n• Income statement includes 1,000\n• Posted journal exists\n• Cash −1,000 on COA\n• After reverse of a test journal, cash back to prior\n\nIf any line fails, accounting is not safe for month-end yet.",
                    'bn' => "আজ cash থেকে খরচ ১,০০০:\n• Dashboard Expenses +১,০০০\n• Net profit −১,০০০\n• Income statement-এ ১,০০০\n• Posted জার্নাল আছে\n• COA-তে Cash −১,০০০\n• টেস্ট জার্নাল রিভার্সের পর নগদ আগের অঙ্কে\n\nযেকোনো লাইন ফেল হলে মাস শেষের আগে হিসাব নিরাপদ নয়।",
                ],
            ],
        ],
        'tips' => [
            ['en' => 'Use a **demo** company or a tiny test amount you can reverse — never invent fake expenses on live books without reversing.', 'bn' => '**ডেমো** বা ছোট টেস্ট অঙ্ক ব্যবহার করুন — লাইভে ভুয়া খরচ রেখে দিবেন না।'],
            ['en' => 'Accounting dashboard is a quick estimate (invoices + expenses + payroll). Formal truth is **Income statement** + posted journals.', 'bn' => 'Accounting dashboard দ্রুত অনুমান। আনুষ্ঠানিক সত্য **Income statement** ও পোস্ট করা জার্নাল।'],
            ['en' => 'Bank reconciliation only ticks matched receipts/payments — bank fees still need an Expense or journal first.', 'bn' => 'ব্যাংক রিকন শুধু মিল আছে এমন সারি টিক করে — ব্যাংক চার্জ আগে Expense বা জার্নালে আনতে হবে।'],
            ['en' => 'If Lifetime looks empty after using the calendar, you may have Applied a day in year 2000 — pick Lifetime from Jump to again.', 'bn' => 'Lifetime খালি দেখালে ক্যালেন্ডারে ২০০০ সালের দিন Apply হয়ে থাকতে পারে — Jump to থেকে Lifetime আবার নিন।'],
        ],
    ],
    [
        'slug' => 'profit-loss',
        'order' => 9.5,
        'icon' => 'accounting',
        'title' => [
            'en' => 'How profit & loss is calculated',
            'bn' => 'লাভ-ক্ষতি কীভাবে হয়',
        ],
        'summary' => [
            'en' => 'Follow one unit from raw materials → production → sale → invoice journals → gross profit and net profit on the P&L report. With BDT worked example.',
            'bn' => 'এক ইউনিট কাঁচামাল → উৎপাদন → বিক্রয় → ইনভয়েস জার্নাল → মোট ও নিট লাভ পর্যন্ত। BDT উদাহরণসহ।',
        ],
        'flowchart' => [
            'en' => <<<'MERMAID'
flowchart TD
    A["Buy materials GRN"] --> B["Produce 1 unit BOM"]
    B --> C["FG in stock"]
    C --> D["Deliver to agent"]
    D --> E["Sales invoice"]
    E --> F["Net sales 80"]
    E --> G["COGS 42"]
    F --> H["Gross profit 38"]
    G --> H
    H --> I["Minus commission and costs"]
    I --> J["Net profit on P&L"]
MERMAID,
            'bn' => <<<'MERMAID'
flowchart TD
    A["কাঁচামাল GRN"] --> B["BOM দিয়ে ১ ইউনিট"]
    B --> C["FG স্টকে"]
    C --> D["এজেন্টকে ডেলিভারি"]
    D --> E["বিক্রয় ইনভয়েস"]
    E --> F["নেট বিক্রয় ৮০"]
    E --> G["COGS ৪২"]
    F --> H["মোট লাভ ৩৮"]
    G --> H
    H --> I["কমিশন ও খরচ বিয়োগ"]
    I --> J["P&L নিট লাভ"]
MERMAID,
        ],
        'steps' => [
            ['title' => ['en' => 'Know your unit cost', 'bn' => 'ইউনিট খরচ জানুন'], 'body' => ['en' => 'Run production for 1 SKU. BOM consumes raw materials; finished goods land in stock at **material_unit_cost** (e.g. ৳42 per carton). Balance sheet only — no profit yet.', 'bn' => '১ SKU উৎপাদন করুন। BOM কাঁচামাল কাটে; তৈরি পণ্য **material_unit_cost**-এ স্টকে (যেমন ৳৪২/কার্টন)। ব্যালেন্স শিট — এখনো লাভ নয়।'], 'path' => '/admin/production'],
            ['title' => ['en' => 'Deliver the order', 'bn' => 'অর্ডার ডেলিভার করুন'], 'body' => ['en' => 'Confirm sales order → picking → POD. Stock leaves warehouse. Still no revenue on P&L until you invoice.', 'bn' => 'বিক্রয় অর্ডার নিশ্চিত → পিকিং → POD। স্টক বের হয়। ইনভয়েস না হলে P&L-এ আয় নয়।'], 'path' => '/admin/orders'],
            ['title' => ['en' => 'Issue the invoice', 'bn' => 'ইনভয়েস ইস্যু'], 'body' => ['en' => 'Create invoice from delivered qty. Posts **Sales Revenue** (net) + **VAT Payable** + **COGS** + clears **FG inventory**. This is when gross profit appears.', 'bn' => 'ডেলিভার্ড পরিমাণে ইনভয়েস। **Sales Revenue** (নেট) + **VAT Payable** + **COGS** + **FG** ক্লিয়ার। এখন মোট লাভ দেখা যায়।'], 'path' => '/admin/finance'],
            ['title' => ['en' => 'Read the P&L report', 'bn' => 'P&L রিপোর্ট দেখুন'], 'body' => ['en' => 'Reports → Profit & loss. Net sales − COGS = gross profit. Subtract commission, expenses, payroll = net profit.', 'bn' => 'রিপোর্ট → লাভ ও ক্ষতি। নেট বিক্রয় − COGS = মোট লাভ। কমিশন, খরচ, বেতন বিয়োগ = নিট লাভ।'], 'path' => '/admin/reports/pl'],
        ],
        'examples' => [
            [
                'title' => ['en' => '1 carton SAF-1L-BTL — full numbers', 'bn' => '১ কার্টন SAF-1L-BTL — সম্পূর্ণ হিসাব'],
                'body' => [
                    'en' => 'Cost to make: ৳42. Sell net: ৳80. VAT 15%: ৳12. Invoice AR: ৳92. COGS: ৳42. **Gross profit: ৳38.** Commission 5%: ৳4. **Contribution: ৳34** before rent, payroll, and other monthly costs.',
                    'bn' => 'তৈরি খরচ: ৳৪২। নেট বিক্রয়: ৳৮০। VAT ১৫%: ৳১২। AR: ৳৯২। COGS: ৳৪২। **মোট লাভ: ৳৩৮।** কমিশন ৫%: ৳৪। **অবদান: ৳৩৪** (ভাড়া/বেতনের আগে)।',
                ],
            ],
        ],
        'tips' => [
            ['en' => 'Use the **Ledger entries & P&L math** tab for journals, formulas, and the step-by-step checklist.', 'bn' => '**লেজার এন্ট্রি ও P&L হিসাব** ট্যাবে জার্নাল, সূত্র ও চেকলিস্ট দেখুন।'],
            ['en' => 'VAT (৳12) is owed to NBR — it is not part of your ৳80 revenue or ৳38 gross profit.', 'bn' => 'VAT (৳১২) NBR-এর — এটি ৳৮০ আয় বা ৳৩৮ মোট লাভের অংশ নয়।'],
        ],
    ],
    [
        'slug' => 'ledger-mapping',
        'order' => 9.75,
        'icon' => 'accounting',
        'title' => [
            'en' => 'Transaction → ledger map',
            'bn' => 'লেনদেন → লেজার মানচিত্র',
        ],
        'summary' => [
            'en' => 'Simple cheat sheet: every business action (invoice, bill, expense, payroll, GRN, commission) and which ledger it debits and credits. Use in client demos and CA handover.',
            'bn' => 'সহজ cheat sheet: প্রতিটি ব্যবসায়িক কাজ (ইনভয়েস, বিল, খরচ, পে-রোল, GRN, কমিশন) কোন ledger-এ Dr/Cr হয়। ক্লায়েন্ট ডেমো ও CA হ্যান্ডওভারে ব্যবহার করুন।',
        ],
        'flowchart' => [
            'en' => "flowchart TD\n    A[\"Business document saved\"] --> B{\"Posts to GL?\"}\n    B -->|Yes| C[\"Balanced journal entry\"]\n    B -->|No| D[\"Operational only\"]\n    C --> E[\"Chart of accounts Balances\"]",
            'bn' => "flowchart TD\n    A[\"ডকুমেন্ট সেভ\"] --> B{\"GL পোস্ট?\"}\n    B -->|হ্যাঁ| C[\"ভারসাম্যপূর্ণ জার্নাল\"]\n    B -->|না| D[\"অপারেশনাল মাত্র\"]\n    C --> E[\"COA Balances\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Explain the three layers', 'bn' => 'তিন স্তর ব্যাখ্যা'], 'body' => ['en' => 'Sub-ledgers (invoices, bills) → General ledger (journals) → Reports (P&L, trial balance, Tally export).', 'bn' => 'সাব-লেজার (ইনভয়েস, বিল) → GL (জার্নাল) → রিপোর্ট (P&L, trial balance, Tally)।'], 'path' => '/admin/journals'],
            ['title' => ['en' => 'Open the master map', 'bn' => 'মাস্টার মানচিত্র'], 'body' => ['en' => 'Use the **Full transaction map** tab in this course — or Chart of accounts Balances to verify totals.', 'bn' => 'এই কোর্সের **Full transaction map** ট্যাব — বা COA Balances-এ মোট যাচাই।'], 'path' => '/admin/accounts'],
            ['title' => ['en' => 'Configure expense routing', 'bn' => 'Expense routing'], 'body' => ['en' => 'Expense category mapping links Utilities, Rent, Marketing to COA leaves. User picks bank/cash/payable on each expense.', 'bn' => 'Expense category mapping Utilities, Rent, Marketing COA-তে। প্রতি expense-এ bank/cash/payable।'], 'path' => '/admin/expense-categories'],
            ['title' => ['en' => 'Trace one invoice to GL', 'bn' => 'ইনভয়েস GL-এ ট্রেস'], 'body' => ['en' => 'Find invoice → search journals by date/description → drill General ledger on Trade debtors.', 'bn' => 'ইনভয়েস → জার্নাল খুঁজুন → Trade debtors GL-এ ড্রিল।'], 'path' => '/admin/reports/general-ledger'],
        ],
        'examples' => [
            [
                'title' => ['en' => '30-second client pitch', 'bn' => '৩০ সেকেন্ড ক্লায়েন্ট পিচ'],
                'body' => [
                    'en' => '“When you save invoice, bill, or expense, the system creates a balanced journal entry to your Tally-style chart. You see it in Balances, trial balance, and Tally export.”',
                    'bn' => '“ইনভয়েস, বিল বা expense সেভ করলে Tally-style chart-এ balanced journal তৈরি হয়। Balances, trial balance ও Tally export-এ দেখেন।”',
                ],
            ],
        ],
        'tips' => [
            ['en' => 'Orders and POs do not post — invoice and GRN/bill do.', 'bn' => 'অর্ডার ও PO পোস্ট করে না — ইনভয়েস ও GRN/বিল করে।'],
            ['en' => 'Use Salary distributions for payroll, not Expenses + payroll both.', 'bn' => 'পে-রোলের জন্য Salary distributions — Expenses-এ দ্বিগুণ নয়।'],
        ],
    ],
    [
        'slug' => 'hr-payroll',
        'order' => 10.5,
        'icon' => 'employees',
        'title' => ['en' => 'HR & payroll', 'bn' => 'HR ও পে-রোল'],
        'summary' => [
            'en' => 'Employees, contracts, leaves, and allowances are HR records. Only salary distributions post to the general ledger.',
            'bn' => 'কর্মী, চুক্তি, ছুটি, ভাতা HR রেকর্ড। শুধু salary distributions GL-এ পোস্ট হয়।',
        ],
        'flowchart' => [
            'en' => "flowchart LR\n    A[\"Employee master\"] --> B[\"Contract / leave\"]\n    B --> C[\"Salary distribution\"]\n    C --> D[\"GL: Salaries & wages\"]",
            'bn' => "flowchart LR\n    A[\"Employee master\"] --> B[\"Contract / leave\"]\n    B --> C[\"Salary distribution\"]\n    C --> D[\"GL: Salaries & wages\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Add employees', 'bn' => 'কর্মী যোগ'], 'body' => ['en' => 'Control → HR → Employees. Name, department, join date. No GL impact.', 'bn' => 'Control → HR → Employees। নাম, department, join date। GL প্রভাব নেই।'], 'path' => '/admin/employees'],
            ['title' => ['en' => 'Manage contracts & leaves', 'bn' => 'চুক্তি ও ছুটি'], 'body' => ['en' => 'Contracts and leave requests track HR compliance. Operational only.', 'bn' => 'চুক্তি ও ছুটি HR compliance। অপারেশনাল মাত্র।'], 'path' => '/admin/contracts'],
            ['title' => ['en' => 'Post salary distribution', 'bn' => 'বেতন বিতরণ'], 'body' => ['en' => 'Accounting → Salary distributions. Base + bonus + allowances. Dr Salaries & wages, Cr bank/cash/salary payable.', 'bn' => 'Salary distributions। Base + bonus + allowances। Dr Salaries & wages, Cr bank/payable।'], 'path' => '/admin/salary-distributions'],
            ['title' => ['en' => 'Review payroll report', 'bn' => 'পে-রোল রিপোর্ট'], 'body' => ['en' => 'Reports → Payroll summary compares distributions to GL when journals are posted.', 'bn' => 'Payroll summary — distributions ও GL তুলনা।'], 'path' => '/admin/reports/payroll'],
        ],
        'examples' => [
            ['title' => ['en' => 'Monthly payroll', 'bn' => 'মাসিক পে-রোল'], 'body' => ['en' => '10 employees × avg ৳25,000 = ৳250,000. One distribution per employee or batch entry. Journal: Dr Salaries & wages 250,000 | Cr Bank 250,000.', 'bn' => '১০ কর্মী × ৳২৫,০০০ = ৳২,৫০,০০০। Dr Salaries & wages | Cr Bank।']],
        ],
        'tips' => [
            ['en' => 'Do not duplicate payroll in Expenses — P&L would double-count.', 'bn' => 'Expenses-এ পে-রোল দ্বিগুণ করবেন না — P&L ভুল হবে।'],
            ['en' => 'Department on employee can tag payroll journal lines for cost centre reporting.', 'bn' => 'Employee department payroll line-এ cost centre tag হতে পারে।'],
        ],
    ],
    [
        'slug' => 'reports',
        'order' => 11,
        'icon' => 'reports',
        'title' => ['en' => 'Reports', 'bn' => 'রিপোর্ট'],
        'summary' => ['en' => 'P&L, stock, aging, logistics, fleet, and export center.', 'bn' => 'P&L, স্টক, aging, লজিস্টিক্স, ফ্লিট ও এক্সপোর্ট সেন্টার।'],
        'flowchart' => [
            'en' => "flowchart TD\n    A[\"Daily posting\"] --> B[\"Reports dashboard\"]\n    B --> C[\"P and L / VAT / stock\"]\n    B --> D[\"Logistics and fleet\"]\n    B --> E[\"Export center\"]",
            'bn' => "flowchart TD\n    A[\"দৈনিক পোস্টিং\"] --> B[\"রিপোর্ট ড্যাশবোর্ড\"]\n    B --> C[\"P&L / VAT / স্টক\"]\n    B --> D[\"লজিস্টিক্স ও ফ্লিট\"]\n    B --> E[\"এক্সপোর্ট সেন্টার\"]",
        ],
        'steps' => [
            ['title' => ['en' => 'Open reports', 'bn' => 'রিপোর্ট খুলুন'], 'body' => ['en' => 'Reports dashboard lists all standard reports.', 'bn' => 'রিপোর্ট ড্যাশবোর্ডে সব স্ট্যান্ডার্ড রিপোর্ট।'], 'path' => '/admin/reports-dashboard'],
        ],
        'examples' => [],
        'tips' => [['en' => 'Run month-end pack: inventory valuation + AR aging + P&L + logistics/fleet. Use Export center for auditor CSV/PDF.', 'bn' => 'মাস শেষে: inventory valuation + AR aging + P&L + লজিস্টিক্স/ফ্লিট। অডিটর CSV/PDF-এর জন্য Export center।']],
    ],
    [
        'slug' => 'troubleshooting',
        'order' => 12,
        'icon' => 'reports',
        'roles' => ['all'],
        'title' => ['en' => 'Troubleshooting', 'bn' => 'সমস্যা সমাধান'],
        'summary' => [
            'en' => 'When an expense is missing from profit and loss, when a delivery challan prints three copies, and why an invoice, purchase order, GRN, or PDF looks wrong.',
            'bn' => 'খরচ লাভ-ক্ষতিতে না থাকলে, ডেলিভারি চালান তিন কপি ছাপলে, এবং ইনভয়েস, ক্রয় অর্ডার, GRN বা PDF ভুল দেখালে কেন হয়।',
        ],
        'flowchart' => [
            'en' => <<<'MERMAID'
flowchart TD
    A["Something looks wrong"] --> B{"Which record?"}
    B --> C["Expense missing on P&L"]
    B --> D["Challan, invoice, or other PDF"]
    C --> E["Read when and why"]
    D --> E
    E --> F["Fix the source, then print again"]
MERMAID,
            'bn' => <<<'MERMAID'
flowchart TD
    A["কিছু ভুল দেখাচ্ছে"] --> B{"কোন রেকর্ড?"}
    B --> C["খরচ P&L-এ নেই"]
    B --> D["চালান, ইনভয়েস বা অন্য PDF"]
    C --> E["কখন ও কেন পড়ুন"]
    D --> E
    E --> F["উৎস ঠিক করে আবার প্রিন্ট করুন"]
MERMAID,
        ],
        'steps' => [],
        'examples' => [],
        'tips' => [],
    ],
];
