# Kirim Undangan via WhatsApp — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Admin sends personalised invitation messages via WhatsApp links and tracks sent/unsent per guest.

**Architecture:** WhatsApp deep links built server-side (message text) + client-side (app/browser target). Sent state lives on `guests`; templates live in a new `wa_templates` table. Everything sits behind the existing `admin` middleware.

**Tech Stack:** Laravel 12, Blade, vanilla JS, PHPUnit (RefreshDatabase, sqlite in tests).

**Spec:** docs/superpowers/specs/2026-11-29-whatsapp-send-design.md

## Global Constraints
- Admin-only (`admin` middleware); petugas cannot reach any WA route.
- Placeholders exactly: `{nama}`, `{link}`, `{jumlah}`, `{kode}`.
- Phone normalisation: digits only; leading `0` → `62`; leading `62` kept; `8…` → `628…`; empty → null.
- Initial templates: "Pengantin", "Orang Tua Sasqia", "Orang Tua Rian".

## Review Focus
1. Guest without phone → WhatsApp opens without a number (contact picker), still marked sent.
2. Phone with spaces/dashes/`+62` → normalised correctly.
3. Deleting the last template → guest list still renders, Kirim disabled with hint to create one.
4. Petugas account hitting WA routes → redirected/forbidden.
5. Template text with `&`, newlines, emoji → link text URL-encoded correctly.

---

### Task 1: Data + WhatsApp helper
**Files:** migration `add_whatsapp_to_guests_and_templates`; `app/Models/WaTemplate.php`; `app/Support/WhatsApp.php`; `tests/Unit/WhatsAppTest.php`
**Produces:** `WhatsApp::normalizePhone(?string): ?string`, `WhatsApp::render(string $body, Guest $guest): string`; `WaTemplate` (`name`, `body`, `sort_order`), `WaTemplate::ordered()`; `Guest` casts `wa_sent_at` datetime, fillable `wa_sent_at`, `wa_sent_as`.
- [ ] Tests: `normalizePhone('0812-3456 789') === '628123456789'`, `('+62 812') === '62812'`, `('812') === '62812'`, `('') === null`; `render('Halo {nama} {link} {jumlah} {kode}')` contains name, `route('invitation.show', short_code)`, count, short code.
- [ ] Implement; migration seeds the 3 templates.
- [ ] `php artisan test` green; commit.

### Task 2: Routes + controllers
**Files:** `app/Http/Controllers/WaTemplateController.php` (index/create/store/edit/update/destroy), `GuestController@index` (filter `wa=sent|unsent`, `q`), `GuestController@markWa` (POST `admin/tamu/{guest}/wa` with `sent` bool + `template_id`) returning JSON `{sent, sent_at, sent_as}`; `DashboardController` adds `$waSent`, `$waTotal`; `tests/Feature/WhatsAppSendTest.php`.
- [ ] Tests: admin marks sent → `wa_sent_at` set + `wa_sent_as` = template name; `sent=0` clears; petugas gets redirect/403; filter `wa=unsent` hides sent guest; template CRUD store/update/delete.
- [ ] Implement; tests green; commit.

### Task 3: Views
**Files:** `resources/views/admin/guests/index.blade.php` (toolbar, WA column, row checkboxes, Kirim button with `data-text`/`data-phone`, sequential sender), `resources/views/admin/wa-templates/{index,form}.blade.php` (live preview, placeholder chips), `resources/views/admin/dashboard.blade.php` (progress card), `layouts/admin.blade.php` (nav "Template WA" for admin), CSS in `public/css/wedding.css`.
- [ ] Browser check: send opens correct URL for app/browser mode, status flips, filter works, sequential send advances, template preview updates; mobile width usable.
- [ ] Commit.
