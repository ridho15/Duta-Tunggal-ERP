<div>
    <h2 style="font-weight:600;">Neraca</h2>
    <div>Per: {{ $asOf->format('d M Y') }}</div>
    <div style="display:flex; gap:24px; margin-top:16px;">
        <div style="flex:1; border:1px solid #eee; padding:12px;">
            <div style="font-weight:600; margin-bottom:8px;">A. Aset</div>
            @foreach ($data['assets'] as $group)
                <div style="margin-bottom:6px;">
                    <div style="font-size:12px; color:#666;">{{ $group['parent'] }}</div>
                    @foreach ($group['items'] as $row)
                        <div style="display:flex; justify-content:space-between;">
                            <span>{{ $row['coa']->code }} - {{ $row['coa']->name }}</span>
                            <span>{{ number_format($row['balance']) }}</span>
                        </div>
                    @endforeach
                    <div style="display:flex; justify-content:space-between; font-weight:600;">
                        <span>Subtotal</span>
                        <span>{{ number_format($group['subtotal']) }}</span>
                    </div>
                </div>
            @endforeach
            <div style="display:flex; justify-content:space-between; font-weight:700; border-top:1px solid #eee; padding-top:6px;">
                <span>Total Aset</span>
                <span>{{ number_format($data['asset_total']) }}</span>
            </div>
        </div>
        <div style="flex:1; border:1px solid #eee; padding:12px;">
            <div style="font-weight:600; margin-bottom:8px;">B. Kewajiban</div>
            @foreach ($data['liabilities'] as $group)
                <div style="margin-bottom:6px;">
                    <div style="font-size:12px; color:#666;">{{ $group['parent'] }}</div>
                    @foreach ($group['items'] as $row)
                        <div style="display:flex; justify-content:space-between;">
                            <span>{{ $row['coa']->code }} - {{ $row['coa']->name }}</span>
                            <span>{{ number_format($row['balance']) }}</span>
                        </div>
                    @endforeach
                    <div style="display:flex; justify-content:space-between; font-weight:600;">
                        <span>Subtotal</span>
                        <span>{{ number_format($group['subtotal']) }}</span>
                    </div>
                </div>
            @endforeach
            <div style="display:flex; justify-content:space-between; font-weight:700; border-top:1px solid #eee; padding-top:6px;">
                <span>Total Kewajiban</span>
                <span>{{ number_format($data['liab_total']) }}</span>
            </div>
            <div style="font-weight:600; margin:12px 0 8px;">C. Modal</div>
            @foreach ($data['equity'] as $group)
                <div style="margin-bottom:6px;">
                    <div style="font-size:12px; color:#666;">{{ $group['parent'] }}</div>
                    @foreach ($group['items'] as $row)
                        <div style="display:flex; justify-content:space-between;">
                            <span>{{ $row['coa']->code }} - {{ $row['coa']->name }}</span>
                            <span>{{ number_format($row['balance']) }}</span>
                        </div>
                    @endforeach
                    <div style="display:flex; justify-content:space-between; font-weight:600;">
                        <span>Subtotal</span>
                        <span>{{ number_format($group['subtotal']) }}</span>
                    </div>
                </div>
            @endforeach
            <div style="display:flex; justify-content:space-between;">
                <span>Laba Ditahan (s/d periode)</span>
                <span>{{ number_format($data['retained_earnings']) }}</span>
            </div>
            @if(($data['current_earnings'] ?? 0) != 0)
            <div style="display:flex; justify-content:space-between;">
                <span>Laba Tahun Berjalan</span>
                <span>{{ number_format($data['current_earnings']) }}</span>
            </div>
            @endif
            <div style="display:flex; justify-content:space-between; font-weight:700; border-top:1px solid #eee; padding-top:6px;">
                <span>Total Modal</span>
                <span>{{ number_format($data['equity_total']) }}</span>
            </div>
        </div>
    </div>

    <div style="margin-top:12px; display:flex; justify-content:space-between;">
        <div>
            <div style="font-size:12px; color:#666;">Auto Balance</div>
            <div style="font-weight:600;">{{ $data['balanced'] ? 'Balanced' : 'Tidak Seimbang' }}</div>
        </div>
        <div>
            <div>Total Aset: <strong>{{ number_format($data['asset_total']) }}</strong></div>
            <div>Total Kewajiban + Modal: <strong>{{ number_format($data['liab_total'] + $data['equity_total']) }}</strong></div>
        </div>
    </div>
</div>
