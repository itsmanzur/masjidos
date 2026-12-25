=== MasjidOS — Mosque Management Plugin for WordPress ===
Contributors: itsmanzur, readscope
Tags: prayer times, mosque, islamic calendar, duas, quran
Requires at least: 6.2
Tested up to: 7.2
Stable tag: 1.8.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Mosque management for WordPress: prayer times, Jumuah & Minbar, Duas, Quran, Islamic calendar, TV display, events, and notices.

== Description ==

**MasjidOS** is the all-in-one mosque management plugin for WordPress.

https://www.youtube.com/watch?v=88we3Oal4iY

It helps mosque committees, imams, and volunteers publish accurate prayer times, Friday (Jumuah) information, notices, events, and Islamic learning content — without coding and without depending on an external prayer API by default.

Activate MasjidOS, follow the **Welcome** guide, set your location once, then paste a shortcode (or use a Gutenberg block). Visitors see live prayer times; your lobby TV can open a fullscreen board; your website stays yours.

**Who it is for**

* Local mosques and Islamic centers that need a reliable public prayer timetable
* Committees that publish Friday khatib, topic, and notices every week
* Volunteers who want Bangla, English, or Arabic admin screens without hiring a developer
* Mosques that want a simple TV / lobby display URL for a dedicated screen

**Why mosques choose MasjidOS**

* **Local-first prayer times** — calculated on your server from coordinates, timezone, and method (optional Aladhan API if you prefer)
* **Welcome + Docs for ordinary users** — first-run Welcome screen, Features previews, and plain-language Docs so non-technical admins can succeed
* **Admin UI language** — switch MasjidOS menus between English, Bangla, and Arabic (visitor content is never auto-translated)
* **Public widgets in en / bn / ar** — shortcode `language` attribute, or follow your admin language default
* **No telemetry** — no MasjidOS analytics, ads, or forced cloud lock-in

---

= Multilingual (built-in) =

MasjidOS ships with **three** built-in languages for the admin UI and public widgets:

* **English** (`en`) — default source language
* **Bangla / Bengali** (`bn`, Bangladesh pack `bn_BD`) — full translation pack
* **Arabic** (`ar`) — built-in pack with RTL support

Switch the MasjidOS admin language from the top-bar dropdown (or Settings → Profile). For public pages, use the shortcode `language="en|bn|ar"` attribute, or omit it to follow the admin default. Your own content (article titles, notices, khutbah topics, khatib names) is never auto-translated.

The plugin is also translation-ready (`.pot` included) for community contributions of additional locales.

---

= 🕌 Prayer Times & Monthly Timetable =

* Offline calculation with major methods (Karachi, ISNA, MWL, Egypt, Makkah, Tehran, Kuwait, Qatar, Singapore, and more)
* Hanafi or standard Asr; per-prayer minute adjustments to match your printed board
* Iqamah (Jamaat) times, Qibla direction, Hijri date with moon-sighting offset
* Monthly timetable with navigation, print-friendly view, and compact designs
* Shortcodes and Gutenberg **Prayer Times** block, including the **Prayer Tiles** design with a countdown to the next jamaat

**Use case:** Publish `[masjidos_prayer_times]` on the homepage and `[masjidos_monthly_prayer_times]` on a dedicated timetable page. Adjust +2 minutes on Maghrib if your committee board differs.

= 🕋 Jumuah, Minbar & Friday Tools =

* Jumuah sessions (first / second), khatib profile (name, photo, bio), topic, language tag, and notice pill
* **Minbar** admin: Overview, Schedule, Planner, Archive, Sermon Builder, and References
* Public widgets: this week's khatib, upcoming khutbahs, searchable archive, and compact search
* Audio / PDF links when you add them to archive entries

**Use case:** Update Friday's khatib in Minbar → Schedule, then show `[masjidos_khatib_this_week]` under your Jumuah widget.

= 📺 TV Display (Mosque Screen) =

* Fullscreen board at `/masjidos-display/`
* Live times, next-prayer countdown, Hijri date, notices, and mosque branding
* Themes, layouts, font size, and logo via Settings → TV Display
* Self-hosted fonts (no Google Fonts request at runtime)

**Use case:** Bookmark the TV URL on a lobby Chromebox or smart TV browser and leave it on all day.

= 📢 Notices, Events & Community =

* Scheduled announcements: list, cards, ticker, banner, and popup designs
* Events with dates, location, images, remaining-days badges, and iCal download
* Islamic calendar with Hijri overlay, highlighted dates, and event markers

= 🤲 Duas, Quran, Hadith & Articles =

* Duas & Azkar with categories, counters, share buttons, and optional custom Duas Library
* Quran verse of the day, Hadith of the day, 99 Names of Allah, and Audio Quran player
* **Islamic Articles** — title, content, featured image, categories, plus language, author, translator, source, takeaway, external URL, and audio fields
* List articles on any page with `[masjidos_articles]`

**Use case:** Publish a Bangla article in Articles → Add New, then show `[masjidos_articles language="bn"]` on an Education page.

= 🎨 Ready-Made Pages for Gutenberg and Elementor =

* **Template library** — press the Templates button in the block editor or Elementor, choose a design, color and language (Bangla, English or Arabic), and insert it
* Free designs: Noor, Mahalla, Jumuah & Khutbah, and a Prayer Times section
* Designs are added as normal blocks or Elementor widgets, so every text, picture and color stays editable
* **Styles** for every MasjidOS block and widget: colors, font, size, spacing, border, shadow and visibility
* Edit Iqamah times, Jumuah, notices, events and khutbahs right next to the widget that shows them

**Use case:** Create a page, press Templates, insert Noor, and replace the text with your masjid's own.

= ⚙️ Administration That Feels Friendly =

* Dedicated MasjidOS dashboard (not buried in Settings alone)
* **Welcome** first-run experience with live prayer preview and three clear paths
* **Features** — browse widgets, tweak options, copy shortcodes, open previews
* **Docs** — beginner checklist, paste guides, generators, and attribute reference
* Roles: Imam and Muazzin with capability-based access
* REST API under `masjidos/v1`
* Multisite-aware uninstall

---

**Quick start (about 5 minutes)**

1. Activate MasjidOS and open the Welcome screen (or MasjidOS → Welcome).
2. Choose admin language from the top bar if you prefer Bangla or Arabic menus.
3. Open Prayer Settings: timezone, coordinates, calculation method → Save.
4. Open Features → Prayer Times → Copy shortcode → paste on a page.
5. Optional: open `/masjidos-display/` for the mosque TV.

Need deeper help later? MasjidOS → Docs. Prefer clicking options over memorizing attributes? Use Features or the Docs Generators tab.

== Installation ==

1. Upload the `masjidos` folder to `/wp-content/plugins/`, or install via **Plugins → Add New → Upload Plugin**.
2. Activate **MasjidOS**.
3. Follow the **Welcome** guide, or go to **MasjidOS → Settings** and set timezone, latitude, longitude, calculation method, and Asr method.
4. Paste a shortcode on any page, or add a MasjidOS block in the block editor.

**Most-used shortcodes**

`[masjidos_prayer_times]`
`[masjidos_prayer_times design="compact" language="bn"]`
`[masjidos_monthly_prayer_times]`
`[masjidos_jumuah]`
`[masjidos_khatib_this_week]`
`[masjidos_upcoming_khutbah]`
`[masjidos_khutbah_archive]`
`[masjidos_khutbah_search]`
`[masjidos_islamic_calendar]`
`[masjidos_duas_azkar]`
`[masjidos_announcements design="ticker"]`
`[masjidos_events]`
`[masjidos_articles]`
`[masjidos_quran_verse]`
`[masjidos_hadith]`
`[masjidos_allah_names]`
`[masjidos_audio_quran]`

**Mosque TV URL:** `/masjidos-display/`

Full attribute lists, paste locations (Page, Elementor, widgets), and generators: **MasjidOS → Docs** and **MasjidOS → Features**.

== External Services ==

MasjidOS connects to third-party services only in specific, optional situations:

= Aladhan Prayer Times API =

When prayer source is set to Aladhan / Auto API in Settings, monthly timetables are fetched from api.aladhan.com (city, country, method, and Asr school sent as query parameters). Default remains local offline calculation.
Service: https://aladhan.com | Privacy: https://aladhan.com/privacy

= Quranic Audio (Audio Quran Widget) =

The Audio Quran widget streams Surah recitation files from download.quranicaudio.com directly in the visitor's browser. No visitor data is uploaded from your server to that service.
Service: https://quranicaudio.com

TV Display and admin UI use self-hosted fonts (SIL Open Font License): Outfit, Cairo, Noto Sans Bengali, Plus Jakarta Sans, Hind Siliguri, Amiri, and Readex Pro. They do not call Google Fonts at runtime.

== Frequently Asked Questions ==

= I am not technical. Can I still set this up? =

Yes. After activation, the Welcome screen shows a live preview and three clear paths: set prayer times, put a widget on the website, or open the TV board. Features lets you copy shortcodes without memorizing attributes. Docs includes a beginner checklist in plain language.

= Does MasjidOS require an external prayer API? =

No, by default. Prayer times are calculated locally on your server from your coordinates and settings. You may optionally enable Aladhan / Auto API in Settings if you prefer cloud-sourced timetables.

= How do I switch the admin language to Bangla or Arabic? =

Use the language dropdown at the top of any MasjidOS screen, or set it under Settings → Profile. This changes MasjidOS menus and Docs labels only. Article titles, notices, and khutbah topics stay exactly as you typed them.

= What is the difference between admin language and widget language? =

Admin language controls the MasjidOS dashboard. Public widget language controls visitor-facing labels via `language="bn"` (or `en` / `ar`), or follows the admin default when you omit the attribute. Jumuah "khutbah language" is a public label for the sermon (for example "Bangla"), not the UI language.

= How do I match our printed mosque timetable? =

Use Settings → Adjustments to add or subtract minutes per prayer. Wrong timezone is the most common cause — use your real city timezone (for Bangladesh, typically Asia/Dhaka), not UTC.

= How do I show this Friday's khatib on the website? =

Add the khatib and date under Minbar → Schedule, then place `[masjidos_khatib_this_week]` on your Jumuah or homepage. For past sermons, use `[masjidos_khutbah_archive]` and optionally `[masjidos_khutbah_search]`.

= How do I publish Islamic articles? =

Go to Articles → Add New under MasjidOS. Add title, content, featured image, and category. Fill Article Details (language, author, source, takeaway, optional audio). Publish, then use `[masjidos_articles]` on any page.

= How do I open the TV display? =

Visit `/masjidos-display/` on your site. Configure theme, logo, font size, and notice rotation under Settings → TV Display.

= Why is my announcement not showing? =

It must be published; start time must have arrived; end time must be empty or still in the future. Scheduling uses the MasjidOS timezone.

= Does MasjidOS include Gutenberg blocks? =

Yes. Search for "MasjidOS" in the block editor to find the Prayer Times block, Islamic Calendar block, and other registered MasjidOS blocks.

= Can I show prayer times on a mosque TV or lobby screen with WordPress? =

Yes. MasjidOS has a fullscreen board at `/masjidos-display/` with live prayer times, a next-prayer countdown, the Hijri date, notices and your mosque branding. Open that URL in the browser of a smart TV or a small PC connected to a screen and leave it running. Theme, layout, font size and logo are set under Settings → TV Display, and the board uses self-hosted fonts.

= Which prayer time calculation methods does MasjidOS support? =

It calculates times on your own server and includes major methods such as Karachi, ISNA, MWL, Egypt, Makkah, Tehran, Kuwait, Qatar and Singapore, with a Hanafi or standard Asr choice. Pick the method your local authority follows, then use the per-prayer minute adjustments to match your printed timetable.

= Does MasjidOS show iqamah (jamaat) times and a printable monthly timetable? =

Yes. You can set iqamah times, and the monthly timetable has navigation and a print-friendly view. Place the `[masjidos_monthly_prayer_times]` shortcode on a timetable page.

= Does MasjidOS work for mosques in Bangladesh? =

Yes. Admin screens and public widgets are available in Bangla, English and Arabic, and the timezone setting accepts your real city timezone, for example Asia/Dhaka. Please confirm your prayer times with your local religious authority before publishing.

= Is there a free / Pro difference? =

The free plugin includes the full mosque toolkit described here. Some design presets are documented as Pro placeholders and render only when a Pro add-on is active. All free designs always work from this plugin alone.

= What is removed on uninstall? =

Settings, custom roles (Imam, Muazzin), prayer caches, and MasjidOS custom database tables (announcements, events, khutbah archive, khatib profiles, schedules). WordPress post content such as custom Duas and Islamic Articles follows normal WordPress behavior. Back up first if you need to keep that data.

= Is multisite supported? =

Yes. Uninstall runs per site across the entire network.

== Privacy ==

MasjidOS does not ship analytics, telemetry, advertising, or automatic calls to a MasjidOS-owned service. See the External Services section above for optional third-party services.

Public widgets display only what an administrator has explicitly configured: prayer settings, khatib profiles, notices, events, articles, and related content.

== Screenshots ==

1. Welcome — first-run guide with live prayer preview (Madani Masjid)
2. TV Display — fullscreen mosque board with countdown and notices
3. Dashboard — next prayer countdown and mosque overview
4. Features — browse widgets and copy shortcodes
5. Docs — beginner checklist and First 5 minutes guide
6. Prayer Times — public widget with Iqamah and current prayer
7. Jumuah — Friday sessions, khatib profile, and topic
8. Islamic Articles — published article list with Read buttons
9. Duas & Learning — duas, Quran verse, and Hadith widgets
10. Notices & Events — scheduled notices and community events

== Changelog ==

= 1.8.0 =
* **Template library** — a Templates button in the block editor and in Elementor opens ready-made designs with a color choice, a design language (Bangla, English or Arabic) and a live preview. Free designs: Noor, Mahalla, Jumuah & Khutbah, and a Prayer Times section.
* **Edit masjid information on the page** — change Iqamah times, Jumuah, notices, events, khutbahs and the khatib schedule beside the block or Elementor widget. Your own duas and articles can be edited this way in the block editor.
* **Styles for every block and widget** — colors, font, size, spacing, width, border, shadow and visibility, with a button that copies the style to the other MasjidOS blocks on the page.
* **New designs** — Prayer Tiles for prayer times, with a countdown to the next jamaat, and Cards for notices.
* **MasjidOS Full Width page template** for block themes and classic themes such as Astra.
* **Pro features page** — shows what MasjidOS Pro adds. It appears only while Pro is not active.
* **Fix:** the brand color skipped several widgets and left fixed greens.
* **Fix:** the notice count showed 0 in Bangla and Arabic.
* **Fix:** empty Iqamah boxes appeared beside sunrise and Ishraq.
* **Fix:** dua and Ask the Imam categories with Bangla or Arabic names could not be shown or filtered correctly.
* **Fix:** dates and times in widgets now follow the widget's language.
* **Fix:** MasjidOS screens could open blank at the top when the WordPress menu was taller than the browser window.
* **Fix:** month navigation and widget previews now work on sites with plain permalinks.
* **Privacy:** the Ask the Imam widget now uses the fonts bundled with the plugin instead of Google Fonts.
* Updated Bangla and Arabic translations.

= 1.7.1 =
* **Fix:** the public prayer times REST API (`/prayer-times/today` and `/date`) returned the text "Array" for the Hijri date instead of the date details.
* Tested with WordPress 7.2.
* Code quality fixes for Ask the Imam reported by Plugin Check.

= 1.7.0 =
* **Website Brand Color Sync** — pick a custom primary brand color or curated preset (Emerald, Royal Navy, Sapphire, Burgundy, Olive, Slate) in Settings to automatically style all public widgets to match your theme.
* **Offline TV Display QR Code** — instant, self-hosted SVG QR code in Settings → TV Display so mosque admins can scan and open `/masjidos-display/` on Smart TVs or tablets without typing long URLs.
* **Admin Search & Status Filters** — live search and status filter pills (Active, Scheduled, Expired, Draft / Upcoming, Ongoing, Past) for Announcements and Events libraries.
* Updated English, Bangla, and Arabic translation packs (1,751 strings).

= 1.6.1 =
* **Fix:** Elementor "Ask the Imam" widget caused a fatal error in form mode.
* **Fix:** PHP 7.4 parse error caused by PHP 8-only return types in the prayer REST routes.
* **Location warning** — dashboard banner while the default Dhaka location is unconfirmed; the setup checklist now counts location only once confirmed.
* **Friendlier admin messages** — toasts replace browser alert boxes, and delete buttons use a two-step inline confirmation.
* **Unsaved changes warning** in Settings.
* **Coordinate validation** with a live "today's times at these coordinates" preview, plus an Asr method (Hanafi vs Standard) explanation.
* Bangla and Arabic translations for all new text.

= 1.6.0 =
* **Custom Duas everywhere** — new `[masjidos_custom_duas]` shortcode, **MasjidOS Custom Duas** Gutenberg block and Elementor widget show only the duas you add in MasjidOS > Duas Library, with category filtering.
* **Setup checklist and Welcome wizard now follow the plugin language** (English, Bangla, Arabic).
* **Complete Arabic translation** and finished Bangla coverage for the Docs page and block editor strings.
* Docs: updated Duas Library card with copy-ready shortcode and steps.
* Added intro video to the plugin description.

= 1.5.0 =
* **5-Step Mosque Onboarding Widget** — integrated in both MasjidOS Dashboard and native WordPress admin dashboard (`wp-admin/index.php`) with 1-click starter page creation, progress tracking, and TV preview checklist.
* **Interactive 1-Minute Setup Wizard** — fast 4-step onboarding experience covering identity & language, location presets with browser geo-detection, quick Iqamah offsets & Jumuah times, and 1-click page publishing.
* **Self-Hosted High-Legibility Fonts** — packaged 14 local `.woff2` font files for Plus Jakarta Sans (English/numbers), Hind Siliguri (Bangla), Amiri (Quranic Arabic), and Readex Pro (Arabic UI & TV). Eliminates Google Fonts dependency, improving privacy and loading speed.
* **Complete Trilingual Admin Experience** — full parity across English, Bangla, and Arabic for all admin modules, live preview badges, calculation methods, trust checklists, and widget showcase cards.
* **Visual Polish & High-Contrast Design** — overhauled wizard panels, buttons, chips, and color contrast on dark and light surfaces.

= 1.4.0 =
* **Native Elementor Integration** — 7 dedicated Elementor widgets (Prayer Times, Monthly Timetable, Jumuah & Khatib, Notices & News, Islamic Calendar, Ask the Imam Q&A, and Islamic Learning) with full styling and layout controls.
* **Theme Template Override System** — WooCommerce-style template hierarchy allowing theme developers to override public widget templates via `your-theme/masjidos/`.
* Complete output escaping with `wp_kses_post` across all page builder widget renderers.
* Updated Bangla translation pack with new Elementor widget control strings.

= 1.3.0 =
* Public widget polish — Prayer Times, Monthly Timetable, TV Display, Islamic Calendar, and Minbar/Khutbah surfaces (upcoming, this week’s khatib, archive, search).
* Bangla/Arabic labels, digits, and empty states aligned across public widgets.
* Plugin Check / coding standards fixes (i18n translators comments, escaping, readme name, prefixed template variables).
* Bangla translation pack updated for newly introduced strings.

= 1.2.0 =
* **Welcome experience** — first-run screen with live prayer preview, setup pulse, and clear paths to Settings, Features, and TV display.
* **Admin UI language switcher** — English, Bangla, and Arabic for MasjidOS menus with reload-friendly toggle and clearer Docs guidance on admin vs. public vs. content language.
* **Islamic Articles** — richer article details (language, author, translator, source, takeaway, URLs, audio) and public `[masjidos_articles]` list widget.
* **Minbar docs and public Friday widgets** — this week's khatib, upcoming khutbahs, archive, and search, documented for ordinary mosque admins.
* **Docs polish** — First 5 minutes guide, setup checklist updates, Articles and Minbar tabs, and beginner-friendly wording throughout.
* **Self-hosted fonts** — shared Outfit, Cairo, and Noto Sans Bengali fonts for admin and public widgets; no Google Fonts request at runtime.
* Plugin Check and coding standards cleanups for WordPress.org compliance.

= 1.1.0 =
* **Content & Education** — Islamic Articles CPT, Quran Verse of the Day, Hadith of the Day, 99 Names of Allah, and Audio Quran widgets.
* **Jumuah and Events upgrades** — Khutbah Archive with audio player, virtual recurring Friday generation, community event featured images, remaining-days badges, and iCal exports.
* **Announcement styles** — slim Banner layout, session-controlled dismissible Popup Modal, and Ramadan Gold ticker theme (auto-activates during Ramadan).
* **TV Display improvements** — Islamic Geometric SVG patterns, 15-minute auto-reload, and instant refresh on browser reconnect.
* External Services privacy disclosures added to readme.txt.

= 1.0.0 =
* Initial public release on WordPress.org.
* Local prayer-time calculation, per-prayer adjustments, Iqamah times, Hijri date, and Qibla compass.
* Monthly timetable, Jumuah sessions, Duas & Azkar, scheduled announcements, and community events.
* Gutenberg Prayer Times and Islamic Calendar blocks.
* Imam and Muazzin roles with capability-based access.
* Built-in Bangla (Bangladesh) translation pack and Arabic pack.
* REST API under `masjidos/v1`.
* Features page with live shortcode previews and Docs with shortcode generators.

== Upgrade Notice ==

= 1.8.0 =
Adds ready-made page designs, on-page editing and style options for Gutenberg and Elementor. If you use MasjidOS Pro, update it to 1.1.0 as well.

= 1.7.1 =
Fixes the Hijri date in the public prayer times API. Tested with WordPress 7.2.

= 1.7.0 =
Adds Website Widget Brand Color synchronization, an offline TV Display QR Code in Settings, and live search/status filters for Notices and Events.

= 1.6.1 =
Important fixes: Elementor Ask the Imam fatal error and PHP 7.4 compatibility. Adds location warning, safer delete confirmations and coordinate validation.

= 1.6.0 =
Adds Custom Duas shortcode, block and Elementor widget, plus full Arabic and Bangla translation coverage.

= 1.5.0 =
Features new 5-step onboarding, 1-minute setup wizard, local self-hosted fonts, and complete Arabic/Bangla translation coverage. Highly recommended update.

= 1.4.0 =
Adds 7 native Elementor widgets and WooCommerce-style theme template override support for mosque developers. Recommended update.

= 1.3.0 =
Public widget polish (TV, calendar, khutbah surfaces), Plugin Check compliance fixes, and Bangla pack updates. Recommended for all sites.

= 1.2.0 =
Welcome screen, admin language switcher (English / Bangla / Arabic), Islamic Articles improvements, Minbar public widget docs, self-hosted fonts, and Docs polish for everyday mosque admins. Recommended update for all users.

= 1.1.0 =
Adds education widgets (Quran Verse, Hadith, Audio Quran, 99 Names), Khutbah Archive, new announcement styles, and TV Display improvements.

= 1.0.0 =
Initial public release of MasjidOS.