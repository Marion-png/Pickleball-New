<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') | Pickleball Hub</title>
<link rel="stylesheet" href="{{ asset('css/pickleball.css') }}">
</head>
<body>
<header>
<a class="logo" href="{{ route('home') }}">Pickleball Hub</a>
<button class="menu" aria-expanded="false" aria-controls="nav">Menu</button>
<nav id="nav"><a href="{{ route('home') }}">Home</a><a href="{{ route('courts.index') }}">Courts</a><a href="{{ route('book.create') }}">Book a court</a></nav>
</header>
<main>@yield('content')</main>
<footer><strong>Pickleball Hub</strong><p>Contact: [your email], [your phone], [social media links]</p></footer>
<script>const b=document.querySelector('.menu');b.onclick=()=>b.setAttribute('aria-expanded',document.getElementById('nav').classList.toggle('open'));</script>
</body>
</html>
