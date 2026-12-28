<?php

namespace App\Http\Controllers\Backoffice\Marketing;

use App\Enums\Currency;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\WhatsAppNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** UC-23 / FR-25 — Marketing melihat dan mengelola akun serta data customer terdaftar (Member). */
class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = $request->string('q')->trim()->limit(100, '')->toString();
        $state = $request->query('akun');

        $members = $this->query()
            ->withCount(['orders', 'inquiries'])
            ->withSum(array_reduce(Currency::cases(), fn (array $sums, Currency $c) => $sums + [
                'orders as orders_total_'.strtolower($c->value) => fn (Builder $q) => $q->where('status', '!=', 'Dibatalkan')->where('currency', $c->value),
            ], []), 'total')
            ->when($keyword !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('name', 'like', "%{$keyword}%")
                ->orWhere('company', 'like', "%{$keyword}%")
                ->orWhere('email', 'like', "%{$keyword}%")
                ->orWhere('phone', 'like', "%{$keyword}%")))
            ->when($state === 'aktif', fn (Builder $q) => $q->where('is_active', true))
            ->when($state === 'nonaktif', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('backoffice.marketing.members.index', compact('members', 'keyword', 'state'));
    }

    public function show(User $member): View
    {
        $this->ensureMember($member);

        $member->load([
            'orders' => fn ($q) => $q->with('items:id,order_id,product_name')->latest(),
            'inquiries' => fn ($q) => $q->latest()->take(20),
        ]);

        return view('backoffice.marketing.members.show', compact('member'));
    }

    public function edit(User $member): View
    {
        $this->ensureMember($member);

        return view('backoffice.marketing.members.edit', compact('member'));
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $this->ensureMember($member);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', WhatsAppNumber::RULE],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($member->id)],
        ], [
            'phone.regex' => WhatsAppNumber::MESSAGE,
            'email.unique' => 'Email ini sudah dipakai akun lain.',
        ]);

        $member->forceFill([
            'name' => trim($data['name']),
            'company' => filled($data['company'] ?? null) ? trim($data['company']) : null,
            'phone' => trim($data['phone']),
            'email' => strtolower(trim($data['email'])),
        ])->save();

        return redirect()->route('backoffice.marketing.members.show', $member)->with('success', 'Data member diperbarui.');
    }

    /** Aktifkan / nonaktifkan akun. Akun nonaktif tidak dapat login ke Member Portal. */
    public function toggle(User $member): RedirectResponse
    {
        $this->ensureMember($member);

        $member->forceFill(['is_active' => ! $member->is_active])->save();

        return back()->with('success', 'Akun '.$member->name.($member->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    private function query(): Builder
    {
        return User::query()->role(UserRole::Member);
    }

    private function ensureMember(User $user): void
    {
        abort_unless($user->isMember(), 404);
    }
}
