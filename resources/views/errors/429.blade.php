@extends('errors.layout', ['code' => '429'])

@section('title', __("Too many requests"))
@section('message', __("You've sent too many requests. Wait a moment and try again."))

@section('actions')
    <button type="button" class="err-btn err-btn--primary" onclick="location.reload()">{{ __('Try again') }}</button>
    <a class="err-btn err-btn--ghost" href="{{ url('/') }}">{{ __('Back to home') }}</a>
@endsection
