<?php

namespace App\Http\Controllers\Backoffice\Marketing;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentMode;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryItem;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Support\ShippingAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Backoffice Marketing — UC-17 Konversi Inquiry, UC-18 Kelola Data Pesanan, UC-19 Kelola Pembayaran,
 * UC-20 Memantau Produksi & Status, UC-21 Pengiriman & Proof of Delivery.
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $payment = PaymentStatus::tryFrom((string) $request->query('pembayaran'));
        $keyword = $request->string('q')->trim()->limit(100, '')->toString();

        $orders = Order::query()
            ->with(['member:id,name,company', 'items:id,order_id,product_name'])
            ->search($keyword)
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($payment, fn ($q) => $q->where('payment_status', $payment->value))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('backoffice.marketing.orders.index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'activeStatus' => $status,
            'keyword' => $keyword,
            'paymentToVerify' => Order::where('payment_status', PaymentStatus::MenungguVerifikasi->value)->count(),
            'readyToShip' => Order::where('status', OrderStatus::SiapDikirim->value)->count(),
            'toInvoice' => Order::where('status', OrderStatus::Terkonfirmasi->value)->count(),
        ]);
    }

    /** UC-17 — formulir konversi inquiry menjadi pesanan (data diambil dari inquiry, tanpa input ulang). */
    public function create(Inquiry $inquiry): View|RedirectResponse
    {
        if ($inquiry->order) {
            return redirect()->route('backoffice.marketing.orders.show', $inquiry->order);
        }

        if (! $inquiry->canCreateOrder()) {
            return redirect()->route('backoffice.marketing.inquiries.show', $inquiry)
                ->with('error', 'Inquiry hanya dapat dikonversi setelah hasil verifikasi Gudang tersedia.');
        }

        $inquiry->load(['items', 'latestVerification']);
        $members = $this->members();
        $suggestedMember = $inquiry->user_id
            ?? ($inquiry->email ? $members->firstWhere('email', strtolower($inquiry->email))?->id : null);

        $rows = $inquiry->items->isNotEmpty()
            ? $inquiry->items->map(fn (InquiryItem $item) => [
                'product_id' => $item->product_id, 'product_name' => $item->product_name, 'size' => $item->size,
                'variant' => $item->variant, 'quantity' => $item->quantity, 'unit' => $item->unit,
            ])->all()
            : [[
                'product_id' => $inquiry->product_id, 'product_name' => $inquiry->product_name, 'size' => $inquiry->size,
                'variant' => $inquiry->variant, 'quantity' => $inquiry->quantity, 'unit' => $inquiry->unit,
            ]];

        $verification = $inquiry->latestVerification;

        return view('backoffice.marketing.orders.form', [
            'mode' => 'create',
            'inquiry' => $inquiry,
            'order' => null,
            'members' => $members,
            'suggestedMember' => $suggestedMember,
            'rows' => $rows,
            'units' => $this->units($rows),
            'requiresIndent' => $inquiry->requiresIndent(),
            'defaults' => [
                'is_indent' => $inquiry->requiresIndent(),
                'indent_estimate' => $verification?->estimateLabel(),
                'shipment_mode' => ShipmentMode::Laut,
                'shipping_address' => null,
                'shipping_cost' => 0,
                'terms' => null,
            ],
        ]);
    }

    public function store(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $order = $this->orders->createFromInquiry($inquiry, $request->user(), $this->validateOffer($request));

        return redirect()->route('backoffice.marketing.orders.show', $order)
            ->with('success', "Inquiry {$inquiry->inquiry_number} dikonversi menjadi pesanan {$order->order_number}. Pesanan tampil di Member Portal untuk dikonfirmasi.");
    }

    /** UC-18 — ubah detail pesanan (selama belum dikonfirmasi member). */
    public function edit(Order $order): View|RedirectResponse
    {
        if ($order->status !== OrderStatus::MenungguKonfirmasi) {
            return redirect()->route('backoffice.marketing.orders.show', $order)
                ->with('error', 'Detail pesanan hanya dapat diubah sebelum dikonfirmasi member.');
        }

        $order->load(['items', 'inquiry.latestVerification', 'member']);
        $rows = $order->items->map(fn ($item) => $item->only(['product_id', 'product_name', 'size', 'variant', 'quantity', 'unit'])
            + ['unit_price' => $order->currency->toInput($item->unit_price)])->all();

        return view('backoffice.marketing.orders.form', [
            'mode' => 'edit',
            'inquiry' => $order->inquiry,
            'order' => $order,
            'members' => collect(),
            'suggestedMember' => $order->user_id,
            'rows' => $rows,
            'units' => $this->units($rows),
            'requiresIndent' => (bool) $order->inquiry?->requiresIndent(),
            'defaults' => $order->only(['is_indent', 'indent_estimate', 'shipment_mode', 'shipping_address', 'destination_country', 'destination_city',
                'destination_postal_code', 'destination_port', 'terms']) + ['shipping_cost' => $order->currency->toInput($order->shipping_cost)],
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $this->orders->update($order, $request->user(), $this->validateOffer($request, $order));

        return redirect()->route('backoffice.marketing.orders.show', $order)->with('success', 'Detail pesanan diperbarui. Member sudah diberi notifikasi.');
    }

    public function show(Order $order): View
    {
        $order->load(['member', 'items', 'histories.user:id,name', 'inquiry:id,inquiry_number,status', 'creator:id,name',
            'shipmentUpdates', 'paymentVerifier:id,name', 'readyBy:id,name', 'cancelledBy:id,name']);

        return view('backoffice.marketing.orders.show', ['order' => $order]);
    }

    /** Ongkir tetap berlaku untuk alamat baru dari member. */
    public function approveAddress(Request $request, Order $order): RedirectResponse
    {
        $this->orders->approveAddress($order, $request->user());

        return back()->with('success', 'Ongkos kirim dinyatakan sesuai. Member sudah diberi notifikasi untuk mengonfirmasi.');
    }

    /** UC-19 — catat ketentuan pemenuhan & tagihan pembayaran. */
    public function issueInvoice(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'payment_due_date' => ['required', 'date', 'after_or_equal:today'],
            'payment_terms' => ['nullable', 'string', 'max:1000'],
            'fulfillment_terms' => ['required', 'string', 'max:1000'],
        ], [
            'payment_due_date.required' => 'Batas pembayaran wajib diisi.',
            'payment_due_date.after_or_equal' => 'Batas pembayaran tidak boleh sebelum hari ini.',
            'fulfillment_terms.required' => 'Ketentuan pemenuhan (mis. estimasi produksi & pengiriman) wajib diisi.',
        ]);

        $this->orders->issueInvoice($order, $request->user(), $data);

        return back()->with('success', "Tagihan {$order->order_number} diterbitkan. Status: Menunggu Pembayaran.");
    }

    public function approvePayment(Request $request, Order $order): RedirectResponse
    {
        $this->orders->approvePayment($order, $request->user());

        return back()->with('success', "Pembayaran {$order->order_number} terkonfirmasi. Gudang sudah diberi notifikasi.");
    }

    public function rejectPayment(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(
            ['payment_rejection_note' => ['required', 'string', 'max:1000']],
            ['payment_rejection_note.required' => 'Tuliskan alasan penolakan agar member tahu apa yang harus diperbaiki.'],
        );

        $this->orders->rejectPayment($order, $request->user(), trim($data['payment_rejection_note']));

        return back()->with('success', 'Bukti pembayaran ditolak. Member diminta mengunggah ulang.');
    }

    /** UC-20 — mulai produksi / persiapan barang. */
    public function startProduction(Request $request, Order $order): RedirectResponse
    {
        $this->orders->startProduction($order, $request->user());

        return back()->with('success', "Pesanan {$order->order_number} masuk produksi / persiapan barang.");
    }

    /** UC-21 — catat pengiriman (hanya untuk pesanan yang ditandai Siap Dikirim oleh Gudang). */
    public function ship(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'courier' => ['required', 'string', 'max:100'],
            'tracking_number' => ['required', 'string', 'max:100'],
            'shipped_at' => ['required', 'date', 'before_or_equal:now'],
            'container_number' => ['nullable', 'string', 'max:50'],
            'estimated_arrival' => ['nullable', 'date', 'after_or_equal:'.$request->date('shipped_at')?->toDateString()],
        ], [
            'courier.required' => 'Isi '.$order->shipment_mode->carrierLabel().'.',
            'tracking_number.required' => 'Isi '.$order->shipment_mode->documentLabel().'.',
            'shipped_at.required' => 'Isi tanggal pengiriman.',
            'estimated_arrival.after_or_equal' => 'Perkiraan tiba tidak boleh sebelum tanggal pengiriman.',
        ]);

        $this->orders->ship($order, $request->user(), $data);

        return back()->with('success', "Pesanan {$order->order_number} dalam pengiriman.");
    }

    /** UC-21 — catat posisi barang di perjalanan (pelacakan di Member Portal). */
    public function storeShipmentUpdate(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_column($order->shipment_mode->updatableStages(), 'value'))],
            'location' => ['required', 'string', 'max:150'],
            'happened_at' => ['required', 'date', 'before_or_equal:now', 'after_or_equal:'.($order->shipped_at ?? now())->startOfMinute()->toDateTimeString()],
            'estimated_arrival' => ['nullable', 'date', 'after_or_equal:'.$order->shipped_at?->toDateString()],
        ], [
            'estimated_arrival.after_or_equal' => 'Perkiraan tiba tidak boleh sebelum tanggal pengiriman.',
            'stage.*' => 'Pilih tahap perjalanan.',
            'location.required' => 'Isi lokasi barang saat ini.',
            'happened_at.required' => 'Isi waktu posisi barang.',
            'happened_at.before_or_equal' => 'Waktu posisi tidak boleh melewati saat ini.',
            'happened_at.after_or_equal' => 'Waktu posisi tidak boleh sebelum tanggal pengiriman.',
        ]);

        $this->orders->recordShipmentUpdate($order, $request->user(), $data);

        return back()->with('success', 'Posisi barang diperbarui. Member sudah diberi notifikasi.');
    }

    public function destroyShipmentUpdate(Order $order, int $update): RedirectResponse
    {
        $this->orders->deleteShipmentUpdate($order, $update);

        return back()->with('success', 'Catatan posisi dihapus.');
    }

    /** UC-21 — catat penerimaan barang (Proof of Delivery). */
    public function deliver(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'pod_receiver_name' => ['required', 'string', 'max:150'],
            'delivered_at' => ['required', 'date', 'before_or_equal:now'],
            'pod_photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'pod_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'pod_receiver_name.required' => 'Nama penerima wajib diisi.',
            'pod_photo.required' => 'Unggah dokumen pendukung (foto / scan dokumen penerimaan bertanda tangan).',
            'pod_photo.mimes' => 'Dokumen harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'pod_photo.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);

        $this->orders->markDelivered($order, $request->user(), $request->file('pod_photo'), $data);

        return back()->with('success', "Proof of Delivery {$order->order_number} tersimpan. Member sudah diberi notifikasi.");
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        $this->orders->complete($order, $request->user());

        return back()->with('success', "Pesanan {$order->order_number} ditutup (Selesai).");
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(
            ['cancel_reason' => ['required', 'string', 'max:1000']],
            ['cancel_reason.required' => 'Tuliskan alasan pembatalan.'],
        );

        $this->orders->cancel($order, $request->user(), trim($data['cancel_reason']));

        return back()->with('success', "Pesanan {$order->order_number} dibatalkan.");
    }

    public function file(Order $order, string $type): Response
    {
        abort_unless(array_key_exists($type, Order::FILE_TYPES), 404);

        return $order->fileResponse($type);
    }

    // ------------------------------------------------------------------

    private function validateOffer(Request $request, ?Order $order = null): array
    {
        $mode = ShipmentMode::tryFrom((string) $request->input('shipment_mode'));
        $currency = ($mode ?? ShipmentMode::Laut)->currency();
        $priceFormat = 'Harga USD paling banyak dua angka di belakang titik. Contoh: 1.85';

        return $request->validate(array_filter([
            'member_id' => ! $order ? ['required', 'integer', Rule::exists('user_roles', 'user_id')->where('role', UserRole::Member->value)] : null,
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.product_name' => ['required', 'string', 'max:200'],
            'items.*.size' => ['nullable', 'string', 'max:150'],
            'items.*.variant' => ['nullable', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.unit_price' => ['required', ...$currency->rules()],
            'shipping_cost' => $mode?->isExport() ? ['exclude'] : ['nullable', ...$currency->rules(allowZero: true)],
            'shipment_mode' => ['required', Rule::in(array_column(ShipmentMode::choices($order?->shipment_mode), 'value'))],
            'terms' => ['nullable', 'string', 'max:2000'],
            'is_indent' => ['nullable', 'boolean'],
            'indent_estimate' => ['nullable', 'required_if_accepted:is_indent', 'string', 'max:150'],
        ]) + ShippingAddress::rules($mode, false), ShippingAddress::messages() + [
            'member_id.required' => 'Pilih akun member pemilik pesanan.',
            'shipment_mode.*' => 'Pilih jalur kirim: kapal laut atau pesawat.',
            'member_id.exists' => 'Akun yang dipilih bukan akun member.',
            'items.*.unit_price.required' => 'Harga satuan setiap produk wajib diisi.',
            'items.*.unit_price.min' => 'Harga satuan minimal '.$currency->format(1).'.',
            'items.*.unit_price.decimal' => $priceFormat,
            'indent_estimate.required_if_accepted' => 'Isi estimasi ketersediaan bahan untuk pesanan indent.',
        ]);
    }

    private function members()
    {
        return User::query()->role(UserRole::Member)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email', 'company']);
    }

    private function units(array $rows): array
    {
        return array_values(array_unique(array_merge(InquiryItem::UNITS, array_column($rows, 'unit'))));
    }
}
