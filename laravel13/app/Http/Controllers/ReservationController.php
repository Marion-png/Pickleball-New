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
