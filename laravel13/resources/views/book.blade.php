@extends('layout')
@section('title', 'Book a court')
@section('content')
<section class="narrow"><h1>Book a court</h1>
<form class="filters">
<select name="court" aria-label="Court">@foreach($courts as $c)<option value="{{ $c->id }}" @selected($c->id === $court->id)>{{ $c->name }}</option>@endforeach</select>
<input type="date" name="date" value="{{ $date }}" min="{{ $today }}" max="{{ $max }}" aria-label="Date">
<button class="btn">Show times</button>
</form>
@if($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('book.store') }}">
@csrf
<input type="hidden" name="court_id" value="{{ $court->id }}"><input type="hidden" name="date" value="{{ $date }}">
<h2>{{ $court->name }}, {{ $date }}</h2>
<div class="slots">
@for($h = $court->opens; $h < $court->closes; $h++)
<label><input type="checkbox" name="hours[]" value="{{ $h }}" @disabled(in_array($h, $taken) || ($date === $today && $h <= now()->hour)) @checked(in_array($h, old('hours', [])))><span>{{ $court::hour($h) }}</span></label>
@endfor
</div>
<label>Your name<input name="name" value="{{ old('name') }}" required maxlength="100"></label>
<label>Phone<input name="phone" type="tel" value="{{ old('phone') }}" required></label>
<label>Players<input name="players" type="number" min="2" max="4" value="{{ old('players', 2) }}" required></label>
<button class="btn">Send request</button>
</form></section>
@endsection
