@extends('emails.trial-funnel.layout')

@section('title', 'Add Your Inventory')
@section('icon', '📦')
@section('heading', 'Start with this: add your inventory')

@section('body')
<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Hi {{ $userName }},</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">The first thing most business owners do in GoSevia is set up their inventory.</p>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Once your products are inside the system, GoSevia can help you:</p>

<ul style="margin:0 0 16px;padding-left:20px;">
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Track stock levels</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">Avoid running out unexpectedly</li>
    <li style="margin-bottom:8px;font-size:15px;color:#374151;">See which items sell the most</li>
</ul>

<p style="margin:0 0 16px;font-size:15px;color:#374151;line-height:1.7;">Adding inventory takes only a few minutes.</p>

<div style="text-align:center;margin:24px 0;">
    <a href="{{ $frontendUrl }}/inventory" style="display:inline-block;background:#e8674a;color:#ffffff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:600;font-size:15px;">Add your products →</a>
</div>
@endsection
