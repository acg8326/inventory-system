<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Invoice {{ $invoice->invoice_number ?? '#' . $invoice->id }}</title>
    @php
        // Template styling with fallbacks
        $primaryColor = $template['primary_color'] ?? '#000000';
        $secondaryColor = $template['secondary_color'] ?? '#000000';
        $accentColor = $template['accent_color'] ?? '#000000';
        // Always include DejaVu Sans as fallback - it's the only DomPDF font with full currency symbol support (₱, €, £)
        $rawFont = $template['font_family'] ?? 'DejaVu Sans, sans-serif';
        $fontFamily = str_contains($rawFont, 'DejaVu Sans') ? $rawFont : $rawFont . ', DejaVu Sans';
        $headerBg = $template['header_bg'] ?? '#ffffff';
        $tableStyle = $template['table_style'] ?? 'bordered';
        $showLogo = $template['show_logo'] ?? false;
    @endphp
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: {{ $fontFamily }};
            font-size: 12px;
            line-height: 1.5;
            color: #333;
            background: #fff;
        }
        
        .container {
            padding: 40px;
            max-width: 800px;
            margin: 0 auto;
        }
        
        /* Header */
        .header {
            display: table;
            width: 100%;
            margin-bottom: 40px;
            border-bottom: 3px solid {{ $primaryColor }};
            padding-bottom: 20px;
            background: {{ $headerBg }};
        }
        
        .header-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        
        .header-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            text-align: right;
        }
        
        .company-logo {
            max-height: 60px;
            max-width: 150px;
            margin-bottom: 10px;
        }
        
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: {{ $primaryColor }};
            margin-bottom: 5px;
        }
        
        .company-info {
            color: #666;
            font-size: 11px;
            line-height: 1.6;
        }
        
        .invoice-title {
            font-size: 32px;
            font-weight: bold;
            color: {{ $primaryColor }};
            margin-bottom: 5px;
        }
        
        .invoice-number {
            font-size: 16px;
            color: {{ $secondaryColor }};
        }
        
        /* Info Section */
        .info-section {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        
        .info-box {
            display: table-cell;
            width: 25%;
            vertical-align: top;
            padding-right: 15px;
        }
        
        .info-box:last-child {
            padding-right: 0;
        }
        
        .info-label {
            font-size: 10px;
            text-transform: uppercase;
            color: {{ $secondaryColor }};
            letter-spacing: 1px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .info-value {
            font-size: 12px;
            color: #333;
        }
        
        .info-value strong {
            font-size: 14px;
            display: block;
            margin-bottom: 3px;
        }
        
        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-paid {
            background: #d4edda;
            color: #155724;
        }
        
        .status-draft {
            background: #f8f9fa;
            color: #6c757d;
        }
        
        .status-unpaid {
            background: #cce5ff;
            color: #004085;
        }
        
        .status-overdue {
            background: #f8d7da;
            color: #721c24;
        }
        
        /* Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        
        .items-table th {
            background: {{ $primaryColor }}15;
            padding: 12px 15px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            color: {{ $primaryColor }};
            letter-spacing: 0.5px;
            border-bottom: 2px solid {{ $primaryColor }};
        }
        
        .items-table th:last-child,
        .items-table td:last-child {
            text-align: right;
        }
        
        .items-table td {
            padding: 12px 15px;
            @if($tableStyle === 'bordered')
            border-bottom: 1px solid #ddd;
            @elseif($tableStyle === 'minimal')
            border-bottom: 1px solid #f0f0f0;
            @endif
            vertical-align: top;
        }
        
        @if($tableStyle === 'striped')
        .items-table tbody tr:nth-child(even) {
            background: #f9fafb;
        }
        @endif
        
        .items-table tr:last-child td {
            border-bottom: none;
        }
        
        .product-name {
            font-weight: 600;
            color: #333;
        }
        
        .product-sku {
            font-size: 10px;
            color: #999;
        }
        
        /* Totals */
        .totals-section {
            display: table;
            width: 100%;
            margin-bottom: 40px;
        }
        
        .totals-spacer {
            display: table-cell;
            width: 50%;
        }
        
        .totals-box {
            display: table-cell;
            width: 50%;
        }
        
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .totals-table td {
            padding: 8px 0;
        }
        
        .totals-table td:last-child {
            text-align: right;
        }
        
        .totals-table .total-row {
            font-size: 16px;
            font-weight: bold;
            color: {{ $primaryColor }};
            border-top: 2px solid {{ $primaryColor }};
            padding-top: 12px;
        }
        
        /* Payment Info */
        .payment-info {
            background: {{ $primaryColor }}10;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid {{ $primaryColor }};
        }
        
        .payment-info-title {
            font-size: 11px;
            text-transform: uppercase;
            color: {{ $primaryColor }};
            letter-spacing: 1px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .payment-info-content {
            color: #333;
            font-size: 12px;
        }
        
        /* Notes */
        .notes-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .notes-title {
            font-size: 11px;
            text-transform: uppercase;
            color: {{ $secondaryColor }};
            letter-spacing: 1px;
            margin-bottom: 8px;
            font-weight: bold;
        }
        
        .notes-content {
            color: #666;
            font-size: 11px;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #eee;
            color: #999;
            font-size: 10px;
        }
        
        .footer-brand {
            color: {{ $primaryColor }};
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                @if($showLogo && isset($logo_base64) && $logo_base64)
                    <img src="{{ $logo_base64 }}" alt="{{ $org->name ?? 'Logo' }}" class="company-logo">
                @endif
                <div class="company-name">{{ $org->name ?? 'Company Name' }}</div>
                <div class="company-info">
                    @if(isset($org->address) && $org->address){{ $org->address }}<br>@endif
                    @if(isset($org->phone) && $org->phone){{ $org->phone }}<br>@endif
                    @if(isset($org->email) && $org->email){{ $org->email }}@endif
                </div>
            </div>
            <div class="header-right">
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-number">{{ $invoice->invoice_number ?? '#' . str_pad($invoice->id, 6, '0', STR_PAD_LEFT) }}</div>
            </div>
        </div>
        
        <!-- Info Section -->
        <div class="info-section">
            <div class="info-box">
                <div class="info-label">Bill To</div>
                <div class="info-value">
                    @if($client)
                        <strong>{{ $client->name }}</strong>
                        @if($client->email)<br>{{ $client->email }}@endif
                        @if($client->phone)<br>{{ $client->phone }}@endif
                        @if(isset($client->address) && $client->address)<br>{{ $client->address }}@endif
                    @else
                        <strong>Client Not Found</strong>
                    @endif
                </div>
            </div>
            <div class="info-box">
                <div class="info-label">Invoice Date</div>
                <div class="info-value">
                    <strong>{{ date('F j, Y', strtotime($invoice->invoice_date ?? $invoice->created_at)) }}</strong>
                </div>
            </div>
            <div class="info-box">
                <div class="info-label">Due Date</div>
                <div class="info-value">
                    @if(isset($invoice->due_date) && $invoice->due_date)
                        <strong>{{ date('F j, Y', strtotime($invoice->due_date)) }}</strong>
                    @else
                        <strong>Upon Receipt</strong>
                    @endif
                </div>
            </div>
            <div class="info-box">
                <div class="info-label">Status</div>
                <div class="info-value">
                    @php
                        $statusClass = match(strtolower($invoice->status ?? 'draft')) {
                            'paid' => 'status-paid',
                            'unpaid' => 'status-unpaid',
                            'overdue' => 'status-overdue',
                            default => 'status-draft'
                        };
                    @endphp
                    <span class="status-badge {{ $statusClass }}">
                        {{ ucfirst($invoice->status ?? 'Draft') }}
                    </span>
                </div>
            </div>
        </div>
        
        <!-- Payment Terms -->
        @if(isset($terms_label))
        <div class="payment-info">
            <div class="payment-info-title">Payment Terms</div>
            <div class="payment-info-content">{{ $terms_label }}</div>
        </div>
        @endif
        
        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 40%">Item</th>
                    <th style="width: 15%">Quantity</th>
                    <th style="width: 15%">Unit Price</th>
                    <th style="width: 15%">Tax</th>
                    <th style="width: 15%">Amount</th>
                </tr>
            </thead>
            <tbody>
                @php $subtotal = 0; $totalTax = 0; @endphp
                @foreach($lines as $line)
                    @php 
                        $lineSubtotal = $line['quantity'] * $line['unit_price'];
                        $lineTax = $lineSubtotal * ($line['tax_rate'] / 100);
                        $subtotal += $lineSubtotal;
                        $totalTax += $lineTax;
                    @endphp
                    <tr>
                        <td>
                            <div class="product-name">{{ $line['product_name'] }}</div>
                            @if($line['product_sku'])
                                <div class="product-sku">SKU: {{ $line['product_sku'] }}</div>
                            @endif
                        </td>
                        <td>{{ $line['quantity'] }}</td>
                        <td>₱{{ number_format($line['unit_price'], 2) }}</td>
                        <td>{{ $line['tax_rate'] }}%</td>
                        <td>₱{{ number_format($line['line_total'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        
        <!-- Totals -->
        <div class="totals-section">
            <div class="totals-spacer"></div>
            <div class="totals-box">
                <table class="totals-table">
                    <tr>
                        <td>Subtotal</td>
                        <td>₱{{ number_format($invoice->subtotal ?? $subtotal, 2) }}</td>
                    </tr>
                    @if(isset($invoice->discount_total) && $invoice->discount_total > 0)
                        <tr>
                            <td>Discount</td>
                            <td>-₱{{ number_format($invoice->discount_total, 2) }}</td>
                        </tr>
                    @endif
                    @if(isset($invoice->tax_total) && $invoice->tax_total > 0)
                        <tr>
                            <td>Tax</td>
                            <td>₱{{ number_format($invoice->tax_total, 2) }}</td>
                        </tr>
                    @endif
                    <tr class="total-row">
                        <td>Total Due</td>
                        <td>₱{{ number_format($invoice->grand_total ?? ($subtotal + $totalTax - ($invoice->discount_total ?? 0)), 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>
        
        <!-- Notes -->
        @if(isset($invoice->notes) && $invoice->notes)
            <div class="notes-section">
                <div class="notes-title">Notes</div>
                <div class="notes-content">{{ $invoice->notes }}</div>
            </div>
        @endif
        
        <!-- Footer -->
        <div class="footer">
            <p>Thank you for your business!</p>
            <p>Generated on {{ $generated_at }} | Powered by <span class="footer-brand">GoSevia</span></p>
        </div>
    </div>
</body>
</html>