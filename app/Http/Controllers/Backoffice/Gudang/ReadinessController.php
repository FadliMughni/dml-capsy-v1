<?php

namespace App\Http\Controllers\Backoffice\Gudang;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC-28 / FR-29 / FR-30 — Gudang memperbarui status kesiapan barang (Dalam Persiapan → Siap Dikirim). */
class ReadinessController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('status'));
        $status = in_array($status, OrderStatus::warehouseStatuses(), true) ? $status : null;
        $statusValues = array_map(fn ($s) => $s->value, OrderStatus::warehouseStatuses());

        $orders = Order::query()
            ->with(['member:id,name,company', 'items'])
            ->when($status, fn ($q) => $q->where('status', $status->value), fn ($q) => $q->whereIn('status', $statusValues))
            ->orderByRaw("CASE status WHEN 'Pembayaran Terkonfirmasi' THEN 0 WHEN 'Dalam Produksi' THEN 1 ELSE 2 END")
            ->oldest('payment_verified_at')
            ->paginate(15)
            ->withQueryString();

        $counts = Order::query()->whereIn('status', $statusValues)
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('backoffice.gudang.readiness.index', [
            'orders' => $orders,
            'activeStatus' => $status,
            'counts' => $counts,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['member:id,name,company', 'items', 'histories.user:id,name', 'inquiry:id,inquiry_number']);

        return view('backoffice.gudang.readiness.show', ['order' => $order]);
    }

    public function start(Request $request, Order $order): RedirectResponse
    {
        $this->orders->startProduction($order, $request->user());

        return back()->with('success', "Pesanan {$order->order_number} ditandai Dalam Produksi / Persiapan Barang.");
    }

    public function ready(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['ready_note' => ['nullable', 'string', 'max:500']]);

        $this->orders->markReady($order, $request->user(), $data['ready_note'] ?? null);

        return back()->with('success', "Pesanan {$order->order_number} ditandai Siap Dikirim. Marketing sudah diberi notifikasi.");
    }
}
