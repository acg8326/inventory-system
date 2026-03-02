<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trial Expiring Soon</title>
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
        .alert-icon { font-size: 48px; margin-bottom: 12px; }
        .content { padding: 10px 0; }
        .countdown-box {
            background: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
        }
        .countdown-number {
            font-size: 48px;
            font-weight: 700;
            color: #92400e;
            display: block;
            line-height: 1;
        }
        .countdown-label { font-size: 14px; color: #92400e; }
        .plans-grid {
            display: flex;
            gap: 16px;
            margin: 24px 0;
        }
        .plan-box {
            flex: 1;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            text-align: center;
        }
        .plan-box.highlight { border-color: #3b82f6; background: #eff6ff; }
        .plan-name { font-weight: 600; font-size: 16px; margin-bottom: 4px; }
        .plan-price { font-size: 22px; font-weight: 700; color: #111827; }
        .plan-price span { font-size: 13px; font-weight: 400; color: #6b7280; }
        .btn {
            display: inline-block;
            background: #3b82f6;
            color: white;
            padding: 14px 32px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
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
            <div class="alert-icon">⏰</div>
            <h1>Your Trial is Ending Soon</h1>
        </div>

        <div class="content">
            <p>Hi {{ $org['admin_name'] ?? 'there' }},</p>
            <p>Your GoSevia free trial for <strong>{{ $org['name'] ?? 'your organization' }}</strong> is ending soon.</p>

            <div class="countdown-box">
                <span class="countdown-number">{{ $daysRemaining }}</span>
                <span class="countdown-label">{{ $daysRemaining === 1 ? 'day' : 'days' }} remaining</span>
            </div>

            <p>Subscribe now to keep access to all your data — invoices, inventory, clients, and reports.</p>

            <div class="plans-grid">
                <div class="plan-box">
                    <div class="plan-name">Basic</div>
                    <div class="plan-price">₱2,499<span>/mo</span></div>
                </div>
                <div class="plan-box highlight">
                    <div class="plan-name">Growth</div>
                    <div class="plan-price">₱3,999<span>/mo</span></div>
                </div>
            </div>

            <p style="text-align: center;">
                <a href="{{ config('app.frontend_url', 'http://localhost:5173') }}/settings" class="btn">
                    Subscribe Now
                </a>
            </p>

            <p style="font-size: 13px; color: #6b7280;">
                If you don't subscribe before your trial ends, your account will be restricted. 
                Your data will not be deleted — you can subscribe at any time to regain full access.
            </p>
        </div>

        <div class="footer">
            <p>{{ $org['name'] ?? 'GoSevia' }} — Powered by GoSevia</p>
            <p>If you have any questions, contact us at support@gosevia.com</p>
        </div>
    </div>
</body>
</html>
