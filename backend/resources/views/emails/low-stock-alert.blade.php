<!DOCTYPE html>
<html lang="en" xmlns:v="urn:schemas-microsoft-com:vml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Low Stock Alert</title>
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
                                    <td style="background:#fee2e2;border-radius:50%;width:64px;height:64px;text-align:center;vertical-align:middle;">
                                        <span style="font-size:30px;line-height:64px;">⚠️</span>
                                    </td>
                                </tr>
                            </table>
                            <h1 style="font-size:22px;font-weight:700;color:#1a1a2e;margin:16px 0 0;">Low Stock Alert</h1>
                            <div style="display:inline-block;background:{{ $criticalCount > 0 ? '#dc2626' : '#fee2e2' }};color:{{ $criticalCount > 0 ? '#ffffff' : '#dc2626' }};padding:6px 16px;border-radius:20px;font-weight:600;font-size:13px;margin-top:10px;">
                                {{ $itemCount }} Item{{ $itemCount > 1 ? 's' : '' }} Need Attention
                            </div>
                        </td>
                    </tr>

                    <!-- Summary -->
                    <tr>
                        <td style="padding:24px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="background:#fef2f2;border-left:4px solid #e74c3c;padding:14px 18px;border-radius:0 6px 6px 0;font-size:14px;color:#374151;line-height:1.6;">
                                        <strong>{{ $orgName }}</strong> — The following inventory items have fallen below their minimum stock threshold and may need to be reordered.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    @if($criticalCount > 0)
                    <tr>
                        <td style="padding:16px 40px 0;font-size:14px;color:#dc2626;font-weight:600;">
                            🚨 {{ $criticalCount }} item{{ $criticalCount > 1 ? 's are' : ' is' }} completely out of stock!
                        </td>
                    </tr>
                    @endif

                    <!-- Stock Table -->
                    <tr>
                        <td style="padding:20px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
                                <tr>
                                    <td style="background:#f9fafb;padding:10px 16px;font-size:12px;font-weight:600;color:#6b7280;border-bottom:1px solid #e5e7eb;">Product</td>
                                    <td style="background:#f9fafb;padding:10px 16px;font-size:12px;font-weight:600;color:#6b7280;text-align:center;border-bottom:1px solid #e5e7eb;">Stock</td>
                                    <td style="background:#f9fafb;padding:10px 16px;font-size:12px;font-weight:600;color:#6b7280;text-align:center;border-bottom:1px solid #e5e7eb;">Reorder At</td>
                                </tr>
                                @foreach($items as $item)
                                <tr>
                                    <td style="padding:10px 16px;font-size:14px;color:#1f2937;border-bottom:1px solid #f3f4f6;">
                                        <strong>{{ $item['name'] ?? 'Unknown Product' }}</strong>
                                        @if(!empty($item['sku']))
                                        <br><span style="font-size:12px;color:#6b7280;">SKU: {{ $item['sku'] }}</span>
                                        @endif
                                    </td>
                                    <td style="padding:10px 16px;text-align:center;font-size:14px;font-weight:600;color:{{ ($item['qty_on_hand'] ?? 0) === 0 ? '#dc2626' : '#f59e0b' }};border-bottom:1px solid #f3f4f6;">
                                        {{ $item['qty_on_hand'] ?? 0 }}
                                    </td>
                                    <td style="padding:10px 16px;text-align:center;font-size:14px;color:#374151;border-bottom:1px solid #f3f4f6;">
                                        {{ $item['reorder_point'] ?? $item['min_stock'] ?? 'N/A' }}
                                    </td>
                                </tr>
                                @endforeach
                            </table>
                        </td>
                    </tr>

                    <!-- CTA -->
                    <tr>
                        <td style="padding:28px 40px 0;text-align:center;">
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                                <tr>
                                    <td style="background:#e8674a;border-radius:8px;">
                                        <a href="{{ config('app.frontend_url', 'http://localhost:5173') }}/inventory" style="display:inline-block;padding:14px 36px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">
                                            View Inventory →
                                        </a>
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
                                            This is an automated notification from GoSevia.
                                        </span>
                                        <br>
                                        <span style="font-size:11px;color:#9ca3af;">
                                            Manage alert preferences in <a href="{{ config('app.frontend_url', 'http://localhost:5173') }}/settings" style="color:#e8674a;text-decoration:none;">Settings → Notifications</a>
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
