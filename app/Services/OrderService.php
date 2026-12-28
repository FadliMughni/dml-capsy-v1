<?php

namespace App\Services;

use App\Enums\Currency;
use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentMode;
use App\Enums\ShipmentStage;
use App\Enums\UserRole;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\ShipmentUpdate;
use App\Models\User;
use App\Notifications\OrderUpdatedNotification;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * SATU-SATUNYA tempat perubahan status pesanan (Tabel 2 laporan, no. 5–13).
 * Setiap perubahan hanya oleh peran berwenang, sesuai urutan, dicatat di order_status_histories (FR-32),
 * dan diberitahukan ke pihak terkait (FR-31).
 */
class OrderService
{
    public function __construct(private readonly InquiryStatusService $inquiryStatus) {}

    /**
     * FR-19 — Marketing mengonversi inquiry menjadi pesanan tanpa input ulang (status: Menunggu Konfirmasi).
     *
     * @param  array<string, mixed>  $data  member_id, items[], shipping_cost, shipping_address, terms, is_indent, indent_estimate
     */
    public function createFromInquiry(Inquiry $inquiry, User $marketing, array $data): Order
    {
        if (! $inquiry->canCreateOrder()) {
            throw InvalidStatusTransitionException::precondition('Inquiry hanya dapat dikonversi menjadi pesanan setelah hasil verifikasi Gudang tersedia.');
        }

        if ($inquiry->order()->exists()) {
            throw InvalidStatusTransitionException::precondition("Inquiry {$inquiry->inquiry_number} sudah dikonversi menjadi pesanan.");
        }

        $isIndent = (bool) ($data['is_indent'] ?? false);
        if ($inquiry->requiresIndent() && ! $isIndent) {
            throw InvalidStatusTransitionException::precondition('Bahan dinyatakan Tidak Tersedia oleh Gudang, sehingga pesanan hanya dapat dibuat sebagai indent.');
        }

        $member = User::query()->role(UserRole::Member)->findOrFail($data['member_id']);

        for ($attempt = 1; ; $attempt++) {
            try {
                $order = DB::transaction(function () use ($inquiry, $marketing, $data, $member, $isIndent) {
                    $order = new Order([
                        'order_number' => Order::generateNumber(),
                        'user_id' => $member->id,
                        'inquiry_id' => $inquiry->id,
                        'created_by' => $marketing->id,
                        'status' => OrderStatus::MenungguKonfirmasi,
                        'payment_status' => PaymentStatus::BelumDitagihkan,
                    ]);
                    $this->fillOffer($order, $data, $isIndent);
                    $order->save();
                    $order->items()->createMany($this->itemRows($data['items'], $order->currency));

                    if (! $inquiry->user_id) {
                        $inquiry->forceFill(['user_id' => $member->id])->save();
                    }
                    $this->inquiryStatus->transition($inquiry, InquiryStatus::Dikonversi, $marketing, 'Dikonversi menjadi pesanan '.$order->order_number.'.');

                    $this->log($order, null, OrderStatus::MenungguKonfirmasi, $marketing,
                        'Pesanan dibuat dari inquiry '.$inquiry->inquiry_number.($isIndent ? ' (indent).' : '.'));

                    return $order;
                });
                break;
            } catch (QueryException $e) {
                if ($attempt >= 3 || ! str_contains(strtolower($e->getMessage()), 'unique')) {
                    throw $e;
                }
            }
        }

        $this->notify($order, [UserRole::Member], 'Pesanan baru menunggu konfirmasi',
            "Pesanan {$order->order_number} dari inquiry {$inquiry->inquiry_number} sudah dibuat. Silakan periksa dan konfirmasi.");

        return $order;
    }

    /** FR-20 — Marketing mengubah detail pesanan selama belum dikonfirmasi member. */
    public function update(Order $order, User $marketing, array $data): Order
    {
        if ($order->status !== OrderStatus::MenungguKonfirmasi) {
            throw InvalidStatusTransitionException::precondition('Detail pesanan hanya dapat diubah sebelum dikonfirmasi member.');
        }

        DB::transaction(function () use ($order, $data) {
            $this->fillOffer($order, $data, (bool) ($data['is_indent'] ?? false));
            $order->save();
            $order->items()->delete();
            $order->items()->createMany($this->itemRows($data['items'], $order->currency));
            $order->unsetRelation('items');
        });

        $this->notify($order, [UserRole::Member], 'Detail pesanan diperbarui',
            "Tim Marketing memperbarui detail pesanan {$order->order_number}. Silakan periksa sebelum mengonfirmasi.");

        return $order;
    }

    /** FR-10 — Member mengonfirmasi pesanan → Pesanan Terkonfirmasi. */
    public function confirm(Order $order, User $member): Order
    {
        $this->ensureOwner($order, $member);
        if ($order->status === OrderStatus::MenungguKonfirmasi && ! $order->canConfirm()) {
            throw InvalidStatusTransitionException::precondition($order->address_needs_review
                ? 'Alamat pengiriman masih dicek Tim Marketing. Anda bisa mengonfirmasi setelah ongkos kirimnya dipastikan.'
                : 'Lengkapi alamat pengiriman sebelum mengonfirmasi pesanan.');
        }
        $this->transition($order, OrderStatus::MenungguKonfirmasi, OrderStatus::Terkonfirmasi, $member, 'Pesanan dan alamat pengiriman dikonfirmasi member.', [
            'confirmed_at' => now(),
        ]);

        $this->notify($order, [UserRole::Marketing], 'Pesanan dikonfirmasi member',
            "{$member->name} mengonfirmasi pesanan {$order->order_number}. Tetapkan ketentuan pemenuhan dan terbitkan tagihan.");

        return $order;
    }

    /**
     * Member mengisi / memperbaiki alamat sebelum konfirmasi. Dalam negeri, ongkir bisa ikut berubah sehingga
     * Marketing mengeceknya dulu. Ekspor (FOB/FCA) tidak: ongkirnya ditanggung pembeli, jadi member bisa langsung mengonfirmasi.
     *
     * @param  array<string, ?string>  $data  shipping_address dan (ekspor) destination_*
     */
    public function updateAddress(Order $order, User $member, array $data): void
    {
        $this->ensureOwner($order, $member);

        DB::transaction(function () use ($order, $member, $data) {
            $locked = $this->lock($order);
            if ($locked->status !== OrderStatus::MenungguKonfirmasi) {
                throw InvalidStatusTransitionException::precondition('Alamat hanya dapat diubah sebelum pesanan dikonfirmasi. Hubungi Tim Marketing untuk perubahan setelahnya.');
            }

            $this->fillAddress($locked, $data);
            if (! $locked->isDirty()) {
                throw ValidationException::withMessages(['shipping_address' => __('Alamat masih sama. Ubah dulu bagian yang perlu diperbaiki.')]);
            }
            $locked->address_needs_review = ! $locked->shipment_mode->isExport();
            $locked->save();
            $this->log($locked, $locked->status, $locked->status, $member, $locked->address_needs_review
                ? 'Member memperbarui alamat pengiriman; ongkos kirim dicek Marketing.'
                : 'Member memperbarui alamat pengiriman.');
        });
        $order->refresh();

        $this->notify($order, [UserRole::Marketing], 'Alamat pengiriman diubah member',
            "{$member->name} memperbarui alamat pesanan {$order->order_number}.".($order->address_needs_review ? ' Pastikan ongkos kirimnya masih sesuai.' : ''));
    }

    /** Marketing memastikan ongkos kirim tetap berlaku untuk alamat baru; member bisa mengonfirmasi lagi. */
    public function approveAddress(Order $order, User $marketing): void
    {
        DB::transaction(function () use ($order, $marketing) {
            $locked = $this->lock($order);
            if ($locked->status !== OrderStatus::MenungguKonfirmasi || ! $locked->address_needs_review) {
                throw InvalidStatusTransitionException::precondition('Tidak ada perubahan alamat yang perlu dicek.');
            }
            $locked->update(['address_needs_review' => false]);
            $this->log($locked, $locked->status, $locked->status, $marketing, 'Alamat dicek, ongkos kirim tetap '.$locked->money($locked->shipping_cost).'.');
        });
        $order->refresh();

        $this->notify($order, [UserRole::Member], 'Alamat pengiriman sudah dicek',
            "Ongkos kirim pesanan {$order->order_number} tetap ".$order->money($order->shipping_cost).'. Silakan konfirmasi pesanan.');
    }

    /**
     * FR-20/FR-21 — Marketing mencatat ketentuan pemenuhan dan tagihan → Menunggu Pembayaran.
     *
     * @param  array{payment_due_date: string, payment_terms?: ?string, fulfillment_terms?: ?string}  $data
     */
    public function issueInvoice(Order $order, User $marketing, array $data): Order
    {
        $this->transition($order, OrderStatus::Terkonfirmasi, OrderStatus::MenungguPembayaran, $marketing,
            'Tagihan '.$order->money($order->total).' diterbitkan, jatuh tempo '.Carbon::parse($data['payment_due_date'])->translatedFormat('d M Y').'.', [
                'payment_due_date' => $data['payment_due_date'],
                'payment_terms' => $this->clean($data['payment_terms'] ?? null),
                'fulfillment_terms' => $this->clean($data['fulfillment_terms'] ?? null),
                'payment_status' => PaymentStatus::BelumDibayar,
                'invoice_issued_at' => now(),
            ]);

        $this->notify($order, [UserRole::Member], 'Tagihan pembayaran diterbitkan',
            "Tagihan pesanan {$order->order_number} sebesar ".$order->money($order->total).' sudah tersedia. Silakan lakukan pembayaran dan unggah buktinya.');

        return $order;
    }

    /**
     * FR-11 — Member mengunggah bukti pembayaran (status pesanan tetap Menunggu Pembayaran,
     * status pembayaran menjadi Menunggu Verifikasi).
     *
     * @param  array{payment_sender_name: string, payment_transfer_date: string}  $data
     */
    public function uploadPaymentProof(Order $order, User $member, UploadedFile $file, array $data): Order
    {
        $this->ensureOwner($order, $member);

        if (! $order->canUploadPayment()) {
            throw InvalidStatusTransitionException::precondition('Bukti pembayaran tidak dapat diunggah pada tahap ini. Muat ulang halaman untuk melihat status terbaru.');
        }

        $oldPath = $order->payment_proof_path;
        $path = $file->store("orders/{$order->id}", Order::DISK);

        if (! $path) {
            throw InvalidStatusTransitionException::precondition('Bukti pembayaran gagal disimpan. Silakan coba lagi.');
        }

        try {
            DB::transaction(function () use ($order, $member, $path, $data) {
                $locked = $this->lock($order);
                if (! $locked->canUploadPayment()) {
                    throw InvalidStatusTransitionException::precondition('Bukti pembayaran sudah dikirim sebelumnya.');
                }
                $locked->fill([
                    'payment_proof_path' => $path,
                    'payment_sender_name' => trim($data['payment_sender_name']),
                    'payment_transfer_date' => $data['payment_transfer_date'],
                    'payment_uploaded_at' => now(),
                    'payment_status' => PaymentStatus::MenungguVerifikasi,
                    'payment_rejection_note' => null,
                ])->save();
                $this->log($locked, OrderStatus::MenungguPembayaran, OrderStatus::MenungguPembayaran, $member, 'Bukti pembayaran diunggah member — menunggu verifikasi.');
                $order->setRawAttributes($locked->getAttributes(), true);
            });
        } catch (Throwable $e) {
            Storage::disk(Order::DISK)->delete($path);
            throw $e;
        }

        if ($oldPath && ! str_starts_with($oldPath, 'demo/')) {
            Storage::disk(Order::DISK)->delete($oldPath);
        }

        $this->notify($order, [UserRole::Marketing], 'Bukti pembayaran baru',
            "{$member->name} mengunggah bukti pembayaran {$order->order_number} (".$order->money($order->total).'). Mohon diverifikasi.');

        return $order;
    }

    /** FR-21 — Marketing memverifikasi bukti pembayaran → Pembayaran Terkonfirmasi. */
    public function approvePayment(Order $order, User $marketing): Order
    {
        if ($order->payment_status !== PaymentStatus::MenungguVerifikasi) {
            throw InvalidStatusTransitionException::precondition('Belum ada bukti pembayaran yang menunggu verifikasi.');
        }

        $this->transition($order, OrderStatus::MenungguPembayaran, OrderStatus::PembayaranTerkonfirmasi, $marketing, 'Bukti pembayaran diverifikasi.', [
            'payment_status' => PaymentStatus::Terverifikasi,
            'payment_verified_at' => now(),
            'payment_verified_by' => $marketing->id,
        ]);

        $this->notify($order, [UserRole::Member], 'Pembayaran terkonfirmasi',
            "Pembayaran pesanan {$order->order_number} sudah diverifikasi. Pesanan diteruskan ke produksi / persiapan barang.");
        $this->notify($order, [UserRole::Gudang], 'Pesanan perlu disiapkan',
            "Pembayaran {$order->order_number} terkonfirmasi. Mulai produksi / persiapan barang lalu tandai Siap Dikirim.");

        return $order;
    }

    /** FR-21 — Marketing menolak bukti pembayaran; member diminta mengunggah ulang. */
    public function rejectPayment(Order $order, User $marketing, string $note): Order
    {
        DB::transaction(function () use ($order, $marketing, $note) {
            $locked = $this->lock($order);
            if ($locked->payment_status !== PaymentStatus::MenungguVerifikasi) {
                throw InvalidStatusTransitionException::precondition('Belum ada bukti pembayaran yang menunggu verifikasi.');
            }
            $locked->fill(['payment_status' => PaymentStatus::Ditolak, 'payment_rejection_note' => $note])->save();
            $this->log($locked, $locked->status, $locked->status, $marketing, 'Bukti pembayaran ditolak: '.$note);
            $order->setRawAttributes($locked->getAttributes(), true);
        });

        $this->notify($order, [UserRole::Member], 'Bukti pembayaran ditolak',
            "Bukti pembayaran {$order->order_number} ditolak: {$note}. Silakan unggah ulang.");

        return $order;
    }

    /** FR-22/FR-29 — Marketing atau Gudang memulai produksi / persiapan barang. */
    public function startProduction(Order $order, User $actor): Order
    {
        $this->transition($order, OrderStatus::PembayaranTerkonfirmasi, OrderStatus::DalamProduksi, $actor,
            'Pesanan masuk produksi / persiapan barang.', ['production_started_at' => now()]);

        $this->notify($order, [UserRole::Member], 'Pesanan dalam produksi',
            "Pesanan {$order->order_number} sedang diproduksi / disiapkan.");

        return $order;
    }

    /** FR-29/FR-30 — Gudang menandai barang siap dikirim; Marketing diberi notifikasi. */
    public function markReady(Order $order, User $gudang, ?string $note = null): Order
    {
        $this->transition($order, OrderStatus::DalamProduksi, OrderStatus::SiapDikirim, $gudang,
            'Barang siap dikirim.'.($note ? ' '.$note : ''), ['ready_at' => now(), 'ready_by' => $gudang->id]);

        $this->notify($order, [UserRole::Marketing], 'Barang siap dikirim',
            "Gudang menandai pesanan {$order->order_number} siap dikirim. Atur pengiriman ke member.");
        $this->notify($order, [UserRole::Member], 'Barang siap dikirim',
            "Pesanan {$order->order_number} sudah siap dan menunggu jadwal pengiriman.");

        return $order;
    }

    /**
     * FR-23 — Marketing mencatat pengiriman (tanggal, armada/ekspedisi, nomor surat jalan; ekspor: B/L atau AWB).
     *
     * @param  array{courier: string, tracking_number: string, shipped_at: string, container_number?: ?string, estimated_arrival?: ?string}  $data
     */
    public function ship(Order $order, User $marketing, array $data): Order
    {
        $document = $this->documentName($order).' '.trim($data['tracking_number']);
        $this->transition($order, OrderStatus::SiapDikirim, OrderStatus::DalamPengiriman, $marketing,
            'Dikirim via '.trim($data['courier']).", {$document}.", [
                'courier' => trim($data['courier']),
                'tracking_number' => trim($data['tracking_number']),
                'shipped_at' => $data['shipped_at'],
                'container_number' => $this->clean($data['container_number'] ?? null),
                'estimated_arrival' => $data['estimated_arrival'] ?? null,
            ]);

        $this->notify($order, [UserRole::Member], 'Pesanan dalam pengiriman',
            "Pesanan {$order->order_number} dikirim via {$order->courier} ({$document}).");

        return $order;
    }

    /**
     * Marketing mencatat posisi barang di perjalanan; status pesanan tetap Dalam Pengiriman.
     *
     * @param  array{stage: string, location: string, happened_at: string, estimated_arrival?: ?string}  $data
     */
    public function recordShipmentUpdate(Order $order, User $marketing, array $data): ShipmentUpdate
    {
        $update = DB::transaction(function () use ($order, $marketing, $data) {
            $locked = $this->lock($order);
            $this->ensureInTransit($locked);
            if (filled($data['estimated_arrival'] ?? null)) {
                $locked->update(['estimated_arrival' => $data['estimated_arrival']]);
            }

            return $order->shipmentUpdates()->create([
                'stage' => ShipmentStage::from($data['stage']),
                'location' => trim($data['location']),
                'happened_at' => $data['happened_at'],
                'user_id' => $marketing->id,
            ]);
        });
        $order->unsetRelation('shipmentUpdates');

        $this->notify($order, [UserRole::Member], 'Posisi pengiriman diperbarui',
            "Pesanan {$order->order_number}: {$update->stage->value} — {$update->location}.");

        return $update;
    }

    /** Hapus posisi yang salah catat. */
    public function deleteShipmentUpdate(Order $order, int $updateId): void
    {
        DB::transaction(function () use ($order, $updateId) {
            $this->ensureInTransit($this->lock($order));
            $order->shipmentUpdates()->findOrFail($updateId)->delete();
        });
        $order->unsetRelation('shipmentUpdates');
    }

    /**
     * FR-23 — Marketing mencatat penerimaan barang (Proof of Delivery) → Diterima.
     *
     * @param  array{pod_receiver_name: string, delivered_at: string, pod_notes?: ?string}  $data
     */
    public function markDelivered(Order $order, User $marketing, UploadedFile $photo, array $data): Order
    {
        $this->ensureStatus($order, OrderStatus::DalamPengiriman, OrderStatus::Diterima);

        $path = $photo->store("orders/{$order->id}", Order::DISK);
        if (! $path) {
            throw InvalidStatusTransitionException::precondition('Dokumen Proof of Delivery gagal disimpan. Silakan coba lagi.');
        }

        try {
            $this->transition($order, OrderStatus::DalamPengiriman, OrderStatus::Diterima, $marketing,
                'Barang diterima oleh '.trim($data['pod_receiver_name']).'.', [
                    'delivered_at' => $data['delivered_at'],
                    'pod_receiver_name' => trim($data['pod_receiver_name']),
                    'pod_photo_path' => $path,
                    'pod_notes' => $this->clean($data['pod_notes'] ?? null),
                ]);
        } catch (Throwable $e) {
            Storage::disk(Order::DISK)->delete($path);
            throw $e;
        }

        $this->notify($order, [UserRole::Member], 'Proof of Delivery tersedia',
            "Pesanan {$order->order_number} sudah diterima oleh {$order->pod_receiver_name}. Bukti penerimaan dapat dilihat di Member Portal.");

        return $order;
    }

    /** Tabel 2 no. 13 — Marketing menutup pesanan → Selesai. */
    public function complete(Order $order, User $marketing): Order
    {
        $this->transition($order, OrderStatus::Diterima, OrderStatus::Selesai, $marketing, 'Pesanan ditutup.', ['completed_at' => now()]);

        $this->notify($order, [UserRole::Member], 'Pesanan selesai',
            "Pesanan {$order->order_number} selesai dan tersimpan di riwayat pesanan. Terima kasih.");

        return $order;
    }

    /** Tabel 2 no. 13 — Marketing membatalkan pesanan (sebelum produksi dimulai). */
    public function cancel(Order $order, User $marketing, string $reason): Order
    {
        if (! $order->status->isCancellable()) {
            throw InvalidStatusTransitionException::precondition('Pesanan yang sudah masuk produksi tidak dapat dibatalkan.');
        }

        $this->transition($order, $order->status, OrderStatus::Dibatalkan, $marketing, 'Dibatalkan: '.$reason, [
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
            'cancelled_by' => $marketing->id,
        ]);

        $this->notify($order, [UserRole::Member], 'Pesanan dibatalkan',
            "Pesanan {$order->order_number} dibatalkan. Alasan: {$reason}");

        return $order;
    }

    // ------------------------------------------------------------------

    /**
     * @param  array<string, mixed>  $attributes  kolom tambahan yang ikut disimpan
     *
     * @throws InvalidStatusTransitionException
     */
    private function transition(Order $order, OrderStatus $from, OrderStatus $to, User $actor, ?string $note = null, array $attributes = []): void
    {
        if (! $actor->hasRole(...$to->actorRoles())) {
            throw InvalidStatusTransitionException::precondition("Peran Anda tidak berwenang mengubah status pesanan menjadi \"{$to->label()}\".");
        }

        DB::transaction(function () use ($order, $from, $to, $actor, $note, $attributes) {
            $locked = $this->lock($order);
            $this->ensureStatus($locked, $from, $to);

            $locked->fill($attributes);
            $locked->status = $to;
            $locked->save();

            $this->log($locked, $from, $to, $actor, $note);

            $order->setRawAttributes($locked->getAttributes(), true);
            $order->unsetRelation('histories');
        });
    }

    /** Kunci baris agar dua klik bersamaan tidak memproses tahap yang sama dua kali. */
    private function lock(Order $order): Order
    {
        return Order::query()->lockForUpdate()->findOrFail($order->getKey());
    }

    /** Setiap tindakan hanya sah dari satu status asal. */
    private function ensureStatus(Order $order, OrderStatus $from, OrderStatus $to): void
    {
        if ($order->status !== $from || ! $from->canTransitionTo($to)) {
            throw InvalidStatusTransitionException::precondition(
                'Pesanan :order berstatus ":from" sehingga tidak dapat diubah menjadi ":to". Muat ulang halaman untuk melihat status terbaru.',
                ['order' => $order->order_number, 'from' => __($order->status->label()), 'to' => __($to->label())],
            );
        }
    }

    private function ensureInTransit(Order $order): void
    {
        if ($order->status !== OrderStatus::DalamPengiriman) {
            throw InvalidStatusTransitionException::precondition('Posisi barang hanya dapat diubah selama pesanan Dalam Pengiriman.');
        }
    }

    private function ensureOwner(Order $order, User $member): void
    {
        abort_unless($order->user_id === $member->id, 404);
    }

    private function log(Order $order, ?OrderStatus $from, OrderStatus $to, ?User $actor, ?string $note): void
    {
        $order->histories()->create([
            'from_status' => $from,
            'status' => $to,
            'note' => $note,
            'user_id' => $actor?->id,
            'created_at' => now(),
        ]);
    }

    /**
     * FR-31 — notifikasi dalam sistem. Member hanya pemilik pesanan; staf = semua pemegang peran
     * (kecuali pelaku tindakan itu sendiri tidak perlu diberi tahu — ditangani pemanggil lewat peran).
     *
     * @param  list<UserRole>  $roles
     */
    private function notify(Order $order, array $roles, string $title, string $message): void
    {
        foreach ($roles as $role) {
            $recipients = $role === UserRole::Member
                ? collect([$order->member ?? User::find($order->user_id)])->filter()
                : User::query()->role($role)->where('is_active', true)->get();

            Notification::send($recipients, new OrderUpdatedNotification($order, $title, $message, $role));
        }
    }

    private function fillOffer(Order $order, array $data, bool $isIndent): void
    {
        $order->shipment_mode = ShipmentMode::from($data['shipment_mode'] ?? ShipmentMode::Laut->value);
        $order->currency = $order->shipment_mode->currency();
        $subtotal = (int) collect($data['items'])->sum(fn ($row) => (int) $row['quantity'] * $order->currency->toMinor($row['unit_price']));
        $order->trade_term = $order->shipment_mode->tradeTerm();
        $shipping = $order->shipment_mode->isExport() ? 0 : $order->currency->toMinor($data['shipping_cost'] ?? 0); // FOB/FCA: ditanggung pembeli

        $order->address_needs_review = false; // ongkir ditetapkan Marketing untuk alamat ini
        $this->fillAddress($order, $data);
        $order->fill([
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping,
            'total' => $subtotal + $shipping,
            'terms' => $this->clean($data['terms'] ?? null),
            'is_indent' => $isIndent,
            'indent_estimate' => $isIndent ? $this->clean($data['indent_estimate'] ?? null) : null,
        ]);
    }

    /** Kota, negara, dan pelabuhan hanya dipakai untuk ekspor; dalam negeri cukup satu alamat. */
    private function fillAddress(Order $order, array $data): void
    {
        $order->shipping_address = $this->clean($data['shipping_address'] ?? null);
        foreach (['destination_country', 'destination_city', 'destination_postal_code', 'destination_port'] as $field) {
            $order->{$field} = $order->shipment_mode->isExport() ? $this->clean($data[$field] ?? null) : null;
        }
    }

    private function documentName(Order $order): string
    {
        return match ($order->shipment_mode) {
            ShipmentMode::Domestik => 'surat jalan',
            ShipmentMode::Laut => 'B/L',
            ShipmentMode::Udara => 'AWB',
        };
    }

    /** @return list<array<string, mixed>> */
    private function itemRows(array $items, Currency $currency): array
    {
        return collect($items)->values()->map(fn (array $row, int $i) => [
            'product_id' => $row['product_id'] ?? null,
            'product_name' => trim($row['product_name']),
            'size' => $this->clean($row['size'] ?? null),
            'variant' => $this->clean($row['variant'] ?? null),
            'quantity' => (int) $row['quantity'],
            'unit' => $row['unit'],
            'unit_price' => $currency->toMinor($row['unit_price']),
            'line_total' => (int) $row['quantity'] * $currency->toMinor($row['unit_price']),
            'sort_order' => $i,
        ])->all();
    }

    private function clean(?string $value): ?string
    {
        $value = trim(str_replace("\r\n", "\n", (string) $value));

        return $value === '' ? null : $value;
    }
}
