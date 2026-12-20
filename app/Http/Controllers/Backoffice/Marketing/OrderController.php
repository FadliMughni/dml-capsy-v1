<?php

namespace App\Http\Controllers\Backoffice\Marketing;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\InquiryItem;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sisi Marketing dari alur pesanan member: membuat penawaran dari LOI, memverifikasi
 * bukti pembayaran, mencatat pengiriman, dan mengunggah Proof of Delivery.
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $keyword = $request->string('q')->trim()->limit(100, '')->toString();

        $orders = Order::query()
            ->with(['member:id,name,company', 'items:id,order_id,product_name'])
            ->search($keyword)
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('backoffice.marketing.orders.index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'activeStatus' => $status,
            'keyword' => $keyword,
            'needsAction' => Order::where('status', OrderStatus::VerifikasiPembayaran->value)->count(),
        ]);
    }

    public function create(Inquiry $inquiry): View|RedirectResponse
    {
        if ($inquiry->order) {
            return redirect()->route('backoffice.marketing.orders.show', $inquiry->order);
        }

        if (! $inquiry->canCreateOrder()) {
            return redirect()->route('backoffice.marketing.inquiries.show', $inquiry)
                ->with('error', 'Pesanan hanya dapat dibuat setelah Gudang menyatakan bahan tersedia (seluruhnya atau sebagian).');
        }

        $inquiry->load(['items', 'latestVerification']);

        $members = User::query()->role(UserRole::Member)->orderBy('name')->get(['id', 'name', 'email', 'company']);
        $suggestedMember = $inquiry->user_id
            ?? ($inquiry->email ? $members->firstWhere('email', strtolower($inquiry->email))?->id : null);

        // Baris awal diambil dari LOI; LOI lama (Sprint 1) memakai kolom ringkasan.
        $rows = $inquiry->items->isNotEmpty()
            ? $inquiry->items->map(fn (InquiryItem $item) => [
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'size' => $item->size,
                'variant' => $item->variant,
                'quantity' => $item->quantity,
                'unit' => $item->unit,
            ])->all()
            : [[
                'product_id' => $inquiry->product_id,
                'product_name' => $inquiry->product_name,
                'size' => $inquiry->size,
                'variant' => $inquiry->variant,
                'quantity' => $inquiry->quantity,
                'unit' => $inquiry->unit,
            ]];

        return view('backoffice.marketing.orders.create', [
            'inquiry' => $inquiry,
            'members' => $members,
            'suggestedMember' => $suggestedMember,
            'rows' => $rows,
            'units' => array_values(array_unique(array_merge(InquiryItem::UNITS, array_column($rows, 'unit')))),
        ]);
    }

    public function store(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'integer', Rule::exists('user_roles', 'user_id')->where('role', UserRole::Member->value)],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.product_name' => ['required', 'string', 'max:200'],
            'items.*.size' => ['nullable', 'string', 'max:150'],
            'items.*.variant' => ['nullable', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'items.*.unit' => ['required', 'string', 'max:30'],
            'items.*.unit_price' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'shipping_cost' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'payment_due_date' => ['required', 'date', 'after_or_equal:today'],
            'terms' => ['nullable', 'string', 'max:2000'],
        ], [
            'member_id.required' => 'Pilih akun member pemilik pesanan.',
            'member_id.exists' => 'Akun yang dipilih bukan akun member.',
            'items.*.unit_price.required' => 'Harga satuan setiap produk wajib diisi.',
            'items.*.unit_price.min' => 'Harga satuan minimal Rp 1.',
            'shipping_address.required' => 'Alamat pengiriman wajib diisi.',
            'payment_due_date.after_or_equal' => 'Batas pembayaran tidak boleh sebelum hari ini.',
        ]);

        $order = $this->orders->createFromInquiry($inquiry, $request->user(), $data);

        return redirect()->route('backoffice.marketing.orders.show', $order)
            ->with('success', "Pesanan {$order->order_number} dibuat dan sudah tampil di Member Portal. Member tinggal mengonfirmasi.");
    }

    public function show(Order $order): View
    {
        $order->load(['member', 'items', 'histories.user:id,name', 'inquiry:id,inquiry_number', 'creator:id,name', 'paymentVerifier:id,name']);

        return view('backoffice.marketing.orders.show', ['order' => $order]);
    }

    public function approvePayment(Request $request, Order $order): RedirectResponse
    {
        $this->orders->approvePayment($order, $request->user());

        return back()->with('success', "Pembayaran {$order->order_number} terverifikasi. Status: Diproses.");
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

    public function ship(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'courier' => ['required', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'shipped_at' => ['required', 'date', 'before_or_equal:now'],
        ], [
            'courier.required' => 'Isi nama ekspedisi / armada pengiriman.',
        ]);

        $this->orders->ship($order, $request->user(), $data);

        return back()->with('success', "Pesanan {$order->order_number} ditandai Dikirim.");
    }

    public function deliver(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'pod_receiver_name' => ['required', 'string', 'max:150'],
            'delivered_at' => ['required', 'date', 'before_or_equal:now'],
            'pod_photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'pod_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'pod_receiver_name.required' => 'Nama penerima wajib diisi.',
            'pod_photo.required' => 'Unggah foto / dokumen bukti penerimaan (surat jalan bertanda tangan).',
            'pod_photo.mimes' => 'Bukti penerimaan harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'pod_photo.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);

        $this->orders->markDelivered($order, $request->user(), $request->file('pod_photo'), $data);

        return back()->with('success', "Pesanan {$order->order_number} selesai. Proof of Delivery sudah tampil di Member Portal.");
    }

    public function file(Order $order, string $type): Response
    {
        abort_unless(array_key_exists($type, Order::FILE_TYPES), 404);

        return $order->fileResponse($type);
    }
}
