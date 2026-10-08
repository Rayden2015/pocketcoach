# Pocket Coach corrections — unified UX backlog

Combines **tenant QA (batch 1)**, **second QA batch**, and **implementation status** after the navigation overhaul.

---

## Design principles (target state)

1. **One primary action per area** — related links live under **My learning**, **My coaching**, or **Account** dropdowns.
2. **No duplicate strips** — removed the tenant name/email button block from every space page.
3. **My Space = learner home** — reflection → continue → stats → enroll; no separate member catalog page.
4. **Coach console** — **Create new** + **Coach tools** dropdowns instead of 12 flat pills.
5. **LMS familiarity** — course sidebar, clear progress, completion moments (in progress).

---

## Batch 2 — itemized

| # | Feedback | Status | Notes |
|---|----------|--------|-------|
| 1 | Doesn’t feel like Coursera/Udemy | **Partial** | Phase A: sidebar, progress, completion modal, Start/Resume/Review; still missing breadcrumbs, instructor block, deeper parity |
| 2 | More resources per lesson | **Done (web)** | `lesson_resources` table; coach lesson edit + learner lesson partial |
| 3 | Simpler share-notes language | **Done (web)** | `learn/lesson.blade.php`, `lesson-studio.blade.php`; align mobile copy separately |
| 4 | Progress bar for content upload | **Done (coach lesson forms)** | XHR upload progress when saving lesson with file |
| 5 | Mark required fields | **Partial** | Create space + lesson title; extend to coach course/program forms |
| 6 | Color code when creating space | **Done** | Visual color picker + hex on create-space and extra space |
| 7 | Home login jumps to first space | **Done** | `PostAuthRedirect` → always `my-learning` for learners (coaches → `my-coaching`) |
| 8 | Calendar / upcoming | **Placeholder** | “Coming up” block on My learning; full calendar = future (bookings + announcements + program starts) |

---

## Batch 1 — navigation (implemented in this pass)

| Item | Status |
|------|--------|
| My learning dropdown (hub, My Space, Book a session) | **Done** |
| My coaching dropdown (hub, Coach console) | **Done** |
| Remove tenant banner block | **Done** |
| Rename Your space home → **My Space** | **Done** |
| Merge member catalog into My Space (`#courses-to-enroll`) | **Done** — `learn/catalog` redirects |
| Reorder: reflection → continue → stats / enroll | **Done** |
| Coach console grouped nav | **Done** |
| Explore other spaces label | **Done** |
| Coach hub: Coach console CTA vs create another space | **Done** |
| Learner booking empty state (no setup instructions) | **Done** |

---

## Still to do (recommended phases)

### Phase A — LMS polish ✅ (shipped)
- Sticky **course outline** on lesson + course pages with **progress bar** in sidebar.
- **Completion celebration** modal when the last lesson is marked complete.
- **Minutes learned** on My Space stats (API keeps legacy lesson counts for mobile).
- **Start / Resume / Review** on My learning cards and course hero.
- Coach hub + My Space coach block: **7 / 30 / 90 day** completion stats.

### Discovery & demo data ✅
- **Global search** (`/search`): published courses on public catalogs + matching space names (not limited to joined spaces). Featured browse when query is empty.
- **Home / My learning** link to Discover; shared course/space URLs unchanged.
- **`php artisan db:seed`**: Adeola, Northstar, **Kemi Wellness**, reviews, announcements, lesson resources, sample progress.

### Phase B — Content & profile ✅ (shipped)
- **Multiple lesson resources** (PDF, link, download) — coach lesson edit + learner lesson page.
- **Profile photo upload** (storage + optional URL fallback); header avatar when set.
- **Be a coach** CTA on learner profile → create extra space.
- **Coach verification uploads** (optional PDF/image + notes on profile for non-coaches).

### Phase C — Platform
- **Live Paystack checkout** on web (API exists).
- **Official PocketCoach email** (SPF/DKIM).
- **Real upcoming calendar** (bookings + scheduled reflections + announcements).
- **Captions** on video/audio (`<track>` + coach upload).
- **Certificates** (PDF + verify URL).

### Phase D — Mobile parity **(in progress)**
- **Done:** Discover search (featured + spaces + auto-join), lesson resources, course-complete dialog, share-notes copy, profile photo upload + links + “Become a coach” web handoff.
- **Still web-only:** Full coach console / lesson resource **authoring**, color picker create-space, guest browse (mobile requires login for API).
- **Optional:** Coach credential **file** upload on mobile; lesson studio upload progress bar.

### PWA + one product (recommended direction)
- **Laravel web** is the installable PWA (`public/manifest.webmanifest`) for coaches and learners who skip the store.
- **Flutter app** stays the native learner experience (offline-friendly shell, push, media studio).
- **Same API + Sanctum** — no second backend. Deep links: app opens `/{slug}/learn/...`; coaches use PWA or web for heavy authoring.
- Add a **service worker** later for offline shell + cache static assets; keep enroll/progress online-first.

---

## Key files touched (overhaul)

| Area | Files |
|------|--------|
| Header | `resources/views/layouts/app.blade.php`, `app/View/Composers/AppLayoutComposer.php` |
| My Space | `resources/views/learn/dashboard.blade.php`, `learn/partials/enroll-catalog.blade.php` |
| Coach nav | `resources/views/coach/partials/header.blade.php` |
| Login redirect | `app/Services/Auth/PostAuthRedirect.php` |
| Catalog data | `app/Services/LearnCatalogPresentationService.php` |
| Create space UX | `resources/views/partials/color-picker-field.blade.php`, `create-space.blade.php` |

---

## QA smoke after deploy

1. Log in from **home** → lands on **My learning**, not a random space.
2. **My learning** menu → **My Space** and **Book a session** work.
3. **My coaching** menu → **Coach console** for a led space.
4. No duplicate name/email block on space pages.
5. `/{slug}/learn/catalog` redirects to My Space `#courses-to-enroll`.
6. Create space: color picker updates hex; slug errors show under field.
7. Coach lesson: file upload shows progress bar.
