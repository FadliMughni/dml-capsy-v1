<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderUpdatedNotification;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * SATU-SATUNYA tempat perubahan status pesanan member. Setiap perubahan dicatat
 * di order_status_histories agar member bisa memantau pesanannya (UC-10).
 */
class OrderService
{
    /**
     * Marketing membuat pesanan (penawaran harga) dari LOI untuk seorang member.
     *
     * @param  array{member_id: int, items: array<int, array{product_name: string, product_id?: ?int, size?: ?string, variant?: ?string, quantity: int, unit: string, unit_price: int}>, shipping_cost?: ?int, shipping_address?: ?string, terms?: ?string, payment_due_date?: ?string}  $data
     */
    public function createFromInquiry(Inquiry $inquiry, User $marketing, array $data): Order
    {
        if (! $inquiry->canCreateOrder()) {
            throw InvalidStatusTransitionException::precondition('Pesanan hanya dapat dibuat untuk inquiry yang bahannya sudah dicek Gudang dan tersedia (seluruhnya atau sebagian).');
        }

        if ($inquiry->order()->exists()) {
            throw InvalidStatusTransitionException::precondition("Inquiry {$inquiry->inquiry_number} sudah memiliki pesanan.");
        }

        $member = User::query()->role(UserRole::Member)->findOrFail($data['member_id']);

        for ($attempt = 1; ; $attempt++) {
            try {
                $order = DB::transaction(function () use ($inquiry, $marketing, $data, $member) {
                    $items = collect($data['items'])->values()->map(fn (array $row, int $i) => [
                        'product_id' => $row['product_id'] ?? null,
                        'product_name' => trim($row['product_name']),
                        'size' => $this->clean($row['size'] ?? null),
                        'variant' => $this->clean($row['variant'] ?? null),
                        'quantity' => (int) $row['quantity'],
                        'unit' => $row['unit'],
                        'unit_price' => (int) $row['unit_price'],
                        'line_total' => (int) $row['quantity'] * (int) $row['unit_price'],
                        'sort_order' => $i,
                    ]);

                    $subtotal = (int) $items->sum('line_total');
                    $shipping = (int) ($data['shipping_cost'] ?? 0);

                    $order = Order::create([
                        'order_number' => Order::generateNumber(),
                        'user_id' => $member->id,
                        'inquiry_id' => $inquiry->id,
                        'created_by' => $marketing->id,
                        'status' => OrderStatus::MenungguKonfirmasi,
                        'subtotal' => $subtotal,
                        'shipping_cost' => $shipping,
                        'total' => $subtotal + $shipping,
                        'shipping_address' => $this->clean($data['shipping_address'] ?? null),
                        'terms' => $this->clean($data['terms'] ?? null),
                        'payment_due_date' => $data['payment_due_date'] ?? now()->addDays(config('dml.payment_due_days'))->toDateString(),
                    ]);
                    $order->items()->createMany($items->all());

                    // LOI dikirim tanpa akun → tautkan ke member yang dipilih Marketing.
                    if (! $inquiry->user_id) {
                        $inquiry->forceFill(['user_id' => $member->id])->save();
                    }

                    $this->log($order, OrderStatus::MenungguKonfirmasi, $marketing, 'Penawaran harga dibuat dari permintaan '.$inquiry->inquiry_number.'.');

                    return $order;
                });

                return $order;
            } catch (QueryException $e) {
                // Nomor pesanan bentrok dengan kiriman lain di detik yang sama → coba nomor berikutnya.
                if ($attempt >= 3 || ! str_contains(strtolower($e->getMessage()), 'unique')) {
                    throw $e;
                }
            }
        }
    }

    /** UC-08 — member menyetujui penawaran. */
    public function confirm(Order $order, User $member): Order
    {
        $this->ensureOwner($order, $member);

        DB::transaction(function () use ($order, $member) {
            $this->transition($order, OrderStatus::MenungguKonfirmasi, OrderStatus::MenungguPembayaran, $member, 'Pesanan dikonfirmasi member.', [
                'confirmed_at' => now(),
            ]);
        });

        $this->notifyMarketing($order, 'Pesanan dikonfirmasi member', "{$member->name} menyetujui penawaran {$order->order_number}. Menunggu pembayaran.");

        return $order;
    }

    /** UC-08 (alternatif) — member menolak penawaran → pesanan dibatalkan. */
    public function cancel(Order $order, User $member, string $reason): Order
    {
        $this->ensureOwner($order, $member);

        DB::transaction(function () use ($order, $member, $reason) {
            $this->transition($order, OrderStatus::MenungguKonfirmasi, OrderStatus::Dibatalkan, $member, 'Dibatalkan member: '.$reason, [
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);
        });

        $this->notifyMarketing($order, 'Penawaran ditolak member', "{$member->name} membatalkan {$order->order_number}. Alasan: {$reason}");

        return $order;
    }

    /**
     * UC-09 — member mengunggah bukti pembayaran.
     *
     * @param  array{payment_sender_name: string, payment_transfer_date: string}  $data
     */
    public function uploadPaymentProof(Order $order, User $member, UploadedFile $file, array $data): Order
    {
        $this->ensureOwner($order, $member);
        $this->ensureStatus($order, OrderStatus::MenungguPembayaran, OrderStatus::VerifikasiPembayaran);

        $oldPath = $order->payment_proof_path;
        $path = $file->store("orders/{$order->id}", Order::DISK);

        if (! $path) {
            throw InvalidStatusTransitionException::precondition('Bukti pembayaran gagal disimpan. Silakan coba lagi.');
        }

        try {
            DB::transaction(function () use ($order, $member, $path, $data) {
                $this->transition($order, OrderStatus::MenungguPembayaran, OrderStatus::VerifikasiPembayaran, $member, 'Bukti pembayaran diunggah member.', [
                    'payment_proof_path' => $path,
                    'payment_sender_name' => trim($data['payment_sender_name']),
                    'payment_transfer_date' => $data['payment_transfer_date'],
                    'payment_uploaded_at' => now(),
                    'payment_rejection_note' => null,
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk(Order::DISK)->delete($path);
            throw $e;
        }

        if ($oldPath && ! str_starts_with($oldPath, 'demo/')) {
            Storage::disk(Order::DISK)->delete($oldPath);
        }

        $this->notifyMarketing($order, 'Bukti pembayaran baru', "{$member->name} mengunggah bukti pembayaran {$order->order_number} (".Order::rupiah($order->total).'). Mohon diverifikasi.');

        return $order;
    }

    /** Marketing menyetujui bukti pembayaran → pesanan diproses. */
    public function approvePayment(Order $order, User $marketing): Order
    {
        DB::transaction(function () use ($order, $marketing) {
            $this->transition($order, OrderStatus::VerifikasiPembayaran, OrderStatus::Diproses, $marketing, 'Pembayaran terverifikasi. Pesanan masuk proses produksi.', [
                'payment_verified_at' => now(),
                'payment_verified_by' => $marketing->id,
            ]);
        });

        return $order;
    }

    /** Marketing menolak bukti pembayaran → member diminta mengunggah ulang. */
    public function rejectPayment(Order $order, User $marketing, string $note): Order
    {
        DB::transaction(function () use ($order, $marketing, $note) {
            $this->transition($order, OrderStatus::VerifikasiPembayaran, OrderStatus::MenungguPembayaran, $marketing, 'Bukti pembayaran ditolak: '.$note, [
                'payment_rejection_note' => $note,
            ]);
        });

        return $order;
    }

    /**
     * Marketing mencatat pengiriman.
     *
     * @param  array{courier: string, tracking_number?: ?string, shipped_at?: ?string}  $data
     */
    public function ship(Order $order, User $marketing, array $data): Order
    {
        DB::transaction(function () use ($order, $marketing, $data) {
            $tracking = $this->clean($data['tracking_number'] ?? null);
            $this->transition($order, OrderStatus::Diproses, OrderStatus::Dikirim, $marketing, 'Dikirim via '.trim($data['courier']).($tracking ? " (resi {$tracking})" : '').'.', [
                'courier' => trim($data['courier']),
                'tracking_number' => $tracking,
                'shipped_at' => $data['shipped_at'] ?? now(),
            ]);
        });

        return $order;
    }

    /**
     * Marketing mencatat penerimaan barang beserta Proof of Delivery (UC-11).
     *
     * @param  array{pod_receiver_name: string, delivered_at?: ?string, pod_notes?: ?string}  $data
     */
    public function markDelivered(Order $order, User $marketing, UploadedFile $photo, array $data): Order
    {
        $this->ensureStatus($order, OrderStatus::Dikirim, OrderStatus::Selesai);

        $path = $photo->store("orders/{$order->id}", Order::DISK);

        if (! $path) {
            throw InvalidStatusTransitionException::precondition('Foto bukti penerimaan gagal disimpan. Silakan coba lagi.');
        }

        try {
            DB::transaction(function () use ($order, $marketing, $path, $data) {
                $this->transition($order, OrderStatus::Dikirim, OrderStatus::Selesai, $marketing, 'Barang diterima oleh '.trim($data['pod_receiver_name']).'.', [
                    'delivered_at' => $data['delivered_at'] ?? now(),
                    'pod_receiver_name' => trim($data['pod_receiver_name']),
                    'pod_photo_path' => $path,
                    'pod_notes' => $this->clean($data['pod_notes'] ?? null),
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk(Order::DISK)->delete($path);
            throw $e;
        }

        return $order;
    }

    /**
     * @param  array<string, mixed>  $attributes  kolom tambahan yang ikut disimpan
     *
     * @throws InvalidStatusTransitionException
     */
    private function transition(Order $order, OrderStatus $from, OrderStatus $to, User $actor, ?string $note = null, array $attributes = []): void
    {
        // Kunci baris agar dua klik bersamaan tidak memproses status yang sama dua kali.
        $locked = Order::query()->lockForUpdate()->findOrFail($order->getKey());
        $this->ensureStatus($locked, $from, $to);

        $locked->fill($attributes);
        $locked->status = $to;
        $locked->save();

        $this->log($locked, $to, $actor, $note);

        $order->setRawAttributes($locked->getAttributes(), true);
        $order->unsetRelation('histories');
    }

    /** Setiap tindakan hanya sah dari satu status asal (mis. konfirmasi hanya dari "Menunggu Konfirmasi"). */
    private function ensureStatus(Order $order, OrderStatus $from, OrderStatus $to): void
    {
        if ($order->status !== $from || ! $from->canTransitionTo($to)) {
            throw InvalidStatusTransitionException::precondition(
                "Pesanan {$order->order_number} berstatus \"{$order->status->label()}\" sehingga tidak dapat diubah menjadi \"{$to->label()}\". Muat ulang halaman untuk melihat status terbaru."
            );
        }
    }

    private function ensureOwner(Order $order, User $member): void
    {
        abort_unless($order->user_id === $member->id, 404);
    }

    private function log(Order $order, OrderStatus $status, ?User $actor, ?string $note): void
    {
        $order->histories()->create([
            'status' => $status,
            'note' => $note,
            'user_id' => $actor?->id,
            'created_at' => now(),
        ]);
    }

    private function notifyMarketing(Order $order, string $title, string $message): void
    {
        Notification::send(
            User::query()->role(UserRole::Marketing)->get(),
            new OrderUpdatedNotification($order, $title, $message),
        );
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
