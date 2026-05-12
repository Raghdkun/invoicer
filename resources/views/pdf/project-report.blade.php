<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $project->name }} — Scope</title>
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
        .ar { font-family: "Geeza Pro", "Noto Naskh Arabic", "Tahoma", sans-serif; color: #666; }
        h1 { font-size: 22px; margin: 0 0 4px; letter-spacing: -0.01em; }
        .muted { color: #666; }
        header.cover {
            margin-bottom: 28px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 16px;
        }
        .meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 24px;
            margin-bottom: 24px;
        }
        .meta .label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #777;
        }
        section.category {
            margin-top: 24px;
            border: 1px solid #e6e6e6;
            border-radius: 6px;
            overflow: hidden;
        }
        section.category header {
            background: #f7f7f7;
            padding: 10px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        section.category header .name { font-weight: 600; }
        section.category header .subtotal {
            font-variant-numeric: tabular-nums;
            font-weight: 600;
        }
        .feature {
            padding: 10px 14px;
            border-top: 1px solid #f1f1f1;
            display: flex;
            justify-content: space-between;
            gap: 16px;
        }
        .feature .name { font-weight: 500; }
        .feature .desc { color: #666; font-size: 11px; margin-top: 2px; }
        .feature .price { font-variant-numeric: tabular-nums; min-width: 110px; text-align: right; }
        .empty { padding: 14px; color: #888; }
        .total-row {
            margin-top: 28px;
            padding: 12px 16px;
            background: #f7f7f7;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <header class="cover">
        <h1>{{ $project->name }}</h1>
        <div class="muted">Project scope &amp; pricing</div>
    </header>

    <div class="meta">
        @if ($project->description)
            <div style="grid-column: span 2;">
                <div class="label">Description</div>
                <div>{{ $project->description }}</div>
            </div>
        @endif
        @if ($project->clients->isNotEmpty())
            <div>
                <div class="label">For</div>
                @foreach ($project->clients as $client)
                    <div>{{ $client->name }}</div>
                @endforeach
            </div>
        @endif
        <div>
            <div class="label">Currency</div>
            <div>{{ $project->currency }}</div>
        </div>
        @if ($project->github_url)
            <div style="grid-column: span 2;">
                <div class="label">Repository</div>
                <div class="muted">{{ $project->github_url }}</div>
            </div>
        @endif
    </div>

    @php $total = 0; @endphp
    @foreach ($project->categories as $category)
        @php $subtotal = (float) $category->features->sum('price'); $total += $subtotal; @endphp
        <section class="category">
            <header>
                <div>
                    <div class="name">{{ $category->name }}</div>
                    @if ($category->description)
                        <div class="muted" style="font-size: 11px;">{{ $category->description }}</div>
                    @endif
                </div>
                <div class="subtotal">{{ number_format($subtotal, 2) }} {{ $project->currency }}</div>
            </header>
            @if ($category->features->isEmpty())
                <div class="empty">No features in this category.</div>
            @else
                @foreach ($category->features as $feature)
                    <div class="feature">
                        <div>
                            <div class="name">
                                {{ $feature->name_en }}
                                <span class="ar" dir="rtl">{{ $feature->name_ar }}</span>
                            </div>
                            @if ($feature->description_en)
                                <div class="desc">{{ $feature->description_en }}</div>
                            @endif
                            @if ($feature->description_ar)
                                <div class="desc ar" dir="rtl">{{ $feature->description_ar }}</div>
                            @endif
                        </div>
                        <div class="price">{{ number_format((float) $feature->price, 2) }} {{ $project->currency }}</div>
                    </div>
                @endforeach
            @endif
        </section>
    @endforeach

    <div class="total-row">
        <span>Project total</span>
        <span>{{ number_format($total, 2) }} {{ $project->currency }}</span>
    </div>
</body>
</html>
