<!DOCTYPE html>
<html lang="en" xmlns:v="urn:schemas-microsoft-com:vml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Payment Confirmed</title>
    <!--[if mso]>
    <style>table,td,th{font-family:Arial,Helvetica,sans-serif !important}</style>
    <![endif]-->
</head>
<body style="margin:0;padding:0;background-color:#f0f2f5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Oxygen,Ubuntu,sans-serif;-webkit-font-smoothing:antialiased;">

    <!-- Wrapper -->
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f0f2f5;">
        <tr>
            <td align="center" style="padding:32px 16px;">

                <!-- Card -->
                <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.08);">

                    <!-- Brand Header -->
                    <tr>
                        <td style="background:#1a1a2e;padding:24px 40px;text-align:center;">
                            <span style="font-size:22px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">GoSevia</span>
                            <span style="color:#e8674a;font-size:16px;margin-left:2px;">▶</span>
                        </td>
                    </tr>

                    <!-- Success Badge -->
                    <tr>
                        <td style="padding:40px 40px 0;text-align:center;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                                <tr>
                                    <td style="background:#ecfdf5;border-radius:50%;width:64px;height:64px;text-align:center;vertical-align:middle;">
                                        <span style="font-size:30px;line-height:64px;">✓</span>
                                    </td>
                                </tr>
                            </table>
                            <h1 style="font-size:22px;font-weight:700;color:#1a1a2e;margin:16px 0 0;">Payment Confirmed</h1>
                        </td>
                    </tr>

                    <!-- Greeting -->
                    <tr>
                        <td style="padding:24px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            Hi {{ $org['admin_name'] ?? 'there' }},
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            Your payment has been confirmed and your <strong style="color:#1a1a2e;">{{ ucfirst($payment['plan']) }} Plan</strong> subscription is now active!
                        </td>
                    </tr>

                    <!-- Receipt -->
                    <tr>
                        <td style="padding:24px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border-radius:10px;border:1px solid #e5e7eb;">
                                <tr>
                                    <td style="padding:20px 24px 0;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #e5e7eb;">Plan</td>
                                                <td style="padding:8px 0;font-size:14px;font-weight:600;color:#1a1a2e;text-align:right;border-bottom:1px solid #e5e7eb;">{{ ucfirst($payment['plan']) }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #e5e7eb;">Period</td>
                                                <td style="padding:8px 0;font-size:14px;font-weight:600;color:#1a1a2e;text-align:right;border-bottom:1px solid #e5e7eb;">{{ $payment['months'] }} {{ $payment['months'] > 1 ? 'months' : 'month' }}</td>
                                            </tr>
                                            @if(!empty($payment['payment_method']))
                                            <tr>
                                                <td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #e5e7eb;">Payment Method</td>
                                                <td style="padding:8px 0;font-size:14px;font-weight:600;color:#1a1a2e;text-align:right;border-bottom:1px solid #e5e7eb;">{{ strtoupper(str_replace('_', ' ', $payment['payment_method'])) }}</td>
                                            </tr>
                                            @endif
                                            <tr>
                                                <td style="padding:8px 0;font-size:13px;color:#6b7280;">Paid Through</td>
                                                <td style="padding:8px 0;font-size:14px;font-weight:600;color:#1a1a2e;text-align:right;">{{ $payment['period_end'] ?? 'N/A' }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <!-- Amount Row -->
                                <tr>
                                    <td style="padding:0 24px 20px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:2px solid #e5e7eb;margin-top:4px;">
                                            <tr>
                                                <td style="padding:14px 0 0;font-size:14px;font-weight:600;color:#6b7280;">Amount Paid</td>
                                                <td style="padding:14px 0 0;font-size:18px;font-weight:700;color:#e8674a;text-align:right;">₱{{ number_format($payment['amount'], 2) }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- CTA Button -->
                    <tr>
                        <td style="padding:28px 40px 0;text-align:center;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                                <tr>
                                    <td style="background:#e8674a;border-radius:8px;">
                                        <a href="{{ $org['dashboard_url'] ?? config('app.frontend_url', 'http://localhost:5173') }}" style="display:inline-block;padding:14px 36px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;letter-spacing:0.2px;">
                                            Go to Dashboard →
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Help text -->
                    <tr>
                        <td style="padding:24px 40px 0;text-align:center;font-size:13px;color:#9ca3af;line-height:1.5;">
                            You can manage your subscription anytime from<br>
                            <strong style="color:#6b7280;">Settings → Billing</strong> in your dashboard.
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
                                            Questions? Contact us at <a href="mailto:support@gosevia.com" style="color:#e8674a;text-decoration:none;">support@gosevia.com</a>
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
                <!-- /Card -->

            </td>
        </tr>
    </table>
    <!-- /Wrapper -->

</body>
</html>
