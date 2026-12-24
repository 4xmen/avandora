@extends('errors.layout', ['code' => '503'])

@section('title', __("Down for maintenance"))
@section('message', __("We're making a few improvements. Check back shortly."))

@section('actions')
    <button type="button" class="err-btn err-btn--primary" onclick="location.reload()">{{ __('Try again') }}</button>
@endsection
