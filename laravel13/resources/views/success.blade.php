@extends('layout')
@section('title', 'Request sent')
@section('content')
<section><h1>Request sent</h1><p>{{ session('booking') }}</p><p>Status: <b>Pending</b>. The organizer still needs to confirm it.</p><a class="btn" href="{{ route('home') }}">Back home</a></section>
@endsection
