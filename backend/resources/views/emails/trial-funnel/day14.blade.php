@extends('emails.trial-funnel.layout')

@section('title', 'Last Day of Your Trial')
@section('icon', '🔔')
@section('heading', 'Last day of your GoSevia trial')

@section('body')
<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Hi {{ $userName }},</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Today is the <strong>last day</strong> of your free trial.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">If GoSevia has helped simplify your inventory and invoicing, you can continue using it by activating your subscription.</p>

<div style="text-align:center;margin:24px 0;">
    <a href="{{ $frontendUrl }}/settings" style="display:inline-block;background:#e8674a;color:#ffffff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:600;font-size:15px;">Activate your account →</a>
</div>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">If you have any questions, feel free to reply to this email.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Thank you for trying GoSevia.</p>
@endsection
