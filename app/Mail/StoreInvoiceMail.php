<?php

namespace Pterodactyl\Mail;

use Pterodactyl\Models\StoreOrder;
use Illuminate\Mail\Mailable;

class StoreInvoiceMail extends Mailable
{
    public function __construct(public StoreOrder $order)
    {
    }

    /**
     * Bangun isi email invoice.
     */
    public function build(): self
    {
        return $this->view('emails.store.invoice', [
            'order' => $this->order,
            'user' => $this->order->user,
        ])->subject('Invoice FazzLab ' . $this->order->reference);
    }
}
