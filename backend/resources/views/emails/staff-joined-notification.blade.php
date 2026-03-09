<!DOCTYPE html>
<html lang="en" xmlns:v="urn:schemas-microsoft-com:vml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Staff member joined your GoSevia workspace</title>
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
                                    <td style="background:#dcfce7;border-radius:50%;width:64px;height:64px;text-align:center;vertical-align:middle;">
                                        <span style="font-size:30px;line-height:64px;">🎉</span>
                                    </td>
                                </tr>
                            </table>
                            <h1 style="font-size:22px;font-weight:700;color:#1a1a2e;margin:16px 0 0;">New Team Member!</h1>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:24px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            Hello {{ $adminName }},
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            <strong>{{ $staffName }}</strong> has successfully accepted the invitation and joined your GoSevia workspace.
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:12px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            They can now access the system based on their assigned permissions.
                        </td>
                    </tr>

                    <!-- Info Box -->
                    <tr>
                        <td style="padding:24px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background:#f9fafb;border-left:4px solid #1e3a8a;border-radius:0 6px 6px 0;padding:14px 18px;font-size:14px;color:#374151;line-height:1.5;">
                                        You can manage staff members anytime in:<br>
                                        <strong>Settings → Staff Management</strong>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- CTA Button -->
                    <tr>
                        <td style="padding:24px 40px 0;text-align:center;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                                <tr>
                                    <td style="background:#e8674a;border-radius:8px;">
                                        <a href="{{ $settingsLink }}" style="display:inline-block;padding:14px 36px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">
                                            Go to Settings →
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Fallback URL -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background:#f9fafb;border-radius:8px;padding:14px 18px;font-size:13px;color:#6b7280;line-height:1.5;word-break:break-all;">
                                        <strong>Can't click the button?</strong> Copy and paste this link:<br>
                                        <a href="{{ $settingsLink }}" style="color:#e8674a;text-decoration:none;font-size:12px;">{{ $settingsLink }}</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Sign-off -->
                    <tr>
                        <td style="padding:20px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            Best regards,<br>
                            <strong>GoSevia System</strong>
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
                                        <span style="font-size:12px;color:#9ca3af;">© {{ date('Y') }} GoSevia. All rights reserved.</span>
                                        <br>
                                        <span style="font-size:11px;color:#d1d5db;">This is an automated message. Please do not reply.</span>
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
