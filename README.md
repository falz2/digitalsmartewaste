# Neighbourhood Waste

Neighbourhood Waste is a Kampala-focused Smart Waste Collection Management System. It connects resident reports, bins, collection crews and fleet operations through role-based dashboards, a live service map and IoT endpoints.

## Run locally

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

The seeded demo accounts are named **KCCA Operations Administrator**, **Kampala Collection Officer** and **Central Kampala Resident**. Their existing email addresses and default passwords are unchanged; change default passwords before deploying. Re-run the user seeder to refresh demo account names without resetting existing passwords:

```powershell
php artisan db:seed --class=Database\Seeders\UserSeeder
```

Run `php artisan migrate` on an existing installation to apply later schema updates.

## How the operations features work

### Contractor scorecards

The admin dashboard and `GET /api/contractor-scorecards` show a score from 0 to 100 for each collector. The score combines assignment completion (50%), on-time performance for scheduled completed work (30%) and QR-verified completed work (20%). Unscheduled work does not count against on-time performance. The same calculation powers the dashboard and API.

### QR proof of collection

When an admin assigns a collection, the system creates a random proof URL for it. Collectors open the assignment details to display its QR code. Scanning the code opens a confirmation page; confirming records the verification time, completes the collection and empties the associated bin. The unique proof URL acts as the verification credential, so share it only with the intended collection team.

### Offline SMS and USSD reports

Residents without web access can report through an SMS gateway or USSD aggregator. The external provider should normalize the message and forward it to `POST /api/reports/offline`. The endpoint creates an ordinary pending report without requiring a user account, and records the originating phone and channel. It is rate-limited to 10 requests per minute.

Accepted report types are `full_bin`, `missed_collection`, `illegal_dumping` and `damaged_bin`; menu codes `1` through `4` map to those types in that order. Send `phone`, `channel` (`sms` or `ussd`) and `type`; optionally include `description`, `bin_code`, `latitude` and `longitude`. When only a bin code is provided, the report uses that bin's coordinates.

Example normalized gateway request:

```json
{
  "phone": "+256700000001",
  "channel": "ussd",
  "type": "3",
  "description": "Waste dumped beside the road",
  "latitude": 0.3136,
  "longitude": 32.5811
}
```

### Weather alerts and flood-risk prioritization

Configure `WEATHER_INGEST_TOKEN` in `.env`, then have a weather provider send authenticated alerts to `POST /api/weather/alerts` with that value as a bearer token. The alert needs `area_name`, `severity` (`info`, `watch`, `warning` or `severe`), `rainfall_mm`, `latitude`, `longitude` and a future `valid_until`. `radius_km` and `source` are optional.

An accepted alert calculates flood-risk scores for bins within its radius. Active risk is visible on the dashboard and map, expires with the alert, and affects collection-route planning: the planner selects the highest-risk eligible bins before choosing nearby stops. The endpoint is rate-limited to 30 requests per minute. Weather feeds are not bundled; connect a provider or gateway to forward its validated alerts.

### Illegal-dumping heatmap

Geolocated illegal-dumping reports are represented as hotspots on the service map. Administrators can retrieve their coordinates and report status from `GET /api/illegal-dumping-heatmap`; the endpoint requires an authenticated admin account. Reports without coordinates are not included.

### Informal waste picker registration

Pickers can apply at `/pickers/register` with their name, phone, service area and optional materials collected. Applications start as pending. Administrators review them at `/pickers` and can approve or suspend a registration. The public transparency portal counts approved registrations.

### Predictive fill alerts

Sensor readings update each bin's observed fill rate. The app uses that rate to estimate the fill level 24 hours ahead and flags bins expected to reach the 80% collection threshold. Forecasts appear in the bin list and details, map and operations dashboard. The prediction is a simple rate-based estimate, not a machine-learning forecast.

### Public transparency portal

The public page at `/transparency` and JSON endpoint at `GET /api/transparency` report service totals, recent completed collections, illegal-dumping counts by area and active weather alerts. Reporter phone numbers, exact report coordinates and QR proof tokens are not exposed.

### CleanKampala public pages

The public homepage, project overview and contact page are available at `/`, `/about` and `/contact`. The homepage links residents to the existing sign-in-protected report form and links everyone to the live transparency dashboard. Contact form messages are sent through the configured Laravel mailer to `CLEAN_KAMPALA_CONTACT_EMAIL` (defaults to `cleankampala@mubs.ac.ug`). Configure a production mail transport in `.env`; the local example uses the log mailer.

### Multi-language support

The language switcher supports English, Luganda and Kiswahili. Visitors' choices are saved in their session; signed-in users also have their preferred language saved to their account.

### Refined operations worklists

Bin, report, collection and fleet screens provide search and status filters that remain applied while paging. The reports list identifies SMS/USSD intake, and the fleet screen shows the latest GPS ping.

## Sensor simulator

Administrators can open the **Sensor Lab** from the dashboard. The simulator now advances bins using elapsed simulated time and an independent daily fill rate for each bin, rather than adding a random percentage on every click.

1. Set each bin's **Fill rate (% / day)**. A bin without a configured rate starts at 24% per day; the selected rate is saved when you advance time.
2. Choose **Simulated hours per step** from 0.25 to 72 hours.
3. Select **Advance time once** for one deterministic step, or **Start live mode** to apply that step every two seconds. Use **Pause** to stop automatic steps.
4. The fill indicators and 24-hour forecasts update after each step. Fractional progress is retained between steps, and fill levels stop at 100%.
5. **Set a specific bin reading** submits an absolute sensor reading. **Reset All Bins to Empty** empties active bins and clears their fractional progress without discarding their daily rates.

The simulator posts to the admin-only `POST /iot/tick` route. Physical devices can post `bin_code` and an integer `fill_level` from 0 to 100 to `POST /api/iot/update`; readings update the observed fill rate used by the forecast. Collection completion also empties the bin and clears any fractional simulator progress.

## API reference

| Endpoint | Access | Purpose |
| --- | --- | --- |
| `POST /api/iot/update` | Device endpoint | Submit an absolute bin reading (`bin_code`, `fill_level`). |
| `POST /api/reports/offline` | Public, rate-limited | Forward a normalized SMS/USSD report. |
| `POST /api/weather/alerts` | Bearer token, rate-limited | Ingest a weather alert and recalculate nearby bin risk. |
| `GET /api/transparency` | Public | Retrieve non-sensitive public service statistics. |
| `GET /api/contractor-scorecards` | Signed-in admin | Retrieve collector performance scores. |
| `GET /api/illegal-dumping-heatmap` | Signed-in admin | Retrieve coordinates for geolocated illegal-dumping reports. |
| `POST /iot/tick` | Signed-in admin, CSRF protected | Advance the simulator with `hours` and per-bin `rates` keyed by bin ID. |
| `POST /iot/reset` | Signed-in admin, CSRF protected | Empty active bins in the simulator. |

Example simulator tick body:

```json
{
  "hours": 6,
  "rates": {
    "12": 18.5,
    "13": 24
  }
}
```

Hours must be between 0.25 and 72; each daily rate must be between 0 and 100 percent. The tick response includes the hours advanced and each bin's new fill level, status, rate and forecast.

SMS/USSD and weather services are adapter-neutral: configure a provider or gateway to forward validated events to the endpoints above. No third-party credentials or vendor SDKs are bundled with the application.

## Tests

```powershell
php artisan test
```
