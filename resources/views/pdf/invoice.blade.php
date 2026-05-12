<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->number }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            color: #111;
            margin: 0;
            padding: 32px 40px;
            font-size: 12px;
            line-height: 1.45;
        }
        .ar { font-family: "Geeza Pro", "Noto Naskh Arabic", "Tahoma", sans-serif; }
        h1 { font-size: 22px; margin: 0 0 4px; letter-spacing: -0.01em; }
        .muted { color: #666; }
        .pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .pill-draft { background: #f1f1f1; color: #555; }
        .pill-sent { background: #e0eaff; color: #1e3a8a; }
        .pill-partial { background: #fef3c7; color: #92400e; }
        .pill-paid { background: #d1fae5; color: #065f46; }
        .pill-void { background: #f1f1f1; color: #777; text-decoration: line-through; }
        header.invoice-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 28px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 16px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 14px 24px;
            margin-bottom: 24px;
        }
        .meta-grid .label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #777;
            margin-bottom: 2px;
        }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #777;
            border-bottom: 1px solid #ddd;
            padding: 8px 6px;
            font-weight: 600;
        }
        tbody td {
            padding: 10px 6px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: top;
        }
        tbody td.right, thead th.right { text-align: right; }
        tbody td.center, thead th.center { text-align: center; }
        .num { font-variant-numeric: tabular-nums; }
        .totals { margin-top: 12px; width: 280px; margin-left: auto; }
        .totals .row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 12px;
        }
        .totals .row.grand {
            border-top: 1px solid #111;
            padding-top: 8px;
            margin-top: 6px;
            font-weight: 700;
            font-size: 14px;
        }
        section { margin-top: 24px; }
        section h2 {
            font-size: 13px;
            margin: 0 0 8px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #444;
        }
        .milestones, .payments {
            border: 1px solid #e6e6e6;
            border-radius: 6px;
            overflow: hidden;
        }
        .milestones .row, .payments .row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            border-bottom: 1px solid #f1f1f1;
        }
        .milestones .row:last-child, .payments .row:last-child { border-bottom: none; }
        footer.notes {
            margin-top: 32px;
            padding-top: 12px;
            border-top: 1px dashed #ddd;
            white-space: pre-line;
            color: #555;
        }
        .item-name { font-weight: 600; }
        .item-desc { color: #666; font-size: 11px; margin-top: 2px; }
        .ar { display: inline-block; margin-left: 6px; color: #666; }
    </style>
</head>
<body>
    <header class="invoice-head">
        <div>
            <h1>Invoice {{ $invoice->number }}</h1>
            <div class="muted">{{ $invoice->project->name }}</div>
        </div>
        <div style="text-align: right;">
            <span class="pill pill-{{ $invoice->status->value }}">{{ $invoice->status->label() }}</span>
            <div class="muted" style="margin-top: 6px;">{{ $invoice->project->team->name ?? '' }}</div>
        </div>
    </header>

    <div class="meta-grid">
        <div>
            <div class="label">Issue date</div>
            <div>{{ optional($invoice->issue_date)->toDateString() }}</div>
        </div>
        <div>
            <div class="label">Due date</div>
            <div>{{ optional($invoice->due_date)->toDateString() ?? '—' }}</div>
        </div>
        <div>
            <div class="label">Currency</div>
            <div>{{ $invoice->currency }}</div>
        </div>
        @if ($invoice->project->clients->isNotEmpty())
            <div style="grid-column: span 3;">
                <div class="label">Billed to</div>
                @foreach ($invoice->project->clients as $client)
                    <div>{{ $client->name }}</div>
                @endforeach
            </div>
        @endif
    </div>

    <section>
        <h2>Items</h2>
        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="right" style="width: 60px;">Qty</th>
                    <th class="right" style="width: 110px;">Price</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>
                            <div class="item-name">
                                {{ $item->name_en }}
                                <span class="ar" dir="rtl">{{ $item->name_ar }}</span>
                            </div>
                            @if ($item->description_en)
                                <div class="item-desc">{{ $item->description_en }}</div>
                            @endif
                            @if ($item->description_ar)
                                <div class="item-desc ar" dir="rtl">{{ $item->description_ar }}</div>
                            @endif
                        </td>
                        <td class="right num">{{ $item->quantity }}</td>
                        <td class="right num">{{ number_format((float) $item->price, 2) }} {{ $invoice->currency }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="row">
                <span>Subtotal</span>
                <span class="num">{{ number_format((float) $invoice->subtotal, 2) }} {{ $invoice->currency }}</span>
            </div>
            @if ((float) $invoice->discount_amount > 0)
                <div class="row">
                    <span>Discount{{ $invoice->discount_label ? ' — '.$invoice->discount_label : '' }}</span>
                    <span class="num">− {{ number_format((float) $invoice->discount_amount, 2) }} {{ $invoice->currency }}</span>
                </div>
            @endif
            <div class="row grand">
                <span>Total</span>
                <span class="num">{{ number_format((float) $invoice->total, 2) }} {{ $invoice->currency }}</span>
            </div>
        </div>
    </section>

    @if ($invoice->milestones->isNotEmpty())
        <section>
            <h2>Milestones</h2>
            <div class="milestones">
                @foreach ($invoice->milestones as $milestone)
                    <div class="row">
                        <div>
                            <div style="font-weight: 600;">{{ $milestone->name }}</div>
                            @if ($milestone->due_date)
                                <div class="muted" style="font-size: 11px;">Due {{ $milestone->due_date->toDateString() }}</div>
                            @endif
                        </div>
                        <div>
                            <span class="pill pill-{{ $milestone->status->value === 'paid' ? 'paid' : 'draft' }}">{{ ucfirst($milestone->status->value) }}</span>
                            <span class="num" style="margin-left: 10px;">{{ number_format((float) $milestone->amount, 2) }} {{ $invoice->currency }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($invoice->payments->isNotEmpty())
        <section>
            <h2>Payments</h2>
            <div class="payments">
                @foreach ($invoice->payments as $payment)
                    <div class="row">
                        <div>
                            <div class="num" style="font-weight: 600;">{{ number_format((float) $payment->amount, 2) }} {{ $invoice->currency }}</div>
                            <div class="muted" style="font-size: 11px;">
                                {{ $payment->paid_at->format('Y-m-d H:i') }}
                                @if ($payment->method) · {{ $payment->method }} @endif
                                @if ($payment->reference) · {{ $payment->reference }} @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($invoice->notes)
        <footer class="notes">{{ $invoice->notes }}</footer>
    @endif
</body>
</html>
