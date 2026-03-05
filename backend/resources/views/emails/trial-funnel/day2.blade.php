@extends('emails.trial-funnel.layout')

@section('title', 'Add Your Inventory')
@section('icon', '📦')
@section('heading', 'Start with this: add your inventory')

@section('body')
<p>Hi {{ $userName }},</p>

<p>The first thing most business owners do in GoSevia is set up their inventory.</p>

<p>Once your products are inside the system, GoSevia can help you:</p>

<ul>
    <li>Track stock levels</li>
    <li>Avoid running out unexpectedly</li>
    <li>See which items sell the most</li>
</ul>

<p>Adding inventory takes only a few minutes.</p>

<div class="btn-wrap">
    <a href="{{ $frontendUrl }}/inventory" class="btn">Add your products</a>
</div>
@endsection
