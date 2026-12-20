<?php

namespace App\Http\Controllers\Member;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Member Portal — pesanan milik member yang sedang login.
 * UC-08 Mengonfirmasi Pesanan · UC-09 Info & Unggah Bukti Pembayaran · UC-10 Memantau Status
 * UC-11 Melihat Proof of Delivery · UC-12 Melihat Riwayat Pesanan
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /** UC-10 — daftar pesanan aktif + permintaan (LOI) yang belum menjadi pesanan. */
    public function index(Request $request): View
    {
        $member = $request->user();

        $orders = $member->orders()->active()->with('items')->latest()->get();

        $pendingInquiries = $member->inquiries()
            ->whereDoesntHave('order')
            ->with('items')
            ->latest()
            ->take(10)
            ->get();

        return view('member.orders.index', [
            'orders' => $orders,
            'pendingInquiries' => $pendingInquiries,
            'historyCount' => $member->orders()->closed()->count(),
        ]);
    }

    /** UC-12 — riwayat pesanan (selesai & dibatalkan), bisa dicari dan difilter. */
    public function history(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $status = in_array($status, OrderStatus::closed(), true) ? $status : null;
        $keyword = $request->string('q')->trim()->limit(100, '')->toString();

        $orders = $request->user()->orders()
            ->closed()
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->search($keyword)
            ->with('items')
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('member.orders.history', [
            'orders' => $orders,
            'activeStatus' => $status,
            'keyword' => $keyword,
            'totalSpent' => (int) $request->user()->orders()->where('status', OrderStatus::Selesai->value)->sum('total'),
        ]);
    }

    /** Detail pesanan: penawaran (UC-08), pembayaran (UC-09), linimasa (UC-10), Proof of Delivery (UC-11). */
    public function show(Request $request, Order $order): View
    {
        $this->ensureOwner($request, $order);

        $order->load(['items', 'histories', 'inquiry:id,inquiry_number']);

        return view('member.orders.show', [
            'order' => $order,
            'payment' => config('dml.payment'),
        ]);
    }

    /** UC-08 — konfirmasi (setujui) penawaran. */
    public function confirm(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwner($request, $order);
        $request->validate(['agree' => ['accepted']], ['agree.accepted' => 'Centang pernyataan persetujuan terlebih dahulu.']);

        $this->orders->confirm($order, $request->user());

        return redirect()->route('member.orders.show', $order)->withFragment('pembayaran')
            ->with('success', 'Pesanan dikonfirmasi. Silakan lakukan pembayaran lalu unggah buktinya.');
    }

    /** UC-08 (alternatif) — tolak penawaran. */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwner($request, $order);
        $data = $request->validate(
            ['cancel_reason' => ['required', 'string', 'max:1000']],
            ['cancel_reason.required' => 'Tuliskan alasan pembatalan agar Tim Marketing dapat menindaklanjuti.'],
        );

        $this->orders->cancel($order, $request->user(), trim($data['cancel_reason']));

        return redirect()->route('member.orders.show', $order)->with('success', 'Pesanan dibatalkan.');
    }

    /** UC-09 — unggah bukti pembayaran. */
    public function uploadPayment(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwner($request, $order);
        $data = $request->validate([
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'payment_sender_name' => ['required', 'string', 'max:150'],
            'payment_transfer_date' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'payment_proof.required' => 'Pilih berkas bukti pembayaran.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'payment_proof.max' => 'Ukuran berkas maksimal 2 MB.',
            'payment_proof.uploaded' => 'Berkas gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
            'payment_sender_name.required' => 'Nama pemilik rekening pengirim wajib diisi.',
            'payment_transfer_date.required' => 'Tanggal transfer wajib diisi.',
            'payment_transfer_date.before_or_equal' => 'Tanggal transfer tidak boleh melewati hari ini.',
        ]);

        $this->orders->uploadPaymentProof($order, $request->user(), $request->file('payment_proof'), $data);

        return redirect()->route('member.orders.show', $order)
            ->with('success', 'Bukti pembayaran terkirim. Tim Marketing akan memverifikasinya (biasanya kurang dari 1 hari kerja).');
    }

    /** Lihat bukti bayar / foto Proof of Delivery milik sendiri. */
    public function file(Request $request, Order $order, string $type): Response
    {
        $this->ensureOwner($request, $order);
        abort_unless(array_key_exists($type, Order::FILE_TYPES), 404);

        return $order->fileResponse($type);
    }

    /** Pesanan member lain → 404 (tidak membocorkan bahwa nomor itu ada). */
    private function ensureOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
