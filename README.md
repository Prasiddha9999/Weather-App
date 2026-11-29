# Weather App

Single-page weather lookup with city autocomplete. `index.html` is the static front end. `weather-service.php` answers `?action=suggestions&term=...` from a built-in city list and `?action=weather&city=...` by calling the OpenWeatherMap current-weather API with curl. There is no database.

Live: https://weather.regmicode.com

## Requirements

- PHP with the curl extension (no version is pinned in the repo)
- An OpenWeatherMap API key

## Local setup

1. Clone and enter the repo:
   ```bash
   git clone https://github.com/Prasiddha9999/Weather-App.git
   cd Weather-App
   ```
2. Create your `.env` and put your key in it:
   ```bash
   cp .env.example .env
   ```
3. Load the key into the shell and start PHP's built-in server:
   ```bash
   set -a; source .env; set +a
   php -S localhost:8000
   ```
4. Test the service directly:
   ```bash
   curl "http://localhost:8000/weather-service.php?action=weather&city=London"
   curl "http://localhost:8000/weather-service.php?action=suggestions&term=Lo"
   ```

`index.html` calls the live service at `https://weather.regmicode.com/weather-service.php`, not a relative path. Opening http://localhost:8000 shows the page, but its data comes from production. To point the page at your local service, change those URLs in `index.html` while you work.

PHP does not read `.env` by itself. Step 3 exports the variable into the shell that runs `php -S`.

## Environment variables

| Name | Required | Purpose |
|---|---|---|
| `OPENWEATHER_API_KEY` | Required | OpenWeatherMap API key used by `weather-service.php`. On the server it is set with `SetEnv` in `.htaccess`. |

## Deploy

Open a PR into `main`. To release, merge `main` → `production` with a merge commit. GitHub Actions deploys to the cPanel server automatically. Secrets live only in the server's `.htaccess` and are never committed.

## Contributing

Fork the repo, create a branch, and open a PR into `main`. Only the owner merges.
