<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\StoreInvoice;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StoreSetting;

class StoreReportController extends Controller
{
    /**
     * Status yang dihitung sebagai pendapatan.
     */
    private const PAID_STATUSES = [StoreOrder::STATUS_PAID, StoreOrder::STATUS_PROVISIONED];

    /**
     * Ringkasan pendapatan, pesanan, dan faktur toko.
     */
    public function index(): View
    {
        $byStatus = StoreOrder::query()
            ->selectRaw('status, COUNT(*) as order_count, COALESCE(SUM(total), 0) as revenue')
            ->groupBy('status')
            ->get();

        $byGateway = StoreOrder::query()
            ->selectRaw('gateway, COUNT(*) as order_count, COALESCE(SUM(total), 0) as revenue')
            ->groupBy('gateway')
            ->get();

        $countsByStatus = $byStatus->mapWithKeys(fn ($row) => [$row->status => (int) $row->order_count]);
        $revenueByStatus = $byStatus->mapWithKeys(fn ($row) => [$row->status => (float) $row->revenue]);
        $countsByGateway = $byGateway->mapWithKeys(fn ($row) => [$row->gateway => (int) $row->order_count]);
        $revenueByGateway = $byGateway->mapWithKeys(fn ($row) => [$row->gateway => (float) $row->revenue]);

        $rawMonthly = StoreOrder::query()
            ->selectRaw("DATE_FORMAT(created_at,'%Y-%m') as month, COALESCE(SUM(total), 0) as revenue")
            ->whereIn('status', self::PAID_STATUSES)
            ->where('created_at', '>=', now()->startOfMonth()->subMonths(5))
            ->groupBy('month')
            ->pluck('revenue', 'month');

        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $start = now()->startOfMonth()->subMonths(5);
        $monthlyRevenue = collect();

        for ($i = 0; $i < 6; $i++) {
            $date = (clone $start)->addMonths($i);
            $key = $date->format('Y-m');
            $label = $monthNames[(int) $date->format('n') - 1] . ' ' . $date->format('Y');

            $monthlyRevenue->push([
                'key' => $key,
                'label' => $label,
                'revenue' => (float) ($rawMonthly->get($key, 0)),
            ]);
        }

        $topPlans = StoreOrder::query()
            ->with('plan')
            ->selectRaw('plan_id, COUNT(*) as order_count, COALESCE(SUM(total), 0) as revenue')
            ->whereIn('status', self::PAID_STATUSES)
            ->whereNotNull('plan_id')
            ->groupBy('plan_id')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->plan?->name ?? '-',
                'orders' => (int) $row->order_count,
                'revenue' => (float) $row->revenue,
            ]);

        $recentPaidOrders = StoreOrder::query()
            ->with(['user', 'plan'])
            ->whereIn('status', self::PAID_STATUSES)
            ->latest('id')
            ->limit(10)
            ->get();

        $orderCount = StoreOrder::query()->count();
        $paidTotals = StoreOrder::query()
            ->whereIn('status', self::PAID_STATUSES)
            ->selectRaw('COUNT(*) as paid_count, COALESCE(SUM(total), 0) as revenue')
            ->first();

        $invoiceTotals = StoreInvoice::query()
            ->selectRaw('COUNT(*) as invoice_count, COALESCE(SUM(total), 0) as revenue, COALESCE(SUM(CASE WHEN paid_at IS NOT NULL THEN 1 ELSE 0 END), 0) as paid_count')
            ->first();

        $totals = [
            'orders' => (int) $orderCount,
            'paid_orders' => (int) ($paidTotals->paid_count ?? 0),
            'revenue' => (float) ($paidTotals->revenue ?? 0),
            'invoices' => (int) ($invoiceTotals->invoice_count ?? 0),
            'invoice_revenue' => (float) ($invoiceTotals->revenue ?? 0),
            'paid_invoices' => (int) ($invoiceTotals->paid_count ?? 0),
        ];

        return view('admin.store.reports.index', [
            'countsByStatus' => $countsByStatus,
            'revenueByStatus' => $revenueByStatus,
            'countsByGateway' => $countsByGateway,
            'revenueByGateway' => $revenueByGateway,
            'monthlyRevenue' => $monthlyRevenue,
            'topPlans' => $topPlans,
            'recentPaidOrders' => $recentPaidOrders,
            'totals' => $totals,
            'statusLabels' => $this->statusLabels(),
            'gatewayLabels' => $this->gatewayLabels(),
            'currency' => (string) (StoreSetting::value('currency', 'IDR') ?: 'IDR'),
        ]);
    }

    /**
     * Unduh seluruh pesanan sebagai CSV.
     */
    public function ordersCsv(): StreamedResponse
    {
        $headers = $this->csvHeaders('orders');

        return response()->stream(function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'ID',
                'reference',
                'user',
                'plan',
                'status',
                'gateway',
                'amount',
                'discount',
                'tax',
                'total',
                'currency',
                'paid_at',
                'created_at',
            ]);

            StoreOrder::query()
                ->with(['user', 'plan'])
                ->chunkById(500, function ($orders) use ($handle): void {
                    foreach ($orders as $order) {
                        fputcsv($handle, [
                            $order->id,
                            (string) $order->reference,
                            (string) ($order->user?->email ?? ''),
                            (string) ($order->plan?->name ?? ''),
                            (string) $order->status,
                            (string) $order->gateway,
                            $this->amount($order->amount),
                            $this->amount($order->discount),
                            $this->amount($order->tax),
                            $this->amount($order->total),
                            (string) $order->currency,
                            $order->paid_at?->toDateTimeString() ?? '',
                            $order->created_at?->toDateTimeString() ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Unduh seluruh faktur sebagai CSV.
     */
    public function invoicesCsv(): StreamedResponse
    {
        $headers = $this->csvHeaders('invoices');

        return response()->stream(function (): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'number',
                'reference',
                'user',
                'subtotal',
                'discount',
                'tax',
                'total',
                'currency',
                'issued_at',
                'paid_at',
            ]);

            StoreInvoice::query()
                ->with(['order', 'user'])
                ->chunkById(500, function ($invoices) use ($handle): void {
                    foreach ($invoices as $invoice) {
                        fputcsv($handle, [
                            (string) $invoice->number,
                            (string) ($invoice->order?->reference ?? ''),
                            (string) ($invoice->user?->email ?? ''),
                            $this->amount($invoice->subtotal),
                            $this->amount($invoice->discount),
                            $this->amount($invoice->tax),
                            $this->amount($invoice->total),
                            (string) $invoice->currency,
                            $invoice->issued_at?->toDateTimeString() ?? '',
                            $invoice->paid_at?->toDateTimeString() ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Header unduhan CSV dengan nama berkas bertanggal.
     */
    private function csvHeaders(string $type): array
    {
        $date = now()->format('Y-m-d');

        return [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => sprintf('attachment; filename="fazzlab-%s-%s.csv"', $type, $date),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];
    }

    /**
     * Format angka desimal yang rapi untuk CSV.
     */
    private function amount(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @return array<string, string>
     */
    private function statusLabels(): array
    {
        return [
            StoreOrder::STATUS_PENDING => 'Menunggu',
            StoreOrder::STATUS_AWAITING => 'Menunggu Verifikasi',
            StoreOrder::STATUS_PAID => 'Lunas',
            StoreOrder::STATUS_PROCESSING => 'Diproses',
            StoreOrder::STATUS_PROVISIONED => 'Terlayani',
            StoreOrder::STATUS_FAILED => 'Gagal',
            StoreOrder::STATUS_EXPIRED => 'Kedaluwarsa',
            StoreOrder::STATUS_CANCELLED => 'Dibatalkan',
            StoreOrder::STATUS_REFUNDED => 'Refund',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function gatewayLabels(): array
    {
        return [
            'manual' => 'Manual',
            'qris' => 'QRIS',
            'midtrans' => 'Midtrans',
            'xendit' => 'Xendit',
            'stripe' => 'Stripe',
        ];
    }
}
