<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** FR-31 — notifikasi perubahan pesanan untuk Member, Marketing, atau Gudang. */
class OrderUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Order $order,
        public readonly string $title,
        public readonly string $message,
        public readonly UserRole $audience = UserRole::Marketing,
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
            'url' => match ($this->audience) {
                UserRole::Member => route('member.orders.show', $this->order),
                UserRole::Gudang => route('backoffice.gudang.readiness.show', $this->order),
                UserRole::Marketing => route('backoffice.marketing.orders.show', $this->order),
            },
            'order_number' => $this->order->order_number,
            'status' => $this->order->status->value,
        ];
    }
}
