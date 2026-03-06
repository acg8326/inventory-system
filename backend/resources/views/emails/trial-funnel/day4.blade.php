@extends('emails.trial-funnel.layout')

@section('title', 'Create Your First Invoice')
@section('icon', '🧾')
@section('heading', 'Create your first invoice')

@section('body')
<p>Hi {{ $userName }},</p>

<p>Once your products and clients are added, creating invoices becomes incredibly simple.</p>

<p>With GoSevia you can:</p>

<ul>
    <li>Generate invoices quickly</li>
    <li>Keep track of payments</li>
    <li>See overdue invoices at a glance</li>
</ul>

<p>Try creating your first invoice now.</p>

<div class="btn-wrap">
    <a href="{{ $frontendUrl }}/invoices/new" class="btn">Create an invoice</a>
</div>

<p>Many users tell us this alone replaces multiple documents and spreadsheets they were using before.</p>
@endsection
