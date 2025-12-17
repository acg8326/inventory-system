<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice #{{ $invoice->id }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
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
            border-bottom: 3px solid #ff6b5f;
            padding-bottom: 20px;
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
        
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #ff6b5f;
            margin-bottom: 5px;
        }
        
        .company-info {
            color: #666;
            font-size: 11px;
        }
        
        .invoice-title {
            font-size: 32px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .invoice-number {
            font-size: 16px;
            color: #666;
        }
        
        /* Info Section */
        .info-section {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        
        .info-box {
            display: table-cell;
            width: 33%;
            vertical-align: top;
            padding-right: 20px;
        }
        
        .info-box:last-child {
            padding-right: 0;
        }
        
        .info-label {
            font-size: 10px;
            text-transform: uppercase;
            color: #999;
            letter-spacing: 1px;
            margin-bottom: 5px;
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
        
        .status-sent {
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
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            color: #666;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #ddd;
        }
        
        .items-table th:last-child,
        .items-table td:last-child {
            text-align: right;
        }
        
        .items-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        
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
            color: #ff6b5f;
            border-top: 2px solid #333;
            padding-top: 12px;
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
            color: #999;
            letter-spacing: 1px;
            margin-bottom: 8px;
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
            color: #ff6b5f;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <div class="company-name">{{ $org->name ?? 'Company Name' }}</div>
                <div class="company-info">
                    {{-- org_settings doesn't have address/phone/email fields yet --}}
                </div>
            </div>
            <div class="header-right">
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-number">#{{ str_pad($invoice->id, 6, '0', STR_PAD_LEFT) }}</div>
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
                    @else
                        <strong>Client Not Found</strong>
                    @endif
                </div>
            </div>
            <div class="info-box">
                <div class="info-label">Invoice Date</div>
                <div class="info-value">
                    <strong>{{ date('F j, Y', strtotime($invoice->created_at)) }}</strong>
                    @if(isset($invoice->due_date) && $invoice->due_date)
                        <br>Due: {{ date('F j, Y', strtotime($invoice->due_date)) }}
                    @endif
                </div>
            </div>
            <div class="info-box">
                <div class="info-label">Status</div>
                <div class="info-value">
                    @php
                        $statusClass = match(strtolower($invoice->status ?? 'draft')) {
                            'paid' => 'status-paid',
                            'sent' => 'status-sent',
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
                        <td>₱{{ number_format($subtotal, 2) }}</td>
                    </tr>
                    @if(isset($invoice->discount_value) && $invoice->discount_value > 0)
                        <tr>
                            <td>Discount</td>
                            <td>-₱{{ number_format($invoice->discount_value, 2) }}</td>
                        </tr>
                    @endif
                    @if($totalTax > 0)
                        <tr>
                            <td>Tax</td>
                            <td>₱{{ number_format($totalTax, 2) }}</td>
                        </tr>
                    @endif
                    <tr class="total-row">
                        <td>Total</td>
                        <td>₱{{ number_format($invoice->grand_total ?? ($subtotal + $totalTax - ($invoice->discount_value ?? 0)), 2) }}</td>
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