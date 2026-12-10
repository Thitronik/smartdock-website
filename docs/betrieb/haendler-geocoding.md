# Händlerkoordinaten und getrennte Freigaben

Stand: 10.12.2026. Aufbauend auf PR 82; keine Datenbankmigration.

Die Mitarbeiterfreigabe gewährt ausschließlich Zugang zum Händlerbereich. Die
Firmenkarte bleibt unveröffentlicht, bis ein Admin sie separat freigibt. Ohne
Koordinaten verweigert auch das Backend die Händlerfinder-Freigabe.

Bei Firmenanlage/-freigabe und geänderter Anschrift werden fehlende Koordinaten
anhand der strukturierten Firmenadresse ermittelt. Vorhandene manuelle Werte
bleiben bei unveränderter Adresse erhalten. Bei Umzug verfallen alte Koordinaten
und eine bestehende Kartenfreigabe. Admins können die Abfrage explizit wiederholen
oder Koordinaten weiterhin manuell pflegen. Neue Punkte ersetzen keine Freigabe.

## Dienst und Grenzen

Nominatim-Suche: https://nominatim.org/release-docs/latest/api/Search/
Nutzungsregeln: https://operations.osmfoundation.org/policies/nominatim/

Nur für einzelne, vom Benutzer ausgelöste Firmenvorgänge; kein Massenimport,
Autocomplete oder periodischer Scan. Übermittelt werden Straße/Hausnummer, PLZ,
Stadt und Land. Keine Ansprechpartner, E-Mail, Telefonnummer oder Zugangsdaten.
Nur veröffentlichungsfähige Geschäftsanschriften verwenden. Private oder
vertrauliche Anschriften nicht an den öffentlichen Dienst senden; dafür in der
privaten Konfiguration deaktivieren oder einen geeigneten eigenen Dienst nutzen.

Identifizierender User-Agent, HTTPS mit Zertifikatsprüfung, maximal sechs Sekunden
Wartezeit. Gemeinsame Sperre und Mindestabstand 1,1 Sekunden für Live und Test.
Ergebnisse werden 30 Tage, erfolglose Treffer einen Tag und Ausfälle 60 Sekunden
privat zwischengespeichert. Cache-Dateinamen enthalten nur Hashes. Kein Treffer,
mehrere unterschiedliche Punkte, abweichende Hausnummer/PLZ/Straße/Stadt/Land
oder fehlende Felder erfordern manuelle Prüfung. Es werden keine Straßen- oder
Stadtmittelpunkte als vermeintliche genaue Adresse gespeichert.

Konfiguration außerhalb des Webroots:

- `geocoding_enabled`: `false` deaktiviert den Dienst.
- `geocoding_endpoint`: austauschbarer HTTPS-Nominatim-Suchendpoint.
- `geocoding_state_directory`: für Live und Test identischer privater Pfad.
  Standard: `smartdock-geocoding-state` neben den beiden privaten Verzeichnissen.

Ein Ausfall verhindert weder die Händlerbereich-Freigabe noch deren E-Mail.
Die Kartenfreigabe wartet auf Koordinaten und eine ausdrückliche Adminentscheidung.
Während einer Abfrage geänderte Firmenadressen werden vor dem Speichern erneut
abgeglichen. Änderungen und Geocoding werden im Admin-Audit protokolliert.

## Veröffentlichung

Neue PHP-Abhängigkeit zuerst hochladen, anschließend `app.php` und Profilmodul.
Module vor den HTML-Einstiegen veröffentlichen. ZIP-Einträge brauchen aktuelle
Änderungszeiten und Dateirechte 0644; identische Standardzeiten plus gleiche
Dateilänge können sonst veraltete Browser-ETags erzeugen. WiPro Marine und andere
getrennte Arbeitspakete beim Delta-Upload erhalten.

## Koordinatenpflege und Fehlerdiagnose

Manuelle Werte werden direkt neben der automatischen Abfrage gespeichert, getrennt
von der Firmenanschrift. Normales Speichern unveränderter Firmendaten bewahrt die
Koordinaten. Änderungen eines Kartenpunkts verlangen erneut eine Kartenfreigabe.

HTTPS verwendet bevorzugt PHP-cURL (auch bei deaktiviertem `allow_url_fopen`).
Ohne cURL wird der geprüfte HTTPS-Stream verwendet. Redirects sind ausgeschaltet,
Zertifikatsprüfung bleibt aktiv, Antwortgröße maximal 256 KiB. Diagnosecodes im
Admin unterscheiden Speicherrechte (`storage_directory`, `storage_lock`,
`storage_write`), Transport (`transport_*`), HTTP-Status (`http_*`) und ungültige
Antworten (`response_*`). Sie enthalten weder Anschrift noch private Serverpfade.

Am 10.12.2026 im Hetzner-PHP-Menü geprüft: PHP 8.4, `allow_url_fopen`
ausgeschaltet. Der frühere reine Stream-Aufruf scheiterte daher lokal. Die
cURL-Abfrage wurde anschließend über den angemeldeten Live-Admin erfolgreich
ausgeführt. Ein Straßenmittelpunkt ohne Hausnummer bleibt bewusst ein
Prüffall und wird nicht automatisch als genauer Firmenstandort gespeichert.

## Explizite Abfrage als Entwurf

Der Button „Koordinaten ermitteln“ öffnet die manuelle Koordinatenpflege und
füllt eindeutig gefundene Werte lediglich als Entwurf ein. Der Händlereintrag
und die Eingabe bleiben während und nach der Abfrage offen, auch bei Fehlern.
Die Abfrage verändert weder gespeicherte Koordinaten noch die Kartenfreigabe.
Erst „Koordinaten speichern“ übernimmt die Werte über den eigenen Admin-Endpunkt.
Automatische Ermittlungen bei einer Firmenanlage bleiben davon unberührt.
