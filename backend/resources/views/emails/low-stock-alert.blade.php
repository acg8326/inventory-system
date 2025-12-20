<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Low Stock Alert</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            line-height: 1.6;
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
            margin-bottom: 20px;
        }
        .header h1 {
            color: #e74c3c;
            margin: 0;
            font-size: 24px;
        }
        .alert-badge {
            display: inline-block;
            background: #fee2e2;
            color: #dc2626;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 10px;
        }
        .critical-badge {
            background: #dc2626;
            color: white;
        }
        .summary {
            background: #fef2f2;
            border-left: 4px solid #e74c3c;
            padding: 15px;
            margin: 20px 0;
            border-radius: 0 4px 4px 0;
        }
        .summary p {
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #555;
        }
        .stock-zero {
            color: #dc2626;
            font-weight: 600;
        }
        .stock-low {
            color: #f59e0b;
            font-weight: 600;
        }
        .sku {
            color: #6b7280;
            font-size: 12px;
        }
        .action-btn {
            display: inline-block;
            background: #3b82f6;
            color: white !important;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 600;
            margin-top: 20px;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            text-align: center;
            color: #6b7280;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⚠️ Low Stock Alert</h1>
            <div class="alert-badge {{ $criticalCount > 0 ? 'critical-badge' : '' }}">
                {{ $itemCount }} Item{{ $itemCount > 1 ? 's' : '' }} Need Attention
            </div>
        </div>

        <div class="summary">
            <p><strong>{{ $orgName }}</strong> - The following inventory items have fallen below their minimum stock threshold and may need to be reordered.</p>
        </div>

        @if($criticalCount > 0)
        <p style="color: #dc2626;">
            <strong>🚨 {{ $criticalCount }} item{{ $criticalCount > 1 ? 's are' : ' is' }} completely out of stock!</strong>
        </p>
        @endif

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th style="text-align: center;">Current Stock</th>
                    <th style="text-align: center;">Reorder Point</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                <tr>
                    <td>
                        <strong>{{ $item['name'] ?? 'Unknown Product' }}</strong>
                        @if(!empty($item['sku']))
                        <div class="sku">SKU: {{ $item['sku'] }}</div>
                        @endif
                    </td>
                    <td style="text-align: center;" class="{{ ($item['qty_on_hand'] ?? 0) === 0 ? 'stock-zero' : 'stock-low' }}">
                        {{ $item['qty_on_hand'] ?? 0 }}
                    </td>
                    <td style="text-align: center;">
                        {{ $item['reorder_point'] ?? $item['min_stock'] ?? 'N/A' }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div style="text-align: center;">
            <a href="{{ config('app.frontend_url', 'http://localhost:5173') }}/inventory" class="action-btn">
                View Inventory →
            </a>
        </div>

        <div class="footer">
            <p>This is an automated notification from GoSevia.</p>
            <p>You received this email because low stock alerts are enabled for your organization.</p>
            <p>To manage your alert preferences, visit Settings → Notifications.</p>
        </div>
    </div>
</body>
</html>
