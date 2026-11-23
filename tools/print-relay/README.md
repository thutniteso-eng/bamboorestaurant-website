# Bamboo LAN Auto-Print Relay (`BambooLanPrintRelay/2.0`)

Standalone PHP 8.3 CLI daemon that bridges Bamboo's cloud POS (`https://bamboorestaurant.vn`) to the restaurant's local LAN ESC/POS thermal printer (`192.168.1.199:9100`).

> Imported into Git under **AG-019** (source snapshot of the live service running on the owner's laptop at `D:\laragon\www\tastyigniter\`). Inline secrets were moved to a gitignored `config.php` (see `config.example.php`).

## What it does
1. Acquires an exclusive non-blocking file lock (`storage/logs/bamboo-printer-relay.lock`) so only one instance runs on the same machine.
2. Polls `GET /bamboo/api/v1/mobile/sync-delta?paper_width=80mm` every `1.5s` with `Authorization: Bearer <token>` and `User-Agent: BambooLanPrintRelay/2.0`.
3. For each job in `pending_print_jobs`, decodes `escpos_base64`, opens a raw TCP socket to `<printer_target>` (default `192.168.1.199:9100`, 3.5s timeout), writes the ESC/POS bytes for `copies`, and closes the socket.
4. Only after the socket write finishes, posts `POST /bamboo/api/v1/mobile/print-jobs/ack` with `job_ids` and `device_id`.

## How it is started on the owner's laptop
- **Runtime:** Laragon PHP 8.3.30 CLI (`D:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe`).
- **Auto-start at Windows logon (two triggers, deduplicated by `flock`):**
  - Startup folder shortcut: `%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\BambooPrinterRelay.lnk`
  - Registry Run key: `HKCU\Software\Microsoft\Windows\CurrentVersion\Run\BambooPrinterRelay`
  - Both execute `wscript.exe "D:\laragon\www\tastyigniter\start-printer-relay-silent.vbs"` (hidden window).
- **Desktop shortcuts:**
  - `Bat Dich Vu In Bamboo.lnk` → `start-printer-relay-silent.vbs`
  - `Dung Dich Vu In Bamboo.lnk` → `stop-printer-relay.bat`
  - `Kiem Tra May In Bamboo.lnk` → `status-printer-relay.bat`

## Configuration (`config.php` — gitignored)
Copy `config.example.php` to `config.php` (never commit `config.php`). Supported keys:

| Key | Purpose |
|---|---|
| `cloud_url` | Base URL of Bamboo POS server |
| `staff_token` | Print relay device token (`print_relay` scope in `bamboo_device_tokens` after AG-015) |
| `default_printer_ip` | Fallback LAN thermal printer IPv4 |
| `default_printer_port` | Fallback raw ESC/POS TCP port (default `9100`) |
| `poll_interval_seconds` | Seconds between `sync-delta` polls (default `1.5`) |
| `paper_width` | Paper width query parameter (`80mm` or `58mm`) |
| `device_id` | Identifier recorded in `bamboo_print_jobs.claimed_by_device` |

Environment variables (`BAMBOO_RELAY_CLOUD_URL`, `BAMBOO_RELAY_TOKEN`, `BAMBOO_RELAY_PRINTER_IP`, `BAMBOO_RELAY_PRINTER_PORT`, `BAMBOO_RELAY_POLL_INTERVAL`, `BAMBOO_RELAY_PAPER_WIDTH`, `BAMBOO_RELAY_DEVICE_ID`) are also supported as fallbacks.
