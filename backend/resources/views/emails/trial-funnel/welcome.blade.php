@extends('emails.trial-funnel.layout')

@section('title', 'Welcome to GoSevia')
@section('icon', '🎉')
@section('heading', 'Welcome to GoSevia')

@section('body')
<p>Hi {{ $userName }},</p>

<p>Welcome to GoSevia — the smarter way to run your business.</p>

<p>You now have <strong>14 days</strong> to explore everything and see how GoSevia can simplify inventory, invoices, and client tracking.</p>

<p>To get started, we recommend completing these 3 quick steps:</p>

<ol class="steps-list">
    <li>1️⃣ &nbsp; <strong>Add your first product</strong></li>
    <li>2️⃣ &nbsp; <strong>Add a client</strong></li>
    <li>3️⃣ &nbsp; <strong>Create your first invoice</strong></li>
</ol>

<p>Once those are in place, the dashboard will begin showing you a clear view of how your business is running.</p>

<div class="tip-box">
    <strong>💡 Tip:</strong><br>
    If you already have products, clients, or invoices in a spreadsheet, you can upload them quickly using the <strong>CSV import</strong> feature. Just download the template and follow the format exactly before uploading.<br><br>
    If you plan to upload past invoices, make sure that your current inventory already includes the items used in those invoices, since GoSevia will automatically deduct the quantities once the invoices are imported.
</div>

<div class="btn-wrap">
    <a href="{{ $frontendUrl }}/login" class="btn">Login to GoSevia</a>
</div>

<p>Over the next few days, we'll send a few quick tips to help you get the most out of your trial.</p>
@endsection
