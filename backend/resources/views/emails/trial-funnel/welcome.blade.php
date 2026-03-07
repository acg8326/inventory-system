@extends('emails.trial-funnel.layout')

@section('title', 'Welcome to GoSevia')
@section('icon', '🎉')
@section('heading', 'Welcome to GoSevia')

@section('body')
<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Hi {{ $userName }},</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Welcome to GoSevia — the smarter way to run your business.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">You now have <strong>14 days</strong> to explore everything and see how GoSevia can simplify inventory, invoices, and client tracking.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">To get started, we recommend completing these 3 quick steps:</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;">
    <tr><td style="padding:10px 0;border-bottom:1px solid #f3f4f6;font-size:15px;color:#374151;">1️⃣ &nbsp; <strong>Add your first product</strong></td></tr>
    <tr><td style="padding:10px 0;border-bottom:1px solid #f3f4f6;font-size:15px;color:#374151;">2️⃣ &nbsp; <strong>Add a client</strong></td></tr>
    <tr><td style="padding:10px 0;font-size:15px;color:#374151;">3️⃣ &nbsp; <strong>Create your first invoice</strong></td></tr>
</table>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Once those are in place, the dashboard will begin showing you a clear view of how your business is running.</p>

<table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0;">
    <tr>
        <td style="background:#f0fdf4;border-left:4px solid #22c55e;border-radius:4px;padding:14px 18px;font-size:14px;color:#166534;line-height:1.7;">
            <strong style="color:#15803d;">💡 Tip:</strong><br>
            If you already have products, clients, or invoices in a spreadsheet, you can upload them quickly using the <strong>CSV import</strong> feature. Just download the template and follow the format exactly before uploading.<br><br>
            If you plan to upload past invoices, make sure that your current inventory already includes the items used in those invoices, since GoSevia will automatically deduct the quantities once the invoices are imported.
        </td>
    </tr>
</table>

<div style="text-align:center;margin:24px 0;">
    <a href="{{ $frontendUrl }}/login" style="display:inline-block;background:#e8674a;color:#ffffff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:600;font-size:15px;">Login to GoSevia →</a>
</div>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Over the next few days, we'll send a few quick tips to help you get the most out of your trial.</p>
@endsection
