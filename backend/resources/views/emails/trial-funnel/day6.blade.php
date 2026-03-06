@extends('emails.trial-funnel.layout')

@section('title', 'Your Business Dashboard')
@section('icon', '📊')
@section('heading', 'See how your business is performing')

@section('body')
<p>Hi {{ $userName }},</p>

<p>Your dashboard gives you a quick overview of what's happening in your business.</p>

<p>Inside GoSevia you can easily see:</p>

<ul>
    <li>Revenue summaries</li>
    <li>Inventory status</li>
    <li>Top products</li>
    <li>Top clients</li>
    <li>Low stock alerts</li>
</ul>

<p>Instead of checking multiple files, everything is in one place.</p>

<p>Take a look at your dashboard today.</p>

<div class="btn-wrap">
    <a href="{{ $frontendUrl }}/" class="btn">Open dashboard</a>
</div>
@endsection
