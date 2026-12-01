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
