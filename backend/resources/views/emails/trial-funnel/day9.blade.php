@extends('emails.trial-funnel.layout')

@section('title', 'Avoid Inventory Mistakes')
@section('icon', '💡')
@section('heading', 'Avoid these common inventory mistakes')

@section('body')
<p>Hi {{ $userName }},</p>

<p>Many small businesses struggle with inventory for one simple reason:</p>

<p><strong>It's often managed across multiple spreadsheets and notebooks.</strong></p>

<p>This can lead to:</p>

<ul>
    <li>Stockouts</li>
    <li>Overstocking</li>
    <li>Missing invoices</li>
    <li>Unclear sales data</li>
</ul>

<p>GoSevia solves this by keeping inventory, invoices, and client records connected in one system.</p>

<p>If you haven't yet, try:</p>

<div class="highlight-box">
    <p>✔ Setting low-stock threshold alerts</p>
    <p>✔ Reviewing your inventory report</p>
</div>

<div class="btn-wrap">
    <a href="{{ $frontendUrl }}/inventory" class="btn">Review inventory</a>
</div>
@endsection
