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
