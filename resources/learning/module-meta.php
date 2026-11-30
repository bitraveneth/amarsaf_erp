<?php

/**
 * Per-module metadata: ERP user roles (excluding super_admin), related screens.
 */
return [
    'overview' => [
        'roles' => ['all', 'admin', 'purchase_executive', 'warehouse_officer', 'production_officer', 'sales_officer', 'delivery_coordinator', 'accounts_officer', 'qc_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Dashboard', 'bn' => 'ড্যাশবোর্ড'], 'path' => '/admin'],
            ['title' => ['en' => 'Products', 'bn' => 'পণ্য'], 'path' => '/admin/products'],
            ['title' => ['en' => 'Payment methods', 'bn' => 'Payment methods'], 'path' => '/admin/payment-methods'],
            ['title' => ['en' => 'Purchase orders', 'bn' => 'ক্রয় অর্ডার'], 'path' => '/admin/purchase-orders'],
            ['title' => ['en' => 'Sales orders', 'bn' => 'বিক্রয় অর্ডার'], 'path' => '/admin/orders'],
            ['title' => ['en' => 'Customer invoices', 'bn' => 'গ্রাহক ইনভয়েস'], 'path' => '/admin/finance'],
            ['title' => ['en' => 'Logistics dashboard', 'bn' => 'লজিস্টিক্স'], 'path' => '/admin/logistics'],
        ],
    ],
    'products' => [
        'roles' => ['all', 'admin', 'purchase_executive', 'warehouse_officer', 'production_officer', 'sales_officer', 'qc_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Products', 'bn' => 'পণ্য'], 'path' => '/admin/products'],
            ['title' => ['en' => 'Materials', 'bn' => 'কাঁচামাল'], 'path' => '/admin/materials'],
            ['title' => ['en' => 'Tax classes', 'bn' => 'ট্যাক্স ক্লাস'], 'path' => '/admin/tax-classes'],
            ['title' => ['en' => 'Price lists', 'bn' => 'প্রাইস লিস্ট'], 'path' => '/admin/products-price-list'],
            ['title' => ['en' => 'Packaging types', 'bn' => 'প্যাকেজিং'], 'path' => '/admin/packaging'],
            ['title' => ['en' => 'Material categories', 'bn' => 'ম্যাটেরিয়াল ক্যাটাগরি'], 'path' => '/admin/material-categories'],
        ],
    ],
    'agents' => [
        'roles' => ['admin', 'sales_officer', 'accounts_officer', 'delivery_coordinator'],
        'related_screens' => [
            ['title' => ['en' => 'Agents', 'bn' => 'এজেন্ট'], 'path' => '/admin/agents'],
            ['title' => ['en' => 'Commission rules', 'bn' => 'কমিশন নিয়ম'], 'path' => '/admin/commission-rules'],
            ['title' => ['en' => 'Price lists', 'bn' => 'প্রাইস লিস্ট'], 'path' => '/admin/products-price-list'],
        ],
    ],
    'procurement' => [
        'roles' => ['admin', 'purchase_executive', 'warehouse_officer', 'accounts_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Suppliers', 'bn' => 'সাপ্লায়ার'], 'path' => '/admin/suppliers'],
            ['title' => ['en' => 'Purchase orders', 'bn' => 'ক্রয় অর্ডার'], 'path' => '/admin/purchase-orders'],
            ['title' => ['en' => 'GRN inbox', 'bn' => 'GRN ইনবক্স'], 'path' => '/admin/goods-receipts'],
            ['title' => ['en' => 'Purchase bills', 'bn' => 'ক্রয় বিল'], 'path' => '/admin/bills'],
        ],
    ],
    'warehouses' => [
        'roles' => ['admin', 'warehouse_officer', 'delivery_coordinator', 'sales_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Warehouse dashboard', 'bn' => 'গুদাম ড্যাশবোর্ড'], 'path' => '/admin/warehouses-dashboard'],
            ['title' => ['en' => 'Warehouses', 'bn' => 'গুদাম'], 'path' => '/admin/warehouses'],
            ['title' => ['en' => 'Locations', 'bn' => 'লোকেশন'], 'path' => '/admin/warehouse-locations'],
        ],
    ],
    'logistics' => [
        'roles' => ['admin', 'warehouse_officer', 'delivery_coordinator', 'accounts_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Logistics dashboard', 'bn' => 'লজিস্টিক্স ড্যাশবোর্ড'], 'path' => '/admin/logistics'],
            ['title' => ['en' => 'Vehicle loads', 'bn' => 'যান লোড'], 'path' => '/admin/vehicle-load'],
            ['title' => ['en' => 'Fleet expenses', 'bn' => 'ফ্লিট খরচ'], 'path' => '/admin/fleet-expenses'],
            ['title' => ['en' => 'Vehicle registry', 'bn' => 'যান রেজিস্ট্রি'], 'path' => '/admin/vehicles'],
            ['title' => ['en' => 'Logistics bills', 'bn' => 'লজিস্টিক্স বিল'], 'path' => '/admin/logistics-bills'],
            ['title' => ['en' => 'Transport carriers', 'bn' => 'ক্যারিয়ার'], 'path' => '/admin/logistics/carriers'],
            ['title' => ['en' => 'Delivery zones & routes', 'bn' => 'জোন ও রুট'], 'path' => '/admin/delivery-routes'],
        ],
    ],
    'manufacturing' => [
        'roles' => ['admin', 'production_officer', 'qc_officer', 'warehouse_officer'],
        'related_screens' => [
            ['title' => ['en' => 'BOMs', 'bn' => 'BOM'], 'path' => '/admin/boms'],
            ['title' => ['en' => 'Production runs', 'bn' => 'উৎপাদন রান'], 'path' => '/admin/production'],
            ['title' => ['en' => 'Pending receipts', 'bn' => 'Pending receipts'], 'path' => '/admin/production/pending-receipts'],
            ['title' => ['en' => 'Batches', 'bn' => 'ব্যাচ'], 'path' => '/admin/batches'],
        ],
    ],
    'inventory' => [
        'roles' => ['admin', 'warehouse_officer', 'purchase_executive', 'accounts_officer', 'production_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Inventory dashboard', 'bn' => 'ইনভেন্টরি'], 'path' => '/admin/inventory'],
            ['title' => ['en' => 'Low stock', 'bn' => 'লো স্টক'], 'path' => '/admin/reports/low-stock'],
            ['title' => ['en' => 'Transfers', 'bn' => 'স্থানান্তর'], 'path' => '/admin/stock/transfers'],
            ['title' => ['en' => 'MRP', 'bn' => 'MRP'], 'path' => '/admin/mrp'],
        ],
    ],
    'sales' => [
        'roles' => ['admin', 'sales_officer', 'accounts_officer', 'delivery_coordinator'],
        'related_screens' => [
            ['title' => ['en' => 'Sales orders', 'bn' => 'বিক্রয় অর্ডার'], 'path' => '/admin/orders'],
            ['title' => ['en' => 'Picking lists', 'bn' => 'পিকিং লিস্ট'], 'path' => '/admin/orders-picking'],
            ['title' => ['en' => 'Sales dashboard', 'bn' => 'বিক্রয় ড্যাশবোর্ড'], 'path' => '/admin/sales-dashboard'],
            ['title' => ['en' => 'Returns', 'bn' => 'ফেরত'], 'path' => '/admin/returns/customer'],
            ['title' => ['en' => 'Sales targets', 'bn' => 'বিক্রয় টার্গেট'], 'path' => '/admin/sales-targets'],
            ['title' => ['en' => 'Commission settlements', 'bn' => 'কমিশন সেটেলমেন্ট'], 'path' => '/admin/settlements'],
            ['title' => ['en' => 'Customer gifts', 'bn' => 'গিফট'], 'path' => '/admin/gifts'],
            ['title' => ['en' => 'Marketing campaigns', 'bn' => 'ক্যাম্পেইন'], 'path' => '/admin/campaigns'],
        ],
    ],
    'delivery' => [
        'roles' => ['admin', 'delivery_coordinator', 'warehouse_officer', 'sales_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Deliveries', 'bn' => 'ডেলিভারি'], 'path' => '/admin/deliveries/pod'],
            ['title' => ['en' => 'POD', 'bn' => 'POD'], 'path' => '/admin/deliveries/pod'],
            ['title' => ['en' => 'Vehicle loads', 'bn' => 'যান লোড'], 'path' => '/admin/vehicle-load'],
            ['title' => ['en' => 'Packing slips', 'bn' => 'প্যাকিং স্লিপ'], 'path' => '/admin/deliveries/packing-slips'],
        ],
    ],
    'profit-loss' => [
        'roles' => ['all', 'admin', 'accounts_officer', 'sales_officer', 'production_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Profit & loss', 'bn' => 'লাভ ও ক্ষতি'], 'path' => '/admin/reports/pl'],
            ['title' => ['en' => 'Production runs', 'bn' => 'উৎপাদন'], 'path' => '/admin/production'],
            ['title' => ['en' => 'Customer invoices', 'bn' => 'ইনভয়েস'], 'path' => '/admin/finance'],
            ['title' => ['en' => 'Journal entries', 'bn' => 'জার্নাল'], 'path' => '/admin/journals'],
        ],
    ],
    'accounting' => [
        'roles' => ['admin', 'accounts_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Accounting dashboard', 'bn' => 'হিসাব ড্যাশবোর্ড'], 'path' => '/admin/accounting-dashboard'],
            ['title' => ['en' => 'Customer invoices', 'bn' => 'গ্রাহক ইনভয়েস'], 'path' => '/admin/finance'],
            ['title' => ['en' => 'Expenses', 'bn' => 'খরচ'], 'path' => '/admin/expenses'],
            ['title' => ['en' => 'Expense category mapping', 'bn' => 'Expense mapping'], 'path' => '/admin/expense-categories'],
            ['title' => ['en' => 'Salary distributions', 'bn' => 'বেতন বিতরণ'], 'path' => '/admin/salary-distributions'],
            ['title' => ['en' => 'Journals', 'bn' => 'জার্নাল'], 'path' => '/admin/journals'],
            ['title' => ['en' => 'Chart of accounts', 'bn' => 'চার্ট অফ অ্যাকাউন্টস'], 'path' => '/admin/accounts'],
            ['title' => ['en' => 'Accounting periods', 'bn' => 'অ্যাকাউন্টিং পিরিয়ড'], 'path' => '/admin/accounting-periods'],
            ['title' => ['en' => 'Bank reconciliation', 'bn' => 'ব্যাংক মিলকরণ'], 'path' => '/admin/finance/reconciliation'],
        ],
    ],
    'money-setup' => [
        'roles' => ['all', 'admin', 'accounts_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Chart of accounts', 'bn' => 'চার্ট অফ অ্যাকাউন্টস'], 'path' => '/admin/accounts'],
            ['title' => ['en' => 'Payment methods', 'bn' => 'Payment methods'], 'path' => '/admin/payment-methods'],
            ['title' => ['en' => 'Accounting periods', 'bn' => 'অ্যাকাউন্টিং পিরিয়ড'], 'path' => '/admin/accounting-periods'],
            ['title' => ['en' => 'Customer invoices', 'bn' => 'গ্রাহক ইনভয়েস'], 'path' => '/admin/finance'],
            ['title' => ['en' => 'Agent advances', 'bn' => 'এজেন্ট অ্যাডভান্স'], 'path' => '/admin/agent-advances'],
            ['title' => ['en' => 'Bank reconciliation', 'bn' => 'ব্যাংক মিলকরণ'], 'path' => '/admin/finance/reconciliation'],
        ],
    ],
    'accounting-health-check' => [
        'roles' => ['all', 'admin', 'accounts_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Accounting dashboard', 'bn' => 'হিসাব ড্যাশবোর্ড'], 'path' => '/admin/accounting-dashboard'],
            ['title' => ['en' => 'Expenses', 'bn' => 'খরচ'], 'path' => '/admin/expenses'],
            ['title' => ['en' => 'Income statement', 'bn' => 'আয় বিবৃতি'], 'path' => '/admin/reports/pl'],
            ['title' => ['en' => 'Journal entries', 'bn' => 'জার্নাল'], 'path' => '/admin/journals'],
            ['title' => ['en' => 'Chart of accounts', 'bn' => 'চার্ট অফ অ্যাকাউন্টস'], 'path' => '/admin/accounts'],
            ['title' => ['en' => 'Trial balance', 'bn' => 'ট্রায়াল ব্যালেন্স'], 'path' => '/admin/reports/trial-balance'],
        ],
    ],
    'ledger-mapping' => [
        'roles' => ['all', 'admin', 'accounts_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Chart of accounts', 'bn' => 'COA'], 'path' => '/admin/accounts'],
            ['title' => ['en' => 'Journal entries', 'bn' => 'জার্নাল'], 'path' => '/admin/journals'],
            ['title' => ['en' => 'Expense category mapping', 'bn' => 'Expense mapping'], 'path' => '/admin/expense-categories'],
            ['title' => ['en' => 'General ledger report', 'bn' => 'GL রিপোর্ট'], 'path' => '/admin/reports/general-ledger'],
        ],
    ],
    'hr-payroll' => [
        'roles' => ['admin', 'accounts_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Employees', 'bn' => 'কর্মী'], 'path' => '/admin/employees'],
            ['title' => ['en' => 'Salary distributions', 'bn' => 'বেতন বিতরণ'], 'path' => '/admin/salary-distributions'],
            ['title' => ['en' => 'Payroll summary', 'bn' => 'পে-রোল সারাংশ'], 'path' => '/admin/reports/payroll'],
            ['title' => ['en' => 'Contracts', 'bn' => 'চুক্তি'], 'path' => '/admin/contracts'],
        ],
    ],
    'troubleshooting' => [
        'roles' => ['all'],
        'related_screens' => [
            ['title' => ['en' => 'Profit and loss', 'bn' => 'লাভ-ক্ষতি'], 'path' => '/admin/reports/pl'],
            ['title' => ['en' => 'Expenses', 'bn' => 'খরচ'], 'path' => '/admin/expenses'],
            ['title' => ['en' => 'Customer invoices', 'bn' => 'গ্রাহক ইনভয়েস'], 'path' => '/admin/finance'],
            ['title' => ['en' => 'Deliveries', 'bn' => 'ডেলিভারি'], 'path' => '/admin/deliveries'],
            ['title' => ['en' => 'Purchase orders', 'bn' => 'ক্রয় অর্ডার'], 'path' => '/admin/purchase-orders'],
            ['title' => ['en' => 'Goods receipts', 'bn' => 'GRN'], 'path' => '/admin/goods-receipts'],
        ],
    ],
    'reports' => [
        'roles' => ['all', 'admin', 'accounts_officer'],
        'related_screens' => [
            ['title' => ['en' => 'Reports dashboard', 'bn' => 'রিপোর্ট'], 'path' => '/admin/reports-dashboard'],
            ['title' => ['en' => 'P and L', 'bn' => 'লাভ-ক্ষতি'], 'path' => '/admin/reports/pl'],
            ['title' => ['en' => 'VAT report', 'bn' => 'VAT'], 'path' => '/admin/reports/vat'],
            ['title' => ['en' => 'Export center', 'bn' => 'এক্সপোর্ট'], 'path' => '/admin/export-center'],
            ['title' => ['en' => 'Logistics reports', 'bn' => 'লজিস্টিক্স রিপোর্ট'], 'path' => '/admin/reports/logistics'],
            ['title' => ['en' => 'Route cost vs sales', 'bn' => 'রুট খরচ'], 'path' => '/admin/reports/route-costs'],
        ],
    ],
];
