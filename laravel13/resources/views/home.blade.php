@extends('layout')
@section('title', 'Home')
@section('content')
<section class="hero"><h1>PLAY.<br>CONNECT.<br>COMPETE.</h1>
<p>Your local pickleball community, for first-timers and regulars alike.</p>
<a class="btn light" href="{{ route('courts.index') }}">Explore courts</a> <a class="btn" href="{{ route('book.create') }}">Book a court</a></section>
<section><h2>Popular courts</h2><div class="grid">@each('card', $courts, 'court')</div></section>
<section class="tint"><h2>Why play pickleball</h2><div class="grid">
<div><h3>Easy to start</h3><p>Simple rules let beginners rally on day one.</p></div>
<div><h3>Good exercise</h3><p>Stay active at a pace that suits you.</p></div>
<div><h3>Social</h3><p>Doubles play makes it easy to meet people.</p></div></div></section>
@endsection
