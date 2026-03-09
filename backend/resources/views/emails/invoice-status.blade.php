<!DOCTYPE html>
<html lang="en" xmlns:v="urn:schemas-microsoft-com:vml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Invoice Status Update</title>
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
                                    <td style="background:#eff6ff;border-radius:50%;width:64px;height:64px;text-align:center;vertical-align:middle;">
                                        <span style="font-size:30px;line-height:64px;">📄</span>
                                    </td>
                                </tr>
                            </table>
                            <h1 style="font-size:22px;font-weight:700;color:#1a1a2e;margin:16px 0 8px;">Invoice Status Update</h1>
                            @php
                                $statusColors = [
                                    'unpaid' => ['bg' => '#dbeafe', 'text' => '#1d4ed8'],
                                    'sent' => ['bg' => '#e0e7ff', 'text' => '#4338ca'],
                                    'viewed' => ['bg' => '#fef3c7', 'text' => '#d97706'],
                                    'paid' => ['bg' => '#d1fae5', 'text' => '#059669'],
                                    'overdue' => ['bg' => '#fee2e2', 'text' => '#dc2626'],
                                    'cancelled' => ['bg' => '#f3f4f6', 'text' => '#6b7280'],
                                ];
                                $sc = $statusColors[strtolower($newStatus)] ?? ['bg' => '#f3f4f6', 'text' => '#6b7280'];
                            @endphp
                            <div style="display:inline-block;background:{{ $sc['bg'] }};color:{{ $sc['text'] }};padding:6px 16px;border-radius:20px;font-weight:600;font-size:13px;">
                                {{ $newStatus }}
                            </div>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:24px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            Dear {{ $clientName }},
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:8px 40px 0;font-size:15px;line-height:1.6;color:#374151;">
                            We're writing to inform you that the status of your invoice has been updated.
                        </td>
                    </tr>

                    <!-- Status Change -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background:#f9fafb;border-radius:8px;padding:14px;text-align:center;font-size:15px;">
                                        <span style="color:#6b7280;">{{ $previousStatus }}</span>
                                        <span style="color:#9ca3af;margin:0 10px;">→</span>
                                        <span style="color:#059669;font-weight:600;">{{ $newStatus }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Invoice Card -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;">
                                <tr>
                                    <td style="padding:18px 24px 0;">
                                        <div style="font-size:18px;font-weight:600;color:#1a1a2e;margin-bottom:12px;">Invoice #{{ $invoiceNumber }}</div>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:0 24px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #e5e7eb;">Amount Due</td>
                                                <td style="padding:8px 0;font-size:14px;font-weight:600;color:#1a1a2e;text-align:right;border-bottom:1px solid #e5e7eb;">{{ $currency }} {{ $grandTotal }}</td>
                                            </tr>
                                            @if($dueDate)
                                            <tr>
                                                <td style="padding:8px 0;font-size:13px;color:#6b7280;border-bottom:1px solid #e5e7eb;">Due Date</td>
                                                <td style="padding:8px 0;font-size:14px;font-weight:600;color:#1a1a2e;text-align:right;border-bottom:1px solid #e5e7eb;">{{ \Carbon\Carbon::parse($dueDate)->format('F j, Y') }}</td>
                                            </tr>
                                            @endif
                                            <tr>
                                                <td style="padding:8px 0;font-size:13px;color:#6b7280;">From</td>
                                                <td style="padding:8px 0;font-size:14px;font-weight:600;color:#1a1a2e;text-align:right;">{{ $orgName }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 24px 18px;"></td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Amount -->
                    <tr>
                        <td style="padding:20px 40px 0;text-align:center;">
                            <div style="font-size:28px;font-weight:700;color:{{ strtolower($newStatus) === 'paid' ? '#059669' : '#1a1a2e' }};">
                                {{ $currency }} {{ $grandTotal }}
                            </div>
                        </td>
                    </tr>

                    <!-- CTA -->
                    <tr>
                        <td style="padding:24px 40px 0;text-align:center;">
                            @if(strtolower($newStatus) === 'paid')
                                <div style="color:#059669;font-weight:600;font-size:15px;">✅ Thank you for your payment!</div>
                            @else
                                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                                    <tr>
                                        <td style="background:#e8674a;border-radius:8px;">
                                            <a href="{{ $invoiceUrl }}" style="display:inline-block;padding:14px 36px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">
                                                View Invoice →
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endif
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding:32px 40px 28px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="border-top:1px solid #f0f0f0;padding-top:20px;text-align:center;">
                                        <span style="font-size:12px;color:#9ca3af;line-height:1.8;">
                                            This email was sent by {{ $orgName }} via GoSevia.
                                        </span>
                                        <br>
                                        <span style="font-size:12px;color:#9ca3af;">
                                            Questions about this invoice? Contact {{ $orgName }} directly.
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
