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
