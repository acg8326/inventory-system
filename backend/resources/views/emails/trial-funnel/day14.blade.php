@extends('emails.trial-funnel.layout')

@section('title', 'Last Day of Your Trial')
@section('icon', '🔔')
@section('heading', 'Last day of your GoSevia trial')

@section('body')
<p>Hi {{ $userName }},</p>

<p>Today is the <strong>last day</strong> of your free trial.</p>

<p>If GoSevia has helped simplify your inventory and invoicing, you can continue using it by activating your subscription.</p>

<div class="btn-wrap">
    <a href="{{ $frontendUrl }}/settings" class="btn">Activate your account</a>
</div>

<p>If you have any questions, feel free to reply to this email.</p>

<p>Thank you for trying GoSevia.</p>
@endsection
