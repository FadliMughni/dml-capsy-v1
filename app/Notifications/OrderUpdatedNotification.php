<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Dikirim ke Marketing saat member mengonfirmasi/membatalkan pesanan atau mengunggah bukti bayar. */
class OrderUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Order $order,
        public readonly string $title,
        public readonly string $message,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'order_updated',
            'title' => $this->title,
            'message' => $this->message,
            'url' => route('backoffice.marketing.orders.show', $this->order),
            'order_number' => $this->order->order_number,
            'status' => $this->order->status->value,
        ];
    }
}
