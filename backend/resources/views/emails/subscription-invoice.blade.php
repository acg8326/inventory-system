<!DOCTYPE html>
<html lang="en" xmlns:v="urn:schemas-microsoft-com:vml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Subscription Invoice</title>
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
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="max-width:620px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.08);">

                    <!-- Brand Header -->
                    <tr>
                        <td style="background:#1a1a2e;padding:28px 40px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td>
                                        <span style="font-size:24px;font-weight:700;color:#ffffff;letter-spacing:-0.5px;">GoSevia</span>
                                        <span style="color:#e8674a;font-size:18px;margin-left:2px;">▶</span>
                                        <br>
                                        <span style="font-size:12px;color:#9ca3af;letter-spacing:0.5px;">SUBSCRIPTION INVOICE</span>
                                    </td>
                                    <td style="text-align:right;vertical-align:top;">
                                        <span style="display:inline-block;background:#22c55e;color:#ffffff;font-size:11px;font-weight:700;padding:4px 12px;border-radius:20px;letter-spacing:0.5px;">PAID</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Company Info + Invoice Details -->
                    <tr>
                        <td style="padding:32px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <!-- From -->
                                    <td style="vertical-align:top;width:50%;">
                                        <span style="font-size:10px;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:1px;">From</span>
                                        <br>
                                        <span style="font-size:14px;font-weight:700;color:#1a1a2e;">GoSevia</span>
                                        <br>
                                        <span style="font-size:12px;color:#6b7280;line-height:1.6;">
                                            Cloud-Based Business Management Software
                                            <br>
                                            <a href="mailto:support@gosevia.com" style="color:#e8674a;text-decoration:none;">support@gosevia.com</a>
                                        </span>
                                    </td>
                                    <!-- Invoice Meta -->
                                    <td style="vertical-align:top;text-align:right;width:50%;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" style="margin-left:auto;">
                                            <tr>
                                                <td style="font-size:11px;color:#9ca3af;padding:2px 12px 2px 0;text-align:right;">Invoice #</td>
                                                <td style="font-size:13px;font-weight:700;color:#1a1a2e;padding:2px 0;">{{ $invoice['invoice_number'] }}</td>
                                            </tr>
                                            <tr>
                                                <td style="font-size:11px;color:#9ca3af;padding:2px 12px 2px 0;text-align:right;">Date</td>
                                                <td style="font-size:13px;color:#374151;padding:2px 0;">{{ $invoice['invoice_date'] }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <div style="border-top:1px solid #e5e7eb;"></div>
                        </td>
                    </tr>

                    <!-- Bill To -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <span style="font-size:10px;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:1px;">Bill To</span>
                            <br>
                            <span style="font-size:14px;font-weight:600;color:#1a1a2e;">{{ $org['admin_name'] ?? 'Customer' }}</span>
                            <br>
                            <span style="font-size:13px;color:#6b7280;">{{ $org['name'] }}</span>
                            <br>
                            <span style="font-size:13px;color:#6b7280;">{{ $org['admin_email'] ?? '' }}</span>
                        </td>
                    </tr>

                    <!-- Line Items Table -->
                    <tr>
                        <td style="padding:24px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
                                <!-- Table Header -->
                                <tr>
                                    <td style="background:#f9fafb;padding:10px 16px;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid #e5e7eb;">Description</td>
                                    <td style="background:#f9fafb;padding:10px 12px;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid #e5e7eb;text-align:center;width:50px;">Qty</td>
                                    <td style="background:#f9fafb;padding:10px 12px;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid #e5e7eb;text-align:right;width:100px;">Unit Price</td>
                                    <td style="background:#f9fafb;padding:10px 16px;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:0.5px;border-bottom:1px solid #e5e7eb;text-align:right;width:100px;">Amount</td>
                                </tr>
                                <!-- Line Item -->
                                <tr>
                                    <td style="padding:14px 16px;font-size:13px;color:#1a1a2e;font-weight:500;">
                                        GoSevia {{ $invoice['plan_name'] }} Plan — {{ $invoice['months'] > 1 ? $invoice['months'] . '-Month' : 'Monthly' }} Subscription
                                    </td>
                                    <td style="padding:14px 12px;font-size:13px;color:#374151;text-align:center;">{{ $invoice['months'] }}</td>
                                    <td style="padding:14px 12px;font-size:13px;color:#374151;text-align:right;">₱{{ number_format($invoice['unit_price'], 2) }}</td>
                                    <td style="padding:14px 16px;font-size:13px;color:#1a1a2e;font-weight:600;text-align:right;">₱{{ number_format($invoice['subtotal'], 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Summary -->
                    <tr>
                        <td style="padding:16px 40px 0;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin-left:auto;min-width:240px;">
                                <tr>
                                    <td style="padding:6px 20px 6px 0;font-size:13px;color:#6b7280;">Subtotal</td>
                                    <td style="padding:6px 0;font-size:13px;color:#374151;text-align:right;font-weight:500;">₱{{ number_format($invoice['subtotal'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 20px 6px 0;font-size:13px;color:#6b7280;">VAT ({{ number_format($invoice['vat_rate'], 0) }}%)</td>
                                    <td style="padding:6px 0;font-size:13px;color:#374151;text-align:right;font-weight:500;">₱{{ number_format($invoice['vat_amount'], 2) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2" style="padding:4px 0;">
                                        <div style="border-top:2px solid #1a1a2e;"></div>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 20px 8px 0;font-size:15px;font-weight:700;color:#1a1a2e;">Total Paid</td>
                                    <td style="padding:8px 0;font-size:17px;font-weight:700;color:#e8674a;text-align:right;">₱{{ number_format($invoice['total'], 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td style="padding:24px 40px 0;">
                            <div style="border-top:1px solid #e5e7eb;"></div>
                        </td>
                    </tr>

                    <!-- Payment Information -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <span style="font-size:10px;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:1px;">Payment Information</span>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;">
                                @if(!empty($invoice['payment_method']))
                                <tr>
                                    <td style="padding:4px 0;font-size:13px;color:#6b7280;width:140px;">Payment Method</td>
                                    <td style="padding:4px 0;font-size:13px;color:#374151;font-weight:500;">{{ strtoupper(str_replace('_', ' ', $invoice['payment_method'])) }} (Processed via Xendit)</td>
                                </tr>
                                @endif
                                @if(!empty($invoice['xendit_reference']))
                                <tr>
                                    <td style="padding:4px 0;font-size:13px;color:#6b7280;width:140px;">Transaction Ref</td>
                                    <td style="padding:4px 0;font-size:13px;color:#374151;font-weight:500;font-family:monospace;font-size:11px;">{{ $invoice['xendit_reference'] }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td style="padding:4px 0;font-size:13px;color:#6b7280;width:140px;">Subscription Period</td>
                                    <td style="padding:4px 0;font-size:13px;color:#374151;font-weight:500;">{{ $invoice['period_start'] }} — {{ $invoice['period_end'] }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Divider -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <div style="border-top:1px solid #e5e7eb;"></div>
                        </td>
                    </tr>

                    <!-- Service Description -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <span style="font-size:10px;font-weight:600;color:#9ca3af;text-transform:uppercase;letter-spacing:1px;">Service Description</span>
                            <p style="font-size:12px;color:#6b7280;line-height:1.7;margin:8px 0 0;">
                                GoSevia provides a cloud-based platform that helps businesses manage inventory, invoices, clients, and reporting through a centralized dashboard.
                                GoSevia charges subscription payments for access to the software platform and does not process payments between businesses and their customers.
                            </p>
                        </td>
                    </tr>

                    <!-- Notes -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fffbeb;border-radius:8px;border:1px solid #fde68a;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <span style="font-size:10px;font-weight:600;color:#92400e;text-transform:uppercase;letter-spacing:1px;">Notes</span>
                                        <ul style="margin:8px 0 0;padding-left:18px;font-size:12px;color:#78716c;line-height:1.8;">
                                            <li>This invoice represents a {{ $invoice['months'] }}-month subscription to the GoSevia {{ $invoice['plan_name'] }} Plan.</li>
                                            <li>The subscription will automatically renew each billing cycle unless cancelled by the user through the GoSevia billing settings.</li>
                                            <li>For support or billing inquiries, please contact: <a href="mailto:support@gosevia.com" style="color:#e8674a;text-decoration:none;">support@gosevia.com</a></li>
                                        </ul>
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
                                        <span style="font-size:11px;color:#9ca3af;line-height:1.8;">
                                            Cloud-Based Business Management Software
                                        </span>
                                        <br>
                                        <span style="font-size:12px;color:#9ca3af;line-height:1.8;">
                                            <a href="mailto:support@gosevia.com" style="color:#e8674a;text-decoration:none;">support@gosevia.com</a>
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
