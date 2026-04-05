<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Reimbursement Claim</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px;
            font-family: DejaVu Sans, sans-serif;
            color: #111827;
            font-size: 11px;
            line-height: 1.5;
            background: #f8fafc;
        }
        .page-shell {
            border: 1px solid #d1d5db;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
        }
        .brand-strip {
            width: 100%;
            height: 6px;
            font-size: 0;
            line-height: 0;
        }
        .brand-strip-left,
        .brand-strip-right {
            display: inline-block;
            height: 6px;
            vertical-align: top;
        }
        .brand-strip-left {
            width: {{ $brand_colors['width'] ?? 50 }}%;
            background: {{ $brand_colors['primary'] ?? '#000000' }};
        }
        .brand-strip-right {
            width: {{ 100 - ($brand_colors['width'] ?? 50) }}%;
            background: {{ $brand_colors['secondary'] ?? '#FDB928' }};
        }
        .page-content {
            padding: 18px 20px 20px;
        }
        .header {
            display: table;
            width: 100%;
            margin-bottom: 14px;
        }
        .title {
            margin: 0;
            font-size: 22px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #0b0b0b;
            font-weight: 800;
        }
        .header-meta {
            margin-top: 4px;
            color: #4b5563;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .subtitle {
            margin: 0;
            color: #6b7280;
            font-size: 10px;
            text-align: right;
            font-family: DejaVu Sans Mono, monospace;
            white-space: nowrap;
        }
        .subtitle-label {
            color: #374151;
            font-weight: 700;
        }
        .header-left,
        .header-right {
            display: table-cell;
            vertical-align: top;
        }
        .header-left {
            width: 72%;
        }
        .header-right {
            width: 28%;
            text-align: right;
        }
        .meta-grid {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 14px;
        }
        .meta-row {
            display: table;
            width: 100%;
            border-bottom: 1px solid #e5e7eb;
        }
        .meta-row:last-child {
            border-bottom: none;
        }
        .meta-label,
        .meta-value {
            display: table-cell;
            padding: 8px 10px;
            vertical-align: top;
        }
        .meta-label {
            width: 170px;
            font-weight: 700;
            background: #111827;
            color: #e5e7eb;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            font-size: 10px;
        }
        .meta-value {
            color: #1f2937;
        }
        .meta-empty {
            color: #9ca3af;
        }
        .section-title {
            margin: 0 0 7px 0;
            font-size: 11px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #334155;
        }
        .claim-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
        }
        .claim-table th,
        .claim-table td {
            border: 1px solid #d1d5db;
            padding: 7px 8px;
            vertical-align: top;
        }
        .claim-table th {
            background: #0f172a;
            text-align: left;
            font-size: 10px;
            color: #e2e8f0;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }
        .claim-table td {
            font-size: 10.5px;
            color: #111827;
        }
        .claim-code {
            font-family: DejaVu Sans Mono, monospace;
            color: #0369a1;
            font-weight: 700;
        }
        .claim-date {
            font-family: DejaVu Sans Mono, monospace;
            color: #6b7280;
        }
        .claim-title {
            font-weight: 600;
            color: #111827;
        }
        .claim-payer {
            color: #4b5563;
        }
        .align-right {
            text-align: right;
            white-space: nowrap;
        }
        .totals {
            margin-top: 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 10px;
            background: #f9fafb;
        }
        .totals-row {
            display: table;
            width: 100%;
            margin: 4px 0;
        }
        .totals-label,
        .totals-value {
            display: table-cell;
        }
        .totals-label {
            color: #334155;
        }
        .totals-value {
            text-align: right;
            font-weight: 700;
            white-space: nowrap;
            color: #0f172a;
            font-family: DejaVu Sans Mono, monospace;
        }
        .totals-row-total {
            border-top: 1px dashed #cbd5e1;
            padding-top: 6px;
            margin-top: 6px;
        }
        .totals-row-total .totals-label,
        .totals-row-total .totals-value {
            font-size: 12px;
            color: #0b0b0b;
        }
    </style>
</head>
<body>
    <div class="page-shell">
        <div class="brand-strip">
            <span class="brand-strip-left"></span><span class="brand-strip-right"></span>
        </div>
        <div class="page-content">
            <div class="header">
                <div class="header-left">
                    <h1 class="title">Reimbursement Claim</h1>
                    <p class="header-meta">{{ $subtitle ?? 'Finance Ledger Export' }}</p>
                </div>
                <div class="header-right">
                    <p class="subtitle"><span class="subtitle-label">Generated:</span> {{ $generated_at->format('Y-m-d H:i') }}</p>
                    <p class="subtitle"><span class="subtitle-label">Sort:</span> Chronological</p>
                </div>
            </div>

            <div class="meta-grid">
                <div class="meta-row">
                    <div class="meta-label">Account Name</div>
                    <div class="meta-value">{{ $account_name ?: '—' }}</div>
                </div>
                <div class="meta-row">
                    <div class="meta-label">Account Number</div>
                    <div class="meta-value">{{ $account_number ?: '—' }}</div>
                </div>
                <div class="meta-row">
                    <div class="meta-label">Account Details</div>
                    <div class="meta-value">
                        @if($account_details)
                            {!! nl2br(e($account_details)) !!}
                        @else
                            <span class="meta-empty">Not provided</span>
                        @endif
                    </div>
                </div>
            </div>

            <p class="section-title">Claim Summary</p>
            <table class="claim-table">
                <thead>
                    <tr>
                        <th style="width: 32px;">#</th>
                        <th style="width: 88px;">Code</th>
                        <th style="width: 78px;">Date</th>
                        <th>Title</th>
                        <th style="width: 120px;">Paid By</th>
                        <th class="align-right" style="width: 120px;">Claim (Rs.)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $index => $row)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td class="claim-code">{{ $row['expense_code'] }}</td>
                            <td class="claim-date">{{ $row['date'] ?: '—' }}</td>
                            <td class="claim-title">{{ $row['title'] }}</td>
                            <td class="claim-payer">{{ $row['payer'] }}</td>
                            <td class="align-right">{{ number_format(($row['claim_cents'] ?? 0) / 100, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #64748b;">No expenses selected.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="totals">
                <div class="totals-row">
                    <div class="totals-label">Selected Expense Records</div>
                    <div class="totals-value">{{ count($rows) }}</div>
                </div>
                <div class="totals-row">
                    <div class="totals-label">Proof Attachments Included</div>
                    <div class="totals-value">{{ $proof_count }}</div>
                </div>
                <div class="totals-row totals-row-total">
                    <div class="totals-label">Total Claim Amount</div>
                    <div class="totals-value">Rs. {{ number_format(($total_claim_cents ?? 0) / 100, 2) }}</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
