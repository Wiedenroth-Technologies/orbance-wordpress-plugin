=== Orbance – Event Management, Registration, Ticketing & Certificates ===
Contributors: wiedenrothtechnologies
Tags: event management, event registration, event tickets, ticketing, certificates
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Event management for registration, ticketing and certificates. Sell tickets and take event registrations right on your WordPress site.

== Description ==

**Event software for registration, ticketing and certificates.** A certificate for every registration, a ticket for every event.

**Orbance** brings event registration and ticket sales onto your WordPress site. Visitors stay on your page: they browse events, choose tickets and book – in the look of your website, without an extra tab.

From the first registration to the last certificate, Orbance is complete event management software for the entire event process: event registration forms, online ticket sales, PDF and wallet tickets, check-in at the door, invoices and certificates of attendance.

See an example shop (preview only, no real bookings): [shop.orbance.com/preview/orbance](https://shop.orbance.com/preview/orbance)

**Start for free** at [orbance.com](https://orbance.com).

### Solutions for every kind of event

* **Event organizers:** create events, sell tickets, take payments and check in guests at the door
* **Seminars & workshops:** dates with registration, capacity, waitlist and check-in for public trainings and workshops
* **Conferences & congresses:** multi-day conferences with registration, price tiers and check-in for associations, societies and companies
* **Culture & stage:** concerts, readings and small-stage shows with capacity, ticket sales and check-in
* **Clubs & associations:** member events, registrations, check-in and an overview for boards and teams
* **Education & institutions:** continuing education with billing, certificates and onboarding support

### What you get on your website

* Event list, event pages and booking right on your site
* A presentation that follows your theme
* Booking as an overlay or on a dedicated page
* Embed via shortcode, exactly where you need it: `[orbance_booking]` and `[orbance_catalog]`
* Filter and sort events by search, venue and date
* Colors and language that match your brand (English and German)

### The platform behind it

Orbance brings together what you need for events:

* **Plan events:** dates, venues, price tiers, capacity and waitlist
* **Event registration:** forms you build once and reuse
* **Ticket shop:** your shop, your brand – optional custom domain
* **All registrations in one place:** bookings, attendees, team access
* **Tickets and check-in:** PDF tickets, Apple and Google Wallet passes and a scanner at the door
* **Payments and payouts:** online payments via Orbance Payments with card, PayPal, Klarna, SEPA and more
* **Documents:** offers, invoices and certificates of attendance – when you need compliant documents

GoBD-oriented documents, ZUGFeRD e-invoicing (EN 16931) with the Billing add-on, hosting in Germany, DPA & TOMs.

Start with **Orbance Free** from 0 EUR. More plans for teams, agencies and institutions: [orbance.com/pricing](https://orbance.com/pricing).

== Installation ==

1. In WordPress, go to Plugins → Add New, search for "Orbance", then install and activate the plugin.
2. In the WordPress sidebar under **Orbance**, click **Connect with Orbance** and choose your sales channel.
3. If the new pages are not reachable yet: open **Settings → Permalinks** and save once.
4. Optionally adjust colors, presentation and language under **Orbance → Settings**.

== Frequently Asked Questions ==

= Do I need an Orbance account? =

Yes. The plugin shows events and takes bookings once your site is connected to Orbance. Create a free account at [orbance.com](https://orbance.com).

= Does the plugin cost anything? =

The WordPress plugin itself is free. You can start Orbance with Orbance Free from 0 EUR. Online payments may include a platform fee. Current prices: [orbance.com/pricing](https://orbance.com/pricing).

= Does it work with my theme? =

Yes. Event pages and booking views use your theme. You can adjust colors and presentation in the plugin settings.

= How do I add a booking to a page? =

With the shortcode, for example `[orbance_booking slug="my-event"]`. That places the booking exactly where it belongs. `[orbance_catalog]` shows your events grouped by category.

= How do tickets and check-in work? =

Attendees receive their tickets as PDF or wallet pass. At the door you scan them with the Orbance scanner; several helpers can scan at the same time.

= Can attendees get a certificate of attendance? =

Yes. With the Orbance Certificates module you create certificates of attendance from the registrations, as PDF and sent by email.

= Can I use Orbance for seminars, workshops and continuing education? =

Yes. Events support registration forms, capacity, a waitlist and check-in. Education providers and institutions also get billing and certificates of attendance.

= Where is the data hosted? =

Orbance is hosted in Germany. A data processing agreement (DPA) and TOMs are available.

= Is there a demo? =

Yes. A public preview is available at [shop.orbance.com/preview/orbance](https://shop.orbance.com/preview/orbance) (example shop, no real bookings). More about the platform: [orbance.com](https://orbance.com).

== Screenshots ==

1. Plan events – dates, venues, price tiers and capacity in one place
2. Book tickets directly – ticket selection and registration in your own shop
3. All registrations at a glance – bookings, attendees and payment status
4. Every booking in detail – tickets, payments and contact data
5. Your shop, your brand – event list for visitors, embedded in WordPress
6. Certificates of attendance – automatically as PDF, sent by email

== Changelog ==

= 1.0.8 =
* Event list, event pages, and the category catalog show a 160-character preview by default. The preview can be turned off, or limited to the short description without falling back to the description.

= 1.0.7 =
* Event list (/events): filter and sort dialog like the ticket shop, including custom Orbance event filters.
* Catalog and /events share the same filters (search, venue, date, event filters).
* Plugin Check: font size and border radius settings are sanitized after the settings form nonce is verified.

= 1.0.6 =
* Settings: legacy (v1) booking form styles (card/page background, text colors, corner radius) as URL parameters, shown only when the connected shop has v1 events.
* German translations for the new legacy settings dialog.

= 1.0.5 =
* Settings: custom CSS for Orbance pages and headline sizes (optional override of other styles).
* New shortcode `[orbance_catalog]`: category cards, accordion events, filter/sort dialog (icon control, closes on outside click).
* Selected category name is used as the event list heading. Plugin primary/secondary colors apply without `!important` on colors.
* v1 booking forms no longer show a frame around the iframe (including the border set by shop `embed.js`).
* Plugin Check: development files such as `.cursor` are excluded from the release ZIP; output escaping for availability badges and booking embeds.

= 1.0.4 =
* Booking embeds now load through a slim placeholder and the ticket-shop script (`embed.js`) from your connected Orbance shop. The script creates the iframe and a “Powered by Orbance” badge on the host page, not inside the iframe.
* The booking overlay resizes with the ticket form: it grows and shrinks to the content, uses the viewport only when needed, and no longer shows a leftover or double scrollbar.
* The Powered-by badge stays fully visible in the overlay. If branding is turned off on a paid plan, the badge is omitted from the page entirely.

= 1.0.3 =
* Bugfix: Auto-resize for legacy (v1) booking forms. Those events are now embedded directly from the Orbance app instead of a shop iframe inside another iframe, so the form height no longer keeps growing.
* Bugfix: Event slugs and shop subdomains with consecutive hyphens (for example after duplicating an event) are no longer collapsed, so detail pages and embeds load again.

= 1.0.2 =
* English source strings so GlotPress can translate the plugin UI
* German translations for informal du and formal Sie

= 1.0.1 =
* Overlay default height 60% of the viewport, red close control outside the dialog
* Booking page in the theme container with a frame
* Orbance logo in the admin sidebar

= 1.0.0 =
* Initial release in the WordPress.org directory
* Ticket sales and registration on your own website
* Connect with Orbance, event pages, booking and shortcodes

== Upgrade Notice ==

= 1.0.8 =
Catalog, event list, and event pages can use the short description and an optional character limit.

= 1.0.7 =
Event list filters on /events, including custom Orbance event filters, matching the ticket shop.

= 1.0.6 =
Legacy settings for v1 booking forms (only if the shop has v1 events), including German translations.

= 1.0.5 =
Category catalog shortcode, v1 booking forms without iframe frame, and Plugin Check packaging fixes.

= 1.0.4 =
Booking embeds load from the Orbance shop script. The overlay resizes to the form, and the Powered-by badge stays fully visible unless branding is turned off.

= 1.0.3 =
Fixes auto-resize on legacy (v1) booking forms and broken URLs when a slug contains consecutive hyphens.

= 1.0.2 =
English interface strings with German translations (du and formal Sie).

= 1.0.1 =
Overlay height, booking page frame, and admin sidebar logo.

= 1.0.0 =
First directory release. Updates will be delivered through WordPress.

== External services ==

This plugin connects your WordPress site to **Orbance**, a service operated by **Wiedenroth Technologies GmbH**. An Orbance account is required.

When connecting and during use, data is exchanged with Orbance: connection details of your site, event content, and information visitors enter when booking. Events, the ticket shop and payments are handled through Orbance.

You can start for free at [orbance.com](https://orbance.com).

* Website: [https://orbance.com](https://orbance.com)
* Terms of use: [https://orbance.com/policies/terms](https://orbance.com/policies/terms)
* Privacy policy: [https://orbance.com/policies/privacy](https://orbance.com/policies/privacy)
* Data processing agreement (DPA): [https://orbance.com/policies/avv](https://orbance.com/policies/avv)
* Legal notice: [https://orbance.com/policies/legal-notice](https://orbance.com/policies/legal-notice)
