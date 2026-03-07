@extends('emails.trial-funnel.layout')

@section('title', 'Avoid Inventory Mistakes')
@section('icon', '💡')
@section('heading', 'Avoid these common inventory mistakes')

@section('body')
<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Hi {{ $userName }},</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Many small businesses struggle with inventory for one simple reason:</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;"><strong>It's often managed across multiple spreadsheets and notebooks.</strong></p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">This can lead to:</p>

<ul style="margin:0 0 16px;padding-left:20px;">
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Stockouts</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Overstocking</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Missing invoices</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Unclear sales data</li>
</ul>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">GoSevia solves this by keeping inventory, invoices, and client records connected in one system.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">If you haven't yet, try:</p>

<table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0;width:100%;">
    <tr>
        <td style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:18px 20px;font-size:15px;color:#374151;line-height:1.7;">
            ✔ Setting low-stock threshold alerts<br>
            ✔ Reviewing your inventory report
        </td>
    </tr>
</table>

<div style="text-align:center;margin:24px 0;">
    <a href="{{ $frontendUrl }}/inventory" style="display:inline-block;background:#e8674a;color:#ffffff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:600;font-size:15px;">Review inventory →</a>
</div>
@endsection
