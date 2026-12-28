{{-- @include('member.partials.status-badge', ['status' => OrderStatus]) --}}
<span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset {{ $status->publicBadgeClasses() }}">{{ __($status->label()) }}</span>
