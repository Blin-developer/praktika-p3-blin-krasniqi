<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { display: table; width: 100%; margin-bottom: 24px; border-bottom: 2px solid #0f172a; padding-bottom: 12px; }
        .col { display: table-cell; vertical-align: top; width: 50%; }
        .right { text-align: right; }
        h1 { margin: 0; font-size: 20px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th { background: #f1f5f9; text-align: left; padding: 8px; border-bottom: 1px solid #cbd5e1; font-size: 11px; }
        td { padding: 8px; border-bottom: 1px solid #e2e8f0; }
        .num { text-align: right; }
        .totals { width: 280px; margin-left: auto; margin-top: 18px; }
        .totals td { padding: 4px 8px; border: none; }
        .grand { font-weight: bold; font-size: 14px; border-top: 2px solid #0f172a !important; }
    </style>
</head>
<body>
    <div class="header">
        <div class="col">
            <h1>FATURË · {{ $invoice->invoice_number ?? 'DRAFT-'.$invoice->id }}</h1>
            <p>Statusi: {{ strtoupper($invoice->status) }} · Pagesa: {{ strtoupper($invoice->payment_status) }}</p>
            <p>Lëshuar: {{ $invoice->issue_date?->format('d.m.Y') }} · Afati: {{ $invoice->due_date?->format('d.m.Y') }}</p>
        </div>
        <div class="col right">
            <strong>{{ $company['company_name'] ?? 'CBMS Demo Company' }}</strong><br>
            @if(!empty($company['business_id'])) Nr. Biznesit: {{ $company['business_id'] }}<br>@endif
            {{ $company['address'] ?? '' }} {{ $company['city'] ?? '' }}<br>
            {{ $company['email'] ?? '' }} · {{ $company['phone'] ?? '' }}
        </div>
    </div>

    <div>
        <strong>Faturuar për:</strong> {{ $clientInfo['name'] ?? '' }}<br>
        @if(!empty($clientInfo['business_id'])) Nr. Biznesit: {{ $clientInfo['business_id'] }}<br>@endif
        {{ $clientInfo['address'] ?? '' }} {{ $clientInfo['city'] ?? '' }}<br>
        {{ $clientInfo['email'] ?? '' }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Artikulli</th>
                <th class="num">Sasia</th>
                <th class="num">Çmimi</th>
                <th class="num">Neto</th>
                <th class="num">TVSH</th>
                <th class="num">Totali</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            <tr>
                <td>{{ $item->name }}</td>
                <td class="num">{{ number_format((float)$item->quantity, 2) }} {{ $item->unit }}</td>
                <td class="num">{{ number_format((float)$item->unit_price, 2) }} €</td>
                <td class="num">{{ number_format((float)$item->line_net, 2) }} €</td>
                <td class="num">{{ number_format((float)$item->line_tax, 2) }} €</td>
                <td class="num">{{ number_format((float)$item->line_total, 2) }} €</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Nëntotali:</td><td class="num">{{ number_format((float)$invoice->subtotal, 2) }} €</td></tr>
        <tr><td>Zbritja ({{ number_format((float)$invoice->discount_percent, 2) }}%):</td><td class="num">-{{ number_format((float)$invoice->discount_amount, 2) }} €</td></tr>
        <tr><td>Baza neto:</td><td class="num">{{ number_format((float)$invoice->net_total, 2) }} €</td></tr>
        <tr><td>Tatimi:</td><td class="num">{{ number_format((float)$invoice->tax_total, 2) }} €</td></tr>
        <tr><td class="grand">Totali:</td><td class="num grand">{{ number_format((float)$invoice->total, 2) }} €</td></tr>
        <tr><td>Paguar:</td><td class="num">{{ number_format((float)$invoice->paid_amount, 2) }} €</td></tr>
        <tr><td><strong>Mbetja:</strong></td><td class="num"><strong>{{ number_format((float)$invoice->balance_due, 2) }} €</strong></td></tr>
    </table>

    @if($invoice->terms)
        <p style="margin-top: 24px;"><strong>Kushtet:</strong> {{ $invoice->terms }}</p>
    @endif
    <p style="margin-top: 16px; font-size: 10px; color: #64748b;">Dokument demonstrues edukativ. Nuk përbën dokument të certifikuar fiskal.</p>
</body>
</html>
