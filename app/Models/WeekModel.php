<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class WeekModel extends Model
{
    protected $table = 'weeks';

    protected $fillable = ['name', 'fullcalender_day', 'sort_order'];

    public static function getRecord(): Collection
    {
        return self::orderBy('sort_order')->orderBy('id')->get();
    }

    public static function getWeekUsingName(string $name): ?self
    {
        return self::where('name', $name)->first();
    }
}
