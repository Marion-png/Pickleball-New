@extends('layout')
@section('title', 'Courts')
@section('content')
<section><h1>Find a court</h1>
<form class="filters">
<input name="q" value="{{ $q }}" placeholder="Name, place or amenity" aria-label="Search">
<select name="type" aria-label="Court type"><option value="">All types</option>
@foreach(['Indoor', 'Outdoor'] as $t)<option @selected($t === $type)>{{ $t }}</option>@endforeach
</select>
<button class="btn">Search</button>
</form>
<div class="grid">@each('card', $courts, 'court')</div>
@if($courts->isEmpty())<p>No courts match. <a href="{{ route('courts.index') }}">Clear the search</a>.</p>@endif
</section>
@endsection
