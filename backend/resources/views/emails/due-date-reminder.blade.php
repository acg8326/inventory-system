<!DOCTYPE html>
<html lang="en" xmlns:v="urn:schemas-microsoft-com:vml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Invoice Payment Reminder</title>
    <!--[if mso]>
    <style>table,td,th{font-family:Arial,Helvetica,sans-serif !important}</style>
    <![endif]-->
</head>
@php
    $accentColor = $isOverdue ? '#dc2626' : '#2563eb';
    $accentBg    = $isOverdue ? '#fef2f2' : '#eff6ff';
    $accentBorder = $isOverdue ? '#fecaca' : '#bfdbfe';
    $badgeBg     = $isOverdue ? '#fee2e2' : '#dbeafe';
@endphp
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
                                    <td style="background:{{ $accentBg }};border-radius:50%;width:64px;height:64px;text-align:center;vertical-align:middle;">
                                        <span style="font-size:30px;line-height:64px;">{{ $isOverdue ? '⚠️' : '📅' }}</span>
                                    </td>
                                </tr>
                            </table>
                            <h1 style="font-size:22px;font-weight:700;color:{{ $accentColor }};margin:16px 0 8px;">
                                {{ $isOverdue ? 'Payment Overdue' : 'Payment Reminder' }}
                            </h1>
                            <div style="display:inline-block;background:{{ $badgeBg }};color:{{ $accentColor }};padding:6px 16px;border-radius:20px;font-weight:600;font-size:13px;">
                                @if($isOverdue)
                                    {{ $daysRemaining }} Day{{ $daysRemaining > 1 ? 's' : '' }} Overdue
                                @elseif($daysRemaining === 0)
                                    Due Today
                                @elseif($daysRemaining === 1)
                                    Due Tomorrow
                                @else
                                    Due in {{ $daysRemaining }} Days
                                @endif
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
                            @if($isOverdue)
                                This is a reminder that your invoice payment is now <strong>{{ $daysRemaining }} day{{ $daysRemaining > 1 ? 's' : '' }} overdue</strong>. Please arrange payment at your earliest convenience to avoid any service interruptions.
                            @else
                                This is a friendly reminder that your invoice payment is due {{ $daysRemaining === 0 ? 'today' : ($daysRemaining === 1 ? 'tomorrow' : 'in ' . $daysRemaining . ' days') }}. Please ensure payment is made by the due date.
                            @endif
                        </td>
                    </tr>

                    <!-- Countdown Box -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background:{{ $accentBg }};border:2px solid {{ $accentBorder }};border-radius:10px;padding:24px;text-align:center;">
                                        <div style="font-size:48px;font-weight:700;color:{{ $accentColor }};line-height:1;">{{ $daysRemaining }}</div>
                                        <div style="font-size:13px;color:#6b7280;margin-top:6px;">
                                            @if($isOverdue)
                                                Day{{ $daysRemaining > 1 ? 's' : '' }} Past Due
                                            @else
                                                Day{{ $daysRemaining > 1 ? 's' : '' }} Remaining
                                            @endif
                                        </div>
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
                                                <td style="padding:8px 0;font-size:14px;font-weight:600;color:{{ $isOverdue ? '#dc2626' : '#1a1a2e' }};text-align:right;border-bottom:1px solid #e5e7eb;">{{ \Carbon\Carbon::parse($dueDate)->format('F j, Y') }}</td>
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
                            <div style="font-size:28px;font-weight:700;color:{{ $isOverdue ? '#dc2626' : '#059669' }};">
                                {{ $currency }} {{ $grandTotal }}
                            </div>
                        </td>
                    </tr>

                    <!-- CTA -->
                    <tr>
                        <td style="padding:24px 40px 0;text-align:center;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                                <tr>
                                    <td style="background:{{ $isOverdue ? '#dc2626' : '#e8674a' }};border-radius:8px;">
                                        <a href="{{ $paymentUrl }}" style="display:inline-block;padding:14px 36px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">
                                            {{ $isOverdue ? 'Pay Now →' : 'View Invoice →' }}
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Contact Info -->
                    @if($orgEmail || $orgPhone)
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border-radius:8px;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <div style="font-size:14px;font-weight:600;color:#374151;margin-bottom:8px;">Questions about this invoice?</div>
                                        @if($orgEmail)
                                        <div style="font-size:13px;color:#6b7280;margin:4px 0;">✉️ {{ $orgEmail }}</div>
                                        @endif
                                        @if($orgPhone)
                                        <div style="font-size:13px;color:#6b7280;margin:4px 0;">📞 {{ $orgPhone }}</div>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @endif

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
                                            If you have already made this payment, please disregard this reminder.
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
