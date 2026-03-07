@extends('emails.trial-funnel.layout')

@section('title', 'Did Something Stop You?')
@section('icon', '💬')
@section('heading', 'Did something stop you?')

@section('body')
<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Hi {{ $userName }},</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">We noticed your trial ended but your account wasn't activated.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">If something stopped you from upgrading, we'd really appreciate your feedback.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;"><strong>Just reply to this email and let us know.</strong></p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Your input helps us improve GoSevia for business owners like you.</p>

<div style="text-align:center;margin:24px 0;">
    <a href="{{ $frontendUrl }}/settings" style="display:inline-block;background:#e8674a;color:#ffffff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:600;font-size:15px;">Activate your account →</a>
</div>
@endsection
