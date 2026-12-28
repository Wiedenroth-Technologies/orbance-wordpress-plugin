=== Orbance ===
Contributors: wiedenrothtechnologies
Tags: tickets, events, ticketshop, booking, event tickets
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Tickets und Anmeldungen auf deiner WordPress-Website. Kostenlos starten.

== Description ==

Für jede Anmeldung ein Nachweis, für jedes Event ein Ticket.

**Orbance** bringt Ticketverkauf und Anmeldung auf deine WordPress-Website. Besucher bleiben auf deiner Seite: Sie sehen Events, wählen Tickets und buchen – im Look deiner Website, ohne Extra-Tab.

Von der ersten Anmeldung bis zum letzten Zertifikat begleitet Orbance den gesamten Event-Prozess. Für Veranstalter, Agenturen und Vereine genauso wie für Hochschulen, Kammern und Bildungsträger.

Beispiel-Shop ansehen (Vorschau, keine echte Buchung): [shop.orbance.com/preview/orbance](https://shop.orbance.com/preview/orbance)

**Kostenlos starten** auf [orbance.com](https://orbance.com).

### Was du auf deiner Website bekommst

* Events und Buchung direkt auf deiner Seite
* Darstellung, die sich deinem Theme anpasst
* Buchung als Overlay oder auf einer eigenen Seite
* Einbindung per Shortcode, genau dort wo du sie brauchst
* Farben und Sprache passend zu deinem Auftritt

### Die Plattform dahinter

Orbance bündelt, was ihr für Events braucht:

* Events planen: Termine, Orte, Preisstufen, Kapazitäten
* Anmeldungen intelligent erfassen – Formulare einmal bauen und wiederverwenden
* Euer Shop, eure Marke – optional mit eigener Domain
* Alle Anmeldungen im Blick: Buchungen, Teilnehmer, Teamzugriff
* Vom Ticket bis zum Einlass: PDF, Wallet und Check-in
* Angebote, Rechnungen und Zertifikate – rechtssicher, wenn ihr sie braucht

Zwei Wege: klassische **Events & Veranstaltungen** – oder **Fortbildungsverwaltung** für Institutionen.

GoBD-konform, ZUGFeRD E-Rechnung, Hosting in Deutschland, AVV & TOMs.

Mit **Orbance Free** startest du ab 0 €. Weitere Pläne für Teams, Agenturen und Institutionen: [orbance.com/pricing](https://orbance.com/pricing).

== Installation ==

1. Plugin über Plugins → Installieren hinzufügen oder das ZIP hochladen und aktivieren.
2. In der Sidebar unter **Orbance** auf **Mit Orbance verbinden** klicken und deinen Verkaufskanal auswählen.
3. Falls die neuen Seiten noch nicht erreichbar sind: unter **Einstellungen → Permalinks** einmal speichern.
4. Optional unter **Orbance → Einstellungen** Farben, Darstellung und Sprache anpassen.

== Frequently Asked Questions ==

= Brauche ich ein Orbance-Konto? =

Ja. Das Plugin zeigt Events und nimmt Buchungen entgegen, sobald deine Website mit Orbance verbunden ist. Ein Konto kannst du unter [orbance.com](https://orbance.com) kostenlos anlegen.

= Kostet das Plugin etwas? =

Das WordPress-Plugin selbst ist kostenlos. Für Orbance startest du mit Orbance Free ab 0 €. Bei Online-Zahlungen kann eine Plattformgebühr anfallen. Aktuelle Preise: [orbance.com/pricing](https://orbance.com/pricing).

= Funktioniert das mit meinem Theme? =

Ja. Event-Seiten und Buchung nutzen dein Theme. Farben und Darstellung kannst du in den Plugin-Einstellungen anpassen.

= Wie binde ich eine Buchung auf einer Seite ein? =

Mit dem Shortcode, zum Beispiel `[orbance_booking slug="mein-event"]`. So platzierst du die Buchung genau dort, wo sie hingehört.

= Gibt es eine Demo? =

Ja. Eine öffentliche Vorschau findest du unter [shop.orbance.com/preview/orbance](https://shop.orbance.com/preview/orbance) (Beispiel-Shop, keine echte Buchung). Mehr zur Plattform: [orbance.com](https://orbance.com).

== Screenshots ==

1. Events planen und steuern – Termine, Orte und Preisstufen
2. Anmeldungen intelligent erfassen – Formulare mit Ticketauswahl
3. Alle Anmeldungen im Blick – Teilnehmer und Zahlungsstatus
4. Buchungsdetails – Tickets, Zahlungen und Kontaktdaten
5. Euer Shop, eure Marke – Event-Liste für Besucher (https://shop.orbance.com/preview/orbance)

== Changelog ==

= 1.0.8 =
* Eventliste, Eventseiten und Kategoriekatalog zeigen standardmäßig 160 Zeichen. Der Vorschautext kann aus sein oder nur die Kurzbeschreibung ohne Fallback nutzen.

= 1.0.7 =
* Eventliste (/events): Filter- und Sortierdialog wie im Ticketshop, inklusive der selbst angelegten Orbance-Event-Filter.
* Katalog und /events nutzen dieselben Filter (Suche, Ort, Datum, Event-Filter).
* Plugin Check: Schriftgrößen und Eckenradius werden erst nach geprüfter Nonce des Einstellungsformulars bereinigt.

= 1.0.6 =
* Einstellungen: Styles für Legacy-Buchungsformulare (v1) als URL-Parameter (Karten-/Seitenhintergrund, Textfarben, Eckenradius), nur wenn der Shop v1-Events hat.
* Deutsche Übersetzungen für den Dialog Legacy-Einstellungen.

= 1.0.5 =
* Einstellungen: eigenes CSS für Orbance-Seiten und Schriftgrößen für Überschriften (optional als Override).
* Neuer Shortcode `[orbance_catalog]`: Kategorie-Karten, Event-Akkordeon, Filter-/Sortierdialog (nur Icon, schließt per Klick daneben).
* Die Eventliste zeigt den Namen der gewählten Kategorie. Primary-/Secondary-Farben aus den Plugin-Einstellungen, ohne `!important` auf Farben.
* v1-Buchungsformulare ohne Rahmen um das iframe (auch der Rahmen aus dem Shop-`embed.js`).
* Plugin Check: Entwicklungsdateien wie `.cursor` nicht im Release-ZIP; Escaping für Verfügbarkeits-Badges und Buchungs-Embeds.

= 1.0.4 =
* Buchungs-Embeds laden über einen schlanken Platzhalter und das Shop-Skript (`embed.js`) deines verbundenen Orbance-Shops. Das Skript erzeugt das iframe und das Badge „Bereitgestellt von Orbance“ auf der Website, nicht im iframe.
* Das Buchungs-Overlay passt sich dem Formular an: Es wird mit dem Inhalt größer und kleiner, nutzt den Viewport nur wenn nötig und zeigt keine doppelte oder überflüssige Scrollleiste mehr.
* Das Badge bleibt im Overlay vollständig sichtbar. Ist das Branding in einem bezahlten Plan ausgeschaltet, wird es gar nicht in die Seite eingesetzt.

= 1.0.3 =
* Bugfix: Auto-Resize bei Legacy-Events (v1). Das Buchungsformular kommt jetzt direkt aus der Orbance-App statt als iframe im Shop-iframe, damit die Höhe nicht mehr immer weiter wächst.
* Bugfix: Event-Slugs und Shop-Subdomains mit aufeinanderfolgenden Bindestrichen (z. B. nach dem Duplizieren) werden nicht mehr zusammengezogen. Detailseiten und Einbettungen laden wieder.

= 1.0.2 =
* Englische Quelltexte, damit GlotPress die Plugin-UI übersetzen kann
* Deutsche Übersetzungen für Du und formales Sie

= 1.0.1 =
* Overlay: Standardhöhe 60 % Viewport, Schließen per rotem Kreuz außerhalb
* Buchungsseite im Theme-Container mit Rahmen
* Orbance-Logo in der Admin-Sidebar

= 1.0.0 =
* Erstveröffentlichung im WordPress.org Verzeichnis
* Ticketverkauf und Anmeldung auf der eigenen Website
* Verbindung mit Orbance, Event-Seiten, Buchung und Shortcodes

== Upgrade Notice ==

= 1.0.8 =
Eventliste, Eventseiten und Katalog können die Kurzbeschreibung und eine optionale Zeichengrenze nutzen.

= 1.0.7 =
Filter auf /events wie im Ticketshop, inklusive der Orbance-Event-Filter.

= 1.0.6 =
Legacy-Einstellungen für v1-Buchungsformulare (nur wenn der Shop v1-Events hat), inklusive deutscher Übersetzung.

= 1.0.5 =
Kategorie-Katalog-Shortcode, v1-Buchungsformulare ohne iframe-Rahmen und Plugin-Check-Korrekturen.

= 1.0.4 =
Buchungs-Embeds laden über das Shop-Skript. Das Overlay passt sich dem Formular an, das Badge bleibt vollständig sichtbar – außer Branding ist abgeschaltet.

= 1.0.3 =
Behebt den Auto-Resize bei Legacy-Events (v1) und fehlerhafte URLs, wenn ein Slug aufeinanderfolgende Bindestriche enthält.

= 1.0.2 =
Englische Oberflächen-Texte mit deutschen Übersetzungen (Du und formales Sie).

= 1.0.1 =
Overlay-Höhe, Rahmen auf der Buchungsseite und Logo in der Admin-Sidebar.

= 1.0.0 =
Erste Version im Verzeichnis. Updates kommen über WordPress.

== Hinweise ==

Dieses Plugin verbindet deine WordPress-Website mit **Orbance**, einem Dienst der **Wiedenroth Technologies GmbH**. Dafür ist ein Orbance-Konto nötig.

Beim Verbinden und während der Nutzung werden Daten mit Orbance ausgetauscht: Verbindungsdaten deiner Website, Event-Inhalte sowie Angaben, die Besucher bei einer Buchung eingeben. Events, Ticket-Shop und Zahlungen laufen über Orbance.

Du kannst kostenlos starten unter [orbance.com](https://orbance.com).

* Website: [https://orbance.com](https://orbance.com)
* Nutzungsbedingungen: [https://orbance.com/policies/terms](https://orbance.com/policies/terms)
* Datenschutz: [https://orbance.com/policies/privacy](https://orbance.com/policies/privacy)
* Auftragsverarbeitung (AVV): [https://orbance.com/policies/avv](https://orbance.com/policies/avv)
* Impressum: [https://orbance.com/policies/legal-notice](https://orbance.com/policies/legal-notice)
