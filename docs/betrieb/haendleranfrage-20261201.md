# Händleranfrage – 01.12.2026

Auftrag und Abnahme stehen in [Issue 72](https://github.com/Thitronik/smartdock-website/issues/72).

## Ausgangsstand

Arbeitsbasis ist `b88da2e` aus `codex/restore-installation-nav` mit den nach dem Liveumzug veröffentlichten Änderungen. Die am 01.12. öffentlich ausgelieferte Hauptanwendung wurde zusätzlich in `3993a3b` übernommen. Die produktiven PHP-Quellen wurden über WebFTP privat gesichert und mit dieser Basis verglichen. Die lokale Änderung betrifft zunächst ausschließlich die neue Testversion.

## Neue Anfrage

Unter dem Händlerlogin befindet sich ein geschlossenes Formular. Pflichtfelder sind Firma, Händlernummer, Straße, Hausnummer, PLZ, Stadt, Land, E-Mail, Ansprechpartner und zweimaliges Passwort. USt-ID und Telefon sind optional. Die Länder kommen aus derselben Quelle wie die Konfigurationsprüfung. Die Zustimmung zu den Nutzungsbedingungen wird mit Textversion und Serverzeit gespeichert.

Die Anfrage erzeugt ein getrenntes Händlerkonto mit einem Passwort-Hash und zunächst ohne bestätigte E-Mail oder freigegebene Mitgliedschaft. Bestätigungslink und Adminbenachrichtigung werden mit der Anfrage in einer Transaktion gespeichert. Bestehende Konten und Passwörter werden bei einer erneuten Anfrage erhalten. Bestätigungslinks aktivieren sich erst durch ausdrückliche Bestätigung, nicht beim Öffnen. Die Händlernummer wird vor Freigabe durch einen Admin mit dem internen Bestand abgeglichen. Der Firmen-/Kartenstatus wird dadurch nicht freigegeben.

Formular, Nutzungsbedingungen, Bestätigungsmail und Freigabemail liegen in DE/EN/FR/NL/ES vor. Die neue Nutzungsbedingungen-Seite ist nur aus dem Zustimmungsfeld verlinkt, steht nicht in der Navigation oder Sitemap und ist `noindex`. Der neue Text ist ein für das Portal formulierter Entwurf zur fachlichen/rechtlichen Prüfung vor der Produktivübernahme.

## Testinstallation

Vor Eingriffen bestehende Live- und Testdatenbanken sichern und Zielkonfiguration prüfen. `009_dealer_registration.sql` ist eine additive Migration nach 008. Zunächst einmalig auf dem abgeglichenen Testschema anwenden. Bereits vorhandene Spalten vorher prüfen. Die Live-Datenbank erhält diese Migration erst bei der späteren Produktivübernahme.

Beim Live-Abbild keine importierten Versandaufträge, Sitzungen oder Einladungstokens in der Testumgebung wieder aktivieren. Vorhandene Produktivdaten nach der Abnahme nicht durch die Testdatenbank ersetzen. Für die spätere Veröffentlichung nur die geprüfte Migration und den Code übernehmen.

## Prüfung

Die Node-Regressionen und beide Vorschau-Builds wurden lokal geprüft. Backend-Integration läuft mit einer isolierten MariaDB in GitHub Actions. Sie umfasst Pflichtfelder/Zustimmung, E-Mail-Bestätigung, ausstehende Adminfreigabe, Anmeldung nach Freigabe und unveränderte Bestandskennwörter bei Wiederholungsanfragen. Installation und veröffentlichter Versandtest werden im PR ergänzt.

## Installierter Teststand

Am 01.12. wurden die Live-Datenbank und die bisherige Testdatenbank als SQL gesichert. Die 17 aktiven Tabellen aus Live wurden auf `smartda_test` übernommen. Die ursprünglichen Testtabellen bleiben unter `before_20261201_sd_*` zur Rücknahme erhalten. Die aktiven Tabellen für Sitzungen, Benutzer-/Newslettertokens, Einladungen und Versandaufträge wurden leer übernommen. Anschließend wurde Migration 009 erfolgreich einmalig auf `smartda_test.sd_dealer_access_requests` ausgeführt. Live-Schema und Live-Dateien wurden dabei nicht verändert.

Die Website-Dateien und das abgeglichene PHP-Backend sind unter `test.smartdock.de` installiert. Der interne Empfänger für neue Händleranfragen ist dort auftragsgemäß `smartdock@thitronik.de`. Die bisherige übrige Testkonfiguration wurde erhalten. Auf den anschließenden ausdrücklichen Nutzerauftrag wurde der gesamte Test-Webroot über Hetzners HTTP-Basic-Auth geschützt. Anonyme Aufrufe von Startseite, Admin, API und Händlerbereich liefern 401; mit Testzugang ist die Startseite erreichbar. Live bleibt ohne diesen zusätzlichen Schutz erreichbar. Die Zugangsdaten werden nicht im Repository gespeichert; `noindex` bleibt zusätzlich erhalten.

Veröffentlichte Formulare wurden in allen fünf Sprachen gelesen, das 390-Pixel-Layout ist einspaltig und ohne horizontalen Überlauf. Die PHP-Sicherheits-/Preisprüfungen und der vollständige Datenbank-Integrationstest sind in GitHub erfolgreich. Beim Test gegen die veröffentlichte API wurde eine unvollständige Anfrage mit 400 abgewiesen, eine markierte fiktive Anfrage gespeichert und eine Anmeldung vor Bestätigung/Freigabe mit 401 abgewiesen. Händlernummer und Zustimmungsversion/-zeit sind gespeichert; optionale leere Angaben sind NULL. Die Outbox zeigt für die interne Adminbenachrichtigung `sent` an den vorgesehenen Empfänger. Dies bestätigt die Übergabe an den Mailserver; der Postfacheingang wurde nicht eingesehen. Die fiktive Empfängeradresse ist nicht zustellbar.

PR 73 ist nach erfolgreichen Prüfungen in staging übernommen. Die neue Anfrage bleibt für die gemeinsame Sichtprüfung im Testbestand. Der Nutzer übernimmt die abschließende Prüfung der angemeldeten Adminansicht. Die Produktivübernahme folgt nach seiner Abnahme mit einer additiven Migration und Codeübernahme, damit zwischenzeitliche Live-Daten erhalten bleiben.

## Gleiche Formularbreiten

Login und Händleranfrage sind auf maximal 620 Pixel begrenzt und zentriert. Auf kleinen Bildschirmen nutzen beide dieselbe verfügbare Breite und denselben Innenabstand. Lokal geprüft: Desktop beide 620 Pixel; bei 390 Pixeln Viewport beide 342 Pixel, aufgeklapptes Anfrageformular einspaltig, Dokumentbreite 390 Pixel.

## Länder-Dropdown

Die Händleranfrage verwendet einen dunklen, tastaturbedienbaren Combobox-Picker in den Farben des Konfigurators (Popover #1f2228, helle Schrift, 14-Pixel-Rundung). Die gewählte Option ist grün mit Häkchen markiert. Der native Select bleibt für Formularwert und Pflichtfeldprüfung erhalten. Geprüft: Auswahl Deutschland über Pfeiltasten/Enter übernimmt DE; Escape schließt, ohne die Auswahl zu ändern. Bei 390 Pixeln kein horizontaler Überlauf. Keine externe Bibliothek oder Änderung der Länderquelle.

## Getrennte Kontaktnamen

Unter Firma und Händlernummer folgen Name (Nachname) und Vorname als getrennte Pflichtfelder. USt-ID bleibt optional und folgt direkt auf Land. Alle fünf Sprachen sind angepasst. Die API schreibt beide Namen getrennt in Benutzer und Anfrage; die Adminbenachrichtigung enthält ebenfalls beide Angaben. Bestehende Anfragen bleiben unverändert, keine weitere Datenbankmigration nötig. Die Integration prüft beide Pflichtfelder und die gespeicherten Werte.

## Korrektur vom 02.12.2026: direkte Adminfreigabe

Der Nutzer hat den E-Mail-Bestätigungsschritt für Händleranfragen durch die ausdrückliche Adminfreigabe ersetzt. Neue Anfragen sind unmittelbar freigebbar; bisherige email_pending-Anfragen werden ebenfalls unterstützt. Der neue Button lautet „Für den Händlerbereich freischalten“. Die Detailkarte ist mittig ausgerichtet. Nach manueller Prüfung von Firma/Händlernummer erfolgt die eindeutige Zuordnung über die Domain der öffentlichen Firmenadresse, einschließlich thitronik.de. Mehrdeutige und allgemeine Mailanbieter-Domains sowie fehlende Treffer führen zum bestehenden internen Container „weitere Zugänge“. Es wird keine neue öffentliche Firma aus einer Zugangsanfrage angelegt.

Die Freigabe erfolgt transaktional, protokolliert die administrative Bestätigung des Händlerkontos, lässt Adminrollen/MFA unverändert und verschickt die Freischaltungs-Mail in der Anfragesprache. Wiederholung einer bereits erfolgten Freigabe erzeugt keine weitere Mail. Bestehende Passwörter werden erhalten. Nutzungsbedingungen-Prozesshinweis ist für alle fünf Sprachen angepasst (Version 2026-12-02); vorhandene Zustimmungen bleiben gespeichert. Keine Datenbankmigration erforderlich.
