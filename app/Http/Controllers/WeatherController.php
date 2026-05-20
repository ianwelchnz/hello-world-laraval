<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;

class WeatherController extends Controller
{
    public function index()
    {
        $weather = Http::get('https://api.open-meteo.com/v1/forecast', [
            'latitude'  => -41.29,
            'longitude' => 174.78,
            'current'   => 'temperature_2m,relative_humidity_2m,wind_speed_10m',
        ]);

        $flask = Http::get('http://flask:5000/data');

        return view('weather', [
            'city'    => 'Wellington',
            'current' => $weather->json('current'),
            'custom'  => $flask->json(),
        ]);
    }
}
