<?php

namespace App\Helpers;

use App\Models\MenuGroup;
use App\Support\ReportsCatalog;
use Illuminate\Support\Facades\Route;

class MenuHelper
{
    /**
     * Main entry point used by the sidebar.
     * Reads from the database if menu groups exist,
     * otherwise falls back to the legacy static config.
     */
    public static function getMenuGroups(): array
    {
        $groups = MenuGroup::with([
            'items.children' => function ($query) {
                $query->where('is_active', true)->orderBy('position');
            },
            'items.children.children' => function ($query) {
                $query->where('is_active', true)->orderBy('position');
            },
        ])
            ->where('is_active', true)
            ->orderBy('position')
            ->get();

        if ($groups->isEmpty()) {
            return self::translateMenuGroups(
                self::normalizeSidebarGroups(
                    self::applyRuntimeMenuLinks(self::getFallbackMenu())
                )
            );
        }

        $menuGroups = $groups->map(function (MenuGroup $group) {
            return [
                'title' => $group->title,
                'items' => $group->items
                    ->where('is_active', true)
                    ->sortBy('position')
                    ->values()
                    ->map(function ($item) {
                        $data = [
                            'name'       => $item->name,
                            'icon'       => $item->icon,
                            'path'       => $item->path,
                            'permission' => $item->permission,
                        ];

                        // Build submenu items as a flat list: direct children
                        // plus any children of those children. This keeps the
                        // sidebar at a single dropdown level.
                        $directChildren = $item->children
                            ->where('is_active', true)
                            ->sortBy('position')
                            ->values();

                        $subItems = collect();

                        foreach ($directChildren as $child) {
                            $subItems->push([
                                'name' => $child->name,
                                'path' => $child->path,
                                'permission' => $child->permission,
                            ]);

                            $grandChildren = $child->children
                                ->where('is_active', true)
                                ->sortBy('position')
                                ->values();

                            foreach ($grandChildren as $grandchild) {
                                $subItems->push([
                                    'name' => $grandchild->name,
                                    'path' => $grandchild->path,
                                    'permission' => $grandchild->permission,
                                ]);
                            }
                        }

                        if ($subItems->isNotEmpty()) {
                            $data['subItems'] = $subItems
                                ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                                ->values()
                                ->all();
                        }

                        return $data;
                    })
                    ->unique(fn (array $item) => mb_strtolower(trim(($item['name'] ?? '') . '|' . ($item['path'] ?? ''))))
                    ->values()
                    ->all(),
            ];
        })->all();

        return self::translateMenuGroups(
            self::normalizeSidebarGroups(
                self::applyRuntimeMenuLinks($menuGroups)
            )
        );
    }

    public static function isValidMenuPath(?string $path): bool
    {
        if ($path === null) {
            return true;
        }

        $path = trim($path);

        if ($path === '' || $path === '#') {
            return true;
        }

        $path = explode('#', $path, 2)[0];

        if (! str_starts_with($path, '/admin')) {
            return true;
        }

        return in_array($path, self::knownAdminPaths(), true);
    }

    public static function matchesCurrentPath(?string $menuPath, ?string $currentPath): bool
    {
        if ($menuPath === null || $currentPath === null) {
            return false;
        }

        $menuPath = rtrim(trim($menuPath), '/');
        $currentPath = '/' . trim($currentPath, '/');
        $currentPath = rtrim($currentPath, '/');

        if ($menuPath === '') {
            return false;
        }

        if ($menuPath === '/admin') {
            return $currentPath === '/admin';
        }

        if ($currentPath === $menuPath || str_starts_with($currentPath, $menuPath . '/')) {
            return true;
        }

        return self::matchesSiblingScreen($menuPath, $currentPath);
    }

    /**
     * Screens that belong to a menu item even when the URL is not under that item's path.
     */
    protected static function matchesSiblingScreen(string $menuPath, string $currentPath): bool
    {
        return match ($menuPath) {
            '/admin/deliveries/pod' => (bool) preg_match(
                '#^/admin/deliveries(?:/(?:create|optimize|\d+(?:/(?:edit|pod-pdf))?))?$#',
                $currentPath
            ),
            '/admin/deliveries/packing-slips' => (bool) preg_match(
                '#^/admin/deliveries/\d+/packing-slip$#',
                $currentPath
            ),
            default => false,
        };
    }

    /**
     * Breadcrumb trail for the global header from sidebar menu.
     *
     * @return list<array{label: string, path: ?string, current?: bool}>
     */
    public static function currentBreadcrumb(): array
    {
        $currentPath = '/' . trim(request()->path(), '/');
        $currentPath = rtrim($currentPath, '/') ?: '/';

        $bestMatch = null;

        foreach (self::getMenuGroups() as $group) {
            $groupTitle = trim($group['title'] ?? '');

            foreach ($group['items'] ?? [] as $item) {
                foreach ($item['subItems'] ?? [] as $subItem) {
                    $subPath = $subItem['path'] ?? null;

                    if (! self::matchesCurrentPath($subPath, $currentPath)) {
                        continue;
                    }

                    $depth = strlen(rtrim((string) $subPath, '/'));
                    $crumbs = [];

                    if ($groupTitle !== '') {
                        $crumbs[] = ['label' => $groupTitle, 'path' => null];
                    }

                    $itemPath = $item['path'] ?? null;
                    if ($itemPath && $itemPath !== '#' && $itemPath !== $subPath) {
                        $crumbs[] = ['label' => $item['name'], 'path' => $itemPath];
                    }

                    $crumbs[] = ['label' => $subItem['name'], 'path' => $subPath, 'current' => true];

                    if ($bestMatch === null || $depth > $bestMatch['depth']) {
                        $bestMatch = ['depth' => $depth, 'crumbs' => $crumbs];
                    }
                }

                $itemPath = $item['path'] ?? null;

                if (! $itemPath || $itemPath === '#') {
                    continue;
                }

                if (! self::matchesCurrentPath($itemPath, $currentPath)) {
                    continue;
                }

                $depth = strlen(rtrim($itemPath, '/'));
                $crumbs = [];

                if ($groupTitle !== '') {
                    $crumbs[] = ['label' => $groupTitle, 'path' => null];
                }

                $crumbs[] = ['label' => $item['name'], 'path' => $itemPath, 'current' => true];

                if ($bestMatch === null || $depth > $bestMatch['depth']) {
                    $bestMatch = ['depth' => $depth, 'crumbs' => $crumbs];
                }
            }
        }

        if ($bestMatch !== null) {
            return self::dedupeBreadcrumbLabels($bestMatch['crumbs']);
        }

        $routeName = request()->route()?->getName();

        if ($routeName === 'admin.reports.dashboard') {
            return self::dedupeBreadcrumbLabels([
                ['label' => self::reportsGroupLabel(), 'path' => '/admin/reports-dashboard'],
                ['label' => __('ui.dashboards.reports'), 'path' => null, 'current' => true],
            ]);
        }

        if ($routeName) {
            $hub = collect(ReportsCatalog::menuCategories())->first(
                fn (array $category) => ($category['hubRoute'] ?? null) === $routeName
            );

            if ($hub) {
                return self::dedupeBreadcrumbLabels([
                    ['label' => self::reportsGroupLabel(), 'path' => '/admin/reports-dashboard'],
                    ['label' => $hub['label'], 'path' => null, 'current' => true],
                ]);
            }

            $report = ReportsCatalog::findByRoute($routeName);

            if ($report) {
                $crumbs = [
                    ['label' => self::reportsGroupLabel(), 'path' => '/admin/reports-dashboard'],
                ];

                $menuCategory = $report['menuCategory'] ?? null;

                if ($menuCategory) {
                    $category = collect(ReportsCatalog::menuCategories())->firstWhere('key', $menuCategory);

                    if ($category && ! empty($category['hubRoute']) && $category['hubRoute'] !== $routeName) {
                        $crumbs[] = [
                            'label' => $category['label'],
                            'path' => ReportsCatalog::menuPath($category['hubRoute']),
                        ];
                    }
                }

                $crumbs[] = ['label' => $report['title'], 'path' => null, 'current' => true];

                return self::dedupeBreadcrumbLabels($crumbs);
            }
        }

        return self::dedupeBreadcrumbLabels([
            ['label' => __('ui.dashboards.home'), 'path' => '/admin', 'current' => true],
        ]);
    }

    /**
     * @param  list<array{label: string, path: ?string, current?: bool}>  $crumbs
     * @return list<array{label: string, path: ?string, current?: bool}>
     */
    protected static function dedupeBreadcrumbLabels(array $crumbs): array
    {
        $deduped = [];

        foreach ($crumbs as $crumb) {
            $label = trim($crumb['label'] ?? '');

            if ($label === '') {
                continue;
            }

            $previous = $deduped[array_key_last($deduped)] ?? null;

            if ($previous !== null && mb_strtolower($previous['label']) === mb_strtolower($label)) {
                if (! empty($crumb['current'])) {
                    $deduped[array_key_last($deduped)] = $crumb;
                }

                continue;
            }

            $deduped[] = $crumb;
        }

        return $deduped;
    }

    protected static function reportsGroupLabel(): string
    {
        foreach (self::getMenuGroups() as $group) {
            foreach ($group['items'] ?? [] as $item) {
                if (($item['path'] ?? null) === '/admin/reports-dashboard') {
                    $title = trim($group['title'] ?? '');

                    return $title !== '' ? $title : 'Reports & analytics';
                }
            }
        }

        return 'Reports & analytics';
    }

    public static function knownAdminPaths(): array
    {
        static $knownPaths = null;

        if ($knownPaths !== null) {
            return $knownPaths;
        }

        $knownPaths = collect(Route::getRoutes())
            ->filter(function ($route) {
                return in_array('GET', $route->methods(), true)
                    && ! str_contains($route->uri(), '{');
            })
            ->map(fn ($route) => '/' . ltrim($route->uri(), '/'))
            ->all();

        return $knownPaths;
    }

    /**
     * Static menu structure used for seeding and as a fallback
     * when no menu_groups records exist yet.
     */
    public static function getFallbackMenu(): array
    {
        return [
            [
                'key' => 'dashboard',
                'title' => '',
                'items' => [
                    [
                        'name' => 'Dashboard',
                        'icon' => 'dashboard',
                        'path' => '/admin',
                    ],
                ],
            ],
            [
                'key' => 'products-materials',
                'title' => 'Products & Materials',
                'items' => [
                    [
                        'name' => 'Products & Materials',
                        'icon' => 'products',
                        'path' => '#',
                        'permission' => 'control.products',
                        'subItems' => [
                            ['name' => 'Products', 'path' => '/admin/products', 'permission' => 'control.products'],
                            ['name' => 'Materials (raw / service)', 'path' => '/admin/materials', 'permission' => 'control.products'],
                            ['name' => 'Material categories', 'path' => '/admin/material-categories', 'permission' => 'control.products'],
                            ['name' => 'Packaging types', 'path' => '/admin/packaging', 'permission' => 'control.products'],
                            ['name' => 'Tax & VAT classes', 'path' => '/admin/tax-classes', 'permission' => 'control.products'],
                            ['name' => 'Price lists', 'path' => '/admin/products-price-list', 'permission' => 'control.products'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'manufacturing',
                'title' => 'Manufacturing',
                'items' => [
                    [
                        'name' => 'Manufacturing',
                        'icon' => 'manufacturing',
                        'path' => '#',
                        'permission' => 'manufacturing.manage',
                        'subItems' => [
                            ['name' => 'Manufacturing dashboard', 'path' => '/admin/manufacturing-dashboard', 'permission' => 'manufacturing.manage'],
                            ['name' => 'BOMs (Bill of Materials)', 'path' => '/admin/boms', 'permission' => 'manufacturing.manage'],
                            ['name' => 'Production orders & runs', 'path' => '/admin/production', 'permission' => 'manufacturing.manage'],
                            ['name' => 'Pending receipts', 'path' => '/admin/production/pending-receipts', 'permission' => 'manufacturing.manage'],
                            ['name' => 'Batches & lots', 'path' => '/admin/batches', 'permission' => 'manufacturing.manage'],
                            ['name' => 'Manufacturing master', 'path' => '/admin/manufacturing-master', 'permission' => 'manufacturing.manage'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'supplier-list',
                'title' => 'Supplier List',
                'items' => [
                    [
                        'name' => 'Supplier List',
                        'icon' => 'suppliers',
                        'path' => '/admin/suppliers',
                        'permission' => 'control.suppliers',
                    ],
                ],
            ],
            [
                'key' => 'purchase',
                'title' => 'Purchase',
                'items' => [
                    [
                        'name' => 'Purchase',
                        'icon' => 'suppliers',
                        'path' => '#',
                        'permission' => 'control.suppliers',
                        'subItems' => [
                            ['name' => 'Purchase orders', 'path' => '/admin/purchase-orders', 'permission' => 'control.suppliers'],
                            ['name' => 'Goods receipts (GRN)', 'path' => '/admin/goods-receipts', 'permission' => 'inventory.grn.create'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'inventory-warehouse',
                'title' => 'Inventory & Warehouse',
                'items' => [
                    [
                        'name' => 'Inventory & Warehouse',
                        'icon' => 'inventory',
                        'path' => '#',
                        'permission' => 'inventory.manage',
                        'subItems' => [
                            ['name' => 'Inventory dashboard', 'path' => '/admin/inventory', 'permission' => 'inventory.manage'],
                            ['name' => 'Material stock', 'path' => '/admin/inventory/materials', 'permission' => 'inventory.manage'],
                            ['name' => 'Low stock', 'path' => '/admin/reports/low-stock', 'permission' => 'inventory.manage'],
                            ['name' => 'MRP suggestions', 'path' => '/admin/mrp', 'permission' => 'inventory.manage'],
                            ['name' => 'Stock movements', 'path' => '/admin/stock/movements', 'permission' => 'inventory.manage'],
                            ['name' => 'Transfers', 'path' => '/admin/stock/transfers', 'permission' => 'inventory.manage'],
                            ['name' => 'Inventory adjustments', 'path' => '/admin/stock/audit', 'permission' => 'inventory.manage'],
                            ['name' => 'Warehouse dashboard', 'path' => '/admin/warehouses-dashboard', 'permission' => 'control.warehouses'],
                            ['name' => 'Warehouses', 'path' => '/admin/warehouses', 'permission' => 'control.warehouses'],
                            ['name' => 'Warehouse locations', 'path' => '/admin/warehouse-locations', 'permission' => 'control.warehouses'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'logistics-delivery',
                'title' => 'Logistics & Delivery',
                'items' => [
                    [
                        'name' => 'Logistics & Delivery',
                        'icon' => 'warehouses',
                        'path' => '#',
                        'permission' => 'control.warehouses',
                        'subItems' => [
                            ['name' => 'Logistics master', 'path' => '/admin/logistics-master', 'permission' => 'control.warehouses'],
                            ['name' => 'Logistics dashboard', 'path' => '/admin/logistics', 'permission' => 'control.warehouses'],
                            ['name' => 'Vehicle loads', 'path' => '/admin/vehicle-load', 'permission' => 'control.warehouses'],
                            ['name' => 'Fleet expenses', 'path' => '/admin/fleet-expenses', 'permission' => 'control.warehouses'],
                            ['name' => 'Vehicle registry', 'path' => '/admin/vehicles', 'permission' => 'control.warehouses'],
                            ['name' => 'Logistics bills', 'path' => '/admin/logistics-bills', 'permission' => 'control.warehouses'],
                            ['name' => 'Transport carriers', 'path' => '/admin/logistics/carriers', 'permission' => 'control.warehouses'],
                            ['name' => 'Delivery zones & routes', 'path' => '/admin/delivery-routes', 'permission' => 'control.warehouses'],
                            ['name' => 'Deliveries & POD', 'path' => '/admin/deliveries/pod', 'permission' => 'control.warehouses'],
                            ['name' => 'Packing slips', 'path' => '/admin/deliveries/packing-slips', 'permission' => 'control.warehouses'],
                            ['name' => 'Picking lists', 'path' => '/admin/orders-picking', 'permission' => 'sales.manage'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'agent-list',
                'title' => 'Agent List',
                'items' => [
                    [
                        'name' => 'Agent List',
                        'icon' => 'agents',
                        'path' => '#',
                        'permission' => 'control.agents',
                        'subItems' => [
                            ['name' => 'Agent master', 'path' => '/admin/agent-master', 'permission' => 'control.agents'],
                            ['name' => 'Agents', 'path' => '/admin/agents', 'permission' => 'control.agents'],
                            ['name' => 'Commission overview', 'path' => '/admin/commission-rules', 'permission' => 'control.agents'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'clients',
                'title' => 'Clients',
                'items' => [
                    [
                        'name' => 'Clients',
                        'icon' => 'agents',
                        'path' => '/admin/clients',
                        'permission' => 'sales.manage',
                    ],
                ],
            ],
            [
                'key' => 'crm',
                'title' => 'CRM',
                'items' => [
                    [
                        'name' => 'CRM',
                        'icon' => 'sales',
                        'path' => '/admin/crm',
                        'permission' => 'sales.manage',
                        'subItems' => [
                            ['name' => 'CRM master', 'path' => '/admin/crm-master', 'permission' => 'sales.manage'],
                            ['name' => 'Sales dashboard', 'path' => '/admin/sales-dashboard', 'permission' => 'sales.manage'],
                            ['name' => 'Sales orders', 'path' => '/admin/orders', 'permission' => 'sales.manage'],
                            ['name' => 'Sales targets', 'path' => '/admin/sales-targets', 'permission' => 'sales.manage'],
                            ['name' => 'Returns', 'path' => '/admin/returns/customer', 'permission' => 'sales.manage'],
                            ['name' => 'Customer gifts', 'path' => '/admin/gifts', 'permission' => 'sales.manage'],
                            ['name' => 'Marketing campaigns', 'path' => '/admin/campaigns', 'permission' => 'sales.manage'],
                            ['name' => 'Commission report', 'path' => '/admin/commissions', 'permission' => 'sales.manage'],
                            ['name' => 'Commission settlements', 'path' => '/admin/settlements', 'permission' => 'sales.manage'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'hr-employee',
                'title' => 'HR & Employee',
                'items' => [
                    [
                        'name' => 'HR & Employee',
                        'icon' => 'employees',
                        'path' => '#',
                        'permission' => 'control.employees',
                        'subItems' => [
                            ['name' => 'Employees', 'path' => '/admin/employees', 'permission' => 'control.employees'],
                            ['name' => 'HR master', 'path' => '/admin/hr-master', 'permission' => 'control.employees'],
                            ['name' => 'Contracts', 'path' => '/admin/contracts', 'permission' => 'control.employees'],
                            ['name' => 'Contract templates', 'path' => '/admin/contract-templates', 'permission' => 'control.employees'],
                            ['name' => 'Allowances', 'path' => '/admin/allowances', 'permission' => 'control.employees'],
                            ['name' => 'Equipment', 'path' => '/admin/equipment', 'permission' => 'control.employees'],
                            ['name' => 'Leaves', 'path' => '/admin/leaves', 'permission' => 'control.employees'],
                            ['name' => 'Overtime', 'path' => '/admin/overtime', 'permission' => 'control.employees'],
                            ['name' => 'Location logs', 'path' => '/admin/locations', 'permission' => 'control.employees'],
                            ['name' => 'Badges', 'path' => '/admin/badges', 'permission' => 'control.employees'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'accounting-finance',
                'title' => 'Accounting & Finance',
                'items' => [
                    [
                        'name' => 'Accounting & Finance',
                        'icon' => 'accounting',
                        'path' => '#',
                        'permission' => 'accounting.manage',
                        'subItems' => [
                            ['name' => 'Accounting dashboard', 'path' => '/admin/accounting-dashboard', 'permission' => 'accounting.manage'],
                            ['name' => 'Customer invoices', 'path' => '/admin/finance', 'permission' => 'accounting.manage'],
                            ['name' => 'Agent advances', 'path' => '/admin/agent-advances', 'permission' => 'accounting.manage'],
                            ['name' => 'Purchase bills', 'path' => '/admin/bills', 'permission' => 'accounting.manage'],
                            ['name' => 'Expenses', 'path' => '/admin/expenses', 'permission' => 'accounting.manage'],
                            ['name' => 'Payment methods', 'path' => '/admin/payment-methods', 'permission' => 'accounting.manage'],
                            ['name' => 'Ledger gaps', 'path' => '/admin/ledger-gaps', 'permission' => 'accounting.manage'],
                            ['name' => 'Salary distributions', 'path' => '/admin/salary-distributions', 'permission' => 'accounting.manage'],
                            ['name' => 'Chart of accounts', 'path' => '/admin/accounts', 'permission' => 'accounting.manage'],
                            ['name' => 'Journal entries', 'path' => '/admin/journals', 'permission' => 'accounting.manage'],
                            ['name' => 'Accounting activity', 'path' => '/admin/accounting-activity', 'permission' => 'accounting.manage'],
                            ['name' => 'Accounting periods', 'path' => '/admin/accounting-periods', 'permission' => 'accounting.manage'],
                            ['name' => 'Bank reconciliation', 'path' => '/admin/finance/reconciliation', 'permission' => 'accounting.manage'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'reports-analytics',
                'title' => 'Reports & analytics',
                'items' => [
                    [
                        'name' => 'Data export',
                        'icon' => 'export',
                        'path' => '#',
                        'subItems' => [
                            ['name' => 'Export center', 'path' => '/admin/export-center'],
                            ['name' => 'Tally export', 'path' => '/admin/export-center?module=tally-xml', 'permission' => 'accounting.manage'],
                        ],
                    ],
                    [
                        'name' => 'Reports dashboard',
                        'icon' => 'reports',
                        'path' => '/admin/reports-dashboard',
                        'permission' => 'reports.view',
                    ],
                    [
                        'name' => 'Financial statements',
                        'icon' => 'reports',
                        'path' => '#',
                        'permission' => 'reports.view',
                        'subItems' => [
                            ['name' => 'Income statement', 'path' => '/admin/reports/income-statement', 'permission' => 'reports.view'],
                            ['name' => 'Balance sheet', 'path' => '/admin/reports/balance-sheet', 'permission' => 'reports.view'],
                            ['name' => 'Cash flow', 'path' => '/admin/reports/cash-flow', 'permission' => 'reports.view'],
                            ['name' => 'VAT report', 'path' => '/admin/reports/vat-report', 'permission' => 'reports.view'],
                        ],
                    ],
                    [
                        'name' => 'Receivables & payables',
                        'icon' => 'chart',
                        'path' => '#',
                        'permission' => 'reports.view',
                        'subItems' => [
                            ['name' => 'AR aging', 'path' => '/admin/reports/ar-aging', 'permission' => 'reports.view'],
                            ['name' => 'AP aging', 'path' => '/admin/reports/ap-aging', 'permission' => 'reports.view'],
                        ],
                    ],
                    [
                        'name' => 'Inventory & production',
                        'icon' => 'inventory',
                        'path' => '/admin/reports/operations',
                        'permission' => 'reports.view',
                        'subItems' => [
                            ['name' => 'Operations hub', 'path' => '/admin/reports/operations', 'permission' => 'reports.view'],
                            ['name' => 'Inventory valuation', 'path' => '/admin/reports/inventory-valuation', 'permission' => 'reports.view'],
                            ['name' => 'Production reports', 'path' => '/admin/reports/production-summary', 'permission' => 'reports.view'],
                            ['name' => 'Batch traceability', 'path' => '/admin/reports/batch-trace', 'permission' => 'reports.view'],
                        ],
                    ],
                    [
                        'name' => 'Accountant tools',
                        'icon' => 'ledger',
                        'path' => '/admin/reports/accountant',
                        'permission' => 'reports.view',
                        'subItems' => [
                            ['name' => 'Accountant hub', 'path' => '/admin/reports/accountant', 'permission' => 'reports.view'],
                            ['name' => 'Trial balance', 'path' => '/admin/reports/trial-balance', 'permission' => 'reports.view'],
                            ['name' => 'General ledger', 'path' => '/admin/reports/general-ledger', 'permission' => 'reports.view'],
                            ['name' => 'Payroll summary', 'path' => '/admin/reports/payroll-summary', 'permission' => 'reports.view'],
                        ],
                    ],
                    [
                        'name' => 'Agent performance',
                        'icon' => 'chart',
                        'path' => '/admin/reports/agent-performance',
                        'permission' => 'reports.view',
                    ],
                ],
            ],
            [
                'key' => 'help-learning',
                'title' => 'Help & learning',
                'items' => [
                    [
                        'name' => 'Learning Hub',
                        'icon' => 'system',
                        'path' => '/admin/learning-hub',
                    ],
                    [
                        'name' => 'Help',
                        'icon' => 'system',
                        'path' => '#',
                        'subItems' => [
                            ['name' => 'Client manual', 'path' => '/admin/client-guide'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'administration',
                'title' => 'Administration',
                'items' => [
                    [
                        'name' => 'System settings',
                        'icon' => 'settings',
                        'path' => '#',
                        'permission' => 'system.settings',
                        'subItems' => [
                            ['name' => 'Application settings', 'path' => '/admin/settings', 'permission' => 'system.settings'],
                            ['name' => 'User manager', 'path' => '/admin/users', 'permission' => 'roles.manage'],
                            ['name' => 'Role manager', 'path' => '/admin/roles', 'permission' => 'roles.manage'],
                            ['name' => 'Permission manager', 'path' => '/admin/permissions', 'permission' => 'permissions.manage'],
                            ['name' => 'Menu manager', 'path' => '/admin/menu', 'permission' => 'permissions.manage'],
                            ['name' => 'Webhook endpoints', 'path' => '/admin/webhooks', 'permission' => 'system.settings'],
                        ],
                    ],
                ],
            ],
        ];
    }

    protected static function ensureSystemSettingsLinks(array $groups): array
    {
        foreach ($groups as &$group) {
            foreach ($group['items'] as &$item) {
                if (mb_strtolower($item['name'] ?? '') !== 'system settings') {
                    continue;
                }

                $subItems = collect($item['subItems'] ?? []);
                $subItems->push([
                    'name' => 'Webhook endpoints',
                    'path' => '/admin/webhooks',
                    'permission' => 'system.settings',
                ]);

                $item['subItems'] = $subItems
                    ->reject(fn (array $sub) => mb_strtolower(trim($sub['name'] ?? '')) === 'client manual')
                    ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                    ->values()
                    ->all();
            }
        }

        return $groups;
    }

    protected static function ensureWarehouseLocationLinks(array $groups): array
    {
        foreach ($groups as &$group) {
            foreach ($group['items'] as &$item) {
                $itemName = mb_strtolower($item['name'] ?? '');
                if ($itemName !== 'warehouses' && $itemName !== 'warehouse') {
                    continue;
                }

                $subItems = collect($item['subItems'] ?? []);
                $subItems->prepend([
                    'name' => 'Warehouse dashboard',
                    'path' => '/admin/warehouses-dashboard',
                    'permission' => 'control.warehouses',
                ]);
                $subItems->push([
                    'name' => 'Warehouse locations',
                    'path' => '/admin/warehouse-locations',
                    'permission' => 'control.warehouses',
                ]);

                $item['subItems'] = $subItems
                    ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                    ->values()
                    ->all();
            }
        }

        return $groups;
    }

    protected static function ensureAgentAdvanceLinks(array $groups): array
    {
        foreach ($groups as &$group) {
            foreach ($group['items'] as &$item) {
                if (mb_strtolower($item['name'] ?? '') !== 'accounting') {
                    continue;
                }

                $subItems = collect($item['subItems'] ?? []);
                $subItems->push([
                    'name' => 'Agent advances',
                    'path' => '/admin/agent-advances',
                    'permission' => 'accounting.manage',
                ]);

                $item['subItems'] = $subItems
                    ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                    ->values()
                    ->all();
            }
        }

        return $groups;
    }

    protected static function ensureStockMovementLinks(array $groups): array
    {
        foreach ($groups as &$group) {
            foreach ($group['items'] as &$item) {
                if (mb_strtolower($item['name'] ?? '') !== 'inventory') {
                    continue;
                }

                $subItems = collect($item['subItems'] ?? []);
                $subItems->push([
                    'name' => 'Stock movements',
                    'path' => '/admin/stock/movements',
                    'permission' => 'inventory.manage',
                ]);

                $item['subItems'] = $subItems
                    ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                    ->values()
                    ->all();
            }
        }

        return $groups;
    }

    protected static function placeAccountingLink(\Illuminate\Support\Collection $subItems, array $link, string $afterPath): \Illuminate\Support\Collection
    {
        $subItems = $subItems
            ->reject(fn (array $sub) => trim($sub['path'] ?? '') === $link['path'])
            ->values();

        $index = $subItems->search(fn (array $sub) => trim($sub['path'] ?? '') === $afterPath);

        if ($index === false) {
            $subItems->push($link);

            return $subItems->values();
        }

        $subItems->splice($index + 1, 0, [$link]);

        return $subItems->values();
    }

    protected static function ensurePhase1AccountingLinks(array $groups): array
    {
        foreach ($groups as &$group) {
            foreach ($group['items'] as &$item) {
                $itemName = mb_strtolower(trim($item['name'] ?? ''));

                if ($itemName === 'accounting') {
                    $subItems = collect($item['subItems'] ?? []);
                    foreach ([
                        ['name' => 'Journal entries', 'path' => '/admin/journals', 'permission' => 'accounting.manage'],
                        ['name' => 'Accounting periods', 'path' => '/admin/accounting-periods', 'permission' => 'accounting.manage'],
                        ['name' => 'Bank reconciliation', 'path' => '/admin/finance/reconciliation', 'permission' => 'accounting.manage'],
                    ] as $link) {
                        $subItems->push($link);
                    }

                    $subItems = self::placeAccountingLink($subItems, [
                        'name' => 'Ledger gaps',
                        'path' => '/admin/ledger-gaps',
                        'permission' => 'accounting.manage',
                    ], '/admin/expenses');
                    $subItems = self::placeAccountingLink($subItems, [
                        'name' => 'Accounting activity',
                        'path' => '/admin/accounting-activity',
                        'permission' => 'accounting.manage',
                    ], '/admin/journals');
                    $subItems = self::placeAccountingLink($subItems, [
                        'name' => 'Payment methods',
                        'path' => '/admin/payment-methods',
                        'permission' => 'accounting.manage',
                    ], '/admin/expenses');

                    $item['subItems'] = $subItems
                        ->reject(fn (array $sub) => str_contains(trim($sub['path'] ?? ''), 'module=tally-xml'))
                        // Category mapping lives under Expenses, not the Accounting root menu.
                        ->reject(fn (array $sub) => trim($sub['path'] ?? '') === '/admin/expense-categories')
                        ->map(function (array $sub) {
                            if (trim($sub['path'] ?? '') === '/admin/payment-methods') {
                                $sub['name'] = 'Payment methods';
                            }

                            return $sub;
                        })
                        ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                        ->values()
                        ->all();
                }

                if ($itemName === 'inventory & production') {
                    $subItems = collect($item['subItems'] ?? []);
                    foreach ([
                        ['name' => 'Batch traceability', 'path' => '/admin/reports/batch-trace', 'permission' => 'reports.view'],
                    ] as $link) {
                        $subItems->push($link);
                    }

                    $item['subItems'] = $subItems
                        ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                        ->values()
                        ->all();
                }

                if ($itemName === 'accountant tools') {
                    $subItems = collect($item['subItems'] ?? []);
                    foreach ([
                        ['name' => 'Trial balance', 'path' => '/admin/reports/trial-balance', 'permission' => 'reports.view'],
                        ['name' => 'General ledger', 'path' => '/admin/reports/general-ledger', 'permission' => 'reports.view'],
                    ] as $link) {
                        $subItems->push($link);
                    }

                    $item['subItems'] = $subItems
                        ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                        ->values()
                        ->all();
                }

                if ($itemName === 'inventory') {
                    $subItems = collect($item['subItems'] ?? []);
                    foreach ([
                        ['name' => 'Low stock', 'path' => '/admin/reports/low-stock', 'permission' => 'inventory.manage'],
                        ['name' => 'MRP suggestions', 'path' => '/admin/mrp', 'permission' => 'inventory.manage'],
                    ] as $link) {
                        $subItems->push($link);
                    }

                    $item['subItems'] = $subItems
                        ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                        ->values()
                        ->all();
                }
            }
        }

        return $groups;
    }

    protected static function applyRuntimeMenuLinks(array $groups): array
    {
        return self::ensureHrMasterLink(
            self::ensurePhase1AccountingLinks(
            self::ensureStockMovementLinks(
                self::ensureAgentAdvanceLinks(
                    self::ensureWarehouseLocationLinks(
                        self::ensureReportsMenuFromCatalog(
                            self::ensureExportCenterLink(
                                self::ensureLearningHubLink(
                                    self::ensureSystemSettingsLinks($groups)
                                )
                            )
                        )
                    )
                )
            )
            )
        );
    }

    protected static function ensureHrMasterLink(array $groups): array
    {
        foreach ($groups as &$group) {
            foreach ($group['items'] as &$item) {
                $subItems = collect($item['subItems'] ?? []);
                $hasEmployees = $subItems->contains(fn (array $sub) => trim($sub['path'] ?? '') === '/admin/employees');
                if (! $hasEmployees) {
                    continue;
                }

                $employeesIndex = $subItems->search(fn (array $sub) => trim($sub['path'] ?? '') === '/admin/employees');
                $link = [
                    'name' => 'HR master',
                    'path' => '/admin/hr-master',
                    'permission' => 'control.employees',
                ];

                if ($employeesIndex === false) {
                    $subItems->push($link);
                } else {
                    $subItems->splice($employeesIndex + 1, 0, [$link]);
                }

                $item['subItems'] = $subItems
                    ->unique(fn (array $sub) => mb_strtolower(trim($sub['path'] ?? '')))
                    ->values()
                    ->all();
            }
        }

        return $groups;
    }

    protected static function ensureReportsMenuFromCatalog(array $groups): array
    {
        foreach ($groups as &$group) {
            if (mb_strtolower(trim($group['title'] ?? '')) !== 'reports & analytics') {
                continue;
            }

            $catalogItems = \App\Support\ReportsCatalog::sidebarMenuItems();
            $dataExport = [
                'name' => 'Data export',
                'icon' => 'export',
                'path' => '#',
                'subItems' => [
                    ['name' => 'Export center', 'path' => '/admin/export-center'],
                    ['name' => 'Tally export', 'path' => '/admin/export-center?module=tally-xml', 'permission' => 'accounting.manage'],
                ],
            ];

            $group['items'] = collect($catalogItems)->push($dataExport)->values()->all();
            break;
        }

        return $groups;
    }

    protected static function ensureLearningHubLink(array $groups): array
    {
        $path = '/admin/learning-hub';

        foreach ($groups as $group) {
            foreach ($group['items'] ?? [] as $item) {
                if (trim($item['path'] ?? '') === $path) {
                    return $groups;
                }

                foreach ($item['subItems'] ?? [] as $subItem) {
                    if (trim($subItem['path'] ?? '') === $path) {
                        return $groups;
                    }
                }
            }
        }

        foreach ($groups as &$group) {
            if (mb_strtolower(trim($group['title'] ?? '')) !== 'help & learning') {
                continue;
            }

            $items = collect($group['items'] ?? []);
            $items->prepend([
                'name' => 'Learning Hub',
                'icon' => 'system',
                'path' => $path,
            ]);

            $group['items'] = $items->values()->all();
            break;
        }

        return $groups;
    }

    protected static function ensureExportCenterLink(array $groups): array
    {
        $path = '/admin/export-center';

        foreach ($groups as &$group) {
            if (mb_strtolower(trim($group['title'] ?? '')) !== 'reports & analytics') {
                continue;
            }

            $items = collect($group['items'] ?? []);

            // Remove legacy standalone / overview links.
            $items = $items
                ->reject(fn (array $item) => trim($item['path'] ?? '') === $path)
                ->values();

            foreach ($items as &$item) {
                if (mb_strtolower(trim($item['name'] ?? '')) !== 'reports') {
                    continue;
                }

                $item['subItems'] = collect($item['subItems'] ?? [])
                    ->reject(fn (array $sub) => trim($sub['path'] ?? '') === $path)
                    ->values()
                    ->all();
            }
            unset($item);

            $hasDataExport = $items->contains(
                fn (array $item) => mb_strtolower(trim($item['name'] ?? '')) === 'data export'
            );

            if (! $hasDataExport) {
                $items->push([
                    'name' => 'Data export',
                    'icon' => 'export',
                    'path' => '#',
                    'subItems' => [
                        ['name' => 'Export center', 'path' => $path],
                        ['name' => 'Tally export', 'path' => '/admin/export-center?module=tally-xml', 'permission' => 'accounting.manage'],
                    ],
                ]);
            } else {
                foreach ($items as &$item) {
                    if (mb_strtolower(trim($item['name'] ?? '')) !== 'data export') {
                        continue;
                    }

                    $item['subItems'] = collect($item['subItems'] ?? [])
                        ->push([
                            'name' => 'Tally export',
                            'path' => '/admin/export-center?module=tally-xml',
                            'permission' => 'accounting.manage',
                        ])
                        ->unique(fn (array $sub) => mb_strtolower(trim(($sub['name'] ?? '') . '|' . ($sub['path'] ?? ''))))
                        ->values()
                        ->all();
                }
                unset($item);
            }

            $group['items'] = $items->values()->all();
            break;
        }

        // Strip export link from Overview if it exists in older menus.
        foreach ($groups as &$group) {
            if (mb_strtolower(trim($group['title'] ?? '')) !== 'overview') {
                continue;
            }

            $group['items'] = collect($group['items'] ?? [])
                ->reject(fn (array $item) => trim($item['path'] ?? '') === $path)
                ->values()
                ->all();
        }

        return $groups;
    }

    protected static function normalizeSidebarGroups(array $groups): array
    {
        foreach ($groups as &$group) {
            $groupTitle = mb_strtolower(trim($group['title'] ?? ''));

            if ($groupTitle === 'overview') {
                $group['title'] = '';
            }

            foreach ($group['items'] as &$item) {
                $subItems = collect($item['subItems'] ?? []);

                if ($groupTitle !== 'reports & analytics') {
                    $subItems = $subItems->reject(function (array $subItem) {
                        $name = mb_strtolower(trim($subItem['name'] ?? ''));
                        $path = trim($subItem['path'] ?? '');

                        return ($name === 'production analysis' && $path === '/admin/reports/production-summary')
                            || ($name === 'help & configuration guide' && $path === '/admin/help')
                            || $path === '/admin/help';
                    });
                }

                $item['subItems'] = $subItems->values()->all();
            }
        }

        return $groups;
    }

    /**
     * @param  array<int, array<string, mixed>>  $groups
     * @return array<int, array<string, mixed>>
     */
    protected static function translateMenuGroups(array $groups): array
    {
        if (app()->getLocale() === 'en') {
            return $groups;
        }

        foreach ($groups as &$group) {
            $title = trim($group['title'] ?? '');
            if ($title !== '') {
                $group['title'] = self::translateMenuGroupTitle($title);
            }

            foreach ($group['items'] as &$item) {
                $item['name'] = self::translateMenuLabel($item['name'] ?? '', $item['path'] ?? null);

                if (! empty($item['subItems']) && is_array($item['subItems'])) {
                    foreach ($item['subItems'] as &$subItem) {
                        $subItem['name'] = self::translateMenuLabel(
                            $subItem['name'] ?? '',
                            $subItem['path'] ?? null
                        );
                    }
                    unset($subItem);
                }
            }
            unset($item);
        }
        unset($group);

        return $groups;
    }

    public static function translateMenuLabel(string $label, ?string $path = null): string
    {
        if (app()->getLocale() === 'en' || $label === '') {
            return $label;
        }

        $pathKey = self::menuPathKey($path);
        if ($pathKey) {
            $translated = trans('menu.paths.' . $pathKey);
            if ($translated !== 'menu.paths.' . $pathKey) {
                return $translated;
            }
        }

        $translated = trans('menu.items.' . $label);
        if ($translated !== 'menu.items.' . $label) {
            return $translated;
        }

        return $label;
    }

    protected static function translateMenuGroupTitle(string $title): string
    {
        if (app()->getLocale() === 'en' || $title === '') {
            return $title;
        }

        $translated = trans('menu.groups.' . $title);
        if ($translated !== 'menu.groups.' . $title) {
            return $translated;
        }

        return $title;
    }

    public static function menuPathKey(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $path = trim($path);
        if ($path === '' || $path === '#') {
            return null;
        }

        return str_replace(['/', '-'], '_', ltrim($path, '/'));
    }

    public static function getIconSvg(string $key): string
    {
        // Simple icon set, reused across the sidebar.
        $icons = [
            'dashboard' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path fill-rule="evenodd" clip-rule="evenodd" d="M5.5 3.25C4.25736 3.25 3.25 4.25736 3.25 5.5V9C3.25 10.2426 4.25736 11.25 5.5 11.25H9C10.2426 11.25 11.25 10.2426 11.25 9V5.5C11.25 4.25736 10.2426 3.25 9 3.25H5.5ZM4.75 5.5C4.75 5.08579 5.08579 4.75 5.5 4.75H9C9.41421 4.75 9.75 5.08579 9.75 5.5V9C9.75 9.41421 9.41421 9.75 9 9.75H5.5C5.08579 9.75 4.75 9.41421 4.75 9V5.5ZM5.5 12.75C4.25736 12.75 3.25 13.7574 3.25 15V18.5C3.25 19.7426 4.25736 20.75 5.5 20.75H9C10.2426 20.75 11.25 19.7426 11.25 18.5V15C11.25 13.7574 10.2426 12.75 9 12.75H5.5ZM4.75 15C4.75 14.5858 5.08579 14.25 5.5 14.25H9C9.41421 14.25 9.75 14.5858 9.75 15V18.5C9.75 18.9142 9.41421 19.25 9 19.25H5.5C5.08579 19.25 4.75 18.9142 4.75 18.5V15ZM12.75 5.5C12.75 4.25736 13.7574 3.25 15 3.25H18.5C19.7426 3.25 20.75 4.25736 20.75 5.5V9C20.75 10.2426 19.7426 11.25 18.5 11.25H15C13.7574 11.25 12.75 10.2426 12.75 9V5.5ZM15 4.75C14.5858 4.75 14.25 5.08579 14.25 5.5V9C14.25 9.41421 14.5858 9.75 15 9.75H18.5C18.9142 9.75 19.25 9.41421 19.25 9V5.5C19.25 5.08579 18.9142 4.75 18.5 4.75H15ZM15 12.75C13.7574 12.75 12.75 13.7574 12.75 15V18.5C12.75 19.7426 13.7574 20.75 15 20.75H18.5C19.7426 20.75 20.75 19.7426 20.75 18.5V15C20.75 13.7574 19.7426 12.75 18.5 12.75H15ZM14.25 15C14.25 14.5858 14.5858 14.25 15 14.25H18.5C18.9142 14.25 19.25 14.5858 19.25 15V18.5C19.25 18.9142 18.9142 19.25 18.5 19.25H15C14.5858 19.25 14.25 18.9142 14.25 18.5V15Z" fill="currentColor"/>
</svg>
SVG,
            'products' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M4 9L12 4L20 9V15L12 20L4 15V9Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
  <path d="M4 9L12 14L20 9" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
</svg>
SVG,
            'agents' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <circle cx="12" cy="7.5" r="3.5" stroke="currentColor" stroke-width="1.5"/>
  <path d="M5 19C6.4 16.5 8.9 15 12 15C15.1 15 17.6 16.5 19 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG,
            'suppliers' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <rect x="3" y="7" width="11" height="10" rx="2" stroke="currentColor" stroke-width="1.5"/>
  <path d="M14 10H18L21 13V17H18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
            'warehouses' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M4 10L12 4L20 10V20H4V10Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
  <path d="M9 20V13H15V20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG,
            'employees' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <circle cx="8" cy="9" r="3" stroke="currentColor" stroke-width="1.5"/>
  <circle cx="16" cy="9" r="3" stroke="currentColor" stroke-width="1.5"/>
  <path d="M3 19C3.8 16.8 5.6 15.5 8 15.5C10.4 15.5 12.2 16.8 13 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M11 19C11.8 16.8 13.6 15.5 16 15.5C18.4 15.5 20.2 16.8 21 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG,
            'settings' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.5"/>
  <path d="M4 12H2M22 12H20M12 4V2M12 22V20M6.2 6.2L4.8 4.8M19.2 19.2L17.8 17.8M17.8 6.2L19.2 4.8M4.8 19.2L6.2 17.8"
        stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG,
            'system' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <rect x="4" y="5" width="16" height="12" rx="2" stroke="currentColor" stroke-width="1.5"/>
  <path d="M9 20H15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M12 17V20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M8 9H16M8 12H13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG,
            'manufacturing' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M4 15L10 9L14 13L20 7V19H4V15Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
</svg>
SVG,
            'inventory' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <rect x="4" y="4" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
  <rect x="13" y="4" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
  <rect x="4" y="13" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
  <rect x="13" y="13" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/>
</svg>
SVG,
            'sales' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M5 7H19L17.5 18H6.5L5 7Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
  <path d="M9 7L10 4H14L15 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG,
            'accounting' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M8 7H15C16.657 7 18 8.343 18 10C18 11.657 16.657 13 15 13H9C7.343 13 6 14.343 6 16C6 17.657 7.343 19 9 19H16"
        stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M12 5V7M12 19V21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG,
            'reports' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <rect x="4" y="4" width="14" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/>
  <path d="M9 9H15M9 12H15M9 15H13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M8 4V2H18V16H16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
            'export' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M12 4.5V14.25M12 14.25L9.75 12M12 14.25L14.25 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M6.75 19.5H17.25" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M8.25 16.5V19.5H15.75V16.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
            'chart' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M6 18V11M12 18V7M18 18V13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
  <path d="M4 18H20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG,
            'ledger' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <path d="M6 5H18C19.1046 5 20 5.89543 20 7V17C20 18.1046 19.1046 19 18 19H6C4.89543 19 4 18.1046 4 17V7C4 5.89543 4.89543 5 6 5Z" stroke="currentColor" stroke-width="1.5"/>
  <path d="M8 9H16M8 12H14M8 15H12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
</svg>
SVG,
            'default' => <<<'SVG'
<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
  <rect x="4" y="4" width="16" height="16" rx="3" stroke="currentColor" stroke-width="1.5"/>
</svg>
SVG,
        ];

        return $icons[$key] ?? $icons['default'];
    }
}
