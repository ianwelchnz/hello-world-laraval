<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Weather</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center">
    <div class="bg-slate-800 rounded-2xl p-8 w-80 shadow-lg">
        <h1 class="text-slate-400 text-sm font-medium">Weather in</h1>
        <p class="text-2xl font-semibold mb-4">{{ $city }}</p>

        @if ($current)
            <p class="text-5xl font-bold">{{ $current['temperature_2m'] }}°C</p>
            <div class="flex gap-6 mt-4 text-slate-400 text-sm">
                <span>Humidity {{ $current['relative_humidity_2m'] }}%</span>
                <span>Wind {{ $current['wind_speed_10m'] }} km/h</span>
            </div>
        @else
            <p>Couldn't load the weather right now.</p>
        @endif

        @if ($custom)
            <div class="mt-4 pt-4 border-t border-slate-700 text-slate-400 text-sm">
                <p>Air quality (EU AQI): {{ $custom['aqi'] }}</p>
                <p>PM2.5: {{ $custom['pm2_5'] }} &middot; PM10: {{ $custom['pm10'] }}</p>
                @if ($custom['updated'])
                    <p class="text-xs text-slate-500 mt-2">Updated {{ $custom['updated'] }}</p>
                @endif
            </div>
        @endif
    </div>
</body>
</html>
