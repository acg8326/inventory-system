@extends('emails.trial-funnel.layout')

@section('title', 'Your Trial Ends Soon')
@section('icon', '⏰')
@section('heading', 'Your trial ends soon')

@section('body')
<p>Hi {{ $userName }},</p>

<p>Your GoSevia trial ends in <strong>2 days</strong>.</p>

<p>If you've already added products and created invoices, you've seen how GoSevia helps organize your business operations.</p>

<p>To continue using GoSevia without interruption, you can upgrade your account anytime.</p>

<div class="plans-grid">
    <div class="plan-box">
        <div class="plan-name">Basic</div>
        <div class="plan-price">₱2,499<span>/mo</span></div>
    </div>
    <div class="plan-box highlight">
        <div class="plan-name">Growth</div>
        <div class="plan-price">₱3,999<span>/mo</span></div>
    </div>
</div>

<div class="btn-wrap">
    <a href="{{ $frontendUrl }}/settings" class="btn">Choose your plan</a>
</div>
@endsection
