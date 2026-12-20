<?php

namespace Tests\Feature\Backoffice;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC-23 Kelola Data Member (FR-25), UC-24 Rekapitulasi & Laporan (FR-26), UC-28 Kesiapan Barang (FR-29). */
class MemberAndReportTest extends TestCase
{
    use RefreshDatabase;

    private User $marketing;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->marketing = User::where('email', 'marketing@dml.test')->firstOrFail();
        $this->member = User::where('email', 'member@dml.test')->firstOrFail();
    }

    public function test_marketing_can_view_edit_and_deactivate_member(): void
    {
        $this->actingAs($this->marketing)->get(route('backoffice.marketing.members.index', ['q' => 'Sepatu']))
            ->assertOk()->assertSee('Member Demo')->assertDontSee('Budi Gudang');

        $this->get(route('backoffice.marketing.members.show', $this->member))->assertOk()
            ->assertSee('Riwayat Pesanan')->assertSee($this->member->orders()->first()->order_number);

        $this->put(route('backoffice.marketing.members.update', $this->member), [
            'name' => 'Member Demo Baru', 'company' => 'PT Baru', 'phone' => '081299998888', 'email' => 'member@dml.test',
        ])->assertRedirect(route('backoffice.marketing.members.show', $this->member));
        $this->assertSame('Member Demo Baru', $this->member->fresh()->name);

        $this->patch(route('backoffice.marketing.members.toggle', $this->member))->assertRedirect();
        $this->assertFalse($this->member->fresh()->is_active);

        // Staf bukan member → 404 di halaman member.
        $this->get(route('backoffice.marketing.members.show', $this->marketing))->assertNotFound();
    }

    public function test_deactivated_member_is_logged_out_of_portal(): void
    {
        $this->member->forceFill(['is_active' => false])->save();

        $this->actingAs($this->member->fresh())->get(route('member.orders.index'))->assertRedirect(route('member.portal'));
        $this->assertGuest();
    }

    public function test_report_shows_recap_and_exports_csv(): void
    {
        $this->actingAs($this->marketing)->get(route('backoffice.marketing.reports.index'))
            ->assertOk()
            ->assertSee('Inquiry per status')
            ->assertSee('Pesanan per status')
            ->assertSee('Rata-rata waktu pemenuhan')
            ->assertSee(Order::where('status', OrderStatus::Selesai->value)->first()->order_number);

        $csv = $this->get(route('backoffice.marketing.reports.export', ['dari' => now()->subYear()->toDateString(), 'sampai' => now()->toDateString()]));
        $csv->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('"No. Pesanan";"No. Inquiry"', $csv->streamedContent());
    }

    public function test_gudang_sees_readiness_list_and_member_cannot(): void
    {
        $gudang = User::where('email', 'gudang@dml.test')->firstOrFail();
        $order = Order::where('status', OrderStatus::DalamProduksi->value)->firstOrFail();

        $this->actingAs($gudang)->get(route('backoffice.gudang.readiness.index'))->assertOk()->assertSee($order->order_number);
        $this->get(route('backoffice.gudang.readiness.show', $order))->assertOk()->assertSee('Tandai Siap Dikirim');

        $this->actingAs($this->member)->get(route('backoffice.gudang.readiness.index'))->assertForbidden();
        $this->actingAs($this->marketing)->get(route('backoffice.marketing.reports.index'))->assertOk();
    }
}
