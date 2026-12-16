# Analytics im Adminbereich

Ausgang: 535c039 / PR 107 (remote bd7efcb). Ergänzung vom 16.12.2026.

## Quellen und Zählweise

`analytics.php` importiert ausschließlich erfolgreiche GET-Aufrufe bekannter
Inhaltsrouten aus `www_logs/smartdock.de/access.log.YYYYMMDD.gz`. API, Assets,
geschützte Bereiche und anhand des User-Agents erkannte Bots werden verworfen.
Die Zahlen sind **keine AWStats-Kopie**. Insbesondere SPA-Seitenwechsel ohne
neuen HTML-Request fehlen in den Serverlogs. Nicht erkannte Bots und interne
Aufrufe öffentlicher Seiten können weiterhin enthalten sein.

Die Zeitzone ist Europe/Berlin. Wochen beginnen montags. Ein Besuch endet nach
30 Minuten ohne Inhaltsabruf; Netzwerkadresse und User-Agent werden nur während
der Berechnung verwendet. In der gespeicherten Serverauswertung stehen nur
Wochenaggregate. Anonymisierte Netzwerkadressen erlauben keine verlässliche
Zählung einzelner Menschen. Wochenbesucher werden nicht über Wochen addiert.
Die geschätzte Verweildauer endet beim letzten Inhaltsabruf, Einseitenbesuche
gehen mit 0 Sekunden ein. Verweise werden auf Hostnamen reduziert.

## Automatik

Separater privater CLI-Einstieg `analytics-worker.php`, unabhängig vom
Mailversand. Geplanter Hetzner-Cron: montags 14:15 Uhr Europe/Berlin, nach
der mittäglichen Rotation der Sonntagslogs. Zeitzone des Hosting-Schedulers
bei Installation prüfen. Je Umgebung eigener privater Cache. Der erste
angemeldete Aufruf kann einen fehlenden Import ebenfalls anstoßen.
Fehler ändern den Datenstand nicht; der Adminbereich zeigt den Importfehler.
Ein fehlgeschlagener Import wird frühestens nach einer Stunde erneut versucht.

Die API verlangt eine bestehende Staff-Berechtigung für Lesen und Import.
Import per POST verlangt zusätzlich den vorhandenen Origin-/CSRF-Schutz.
Keine Cron- oder Import-URL ohne Anmeldung veröffentlichen.

## Konfigurator

`analytics-tracker.js` erfasst nur nach `cookieConsent.accepted=true` und
`type=all`, respektiert DNT/GPC und sendet ausschließlich zur eigenen API.
Admin-, Händler- und API-Routen werden ausgeschlossen. Die API ignoriert
angemeldete Benutzer. Keine Formulareingaben, Preise, Produktdetails,
Händlerkennungen, vollständigen Referrer oder Querystrings übertragen.

Ein zufälliger Besuchsschlüssel wird nach Zustimmung im Session Storage
gehalten und nach 30 Minuten Inaktivität gewechselt. Serverseitig wird er
wochenweise mit dem privaten Schlüssel gehasht. Nach acht Wochen werden die
Schlüssel in Wochenaggregate überführt. Es gibt keine Personenliste.
Herstellerabhängige Schritte sind alternative Wege, kein linearer Funnel.
Die kleine Ergänzung in beiden übernommenen Anwendungspaketen meldet den
aktuellen Schritt und nur die booleschen Angaben Einbauservice/Händler gewählt.
Erreichte Schritte zählen höchstens einmal je Besuch und Woche.

`submitted` ist nur nach erfolgreicher, neuer Konfigurationsanfrage zulässig.
Die Auswertung beweist keine Mailzustellung. Besuche ohne Anfrage und nach
30 Minuten ohne Ereignis werden beim letzten beobachteten Schritt angezeigt;
das ist eine Annäherung an einen Abbruch. Historische Schritte sind unbekannt.

## Prüfung

Node-Regressionsfälle prüfen Einwilligung, DNT/GPC, geschützte Pfade,
fehlende Daten und HTML-Escaping. PHP-Fälle prüfen Logformat, Bots,
Wochengrenzen, Sitzungsgrenzen und die Entfernung von Netzwerkdaten/Queries.
Eine echte Logprobe vom 15.12.2026 wurde nur lokal aggregiert.
Desktop-/390px-Layout mit eindeutig fiktiven Daten geprüft, ohne Überlauf.
Der umfassende PHP-WASM-Lauf besteht bis zum bestehenden Geocoding-Fall
„Concurrent request cannot bypass shared lock“; dessen native Prozess-/Lock-
Semantik ist in der WASM-Laufzeit nicht nachgewiesen. Neue Analytics-PHP-Fälle
und die Syntaxprüfung bestehen. Keine MariaDB-Migration erforderlich.

Vor Veröffentlichung aktuelle öffentliche Pakete und private PHP-Einstiege
sichern. Zusätzliche aktuelle ACU-Inhalte der Live-Pakete erhalten; gezielte
Hook-Änderung statt Austausch gegen den älteren Quell-Export.
