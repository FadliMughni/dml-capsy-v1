<?php

namespace Tests\Feature\Backoffice;

use App\Enums\InquiryStatus;
use App\Enums\UserRole;
use App\Enums\VerificationResult;
use App\Models\Inquiry;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Notifications\VerificationCompletedNotification;
use App\Notifications\VerificationRequestedNotification;
use App\Support\ActiveRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Satu akun dapat memegang beberapa peran (mis. Marketing + Gudang).
 * Hak akses = gabungan semua peran; "peran aktif" hanya menentukan dashboard, menu, dan label.
 * Tidak ada aturan pemisahan tugas: orang yang sama boleh mengajukan DAN memverifikasi.
 */
class MultiRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->supervisor = User::factory()->marketing()->gudang()->create([
            'name' => 'Sari Supervisor',
            'email' => 'supervisor@dml.test',
        ]);
    }

    public function test_user_can_hold_several_roles(): void
    {
        $this->assertTrue($this->supervisor->isMarketing());
        $this->assertTrue($this->supervisor->isGudang());
        $this->assertFalse($this->supervisor->hasRole(UserRole::Member));
        $this->assertTrue($this->supervisor->hasMultipleBackofficeRoles());
        $this->assertSame([UserRole::Marketing, UserRole::Gudang], $this->supervisor->backofficeRoles()->values()->all());
        $this->assertSame(1, User::role(UserRole::Gudang)->count());
        $this->assertSame(1, User::role(UserRole::Marketing)->count());
    }

    public function test_multi_role_login_goes_to_role_chooser(): void
    {
        $this->post(route('backoffice.login.store'), ['email' => 'supervisor@dml.test', 'password' => 'password'])
            ->assertRedirect(route('backoffice.roles.choose'));

        $this->get(route('backoffice.roles.choose'))
            ->assertOk()
            ->assertSee('Masuk sebagai')
            ->assertSee('Marketing')
            ->assertSee('Gudang');

        // Belum memilih → /backoffice juga mengarah ke halaman pilih peran.
        $this->get(route('backoffice.home'))->assertRedirect(route('backoffice.roles.choose'));
    }

    public function test_single_role_login_is_unchanged(): void
    {
        $gudang = User::factory()->gudang()->create(['email' => 'g@dml.test']);

        $this->post(route('backoffice.login.store'), ['email' => 'g@dml.test', 'password' => 'password'])
            ->assertRedirect(route('backoffice.gudang.dashboard'));

        $this->actingAs($gudang)->get(route('backoffice.roles.choose'))
            ->assertRedirect(route('backoffice.home'));
        $this->get(route('backoffice.marketing.dashboard'))->assertForbidden();
    }

    public function test_choosing_a_role_sets_active_role_and_opens_its_dashboard(): void
    {
        $this->actingAs($this->supervisor)
            ->post(route('backoffice.roles.switch'), ['role' => 'gudang'])
            ->assertRedirect(route('backoffice.gudang.dashboard'))
            ->assertSessionHas(ActiveRole::SESSION_KEY, 'gudang')
            ->assertSessionHas('success', 'Anda sekarang bekerja sebagai Gudang.');

        $this->get(route('backoffice.home'))->assertRedirect(route('backoffice.gudang.dashboard'));

        $this->get(route('backoffice.gudang.dashboard'))
            ->assertOk()
            ->assertSee('Peran: <strong class="text-red-700">Gudang</strong>', false)
            ->assertSee('Bekerja sebagai Marketing');
    }

    public function test_cannot_switch_to_a_role_not_held(): void
    {
        $this->actingAs($this->supervisor)
            ->from(route('backoffice.roles.choose'))
            ->post(route('backoffice.roles.switch'), ['role' => 'member'])
            ->assertSessionHasErrors(['role' => 'Anda tidak memegang peran tersebut.']);

        $marketing = User::factory()->marketing()->create();
        $this->actingAs($marketing)
            ->post(route('backoffice.roles.switch'), ['role' => 'gudang'])
            ->assertSessionHasErrors('role');
    }

    public function test_opening_a_page_of_the_other_role_switches_active_role_automatically(): void
    {
        $this->actingAs($this->supervisor)
            ->withSession([ActiveRole::SESSION_KEY => 'marketing'])
            ->get(route('backoffice.gudang.verifications.index'))
            ->assertOk()
            ->assertSessionHas(ActiveRole::SESSION_KEY, 'gudang');

        $this->get(route('backoffice.marketing.inquiries.index'))
            ->assertOk()
            ->assertSessionHas(ActiveRole::SESSION_KEY, 'marketing');
    }

    public function test_same_person_can_request_and_verify_without_separation_rule(): void
    {
        Notification::fake();
        $otherGudang = User::factory()->gudang()->create();
        $inquiry = Inquiry::factory()->create(['quantity' => 300, 'unit' => 'Pcs']);

        // 1) Sebagai Marketing: ajukan verifikasi.
        $this->actingAs($this->supervisor)
            ->post(route('backoffice.marketing.inquiries.verification.store', $inquiry))
            ->assertSessionHas('success');

        $vr = VerificationRequest::sole();
        $this->assertSame($this->supervisor->id, $vr->requested_by);
        $this->assertSame(InquiryStatus::MenungguVerifikasi, $inquiry->fresh()->status);

        // Gudang lain diberi tahu; pengaju sendiri tidak.
        Notification::assertSentTo($otherGudang, VerificationRequestedNotification::class);
        Notification::assertNotSentTo($this->supervisor, VerificationRequestedNotification::class);

        // 2) Sebagai Gudang: orang yang SAMA mencatat hasil verifikasi.
        $this->put(route('backoffice.gudang.verifications.update', $vr), [
            'result' => VerificationResult::Tersedia->value,
            'available_quantity' => 300,
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        $vr->refresh();
        $this->assertSame($this->supervisor->id, $vr->verified_by);
        $this->assertSame(VerificationResult::Tersedia, $vr->result);
        $this->assertSame(InquiryStatus::Tersedia, $inquiry->fresh()->status);
        Notification::assertNotSentTo($this->supervisor, VerificationCompletedNotification::class);

        // 3) Kembali sebagai Marketing: catat komunikasi lalu tandai ditindaklanjuti.
        $this->post(route('backoffice.marketing.inquiries.follow-ups.store', $inquiry), ['channel' => 'WhatsApp', 'notes' => 'Sudah dikabari.']);
        $this->post(route('backoffice.marketing.inquiries.mark-followed-up', $inquiry))->assertSessionHas('success');
        $this->assertSame(InquiryStatus::Ditindaklanjuti, $inquiry->fresh()->status);
    }

    public function test_login_resets_previous_active_role(): void
    {
        $this->withSession([ActiveRole::SESSION_KEY => 'gudang'])
            ->post(route('backoffice.login.store'), ['email' => 'supervisor@dml.test', 'password' => 'password'])
            ->assertRedirect(route('backoffice.roles.choose'))
            ->assertSessionMissing(ActiveRole::SESSION_KEY);
    }
}
