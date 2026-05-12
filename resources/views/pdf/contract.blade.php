<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $contract->title }} — v{{ $contract->version }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            color: #111;
            margin: 0;
            padding: 32px 40px;
            font-size: 12px;
            line-height: 1.55;
        }
        h1, h2, h3 { letter-spacing: -0.01em; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 14px; margin: 18px 0 6px; }
        .muted { color: #666; }
        header.contract-head {
            margin-bottom: 24px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 12px;
        }
        .body-block { white-space: normal; }
        .body-block table { width: 100%; }
        .signature-grid {
            margin-top: 32px;
            padding-top: 18px;
            border-top: 1px solid #ddd;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
        }
        .sig-block { padding: 14px; border: 1px solid #e6e6e6; border-radius: 6px; }
        .sig-block h3 { font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; color: #888; margin: 0 0 6px; }
        .sig-block .name { font-weight: 600; margin-bottom: 4px; }
        .sig-block .meta { color: #777; font-size: 10px; margin-top: 8px; }
        .sig-img { max-width: 100%; max-height: 90px; display: block; margin-top: 6px; }
        .unsigned { color: #aaa; font-style: italic; padding: 28px 0; text-align: center; }
    </style>
</head>
<body>
    <header class="contract-head">
        <h1>{{ $contract->title }}</h1>
        <div class="muted">{{ $contract->project->name }} — Version {{ $contract->version }}</div>
    </header>

    <div class="body-block">
        {!! $contract->body !!}
    </div>

    <section class="signature-grid">
        <div class="sig-block">
            <h3>Service Provider</h3>
            @if ($admin_signature)
                <div class="name">{{ $admin_signature->signer_name }}</div>
                <div class="muted">{{ $contract->dev_team_name }}</div>
                <img class="sig-img" src="{{ $admin_signature->signature_image }}" alt="Signature">
                <div class="meta">
                    Signed {{ $admin_signature->signed_at->format('Y-m-d H:i') }}
                    @if ($admin_signature->ip_address)
                        &middot; IP {{ $admin_signature->ip_address }}
                    @endif
                </div>
            @else
                <div class="name">{{ $contract->dev_team_name }}</div>
                <div class="unsigned">Awaiting signature</div>
            @endif
        </div>

        <div class="sig-block">
            <h3>Client</h3>
            @if ($client_signature)
                <div class="name">{{ $client_signature->signer_name }}</div>
                <div class="muted">{{ $contract->client_name }}</div>
                <img class="sig-img" src="{{ $client_signature->signature_image }}" alt="Signature">
                <div class="meta">
                    Signed {{ $client_signature->signed_at->format('Y-m-d H:i') }}
                    @if ($client_signature->ip_address)
                        &middot; IP {{ $client_signature->ip_address }}
                    @endif
                </div>
            @else
                <div class="name">{{ $contract->client_name }}</div>
                <div class="unsigned">Awaiting signature</div>
            @endif
        </div>
    </section>
</body>
</html>
