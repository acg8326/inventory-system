<!DOCTYPE html>
<html lang="en" xmlns:v="urn:schemas-microsoft-com:vml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Trial Expiring Soon</title>
    <!--[if mso]>
    <style>table,td,th{font-family:Arial,Helvetica,sans-serif !important}</style>
    <![endif]-->
</head>
<body style="margin:0;padding:0;background-color:#f0f2f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Oxygen,Ubuntu,sans-serif;-webkit-font-smoothing:antialiased;">

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f0f2f5;">
        <tr>
            <td align="center" style="padding:32px 16px;">

                <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.08);">

                    <!-- Brand Header -->
                    <tr>
                        <td style="background:#1a1a2e;padding:24px 40px;text-align:center;">
                            <span style="font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">GoSevia</span>
                            <span style="color:#e8674a;font-size:16px;margin-left:2px;">▶</span>
                        </td>
                    </tr>

                    <!-- Icon + Heading -->
                    <tr>
                        <td style="padding:40px 40px 0;text-align:center;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                                <tr>
                                    <td style="background:#fef3c7;border-radius:50%;width:64px;height:64px;text-align:center;vertical-align:middle;">
                                        <span style="font-size:30px;line-height:64px;">⏰</span>
                                    </td>
                                </tr>
                            </table>
                            <h1 style="font-size:22px;font-weight:700;color:#1a1a2e;margin:16px 0 0;">Your Trial is Ending Soon</h1>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:24px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            Hi {{ $org['admin_name'] ?? 'there' }},
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            Your GoSevia free trial for <strong style="color:#1a1a2e;">{{ $org['name'] ?? 'your organization' }}</strong> is ending soon.
                        </td>
                    </tr>

                    <!-- Countdown -->
                    <tr>
                        <td style="padding:24px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background:#fef3c7;border:1px solid #fcd34d;border-radius:10px;padding:24px;text-align:center;">
                                        <div style="font-size:48px;font-weight:700;color:#92400e;line-height:1;">{{ $daysRemaining }}</div>
                                        <div style="font-size:14px;color:#92400e;margin-top:4px;">{{ $daysRemaining === 1 ? 'day' : 'days' }} remaining</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:20px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            Subscribe now to keep access to all your data — invoices, inventory, clients, and reports.
                        </td>
                    </tr>

                    <!-- Plans -->
                    <tr>
                        <td style="padding:24px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td width="48%" style="border:1px solid #e5e7eb;border-radius:8px;padding:16px;text-align:center;vertical-align:top;">
                                        <div style="font-weight:600;font-size:16px;color:#1a1a2e;margin-bottom:4px;">Basic</div>
                                        <div style="font-size:22px;font-weight:700;color:#1a1a2e;">₱2,499<span style="font-size:13px;font-weight:400;color:#6b7280;">/mo</span></div>
                                    </td>
                                    <td width="4%"></td>
                                    <td width="48%" style="border:2px solid #e8674a;border-radius:8px;padding:16px;text-align:center;background:#fff7f5;vertical-align:top;">
                                        <div style="font-weight:600;font-size:16px;color:#1a1a2e;margin-bottom:4px;">Growth</div>
                                        <div style="font-size:22px;font-weight:700;color:#e8674a;">₱3,999<span style="font-size:13px;font-weight:400;color:#6b7280;">/mo</span></div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- CTA -->
                    <tr>
                        <td style="padding:28px 40px 0;text-align:center;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                                <tr>
                                    <td style="background:#e8674a;border-radius:8px;">
                                        <a href="{{ config('app.frontend_url', 'http://localhost:5173') }}/settings" style="display:inline-block;padding:14px 36px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">
                                            Subscribe Now →
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Fine print -->
                    <tr>
                        <td style="padding:20px 40px 0;font-size:13px;color:#9ca3af;line-height:1.6;">
                            If you don't subscribe before your trial ends, your account will be restricted.
                            Your data will not be deleted — you can subscribe at any time to regain full access.
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding:32px 40px 28px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="border-top:1px solid #f0f0f0;padding-top:20px;text-align:center;">
                                        <span style="font-size:14px;font-weight:700;color:#1a1a2e;">GoSevia</span>
                                        <span style="color:#e8674a;font-size:11px;">▶</span>
                                        <br>
                                        <span style="font-size:12px;color:#9ca3af;line-height:1.8;">
                                            Questions? <a href="mailto:support@gosevia.com" style="color:#e8674a;text-decoration:none;">support@gosevia.com</a>
                                        </span>
                                        <br>
                                        <span style="font-size:11px;color:#d1d5db;">
                                            <a href="{{ config('app.frontend_url', 'http://localhost:5173') }}/terms" style="color:#9ca3af;text-decoration:none;">Terms</a>
                                            &nbsp;·&nbsp;
                                            <a href="{{ config('app.frontend_url', 'http://localhost:5173') }}/privacy" style="color:#9ca3af;text-decoration:none;">Privacy</a>
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
