<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { display: table; width: 100%; margin-bottom: 24px; border-bottom: 2px solid #4f46e5; padding-bottom: 12px; }
        .col { display: table-cell; vertical-align: top; width: 50%; }
        .right { text-align: right; }
        h1 { margin: 0; font-size: 20px; color: #4f46e5; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th { background: #f1f5f9; text-align: left; padding: 8px; border-bottom: 1px solid #cbd5e1; font-size: 11px; }
        td { padding: 8px; border-bottom: 1px solid #e2e8f0; }
        .num { text-align: right; }
        .totals { width: 280px; margin-left: auto; margin-top: 18px; }
        .totals td { padding: 4px 8px; border: none; }
        .grand { font-weight: bold; font-size: 14px; border-top: 2px solid #1e293b !important; }
    </style>
</head>
<body>
    <div class="header">
        <div class="col">
            <h1>OFERTË · {{ $quotation->quotation_number }}</h1>
            <p>Versioni: v{{ $quotation->version }} · Statusi: {{ strtoupper($quotation->status) }}</p>
            <p>Data: {{ $quotation->issue_date?->format('d.m.Y') }} · E vlefshme deri: {{ $quotation->valid_until?->format('d.m.Y') }}</p>
        </div>
        <div class="col right">
            <strong>{{ $company['company_name'] ?? 'CBMS Demo Company' }}</strong><br>
            {{ $company['address'] ?? '' }} {{ $company['city'] ?? '' }}<br>
            {{ $company['email'] ?? '' }} · {{ $company['phone'] ?? '' }}
        </div>
    </div>

    <div>
        <strong>Klienti:</strong> {{ $quotation->client?->name }}<br>
        @if($quotation->contact)
            <strong>Kontakti:</strong> {{ $quotation->contact->name }} ({{ $quotation->contact->email }})<br>
        @endif
        {{ $quotation->client?->address }} {{ $quotation->client?->city }}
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
            @foreach($quotation->items as $item)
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
        <tr><td>Nëntotali:</td><td class="num">{{ number_format((float)$quotation->subtotal, 2) }} €</td></tr>
        <tr><td>Zbritja ({{ number_format((float)$quotation->discount_percent, 2) }}%):</td><td class="num">-{{ number_format((float)$quotation->discount_amount, 2) }} €</td></tr>
        <tr><td>Baza neto:</td><td class="num">{{ number_format((float)$quotation->net_total, 2) }} €</td></tr>
        <tr><td>Tatimi:</td><td class="num">{{ number_format((float)$quotation->tax_total, 2) }} €</td></tr>
        <tr><td class="grand">Totali:</td><td class="num grand">{{ number_format((float)$quotation->total, 2) }} €</td></tr>
    </table>

    @if($quotation->terms)
        <p style="margin-top: 24px;"><strong>Kushtet:</strong> {{ $quotation->terms }}</p>
    @endif
</body>
</html>
