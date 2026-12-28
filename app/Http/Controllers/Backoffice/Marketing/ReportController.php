<?php

namespace App\Http\Controllers\Backoffice\Marketing;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * UC-24 / FR-26 — rekap inquiry & pesanan per periode dan status, riwayat transaksi,
 * serta waktu pemenuhan pesanan.
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->period($request);
        $status = OrderStatus::tryFrom((string) $request->query('status'));

        $inquiryCounts = Inquiry::query()->whereBetween('created_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $periodOrders = Order::query()->whereBetween('created_at', [$from, $to]);
        $orderCounts = (clone $periodOrders)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $delivered = Order::query()->whereNotNull('delivered_at')->whereBetween('delivered_at', [$from, $to])->get(['id', 'created_at', 'delivered_at']);
        $onTimeBase = $delivered->count();

        $orders = (clone $periodOrders)
            ->with(['member:id,name,company', 'items:id,order_id,product_name'])
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('backoffice.marketing.reports.index', [
            'from' => $from,
            'to' => $to,
            'activeStatus' => $status,
            'inquirySummary' => collect(InquiryStatus::cases())->map(fn ($s) => ['status' => $s, 'total' => (int) ($inquiryCounts[$s->value] ?? 0)]),
            'orderSummary' => collect(OrderStatus::cases())->map(fn ($s) => ['status' => $s, 'total' => (int) ($orderCounts[$s->value] ?? 0)]),
            'inquiryTotal' => (int) $inquiryCounts->sum(),
            'orderTotal' => (int) $orderCounts->sum(),
            'conversionRate' => $inquiryCounts->sum() ? round($orderCounts->sum() / $inquiryCounts->sum() * 100, 1) : null,
            'orderValue' => Order::totalsByCurrency((clone $periodOrders)->where('status', '!=', OrderStatus::Dibatalkan->value)),
            'paidValue' => Order::totalsByCurrency(Order::query()->where('payment_status', PaymentStatus::Terverifikasi->value)
                ->whereBetween('payment_verified_at', [$from, $to])),
            'avgFulfillmentDays' => $onTimeBase ? round($delivered->avg(fn (Order $o) => $o->created_at->diffInHours($o->delivered_at) / 24), 1) : null,
            'deliveredCount' => $onTimeBase,
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    /** Unduh riwayat transaksi periode terpilih sebagai CSV (dibuka di Excel). */
    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $status = OrderStatus::tryFrom((string) $request->query('status'));

        $orders = Order::query()->whereBetween('created_at', [$from, $to])
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->with(['member:id,name,company', 'inquiry:id,inquiry_number', 'items:id,order_id,product_name'])
            ->oldest()->get();

        $filename = 'laporan-pesanan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['No. Pesanan', 'No. Inquiry', 'Tanggal Pesanan', 'Member', 'Perusahaan', 'Produk', 'Mata Uang', 'Total',
                'Status', 'Status Pembayaran', 'Indent', 'Tanggal Diterima', 'Lama Pemenuhan (hari)'], ';');
            foreach ($orders as $order) {
                fputcsv($out, [
                    $order->order_number,
                    $order->inquiry?->inquiry_number,
                    $order->created_at->format('Y-m-d H:i'),
                    $order->member?->name,
                    $order->member?->company,
                    $order->itemsSummary(),
                    $order->currency->value,
                    str_replace('.', ',', $order->currency->toInput($order->total)), // koma desimal, sesuai Excel Indonesia
                    $order->status->label(),
                    $order->payment_status->label(),
                    $order->is_indent ? 'Ya' : 'Tidak',
                    $order->delivered_at?->format('Y-m-d H:i'),
                    $order->fulfillmentDays(),
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request): array
    {
        $from = rescue(fn () => Carbon::parse((string) $request->query('dari')), null, false) ?? now()->startOfMonth();
        $to = rescue(fn () => Carbon::parse((string) $request->query('sampai')), null, false) ?? now();

        if ($request->query('dari') === null) {
            $from = now()->subDays(89); // bawaan: 90 hari terakhir
        }
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
    }
}
