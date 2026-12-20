<?php

namespace Pterodactyl\Http\Controllers\Client;

use Throwable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Pterodactyl\Mail\StoreInvoiceMail;
use Pterodactyl\Models\StoreInvoice;
use Pterodactyl\Models\StoreOrder;
use Pterodactyl\Models\StorePlan;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Store\SimplePdfService;
use Pterodactyl\Services\Store\StoreAddonService;

class StoreInvoiceController extends Controller
{
    public function __construct(
        private StoreAddonService $addons,
        private SimplePdfService $pdf,
    ) {
    }

    /**
     * Unduh invoice pesanan dalam format PDF.
     */
    public function download(StoreOrder $order)
    {
        $this->authorizeOrder($order);

        abort_unless(in_array($order->status, [
            StoreOrder::STATUS_PAID,
            StoreOrder::STATUS_PROVISIONED,
        ], true), 404, 'Invoice belum tersedia.');

        $invoice = null;
        try {
            $invoice = StoreInvoice::query()->where('order_id', $order->id)->first();
        } catch (Throwable $exception) {
            // Invoice sementara memakai data pesanan bila tabel belum tersedia.
        }

        $number = $invoice?->number ?: 'INV-' . strtoupper((string) $order->reference);
        $plan = $order->plan;
        $planName = $plan instanceof StorePlan ? $plan->name : 'Paket #' . $order->plan_id;

        $lines = [
            'FazzLab — Invoice',
            'Nomor: ' . $number,
            'Pesanan: ' . $order->reference,
            'Tanggal: ' . optional($order->paid_at)->format('d M Y H:i'),
            'Pelanggan: ' . (string) $order->user?->username,
            'Paket: ' . $planName,
            'Jumlah: Rp' . number_format((float) $order->amount, 0, ',', '.'),
            'Diskon/Kredit: Rp' . number_format((float) $order->discount, 0, ',', '.'),
            'Pajak: Rp' . number_format((float) $order->tax, 0, ',', '.'),
            'Total: Rp' . number_format((float) $order->total, 0, ',', '.'),
            'Status: Lunas',
        ];

        foreach ($this->addons->summary($order) as $item) {
            $lines[] = 'Addon: ' . $item['name'] . ' x' . $item['qty'] . ' - Rp' . number_format((float) $item['total'], 0, ',', '.');
        }

        $raw = $this->pdf->render('Invoice FazzLab', $lines);
        $filename = $this->pdf->filename($order);

        return response($raw, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Kirim invoice pesanan ke email pelanggan.
     */
    public function email(StoreOrder $order)
    {
        $this->authorizeOrder($order);

        Mail::to($order->user)->send(new StoreInvoiceMail($order));

        return redirect()->back()->with('success', 'Invoice dikirim ke email Anda.');
    }

    /**
     * Batasi akses hanya kepada pemilik pesanan.
     */
    private function authorizeOrder(StoreOrder $order): void
    {
        abort_if((int) $order->user_id !== (int) Auth::id(), 403, 'Anda tidak memiliki akses ke pesanan ini.');
    }
}
