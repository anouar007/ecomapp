<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class OrderConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public bool $isUpdated;

    /**
     * Create a new message instance.
     */
    public function __construct(Order $order, bool $isUpdated = false)
    {
        $this->order = $order->loadMissing(['items.product.images', 'items.product.primaryImage', 'items.variant']);
        $this->isUpdated = $isUpdated;
    }

    /**
     * Get the message headers so email clients keep each order in its own thread.
     */
    public function headers(): Headers
    {
        $orderNumber = (string) ($this->order->order_number ?? $this->order->id);

        return new Headers(
            text: [
                'X-Order-Number' => $orderNumber,
                'X-Entity-Ref-ID' => $orderNumber,
            ],
        );
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $isDevis = $this->order->isDevisRequest() && !$this->order->isDevisFacture();
        $prefix = $this->isUpdated
            ? 'Commande mise à jour'
            : ($isDevis ? 'Demande de Devis' : 'Confirmation de commande');

        return new Envelope(
            subject: $prefix . ' #' . $this->order->order_number . ' — ' . setting('app_name', 'WINA SHOP'),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.order_confirmation',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
