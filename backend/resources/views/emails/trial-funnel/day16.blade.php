@extends('emails.trial-funnel.layout')

@section('title', 'Did Something Stop You?')
@section('icon', '💬')
@section('heading', 'Did something stop you?')

@section('body')
<p>Hi {{ $userName }},</p>

<p>We noticed your trial ended but your account wasn't activated.</p>

<p>If something stopped you from upgrading, we'd really appreciate your feedback.</p>

<p><strong>Just reply to this email and let us know.</strong></p>

<p>Your input helps us improve GoSevia for business owners like you.</p>

<div class="btn-wrap">
    <a href="{{ $frontendUrl }}/settings" class="btn">Activate your account</a>
</div>
@endsection
