<article class="card">
<div class="photo" @if($court->photo) style="background-image:url('{{ asset($court->photo) }}')" @endif></div>
<div class="body"><h3>{{ $court->name }}</h3><p>{{ $court->location }}</p>
<p>{{ $court->type }}, {{ $court::hour($court->opens) }} to {{ $court::hour($court->closes) }}</p>
<a class="btn" href="{{ route('courts.show', $court) }}">View court</a></div>
</article>
