@extends('emails.trial-funnel.layout')

@section('title', 'Your Trial Ends Soon')
@section('icon', '⏰')
@section('heading', 'Your trial ends soon')

@section('body')
<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Hi {{ $userName }},</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Your GoSevia trial ends in <strong>2 days</strong>.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">If you've already added products and created invoices, you've seen how GoSevia helps organize your business operations.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">To continue using GoSevia without interruption, you can upgrade your account anytime.</p>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0;">
    <tr>
        <td width="48%" style="border:1px solid #e5e7eb;border-radius:8px;padding:16px;text-align:center;vertical-align:top;">
            <div style="font-weight:600;font-size:16px;color:#1a1a2e;margin-bottom:4px;">Basic</div>
            <div style="font-size:22px;font-weight:700;color:#1a1a2e;">₱2,499<span style="font-size:13px;font-weight:400;color:#6b7280;">/mo</span></div>
        </td>
        <td width="4%"></td>
        <td width="48%" style="border:2px solid #e8674a;border-radius:8px;padding:16px;text-align:center;background:#fff7f5;vertical-align:top;">
            <div style="font-weight:600;font-size:16px;color:#1a1a2e;margin-bottom:4px;">Growth</div>
            <div style="font-size:22px;font-weight:700;color:#e8674a;">₱3,999<span style="font-size:13px;font-weight:400;color:#6b7280;">/mo</span></div>
        </td>
    </tr>
</table>

<div style="text-align:center;margin:24px 0;">
    <a href="{{ $frontendUrl }}/settings" style="display:inline-block;background:#e8674a;color:#ffffff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:600;font-size:15px;">Choose your plan →</a>
</div>
@endsection
