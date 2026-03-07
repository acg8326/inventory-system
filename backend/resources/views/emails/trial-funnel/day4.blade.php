@extends('emails.trial-funnel.layout')

@section('title', 'Create Your First Invoice')
@section('icon', '🧾')
@section('heading', 'Create your first invoice')

@section('body')
<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Hi {{ $userName }},</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Once your products and clients are added, creating invoices becomes incredibly simple.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">With GoSevia you can:</p>

<ul style="margin:0 0 16px;padding-left:20px;">
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Generate invoices quickly</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Keep track of payments</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">See overdue invoices at a glance</li>
</ul>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Try creating your first invoice now.</p>

<div style="text-align:center;margin:24px 0;">
    <a href="{{ $frontendUrl }}/invoices/new" style="display:inline-block;background:#e8674a;color:#ffffff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:600;font-size:15px;">Create an invoice →</a>
</div>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Many users tell us this alone replaces multiple documents and spreadsheets they were using before.</p>
@endsection
