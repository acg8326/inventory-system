<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmed</title>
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
        .header h1 { color: #1f2937; font-size: 22px; margin: 0; }
        .success-icon { font-size: 48px; margin-bottom: 12px; }
        .content { padding: 10px 0; }
        .receipt-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .receipt-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 14px;
        }
        .receipt-row .label { color: #6b7280; }
        .receipt-row .value { font-weight: 600; color: #111827; }
        .receipt-total {
            border-top: 2px solid #e5e7eb;
            margin-top: 10px;
            padding-top: 10px;
            font-size: 16px;
        }
        .btn {
            display: inline-block;
            background: #3b82f6;
            color: white;
            padding: 12px 28px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 20px;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
            color: #9ca3af;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="success-icon">✅</div>
            <h1>Payment Confirmed</h1>
        </div>

        <div class="content">
            <p>Hi {{ $org['admin_name'] ?? 'there' }},</p>
            <p>Your payment has been confirmed and your <strong>{{ ucfirst($payment['plan']) }} Plan</strong> subscription is now active!</p>

            <div class="receipt-box">
                <div class="receipt-row">
                    <span class="label">Plan</span>
                    <span class="value">{{ ucfirst($payment['plan']) }}</span>
                </div>
                <div class="receipt-row">
                    <span class="label">Period</span>
                    <span class="value">{{ $payment['months'] }} {{ $payment['months'] > 1 ? 'months' : 'month' }}</span>
                </div>
                @if(!empty($payment['payment_method']))
                <div class="receipt-row">
                    <span class="label">Payment Method</span>
                    <span class="value">{{ ucfirst(str_replace('_', ' ', $payment['payment_method'])) }}</span>
                </div>
                @endif
                <div class="receipt-row">
                    <span class="label">Paid Through</span>
                    <span class="value">{{ $payment['period_end'] ?? 'N/A' }}</span>
                </div>
                <div class="receipt-row receipt-total">
                    <span class="label">Amount Paid</span>
                    <span class="value">₱{{ number_format($payment['amount'], 2) }}</span>
                </div>
            </div>

            <p style="text-align: center;">
                <a href="{{ $org['dashboard_url'] ?? config('app.frontend_url', 'http://localhost:5173') }}/dashboard" class="btn">
                    Go to Dashboard
                </a>
            </p>
        </div>

        <div class="footer">
            <p>{{ $org['name'] ?? 'GoSevia' }} — Powered by GoSevia</p>
            <p>If you have any questions, contact us at support@gosevia.com</p>
        </div>
    </div>
</body>
</html>
