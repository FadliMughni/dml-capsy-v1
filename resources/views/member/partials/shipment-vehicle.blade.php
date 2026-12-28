{{-- Kendaraan pada pelacakan pengiriman. Variabel: $vehicle (truck | ship | plane), $moving --}}
<svg viewBox="0 0 96 52" class="block w-full overflow-visible">
    @if ($moving)
        <g class="shipment-wind" stroke="#94a3b8" stroke-width="2" stroke-linecap="round">
            <path d="M-14 14h10"/><path d="M-20 24h15"/><path d="M-12 34h8"/>
        </g>
    @endif
    @if ($vehicle === 'ship')
        <g class="shipment-body">
            <rect x="24" y="17" width="13" height="8" fill="#dc2626"/><rect x="38" y="17" width="13" height="8" fill="#2563eb"/><rect x="52" y="17" width="13" height="8" fill="#f59e0b"/>
            <rect x="24" y="26" width="13" height="8" fill="#0d9488"/><rect x="38" y="26" width="13" height="8" fill="#dc2626"/><rect x="52" y="26" width="13" height="8" fill="#64748b"/><rect x="66" y="26" width="13" height="8" fill="#2563eb"/>
            <path d="M6 34V12h14v22z" fill="#e2e8f0" stroke="#94a3b8"/><path d="M8.500 15.500h9v4h-9z" fill="#334155"/><rect x="10" y="5" width="5" height="7" fill="#dc2626"/>
            <path d="M1 34h94l-9 16H9z" fill="#dc2626"/><path d="M6.600 44h82.700L86 50H9z" fill="#7f1d1d"/>
            <text x="46" y="42" text-anchor="middle" font-size="8.500" font-weight="900" fill="#ffffff" font-family="inherit">DML</text>
        </g>
    @elseif ($vehicle === 'plane')
        <g class="shipment-body">
            <path d="M6 24L2 6h9l11 15z" fill="#dc2626"/>
            <path d="M6 22h68c10 0 19 5 20 9-1 4-10 7-20 7H22C12 38 6 32 6 22z" fill="#e2e8f0" stroke="#94a3b8"/>
            <path d="M80 25.500c4 .800 7 2.300 8.500 4H79z" fill="#334155"/>
            <path d="M40 32h18L38 49h-9z" fill="#b91c1c"/>
            <text x="50" y="30.500" text-anchor="middle" font-size="8" font-weight="900" fill="#dc2626" font-family="inherit">DML</text>
        </g>
    @else
        <g class="shipment-body">
            <rect x="1" y="4" width="60" height="34" rx="3" fill="#dc2626"/>
            <text x="31" y="27" text-anchor="middle" font-size="16" font-weight="900" fill="#ffffff" font-family="inherit">DML</text>
            <path d="M63 14h15a5 5 0 014.3 2.4L91 29.6a5 5 0 01.7 2.6V38H63z" fill="#e2e8f0" stroke="#94a3b8" stroke-width="1"/>
            <path d="M69 18.500h8.500a2 2 0 011.700 1L84 27.500H69z" fill="#334155"/>
            <rect x="1" y="37" width="91" height="4" rx="1" fill="#475569"/>
            <circle cx="90.500" cy="33.500" r="1.800" fill="#fbbf24"/>
        </g>
        @foreach ([17, 77] as $x)
            <g transform="translate({{ $x }} 42)">
                <g class="shipment-wheel">
                    <circle r="8" fill="#0f172a" stroke="#94a3b8" stroke-width="1.500"/>
                    <circle r="3" fill="#cbd5e1"/>
                    <path d="M0-7V7M-7 0H7" stroke="#cbd5e1" stroke-width="1.200"/>
                </g>
            </g>
        @endforeach
    @endif
</svg>
