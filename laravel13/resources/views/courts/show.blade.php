@extends('layout')
@section('title', $court->name)
@section('content')
<section><h1>{{ $court->name }}</h1><p>{{ $court->location }}</p><p>{{ $court->description }}</p>
<p><b>Hours:</b> {{ $court::hour($court->opens) }} to {{ $court::hour($court->closes) }}</p>
<p><b>Amenities:</b> {{ $court->amenities }}</p>
<a class="btn" href="{{ route('book.create', ['court' => $court->id]) }}">Check availability</a>
<a href="{{ $court->map_url ?: 'https://www.google.com/maps/search/?api=1&query='.urlencode($court->location) }}" target="_blank" rel="noopener">Open in Maps</a>
</section>
@endsection
