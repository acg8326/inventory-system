<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Payment Reminder</title>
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
            margin: 0;
            font-size: 24px;
        }
        .header.overdue h1 {
            color: #dc2626;
        }
        .header.upcoming h1 {
            color: #2563eb;
        }
        .urgency-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 10px;
        }
        .urgency-badge.overdue {
            background: #fee2e2;
            color: #dc2626;
        }
        .urgency-badge.upcoming {
            background: #dbeafe;
            color: #2563eb;
        }
        .countdown {
            text-align: center;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
        }
        .countdown.overdue {
            background: #fef2f2;
            border: 2px solid #fecaca;
        }
        .countdown.upcoming {
            background: #eff6ff;
            border: 2px solid #bfdbfe;
        }
        .countdown-number {
            font-size: 48px;
            font-weight: 700;
            line-height: 1;
        }
        .countdown.overdue .countdown-number {
            color: #dc2626;
        }
        .countdown.upcoming .countdown-number {
            color: #2563eb;
        }
        .countdown-label {
            font-size: 14px;
            color: #6b7280;
            margin-top: 5px;
        }
        .invoice-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .invoice-number {
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 15px;
        }
        .invoice-detail {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .invoice-detail:last-child {
            border-bottom: none;
        }
        .label {
            color: #6b7280;
        }
        .value {
            font-weight: 500;
            color: #1f2937;
        }
        .amount {
            font-size: 28px;
            font-weight: 700;
            text-align: center;
            margin: 20px 0;
        }
        .amount.overdue {
            color: #dc2626;
        }
        .amount.upcoming {
            color: #059669;
        }
        .action-btn {
            display: inline-block;
            color: white !important;
            text-decoration: none;
            padding: 14px 28px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 16px;
        }
        .action-btn.overdue {
            background: #dc2626;
        }
        .action-btn.upcoming {
            background: #2563eb;
        }
        .contact-info {
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }
        .contact-info h4 {
            margin: 0 0 10px 0;
            color: #374151;
        }
        .contact-item {
            color: #6b7280;
            font-size: 14px;
            margin: 5px 0;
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
        <div class="header {{ $isOverdue ? 'overdue' : 'upcoming' }}">
            <h1>
                @if($isOverdue)
                    ⚠️ Payment Overdue
                @else
                    📅 Payment Reminder
                @endif
            </h1>
            <div class="urgency-badge {{ $isOverdue ? 'overdue' : 'upcoming' }}">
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
        </div>

        <p>Dear {{ $clientName }},</p>

        @if($isOverdue)
            <p>This is a reminder that your invoice payment is now <strong>{{ $daysRemaining }} day{{ $daysRemaining > 1 ? 's' : '' }} overdue</strong>. Please arrange payment at your earliest convenience to avoid any service interruptions.</p>
        @else
            <p>This is a friendly reminder that your invoice payment is due {{ $daysRemaining === 0 ? 'today' : ($daysRemaining === 1 ? 'tomorrow' : 'in ' . $daysRemaining . ' days') }}. Please ensure payment is made by the due date.</p>
        @endif

        <div class="countdown {{ $isOverdue ? 'overdue' : 'upcoming' }}">
            <div class="countdown-number">{{ $daysRemaining }}</div>
            <div class="countdown-label">
                @if($isOverdue)
                    Day{{ $daysRemaining > 1 ? 's' : '' }} Past Due
                @else
                    Day{{ $daysRemaining > 1 ? 's' : '' }} Remaining
                @endif
            </div>
        </div>

        <div class="invoice-card">
            <div class="invoice-number">Invoice #{{ $invoiceNumber }}</div>
            
            <div class="invoice-detail">
                <span class="label">Amount Due</span>
                <span class="value">{{ $currency }} {{ $grandTotal }}</span>
            </div>
            
            @if($dueDate)
            <div class="invoice-detail">
                <span class="label">Due Date</span>
                <span class="value" style="{{ $isOverdue ? 'color: #dc2626;' : '' }}">
                    {{ \Carbon\Carbon::parse($dueDate)->format('F j, Y') }}
                </span>
            </div>
            @endif
            
            <div class="invoice-detail">
                <span class="label">From</span>
                <span class="value">{{ $orgName }}</span>
            </div>
        </div>

        <div class="amount {{ $isOverdue ? 'overdue' : 'upcoming' }}">
            {{ $currency }} {{ $grandTotal }}
        </div>

        <div style="text-align: center;">
            <a href="{{ $paymentUrl }}" class="action-btn {{ $isOverdue ? 'overdue' : 'upcoming' }}">
                @if($isOverdue)
                    Pay Now →
                @else
                    View Invoice →
                @endif
            </a>
        </div>

        @if($orgEmail || $orgPhone)
        <div class="contact-info">
            <h4>Questions about this invoice?</h4>
            @if($orgEmail)
            <div class="contact-item">📧 {{ $orgEmail }}</div>
            @endif
            @if($orgPhone)
            <div class="contact-item">📞 {{ $orgPhone }}</div>
            @endif
        </div>
        @endif

        <div class="footer">
            <p>This email was sent by {{ $orgName }} via GoSevia.</p>
            <p>If you have already made this payment, please disregard this reminder.</p>
        </div>
    </div>
</body>
</html>
