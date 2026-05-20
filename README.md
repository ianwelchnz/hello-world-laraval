# Weather Dashboard — a Laravel + Flask learning project

A small web app that shows the current weather and air quality for a city on a single card. It's built to teach the basic shape of a Laravel application and how a Laravel app talks to other services, so it's deliberately simple and heavily commented in this README rather than clever.

The app pulls from two sources:

- **Weather** comes straight from the [Open-Meteo](https://open-meteo.com) public API.
- **Air quality** comes from a small **Python Flask** service that runs alongside the Laravel app, fetches air quality data on a schedule, and hands it back when asked.

Everything runs in Docker, so you don't install PHP, Python, or any libraries on your own machine. You install Docker, run one script, and the whole thing comes up.

---

## What it looks like

A dark card showing the city name, the temperature, humidity and wind, then a divider and the air quality readings (European AQI, PM2.5, PM10) with a "last updated" time.

---

## Architecture

There are two containers that talk to each other over a private Docker network.

```
                          ┌─────────────────────────────┐
   your browser  ───────► │  Laravel app  (container)   │
   localhost:8000         │  PHP 8.4 + artisan serve    │
                          └──────────┬─────────┬────────┘
                                     │         │
                  weather (direct)   │         │  air quality
                                     ▼         ▼  (http://flask:5000)
                          ┌────────────────┐  ┌──────────────────────┐
                          │  Open-Meteo    │  │  Flask service        │
                          │  weather API   │  │  (container)          │
                          └────────────────┘  │  polls Open-Meteo     │
                                               │  air quality every    │
                                               │  30 min, caches it    │
                                               └──────────┬───────────┘
                                                          ▼
                                               ┌────────────────────┐
                                               │  Open-Meteo        │
                                               │  air quality API   │
                                               └────────────────────┘
```

The thing worth noticing: the Laravel app reaches the Flask service at `http://flask:5000`, not `localhost`. Inside a container, `localhost` means *that container itself*. Containers on the same Docker network find each other by their service name from `docker-compose.yml`, and `flask` is the name of that service.

So the dashboard treats two very different things, a public API on the internet and your own Python service, as the same kind of thing: an HTTP request that returns JSON. Only the address differs.

---

## The stack

- **Laravel 13** (PHP 8.4) — the web app: routing, the controller, and the Blade template.
- **Flask** (Python 3.12) — a small service that pulls air quality data on a timer and caches it.
- **Docker Compose** — runs both containers and connects them.
- **Tailwind CSS** (via CDN) — styling, applied with utility classes directly in the HTML. No build step.
- **Open-Meteo** — free, key-free public APIs for both weather and air quality.

---

## Project layout

The files you'll actually care about while learning:

```
weather-app/
├── routes/web.php                       # which URL runs which code
├── app/Http/Controllers/
│   └── WeatherController.php             # fetches the data, hands it to the view
├── resources/views/
│   └── weather.blade.php                 # the HTML page (Blade template)
├── flask/
│   ├── app.py                            # the Python air-quality service
│   ├── requirements.txt                  # the Python packages it needs
│   └── Dockerfile                        # how the Flask container is built
├── Dockerfile                            # how the Laravel/PHP container is built
├── docker-compose.yml                    # defines and connects both containers
├── start.sh / build.sh / stop.sh         # convenience scripts (see below)
└── .env.example                          # template for your own .env
```

Everything else is standard Laravel scaffolding you can ignore for now.

---

## Running it from a fresh clone

You need **Docker** installed and nothing else. The scripts assume a Unix-like shell (Linux, macOS, or WSL on Windows).

The clone doesn't include the installed PHP packages (`vendor/`) or the secret config file (`.env`), because those don't belong in git. So there are a few one-time setup steps before the first run.

**1. Clone and enter the project**

```bash
git clone https://github.com/ianwelchnz/hello-world-laraval.git
cd hello-world-laraval
```

**2. Create your config file from the template**

```bash
cp .env.example .env
```

The template is already set up for this app (file-based sessions, no database needed), so there's nothing to edit here.

**3. Install the PHP packages**

Your machine doesn't need PHP or Composer for this. Run Composer through a throwaway container that has them:

```bash
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" \
  -w /var/www/html \
  composer:latest \
  composer install --ignore-platform-reqs
```

This creates the `vendor/` folder. You only do this once (and again whenever `composer.json` changes).

**4. Build and start the containers**

```bash
./build.sh
```

The first run takes a few minutes while Docker downloads and builds the images.

**5. Generate the application key**

```bash
docker compose exec app php artisan key:generate
```

Laravel needs this key to run; it writes a fresh random one into your `.env`. See [About the application key](#about-the-application-key) below for what it actually does and why each copy generates its own.

**6. Open the app**

Go to **http://localhost:8000** in your browser. You should see the weather card.

To check the Flask service on its own, visit **http://localhost:5001/data**, which shows the raw JSON it produces.

---

## Understanding two of those steps

These two come up often enough to be worth explaining rather than just following.

### About the application key

Laravel uses the app key to encrypt data, and in a normal app the main thing it protects is session data and cookies. When someone visits the site, Laravel stores a session cookie in their browser, and the key is what signs and encrypts that cookie so a user (or anyone intercepting it) can't read or tamper with it. Laravel's `encrypt()` and `decrypt()` helpers use the same key.

The key lives in `.env` as `APP_KEY=`, a long random base64 string. It's a secret, like a password, so it belongs in `.env`, which is gitignored and never committed. That's why a fresh clone has a blank key and you generate one with `php artisan key:generate`. Each copy of the app gets its own; they aren't meant to match across machines, the same way two people don't share one password.

This app needs the key even though it stores no user data, because its pages run through Laravel's `web` middleware, which starts a session on every request. A blank key gives you the error "No application encryption key has been specified."

### When do I need to run Composer install (step 3)?

`vendor/` is the folder of installed PHP libraries. It sits at the **root of the project**, alongside `composer.json` and `routes/`, not inside the `app/` folder. (The `app/` folder is your own code; `vendor/` is everyone else's. Easy to mix up because of the name.) It's gitignored, so it never comes down with a clone.

Run step 3 when:

- **You've just cloned the project.** There's no `vendor/` yet, so the app has no libraries to run. Required.
- **`composer.json` or `composer.lock` changed**, for example after a `git pull` that updated dependencies, or after adding a package. Re-running brings `vendor/` back in line with what the project now expects. (Same idea as rebuilding the image after editing `requirements.txt`: dependencies only change when you tell them to.)

Skip it the rest of the time. If you're returning to a project you already set up, `vendor/` is still on disk, so go straight to `./start.sh`.

Because `vendor/` lives inside each project folder, a second clone into a different directory is its own island and needs its own install:

```bash
git clone https://github.com/ianwelchnz/hello-world-laraval.git weather-app-2
cd weather-app-2
# run step 3 again here
```

It's quicker the second time, though. Composer keeps a download cache in your home directory, so the new install mostly copies packages from there rather than re-downloading them. And if you just want a working second copy on the same machine rather than a clean checkout, copying the whole folder (which includes `vendor/`) skips the install entirely:

```bash
cp -r weather-app weather-app-2
```

Running `composer install` when it isn't needed is harmless: if `vendor/` already matches the lock file, Composer finds nothing to do and finishes almost instantly. So when in doubt, run it.

---

## The everyday workflow

Once it's set up, day-to-day use is just the scripts:

- `./start.sh` — start the containers (use this most of the time).
- `./build.sh` — rebuild the images, then start. Use this after changing a `Dockerfile`, `composer.json`, or `flask/requirements.txt`.
- `./stop.sh` — shut everything down.

The scripts automatically detect your user ID and pass it to Docker, so files created inside the containers belong to you and not to `root`. That's what the `HOST_UID`/`HOST_GID` bits in `docker-compose.yml` are for. You don't need to think about it; just use the scripts.

### When do I need to rebuild?

A simple rule, and it's the same for both containers:

- **Code changes are live.** Editing `routes/web.php`, the controller, the Blade view, or `flask/app.py` takes effect immediately, because your project folder is shared into the containers as a volume. Just save and reload the browser.
- **Dependency changes need a rebuild.** Adding a PHP package (`composer.json`) or a Python package (`flask/requirements.txt`), or editing a `Dockerfile`, means running `./build.sh`, because those are installed when the image is built, not while it runs.

One exception: the Flask service runs a background timer, so its auto-reload is turned off. After editing `flask/app.py`, restart just that container to pick up the change:

```bash
docker compose restart flask
```

To watch the Flask service do its periodic pulls, tail its logs:

```bash
docker compose logs -f flask
```

(Ctrl+C stops watching; it doesn't stop the container.)

---

## How the pieces fit together

This is the core Laravel shape, and it's worth understanding because almost every page you build follows it.

**The route** (`routes/web.php`) maps a URL to some code:

```php
Route::get('/', [WeatherController::class, 'index']);
```

"When someone visits `/`, run the `index` method on `WeatherController`." The route holds no logic itself; it just points.

**The controller** (`WeatherController.php`) does the work. It calls the weather API directly, calls the Flask service for air quality, and passes both to the view:

```php
$weather = Http::get('https://api.open-meteo.com/v1/forecast', [...]);
$flask   = Http::get('http://flask:5000/data');

return view('weather', [
    'city'    => 'Wellington',
    'current' => $weather->json('current'),
    'custom'  => $flask->successful() ? $flask->json() : null,
]);
```

`Http::get(...)` sends a request and returns the response. `->json(...)` turns the JSON reply into data you can use. The Flask call is guarded with `successful()` so that if the Flask service is down, the page still loads, just without the air quality section.

**The view** (`weather.blade.php`) is the HTML, with the data slotted in using Blade. `{{ $city }}` prints a value, and `@if (...) ... @endif` shows or hides a block:

```blade
<h1>Weather in</h1>
<p>{{ $city }}</p>

@if ($current)
    <p>{{ $current['temperature_2m'] }}°C</p>
@endif
```

So the flow is: route directs the request, controller fetches and prepares the data, view renders it as HTML. That separation is the pattern to internalise.

### The Flask side

`flask/app.py` does three things: it fetches air quality from Open-Meteo, it does so on a 30-minute timer using a background scheduler (plus once at startup), and it serves the most recent result instantly from memory when the dashboard asks. Pulling on a schedule means the external API gets called once every 30 minutes regardless of how often the dashboard is viewed, instead of once per page load.

The 30-minute interval is deliberate: the air quality data only updates a couple of times a day, so polling faster would just fetch the same numbers. Match how often you pull to how often the source actually changes.

---

## How it was built, in order

If you want to retrace the construction, this was roughly the path:

1. Scaffold a fresh Laravel project using Composer (run through a container, no host install).
2. Write a minimal `Dockerfile` for PHP 8.4 and add the one extension Laravel was missing (`mbstring`).
3. Write `docker-compose.yml` to run the app with `artisan serve`, mapping container port 8080 to `localhost:8000`.
4. Replace the home route to return plain text, then to fetch a single weather value, proving the chain works end to end.
5. Move the logic into a controller and render it through a Blade view.
6. Add styling with Tailwind via a CDN script tag (no build step).
7. Add a second container for a Python Flask service, on the same Docker network.
8. Have the dashboard call the Flask service by its service name (`http://flask:5000`).
9. Make the Flask service fetch air quality from Open-Meteo, reshaping the response into a clean result.
10. Change the Flask service to pull on a schedule and cache the result, so it isn't called once per page view.

Each step was small and testable on its own. That's a good habit to copy: get one thing working and confirm it before adding the next.

---

## Ideas for adapting it

Some starting points, roughly easy to harder:

- **Change the city.** The coordinates are hardcoded in both `WeatherController.php` and `flask/app.py`. Try a different location.
- **Show more weather fields.** Open-Meteo returns far more than temperature, humidity and wind. Add another `current` variable in the controller and display it in the Blade view.
- **Let the user choose a city.** Add a text box and read the input in the controller (look up Laravel's `Request` object). This introduces handling user input.
- **Add a second route and page.** For example, a `/forecast` route showing the next few days rather than just now.
- **Point Flask at a different API.** The Flask service can fetch anything. Swap air quality for a different public API, or have it combine two and return a merged result. This is where the value of a middle service shows.
- **Store the cached data somewhere persistent.** Right now the Flask cache lives in memory and resets when the container restarts. Adding a small database or Redis would make it survive restarts. This is a bigger step.

---

## Notes and known limits

- **Tailwind via CDN is for development only.** It ships a large stylesheet because it can't strip unused classes. For a real deployment you'd add a build step with Node and Vite.
- **The Flask cache is in memory.** It resets on container restart (and refills within a second from the startup fetch). It also wouldn't be shared if you ran more than one Flask container.
- **Open-Meteo is free for non-commercial use** and asks for attribution if you publish the app. A small "Weather data by Open-Meteo.com" credit with a link covers it.
- **This setup is for learning and local development**, not production. Production would involve a proper web server instead of `artisan serve`, a real database, secrets management, and a smaller production image.
