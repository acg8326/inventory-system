@extends('emails.trial-funnel.layout')

@section('title', 'Your Business Dashboard')
@section('icon', '📊')
@section('heading', 'See how your business is performing')

@section('body')
<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Hi {{ $userName }},</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Your dashboard gives you a quick overview of what's happening in your business.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Inside GoSevia you can easily see:</p>

<ul style="margin:0 0 16px;padding-left:20px;">
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Revenue summaries</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Inventory status</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Top products</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Top clients</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Low stock alerts</li>
</ul>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Instead of checking multiple files, everything is in one place.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Take a look at your dashboard today.</p>

<div style="text-align:center;margin:24px 0;">
    <a href="{{ $frontendUrl }}/" style="display:inline-block;background:#e8674a;color:#ffffff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:600;font-size:15px;">Open dashboard →</a>
</div>
@endsection
