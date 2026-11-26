<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>FD Portfolio Statement — {{ $client->name }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #0f172a;
            margin: 24px;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #059669;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .firm-name {
            font-size: 17px;
            font-weight: bold;
            color: #0f172a;
        }
        .muted {
            color: #64748b;
            font-size: 10px;
        }
        .meta-box {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 16px;
        }
        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 18px -8px;
        }
        .summary-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px;
            width: 25%;
        }
        .summary-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .summary-value {
            font-size: 13px;
            font-weight: bold;
            margin-top: 4px;
            color: #0f172a;
        }
        .summary-value.accent {
            color: #047857;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .data-table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 9.5px;
            text-transform: uppercase;
            text-align: left;
            padding: 8px 6px;
            border-bottom: 1px solid #cbd5e1;
        }
        .data-table td {
            padding: 7px 6px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10px;
            vertical-align: top;
        }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .footer {
            margin-top: 18px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            font-size: 9.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="vertical-align: middle;">
                @if ($logoFilePath)
                    <img src="{{ $logoFilePath }}" alt="Logo" style="height: 38px; width: auto; margin-bottom: 4px;"><br>
                @endif
                <div class="firm-name">{{ $advisor->firm_name }}</div>
                <div class="muted">Advisor: {{ $advisor->advisor_name }}</div>
                @if ($advisor->phone || $advisor->email)
                    <div class="muted">
                        {{ $advisor->phone }}{{ ($advisor->phone && $advisor->email) ? ' | ' : '' }}{{ $advisor->email }}
                    </div>
                @endif
            </td>
            <td style="text-align: right; vertical-align: top;">
                <div style="font-size: 14px; font-weight: bold; color: #047857;">FIXED DEPOSIT STATEMENT</div>
                <div class="muted">Generated: {{ $generatedAt->format('d M Y, h:i A') }}</div>
                <div class="muted">Filter: {{ strtoupper(str_replace('_', ' ', $categoryFilter)) }}</div>
            </td>
        </tr>
    </table>

    <div class="meta-box">
        <strong>Client:</strong> {{ $client->name }} &nbsp;|&nbsp;
        <strong>Email:</strong> {{ $client->email }}
        @if ($client->phone)
            &nbsp;|&nbsp; <strong>Phone:</strong> {{ $client->phone }}
        @endif
        &nbsp;|&nbsp; <strong>Total FDs:</strong> {{ $summaryFormatted['fd_count'] }}
    </div>

    <table class="summary-table">
        <tr>
            <td class="summary-card">
                <div class="summary-label">Total Invested</div>
                <div class="summary-value">{{ $summaryFormatted['total_invested'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Current Value</div>
                <div class="summary-value accent">{{ $summaryFormatted['current_value'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Accrued Gain</div>
                <div class="summary-value">{{ $summaryFormatted['accrued_gain'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Maturity Payout</div>
                <div class="summary-value">{{ $summaryFormatted['maturity_payout'] }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>Institution / Scheme</th>
                <th>A/C or Folio</th>
                <th class="num">Principal</th>
                <th class="num">Rate</th>
                <th>Start - Maturity</th>
                <th class="num">Current Val</th>
                <th class="num">Maturity Amt</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $row)
                @php $fd = $row['fd']; @endphp
                <tr>
                    <td>
                        <strong>{{ $fd->institution_name }}</strong><br>
                        <span class="muted">{{ $fd->category->label() }} • {{ $fd->payout_type->label() }}</span>
                    </td>
                    <td>{{ $fd->account_number ?: '—' }}</td>
                    <td class="num">{{ $row['principal_fmt'] }}</td>
                    <td class="num">{{ number_format((float) $fd->interest_rate, 2) }}%</td>
                    <td>
                        {{ $fd->start_date->format('d M Y') }}<br>
                        <span class="muted">to {{ $fd->maturity_date->format('d M Y') }}</span>
                    </td>
                    <td class="num"><strong>{{ $row['current_value_fmt'] }}</strong></td>
                    <td class="num"><strong>{{ $row['maturity_payout_fmt'] }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 14px; color: #64748b;">
                        No Fixed Deposits found for this statement.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        @if ($advisor->address)
            <div><strong>Office:</strong> {{ $advisor->address }}</div>
        @endif
        @if ($advisor->disclaimer)
            <div style="margin-top: 4px;">{{ $advisor->disclaimer }}</div>
        @endif
    </div>
</body>
</html>