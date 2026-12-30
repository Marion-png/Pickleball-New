You are working in an empty folder. Build Pickleball, a local pickleball community website, with Laravel 13 (PHP 8.3+), MySQL, Blade and plain CSS (no Vite build needed).

Setup
1. Check `php -v` and `composer -V`, then run `composer create-project laravel/laravel .`
2. In .env set DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3306, DB_DATABASE=pickleball, DB_USERNAME=root, DB_PASSWORD= (ask me if it differs). Create that database.
3. In config/app.php set timezone to Asia/Manila.
4. Create the files below with exactly this content, replacing existing ones.
5. Run `php artisan migrate --seed` and `php artisan serve`. Test search, booking and two requests for the same slot. Fix any errors.

Then extend it one feature at a time, mobile-first and in the same green-and-white style, with feature tests:
- About (mission, vision, goals, beginner guide, photos) and Contact (validated form saved to the database, location, social links)
- Events and tournaments with details and registration
- Community (announcements, beginner games, opt-in player list) and Home testimonials, highlights, upcoming events, Join Our Community button
- Player registration, login and profiles
- Separate, protected admin area: courts, reservations (Pending, Confirmed, Cancelled), events, announcements, basic analytics
No dead links. Use labeled placeholders, never invented local details. Check 375, 430, 768, 1024 and 1440 px.

## File: database/migrations/2026_01_01_000000_create_pickleball_tables.php
```php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('courts', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('location');
            $t->string('type');
            $t->unsignedTinyInteger('opens');
            $t->unsignedTinyInteger('closes');
            $t->string('amenities')->nullable();
            $t->text('description')->nullable();
            $t->string('photo')->nullable();
            $t->string('map_url')->nullable();
            $t->timestamps();
        });
        Schema::create('reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('court_id')->constrained()->cascadeOnDelete();
            $t->date('play_date');
            $t->unsignedTinyInteger('start_hour');
            $t->unsignedTinyInteger('end_hour');
            $t->string('name', 100);
            $t->string('phone', 30);
            $t->unsignedTinyInteger('players');
            $t->enum('status', ['Pending', 'Confirmed', 'Cancelled'])->default('Pending');
            $t->timestamps();
            $t->index(['court_id', 'play_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('courts');
    }
};
```

## File: database/seeders/DatabaseSeeder.php
```php
<?php
namespace Database\Seeders;

use App\Models\Court;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['A', 'Outdoor', 6, 21, 'Lights, Restroom, Parking'], ['B', 'Indoor', 8, 20, 'Paddle rental, Water, Seating']] as [$n, $type, $opens, $closes, $amenities]) {
            Court::firstOrCreate(['name' => "Sample Court $n"], compact('type', 'opens', 'closes', 'amenities')
                + ['location' => 'Sample address, replace me', 'description' => 'Sample data.']);
        }
    }
}
```

## File: app/Models/Court.php
```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Court extends Model
{
    protected $guarded = [];

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function takenHours(string $date): array
    {
        return $this->reservations()->where('play_date', $date)->where('status', '!=', 'Cancelled')->get()
            ->flatMap(fn ($r) => range($r->start_hour, $r->end_hour - 1))->all();
    }

    public static function hour(int $h): string
    {
        return date('g A', mktime($h, 0, 0));
    }
}
```

## File: app/Models/Reservation.php
```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $guarded = [];
}
```

## File: app/Http/Controllers/CourtController.php
```php
<?php
namespace App\Http\Controllers;

use App\Models\Court;
use Illuminate\Http\Request;

class CourtController extends Controller
{
    public function home()
    {
        return view('home', ['courts' => Court::take(3)->get()]);
    }

    public function index(Request $request)
    {
        $q = $request->string('q')->trim()->value();
        $type = $request->string('type')->value();
        $courts = Court::when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%$q%")->orWhere('location', 'like', "%$q%")->orWhere('amenities', 'like', "%$q%")))
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->orderBy('name')->get();

        return view('courts.index', compact('courts', 'q', 'type'));
    }

    public function show(Court $court)
    {
        return view('courts.show', compact('court'));
    }
}
```

## File: app/Http/Controllers/ReservationController.php
```php
<?php
namespace App\Http\Controllers;

use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    public function create(Request $request)
    {
        $courts = Court::orderBy('name')->get();
        abort_if($courts->isEmpty(), 404, 'No courts are listed yet.');
        $court = $courts->firstWhere('id', (int) old('court_id', $request->query('court'))) ?? $courts->first();
        $today = today()->toDateString();
        $max = today()->addDays(60)->toDateString();
        $date = old('date', $request->query('date'));
        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < $today || $date > $max) {
            $date = $today;
        }
        $taken = $court->takenHours($date);

        return view('book', compact('courts', 'court', 'date', 'today', 'max', 'taken'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'court_id' => 'required|integer|exists:courts,id',
            'date' => 'required|date_format:Y-m-d|after_or_equal:today|before_or_equal:'.today()->addDays(60)->toDateString(),
            'hours' => 'required|array|min:1',
            'hours.*' => 'integer|between:0,23|distinct',
            'name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^[0-9+ ()-]{7,20}$/'],
            'players' => 'required|integer|between:2,4',
        ]);
        $hours = collect($data['hours'])->map(fn ($h) => (int) $h)->sort()->values();
        $start = $hours->first();
        $end = $hours->last() + 1;

        $message = DB::transaction(function () use ($data, $hours, $start, $end) {
            // Lock the court row so two requests cannot take the same slot.
            $court = Court::lockForUpdate()->findOrFail($data['court_id']);
            $past = $data['date'] === today()->toDateString() && $start <= now()->hour;
            if ($hours->count() !== $end - $start || $start < $court->opens || $end > $court->closes || $past) {
                throw ValidationException::withMessages(['hours' => 'Choose back-to-back future slots within opening hours.']);
            }
            $clash = $court->reservations()->where('play_date', $data['date'])->where('status', '!=', 'Cancelled')
                ->where('start_hour', '<', $end)->where('end_hour', '>', $start)->exists();
            if ($clash) {
                throw ValidationException::withMessages(['hours' => 'That time was just taken. Choose another slot.']);
            }
            $r = $court->reservations()->create([
                'play_date' => $data['date'], 'start_hour' => $start, 'end_hour' => $end,
                'name' => $data['name'], 'phone' => $data['phone'], 'players' => $data['players'],
            ]);

            return "Reference #{$r->id}: {$court->name}, {$data['date']}, ".Court::hour($start).' to '.Court::hour($end);
        });

        return redirect()->route('book.success')->with('booking', $message);
    }
}
```

## File: routes/web.php
```php
<?php
use App\Http\Controllers\CourtController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CourtController::class, 'home'])->name('home');
Route::get('/courts', [CourtController::class, 'index'])->name('courts.index');
Route::get('/courts/{court}', [CourtController::class, 'show'])->name('courts.show');
Route::get('/book', [ReservationController::class, 'create'])->name('book.create');
Route::post('/book', [ReservationController::class, 'store'])->middleware('throttle:10,1')->name('book.store');
Route::get('/book/success', fn () => session('booking') ? view('success') : redirect()->route('home'))->name('book.success');
```

## File: resources/views/layout.blade.php
```blade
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
```

## File: resources/views/home.blade.php
```blade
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
```

## File: resources/views/card.blade.php
```blade
<article class="card">
<div class="photo" @if($court->photo) style="background-image:url('{{ asset($court->photo) }}')" @endif></div>
<div class="body"><h3>{{ $court->name }}</h3><p>{{ $court->location }}</p>
<p>{{ $court->type }}, {{ $court::hour($court->opens) }} to {{ $court::hour($court->closes) }}</p>
<a class="btn" href="{{ route('courts.show', $court) }}">View court</a></div>
</article>
```

## File: resources/views/courts/index.blade.php
```blade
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
```

## File: resources/views/courts/show.blade.php
```blade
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
```

## File: resources/views/book.blade.php
```blade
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
```

## File: resources/views/success.blade.php
```blade
@extends('layout')
@section('title', 'Request sent')
@section('content')
<section><h1>Request sent</h1><p>{{ session('booking') }}</p><p>Status: <b>Pending</b>. The organizer still needs to confirm it.</p><a class="btn" href="{{ route('home') }}">Back home</a></section>
@endsection
```

## File: public/css/pickleball.css

```css
:root{--g:#16834A;--d:#075B35;--l:#E8F5EC;--bg:#F7FAF7;--t:#202B24;--m:#68766C}
*{box-sizing:border-box}body{margin:0;font:16px/1.6 system-ui,sans-serif;background:var(--bg);color:var(--t)}
h1,h2,h3{line-height:1.1;margin:0 0 .6em}a{color:var(--g)}
header{position:sticky;top:0;z-index:2;background:#fff;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;padding:12px 5%;box-shadow:0 2px 10px #075b3515}
.logo{font-weight:900;font-size:1.25rem;color:var(--d);text-decoration:none}
nav{display:none;width:100%}nav.open{display:grid}nav a{padding:12px 0;text-decoration:none;color:var(--t)}
.btn,.menu{display:inline-block;min-height:46px;padding:10px 22px;border:0;border-radius:99px;background:var(--g);color:#fff;font:600 1rem system-ui;text-decoration:none;cursor:pointer}
.btn:hover{background:var(--d)}.light{background:#fff;color:var(--d)}.light:hover{color:#fff}
section{padding:48px 5%}.tint{background:var(--l)}.narrow{max-width:680px;margin:auto}
/* Put your photo at public/css/hero.jpg; court lines show until then. */
.hero{min-height:75vh;display:flex;flex-direction:column;justify-content:center;align-items:flex-start;color:#fff;
background:linear-gradient(90deg,#075b35ee,#075b3577),url(hero.jpg) center/cover,linear-gradient(90deg,transparent 64%,#fff 64% 65%,transparent 65%),var(--d)}
.hero h1{font-size:clamp(3.2rem,13vw,7.5rem);font-weight:900;font-style:italic}
.hero .btn{margin:4px 0}
.grid{display:grid;gap:20px;grid-template-columns:repeat(auto-fit,minmax(min(260px,100%),1fr))}
.card{background:#fff;border-radius:18px;overflow:hidden;box-shadow:0 6px 20px #075b3514;transition:transform .2s}.card:hover{transform:translateY(-4px)}
.photo{height:160px;background:var(--g) center/cover}.body{padding:18px}.body p{margin:0 0 6px;color:var(--m)}
input,select{font:inherit;min-height:46px;padding:8px 12px;border:1px solid #bccbbf;border-radius:10px;width:100%;background:#fff}
label{display:block;margin-bottom:12px}.filters{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:24px}.filters>*{flex:1 1 160px}
.slots{display:grid;grid-template-columns:repeat(auto-fill,minmax(90px,1fr));gap:8px;margin-bottom:20px}
.slots label{margin:0;position:relative}.slots input{position:absolute;opacity:0}
.slots span{display:block;text-align:center;padding:11px;border:1px solid var(--g);border-radius:10px;background:#fff}
.slots :checked+span{background:var(--g);color:#fff}.slots :disabled+span{border-color:#ccc;color:#999;text-decoration:line-through}
.slots :focus-visible+span{outline:3px solid var(--d)}.error{background:#fdecec;color:#9b1c1c;padding:12px;border-radius:10px}
footer{background:var(--d);color:#fff;padding:32px 5%}
@media(min-width:768px){.menu{display:none}nav{display:flex;width:auto;gap:28px}}
```
