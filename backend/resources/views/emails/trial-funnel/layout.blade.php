{{-- Shared email layout wrapper for trial funnel emails --}}
<!DOCTYPE html>
<html lang="en" xmlns:v="urn:schemas-microsoft-com:vml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'GoSevia')</title>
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
                        <td style="padding:32px 40px 0;text-align:center;">
                            <div style="font-size:36px;line-height:1;margin-bottom:12px;">@yield('icon', '📧')</div>
                            <h1 style="font-size:20px;font-weight:700;color:#1a1a2e;margin:0;">@yield('heading')</h1>
                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <div style="border-top:1px solid #e5e7eb;"></div>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:24px 40px 0;">
                            @yield('body')

                            <!-- Signature -->
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:28px;">
                                <tr>
                                    <td style="font-size:14px;color:#6b7280;line-height:1.6;">
                                        — <br>
                                        <strong style="color:#374151;">Angela</strong><br>
                                        Founder, GoSevia
                                    </td>
                                </tr>
                            </table>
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
                                            The smarter way to run your business
                                        </span>
                                        <br>
                                        <span style="font-size:12px;color:#9ca3af;">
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
