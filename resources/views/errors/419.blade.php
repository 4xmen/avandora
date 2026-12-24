@extends('errors.layout', ['code' => '419'])

@section('title', __("Page expired"))
@section('message', __("Your session timed out. Refresh the page and try again."))

@section('actions')
    <button type="button" class="err-btn err-btn--primary" onclick="location.reload()">{{ __('Try again') }}</button>
    <a class="err-btn err-btn--ghost" href="{{ url('/') }}">{{ __('Back to home') }}</a>
@endsection
