<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Status Update</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #1f2937;
            margin: 0;
            font-size: 24px;
        }
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 10px;
        }
        .status-final { background: #dbeafe; color: #1d4ed8; }
        .status-sent { background: #e0e7ff; color: #4338ca; }
        .status-viewed { background: #fef3c7; color: #d97706; }
        .status-paid { background: #d1fae5; color: #059669; }
        .status-overdue { background: #fee2e2; color: #dc2626; }
        .status-cancelled { background: #f3f4f6; color: #6b7280; }
        
        .invoice-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .invoice-number {
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
        }
        .invoice-detail {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .invoice-detail:last-child {
            border-bottom: none;
        }
        .label {
            color: #6b7280;
        }
        .value {
            font-weight: 500;
            color: #1f2937;
        }
        .amount {
            font-size: 24px;
            font-weight: 700;
            color: #059669;
            text-align: center;
            margin: 20px 0;
        }
        .status-change {
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: #f0fdf4;
            border-radius: 8px;
        }
        .status-arrow {
            margin: 0 10px;
            color: #9ca3af;
        }
        .action-btn {
            display: inline-block;
            background: #3b82f6;
            color: white !important;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 600;
            margin-top: 10px;
        }
        .action-btn.success {
            background: #059669;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            text-align: center;
            color: #6b7280;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📄 Invoice Status Update</h1>
            <div class="status-badge status-{{ strtolower($newStatus) }}">
                {{ $newStatus }}
            </div>
        </div>

        <p>Dear {{ $clientName }},</p>

        <p>We're writing to inform you that the status of your invoice has been updated.</p>

        <div class="status-change">
            <span style="color: #6b7280;">{{ $previousStatus }}</span>
            <span class="status-arrow">→</span>
            <span style="color: #059669; font-weight: 600;">{{ $newStatus }}</span>
        </div>

        <div class="invoice-card">
            <div class="invoice-number">Invoice #{{ $invoiceNumber }}</div>
            
            <div class="invoice-detail">
                <span class="label">Amount Due</span>
                <span class="value">{{ $currency }} {{ $grandTotal }}</span>
            </div>
            
            @if($dueDate)
            <div class="invoice-detail">
                <span class="label">Due Date</span>
                <span class="value">{{ \Carbon\Carbon::parse($dueDate)->format('F j, Y') }}</span>
            </div>
            @endif
            
            <div class="invoice-detail">
                <span class="label">From</span>
                <span class="value">{{ $orgName }}</span>
            </div>
        </div>

        <div class="amount">
            {{ $currency }} {{ $grandTotal }}
        </div>

        <div style="text-align: center;">
            @if(strtolower($newStatus) === 'paid')
                <p style="color: #059669; font-weight: 600;">✅ Thank you for your payment!</p>
            @else
                <a href="{{ $invoiceUrl }}" class="action-btn">
                    View Invoice →
                </a>
            @endif
        </div>

        <div class="footer">
            <p>This email was sent by {{ $orgName }} via GoSevia.</p>
            <p>If you have questions about this invoice, please contact {{ $orgName }} directly.</p>
        </div>
    </div>
</body>
</html>
