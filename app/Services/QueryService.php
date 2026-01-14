<?php

namespace App\Services;

use App\Enums\UserRoleEnum;
use App\Helpers\PaginationHelper;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Entities\User;
use Modules\Admin\Entities\Vendor;
use Modules\Admin\Entities\VendorCommission;
use Modules\Ecommerce\Entities\Inventory;
use Modules\Ecommerce\Entities\Order;
use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Entities\ProductVariant;
use Modules\General\Enums\UserStatusEnum;

class QueryService
{
    public static function dashboardOverview($year = null)
    {
        $lowStockThreshold = get_static_option('low_stock_threshold', 10);
        $year = $year ?? date('Y'); // default to current year

        $mainQuery = "
            SELECT 
                -- Products Overview
                (SELECT COUNT(*) 
                 FROM (
                    SELECT p.id
                    FROM inventories i
                    JOIN products p ON p.id = i.product_id
                    GROUP BY p.id
                 ) AS sub
                ) AS total_products,
    
                (SELECT COUNT(*) 
                 FROM (
                    SELECT p.id, (SUM(i.stock_count) - SUM(i.sold_count)) AS available_stock
                    FROM inventories i
                    JOIN products p ON p.id = i.product_id
                    GROUP BY p.id
                    HAVING available_stock > 0
                 ) AS sub
                ) AS in_stock_products,
    
                (SELECT COUNT(*) 
                 FROM (
                    SELECT p.id, (SUM(i.stock_count) - SUM(i.sold_count)) AS available_stock
                    FROM inventories i
                    JOIN products p ON p.id = i.product_id
                    GROUP BY p.id
                    HAVING available_stock < {$lowStockThreshold}
                 ) AS sub
                ) AS low_stock_products,
    
                (SELECT COUNT(DISTINCT i.product_refund_id)
                 FROM inventories i
                 WHERE i.product_refund_id IS NOT NULL
                ) AS refunded_products,
    
                (SELECT COUNT(DISTINCT user_id) FROM products) AS vendor_products,
    
                -- Orders & Revenue
                (SELECT COUNT(*) FROM orders WHERE YEAR(created_at) = {$year}) AS total_orders,
                (SELECT IFNULL(SUM(grand_total), 0) 
                 FROM orders 
                 WHERE status = 'delivered' 
                   AND YEAR(created_at) = {$year}
                ) AS total_revenue
        ";

        $result = DB::selectOne($mainQuery);

        // Orders by status
        $orderStatus = DB::table('orders')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->whereYear('created_at', $year)
            ->groupBy('status')
            ->pluck('total', 'status');

        // Monthly revenue
        $monthlyRevenue = DB::table('orders')
            ->selectRaw('MONTH(created_at) as month_number, MONTHNAME(created_at) as month_name, IFNULL(SUM(grand_total),0) as revenue')
            ->where('status', 'delivered')
            ->whereYear('created_at', $year)
            ->groupBy('month_number', 'month_name')
            ->orderBy('month_number')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->month_name => $item->revenue];
            });

        $lowStockProduct    = Product::whereHas('variants', function ($query) {
            $query->where('stock', '<', 10); // adjust threshold as needed
        })->count();

        $backorderCount = ProductVariant::where('stock', '<=', 0)
            ->whereHas('cartItems', fn($q) => $q->where('quantity', '>', 0))
            ->count();

        $vendors = User::isVendor()->count();

        $customers = User::whereHas('roles', function ($q) {
            $q->where('name', UserRoleEnum::CUSTOMER->value);
        })->count();

        $activeVendors      = User::isVendor()->where('status', UserStatusEnum::APPROVED->value)->count();
        $activeUsers = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['member', 'customer']);
        })
            ->where('status', UserStatusEnum::APPROVED->value)
            ->count();

        $featuredProducts   = Product::where('is_featured', true)->count();

        return [
            ...(array) $result,
            'total_orders'             => $orderStatus,
            'monthly_revenue'          => $monthlyRevenue,
            'total_vendors'            => $vendors,
            'total_active_vendors'     => $activeVendors,
            'total_customers'          => $customers ?? 0,
            'total_low_stock_products' => $lowStockProduct,
            'total_backorder_products' => $backorderCount,
            'total_featured_products'  => $featuredProducts,
            'total_active_users'       => $activeUsers,
            'filter_year'              => $year
        ];
    }

    public static function vendorOverview($year = null, $vendorId = null)
    {
        $lowStockThreshold = get_static_option('low_stock_threshold', 10);
        $year = $year ?? date('Y');

        $totalRevenue = Order::where('status', 'delivered')
            ->whereYear('created_at', $year)
            ->sum('grand_total');

        $totalCommission = VendorCommission::where('user_id', $vendorId)
            ->whereYear('created_at', $year)
            ->select(DB::raw("
                SUM(
                    CASE 
                        WHEN commission_type = 'percentage' THEN (amount / 100) * {$totalRevenue}
                        ELSE amount
                    END
                ) as total
            "))
            ->value('total');

        // Use Eloquent models with optimized queries
        $baseProductQuery = Product::when($vendorId, fn($q) => $q->where('user_id', $vendorId));

        // Execute queries in parallel using Laravel's parallel processing (Laravel 8+)
        $results = collect([
            'total_products' => fn() => $baseProductQuery->clone()->count(),

            'in_stock_products' => fn() => $baseProductQuery->clone()
                ->whereHas('variants', fn($q) => $q->where('stock', '>', 0))
                ->count(),

            'low_stock_products' => fn() => $baseProductQuery->clone()
                ->whereHas('variants', fn($q) => $q->where('stock', '<', $lowStockThreshold)->where('stock', '>=', 0))
                ->count(),

            'refunded_products' => fn() => $baseProductQuery->clone()
                ->whereHas('inventories', fn($q) => $q->whereNotNull('product_refund_id'))
                ->count(),

            'featured_products' => fn() => $baseProductQuery->clone()
                ->where('is_featured', true)
                ->count(),

            'backorder_count' => fn() => ProductVariant::whereHas(
                'product',
                fn($q) => $vendorId ? $q->where('user_id', $vendorId) : $q
            )
                ->where('stock', '<=', 0)
                ->whereHas('cartItems', fn($q) => $q->where('quantity', '>', 0))
                ->count(),

            'total_orders' => fn() => Order::whereYear('created_at', $year)
                ->whereHas('orderItems', function ($q) use ($vendorId) {
                    $q->whereHas('variant', function ($q) use ($vendorId) {
                        $q->whereIn('product_id', function ($query) use ($vendorId) {
                            $query->select('id')
                                ->from('products')
                                ->where('user_id', $vendorId);
                        });
                    });
                })->count(),

            'total_revenue' => fn() => $totalRevenue,

            'commission_earned' => fn() => $totalCommission ?? 0,

            'order_status' => fn() => Order::selectRaw('status, COUNT(*) as total')
                ->whereYear('created_at', $year)
                ->groupBy('status')
                ->pluck('total', 'status')
                ->toArray(),

            'monthly_revenue' => fn() => Order::selectRaw('MONTHNAME(created_at) as month_name, IFNULL(SUM(grand_total), 0) as revenue')
                ->where('status', 'delivered')
                ->whereYear('created_at', $year)
                ->groupByRaw('MONTH(created_at), MONTHNAME(created_at)')
                ->orderByRaw('MONTH(created_at)')
                ->pluck('revenue', 'month_name')
                ->toArray(),

            'total_vendors' => fn() => $vendorId ? 1 : User::isVendor()->count(),
            'total_active_vendors' => fn() => $vendorId ? 1 : User::isVendor()->where('status', UserStatusEnum::APPROVED->value)->count(),

            'total_active_users' => fn() => User::whereHas(
                'roles',
                fn($q) => $q->whereIn('name', ['member', 'customer'])
            )
                ->where('status', UserStatusEnum::APPROVED->value)
                ->count(),
        ]);

        // Execute all queries
        $data = $results->map(function ($callback) {
            $result = $callback();

            // If result is numeric, cast to appropriate type
            if (is_numeric($result)) {
                // Check if it's a float (has decimal places)
                return (float)$result == (int)$result ? (int)$result : (float)$result;
            }

            return $result;
        })->toArray();

        if ($vendorId) {
            return [
                'total_products'           => $data['total_products'],
                'total_orders'             => $data['order_status'],
                'total_revenue'            => $data['total_revenue'],
                'monthly_revenue'          => $data['monthly_revenue'],
                'commission_earned'        => $data['commission_earned'],
                'total_customers'          => 0,
                'in_stock_products'        => $data['in_stock_products'],
                'total_low_stock_products' => $data['low_stock_products'],
                'total_backorder_products' => $data['backorder_count'],
                'total_featured_products'  => $data['featured_products'],
                'filter_year'              => $year
            ];
        }

        return [
            'total_products'           => $data['total_products'],
            'in_stock_products'        => $data['in_stock_products'],
            'low_stock_products'       => $data['low_stock_products'],
            'refunded_products'        => $data['refunded_products'],
            'vendor_products'          => $data['total_products'],
            'total_orders'             => $data['order_status'],
            'total_revenue'            => $data['total_revenue'],
            'monthly_revenue'          => $data['monthly_revenue'],
            'total_vendors'            => $data['total_vendors'],
            'commission_earned'        => $data['commission_earned'],
            'total_active_vendors'     => $data['total_active_vendors'],
            'total_customers'          => 0,
            'total_low_stock_products' => $data['low_stock_products'],
            'total_backorder_products' => $data['backorder_count'],
            'total_featured_products'  => $data['featured_products'],
            'total_active_users'       => $data['total_active_users'],
            'filter_year'              => $year
        ];
    }

    public static function productsOverview()
    {
        $lowStockThreshold = get_static_option('low_stock_threshold', 10);
        $year = $year ?? date('Y'); // default to current year

        $mainQuery = "
            SELECT 
                -- Products Overview
                (SELECT COUNT(*) 
                 FROM (
                    SELECT p.id
                    FROM inventories i
                    JOIN products p ON p.id = i.product_id
                    GROUP BY p.id
                 ) AS sub
                ) AS total_products,
    
                (SELECT COUNT(*) 
                 FROM (
                    SELECT p.id, (SUM(i.stock_count) - SUM(i.sold_count)) AS available_stock
                    FROM inventories i
                    JOIN products p ON p.id = i.product_id
                    GROUP BY p.id
                    HAVING available_stock > 0
                 ) AS sub
                ) AS in_stock_products,
    
                (SELECT COUNT(*) 
                 FROM (
                    SELECT p.id, (SUM(i.stock_count) - SUM(i.sold_count)) AS available_stock
                    FROM inventories i
                    JOIN products p ON p.id = i.product_id
                    GROUP BY p.id
                    HAVING available_stock < {$lowStockThreshold}
                 ) AS sub
                ) AS low_stock_products,
    
                (SELECT COUNT(DISTINCT i.product_refund_id)
                 FROM inventories i
                 WHERE i.product_refund_id IS NOT NULL
                ) AS refunded_products,
    
                (SELECT COUNT(DISTINCT user_id) FROM products) AS vendor_products,
    
                -- Orders & Revenue
                (SELECT COUNT(*) FROM orders WHERE YEAR(created_at) = {$year}) AS total_orders,
                (SELECT IFNULL(SUM(grand_total), 0) 
                 FROM orders 
                 WHERE status = 'delivered' 
                   AND YEAR(created_at) = {$year}
                ) AS total_revenue
        ";

        $result = DB::selectOne($mainQuery);

        // Orders by status
        $orderStatus = DB::table('orders')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->whereYear('created_at', $year)
            ->groupBy('status')
            ->pluck('total', 'status');

        // Monthly revenue
        $monthlyRevenue = DB::table('orders')
            ->selectRaw('MONTH(created_at) as month_number, MONTHNAME(created_at) as month_name, IFNULL(SUM(grand_total),0) as revenue')
            ->where('status', 'delivered')
            ->whereYear('created_at', $year)
            ->groupBy('month_number', 'month_name')
            ->orderBy('month_number')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->month_name => $item->revenue];
            });

        $lowStockProduct    = Product::whereHas('variants', function ($query) {
            $query->where('stock', '<', 10); // adjust threshold as needed
        })->count();

        $backorderCount = ProductVariant::where('stock', '<=', 0)
            ->whereHas('cartItems', fn($q) => $q->where('quantity', '>', 0))
            ->count();

        $vendors            = User::isVendor()->count();
        // $customers          = User::role('customer')->count();
        $activeVendors      = User::isVendor()->where('status', UserStatusEnum::APPROVED->value)->count();
        $activeUsers = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['member', 'customer']);
        })
            ->where('status', UserStatusEnum::APPROVED->value)
            ->count();

        $featuredProducts   = Product::where('is_featured', true)->count();

        return [
            ...(array) $result,
            'total_orders'             => $orderStatus,
            'monthly_revenue'          => $monthlyRevenue,
            'total_vendors'            => $vendors,
            'total_active_vendors'     => $activeVendors,
            'total_customers'          => $customers ?? 0,
            'total_low_stock_products' => $lowStockProduct,
            'total_backorder_products' => $backorderCount,
            'total_featured_products'  => $featuredProducts,
            'total_active_users'       => $activeUsers,
            'filter_year'              => $year
        ];
    }

    public static function getInventoryTransactions($year = null, $period = 'monthly')
    {
        $year = $year ?? date('Y'); // default year
        $period = strtolower($period);

        if ($period === 'yearly') {
            // Yearly Aggregation
            $mainQuery = "
            SELECT
                YEAR(ih.created_at) AS year,

                -- Total revenue
                SUM(CASE WHEN ih.modes = 'sale' THEN ih.quantity * ih.price ELSE 0 END) AS total_revenue,

                -- Commission (10%)
                SUM(CASE WHEN ih.modes = 'sale' THEN ih.quantity * ih.price * 0.10 ELSE 0 END) AS commission_earned,

                -- Pending payouts
                SUM(CASE WHEN ih.modes = 'payout' THEN ih.quantity * ih.price ELSE 0 END) AS pending_payouts,
                COUNT(DISTINCT CASE WHEN ih.modes = 'payout' THEN i.product_id END) AS vendors_with_pending,

                -- Completed payouts
                SUM(CASE WHEN ih.modes = 'payout' THEN ih.quantity * ih.price ELSE 0 END) AS completed_payouts

            FROM inventories i
            LEFT JOIN inventory_histories ih ON ih.inventory_id = i.id
            WHERE YEAR(ih.created_at) = {$year}
            GROUP BY YEAR(ih.created_at)
        ";
        } else {
            // Monthly Aggregation
            $mainQuery = "
            SELECT
                MONTH(ih.created_at) AS month,
                YEAR(ih.created_at) AS year,

                -- Total revenue
                SUM(CASE WHEN ih.modes = 'sale' THEN ih.quantity * ih.price ELSE 0 END) AS total_revenue,

                -- Commission (10%)
                SUM(CASE WHEN ih.modes = 'sale' THEN ih.quantity * ih.price * 0.10 ELSE 0 END) AS commission_earned,

                -- Pending payouts
                SUM(CASE WHEN ih.modes = 'payout' THEN ih.quantity * ih.price ELSE 0 END) AS pending_payouts,
                COUNT(DISTINCT CASE WHEN ih.modes = 'payout' THEN i.product_id END) AS vendors_with_pending,

                -- Completed payouts
                SUM(CASE WHEN ih.modes = 'payout' THEN ih.quantity * ih.price ELSE 0 END) AS completed_payouts

            FROM inventories i
            LEFT JOIN inventory_histories ih ON ih.inventory_id = i.id
            WHERE YEAR(ih.created_at) = {$year}
            GROUP BY YEAR(ih.created_at), MONTH(ih.created_at)
            ORDER BY YEAR(ih.created_at), MONTH(ih.created_at)
        ";
        }

        $result = DB::select($mainQuery);
        if (!$result) {
            return [];
        }

        return [
            ...(array) $result,
            'filter_year'   => $year,
            'filter_period' => $period,
        ];
    }

    public static function getInventoryOverview($year = null)
    {
        $totals = Inventory::query()
            ->selectRaw('SUM(sold_count) as total_sold_count, COUNT(product_id) as total_product_count')
            ->first();

        $totalSoldCount    = (int) $totals->total_sold_count;
        $totalProductCount = (int) $totals->total_product_count;

        return [
            'total_sold_count' => $totalSoldCount,
            'total_product_count' => $totalProductCount,
        ];
    }

    public static function getCategoryCounts()
    {
        $categoryCounts = DB::table('wishlist_items')
            // ->join('product_variants', 'wishlist_items.variant_id', '=', 'product_variants.id')
            ->join('products', 'wishlist_items.product_id', '=', 'products.id')
            ->join('product_category', 'products.id', '=', 'product_category.product_id')
            ->join('categories', 'product_category.category_id', '=', 'categories.id')
            ->select('categories.uuid as id', 'categories.name', DB::raw('COUNT(wishlist_items.id) as total_items'))
            ->groupBy('categories.id', 'categories.name')
            ->get();

        return $categoryCounts;
    }
}
