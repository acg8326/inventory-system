<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Trial Has Expired</title>
    <style>
        body { margin: 0; padding: 0; background: #f4f6fa; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .wrapper { max-width: 600px; margin: 0 auto; padding: 40px 20px; }
        .card { background: #fff; border-radius: 12px; padding: 40px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
        .logo { text-align: center; margin-bottom: 24px; font-size: 22px; font-weight: 700; color: #f59e0b; }
        h1 { font-size: 22px; color: #0f172a; margin: 0 0 8px; }
        p { font-size: 15px; color: #475569; line-height: 1.6; margin: 0 0 16px; }
        .highlight { background: #fef3c7; border: 1px solid #fde68a; border-radius: 8px; padding: 16px 20px; margin: 20px 0; }
        .highlight p { margin: 4px 0; font-size: 14px; color: #92400e; }
        .btn { display: inline-block; background: #f59e0b; color: #fff; text-decoration: none; padding: 12px 28px; border-radius: 8px; font-weight: 600; font-size: 15px; margin-top: 8px; }
        ul { padding-left: 20px; margin: 12px 0; }
        ul li { font-size: 14px; color: #475569; line-height: 1.8; }
        .footer { text-align: center; margin-top: 32px; font-size: 13px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="card">
            <div class="logo">GoSevia</div>
            <h1>Your trial has expired</h1>
            <p>Hi {{ $userName }},</p>
            <p>The free trial for <strong>{{ $orgName }}</strong> ended on <strong>{{ \Carbon\Carbon::parse($trialEndedAt)->format('F j, Y') }}</strong>.</p>

            <div class="highlight">
                <p>⚠️ Some features are now restricted until you upgrade your plan.</p>
            </div>

            <p>Upgrading unlocks:</p>
            <ul>
                <li>Unlimited invoices &amp; inventory items</li>
                <li>Low stock &amp; due-date email alerts</li>
                <li>Multiple team members</li>
                <li>PDF invoice generation &amp; email delivery</li>
            </ul>

            <a href="{{ $upgradeUrl }}" class="btn">Upgrade Now</a>

            <p style="margin-top: 20px;">If you have any questions, reply to this email — we're happy to help!</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} GoSevia. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
