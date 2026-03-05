{{-- Shared email layout wrapper for trial funnel emails --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'GoSevia')</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            line-height: 1.7;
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
            margin-bottom: 24px;
        }
        .header-icon { font-size: 42px; margin-bottom: 10px; }
        .header h1 { color: #1f2937; font-size: 20px; margin: 0; font-weight: 600; }
        .content { padding: 0; }
        .content p { margin: 0 0 16px; font-size: 15px; color: #374151; }
        .content ul, .content ol { margin: 0 0 16px; padding-left: 20px; }
        .content li { margin-bottom: 8px; font-size: 15px; color: #374151; }
        .highlight-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 18px 20px;
            margin: 20px 0;
        }
        .highlight-box p { margin: 0 0 8px; }
        .highlight-box p:last-child { margin: 0; }
        .tip-box {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
            border-radius: 4px;
            padding: 14px 18px;
            margin: 20px 0;
            font-size: 14px;
            color: #166534;
        }
        .tip-box strong { color: #15803d; }
        .steps-list { list-style: none; padding: 0; margin: 16px 0; }
        .steps-list li {
            padding: 10px 0;
            border-bottom: 1px solid #f3f4f6;
            font-size: 15px;
        }
        .steps-list li:last-child { border-bottom: none; }
        .btn-wrap { text-align: center; margin: 24px 0; }
        .btn {
            display: inline-block;
            background: #3b82f6;
            color: white !important;
            padding: 14px 32px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
        }
        .btn:hover { background: #2563eb; }
        .btn-secondary {
            background: #f3f4f6;
            color: #374151 !important;
            border: 1px solid #d1d5db;
        }
        .btn-secondary:hover { background: #e5e7eb; }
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
        .signature {
            margin-top: 28px;
            padding-top: 0;
            font-size: 14px;
            color: #6b7280;
        }
        .signature strong { color: #374151; }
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
            <div class="header-icon">@yield('icon', '📧')</div>
            <h1>@yield('heading')</h1>
        </div>

        <div class="content">
            @yield('body')

            <div class="signature">
                <p>— <br><strong>Angela</strong><br>Founder, GoSevia</p>
            </div>
        </div>

        <div class="footer">
            <p>GoSevia — The smarter way to run your business</p>
            <p>If you have questions, reply to this email or contact support@gosevia.com</p>
        </div>
    </div>
</body>
</html>
