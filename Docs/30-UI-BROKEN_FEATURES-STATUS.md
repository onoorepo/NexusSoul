# UI Broken Features - Current Fixes Summary (May 12, 2026)

## Scope
This document tracks the current investigation and fixes related to:
- **Settings UI** features not working
- **Contact Profile** features not working
- Adding **Gemini Manager** to the top menu and verifying dependencies

## Completed Code Fixes
### 1) Contact Profile: update buttons (name/phone/info)
**Status:** fixed in code

#### Change
- Updated `app/Livewire/ContactProfile.php` `saveEdit()` to map Livewire field keys to DB column keys before calling `ContactHubService::updateAttribute()`.

#### Why this fix matters
The Blade triggers `startEditing('phone_number', ...)` and `startEditing('whatsapp_id', ...)`.
If the backend update path receives mismatched keys, the update becomes a no-op or writes to the wrong column.

#### Files changed
- `app/Livewire/ContactProfile.php`

## Investigation Findings (root-cause hints)
### Contact Intelligence tables exist in DB, but not in the DB name used by Laravel
The database used for runtime queries may differ:
- Laravel queries `hedra_os_db` (noted missing `contact_custom_fields` table when tested)
- The tables exist under `hkw_db` (verified via direct MySQL inspection)

This mismatch can make UI features appear “stopped” because reads/writes fail or return empty data.

## Next Steps
- Finish fixing remaining Contact Profile features:
  - custom extensions add/view
  - tone/sentiment
  - engagement mode switching
  - tabbed neural memories / rules / notes / mission logs
- Fix Settings UI action persistence.
- Add/verify Gemini Manager menu entry (top navigation) and document dependency differences.

## Testing Notes
- `php artisan test` currently fails due to the included example test expecting `/` to return HTTP 200.


