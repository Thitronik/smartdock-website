# Händlerressourcen

Der Händlerbereich bietet die Unterseiten `haendlerbereich/news/` und
`haendlerbereich/downloads/`, jeweils auch unter EN/FR/NL/ES. Die vorhandene
Website-Hülle und der getrennte Händlerlogin bleiben erhalten. Nicht nutzbare
Kacheln sind mit „Under Development“ gekennzeichnet.

## Geschützte Originaldateien

Die bereitgestellten Originale liegen ausschließlich im privaten Hetzner-Verzeichnis
`smartdock-private-live/dealer-downloads/` bzw. `smartdock-private-test/dealer-downloads/`:

- `SMARTDOCK-Bilderpaket.zip` (8 Produktfotos, Renderings und Smartphone-Motive in Originalauflösung)
- `SD_Logoset.zip`
- `presenting_smartdock_FullHD.mp4`

Sie gehören weder in den öffentlichen Webroot noch ins öffentliche Git-Repository.
`dealer-downloads.php` erlaubt nur feste Download-IDs und prüft bei jedem Abruf
Händler-Sitzung, freigegebene Mitgliedschaft und aktive Firma. Ein Adminlogin allein
genügt nicht. Downloads werden mit Attachment-Header und `private, no-store` ausgeliefert.
Es werden keine neuen Datenbanktabellen benötigt.

## Redaktion

Die Messeankündigung in `src/dealer-resources.js` nennt die boot Düsseldorf vom
23. bis 31. Januar 2027, Halle 10, Stand A 59. Terminquelle:
[Offizielle Messeinformationen](https://www.boot.com/en/Exhibit/Information/Data_Facts).
Standangabe vom SMARTDOCK-Team. Texte liegen in allen fünf Website-Sprachen vor.

## Serviceunterlagen und Zustimmung

Die bisherige Servicekachel heißt „Serviceunterlagen & Downloads“ und verlinkt auf
`haendlerbereich/downloads/`; eine doppelte zusätzliche Downloadkachel entfällt.
Die vier übrigen unfertigen Rubriken zeigen „(Under Development)“ in der Überschrift
und ausgegraute Bilder. News bleiben verfügbar.

Die Downloadseite zeigt vor den Dateien die materialbezogenen Nutzungsbedingungen in
DE/EN/FR/NL/ES. Erlaubt ist die Präsentation und Bewerbung von SMARTDOCK auf eigenen
Unternehmenswebsites, Social-Media-Kanälen, Displays sowie eigenen Verkaufs-/Serviceunterlagen
im Rahmen der Zusammenarbeit. Originalpakete dürfen nicht an Dritte weitergegeben,
weiterverkauft, unterlizenziert oder als öffentliche Downloadsammlung bereitgestellt werden.
Marken-/Inhaltsänderungen und fremde Verwendungszwecke werden ausgeschlossen; rein technische
Formatanpassungen bleiben erlaubt. Das ersetzt keine Zusicherung über fremde Rechte.

Die Checkbox ist bei jedem Seitenaufruf leer. Erst eine bewusste Auswahl aktiviert die
Downloadbuttons. Ein Klick bestätigt die aktuelle Version serverseitig per POST mit CSRF-Schutz.
Die Zustimmung wird mit Nutzer, Zeitpunkt, Sprache und Version im vorhandenen Auditjournal
protokolliert und für die aktuelle Händlersitzung gespeichert. Direkte Datei-URLs liefern
vorher HTTP 403. Jeder Abruf prüft weiterhin eine aktive, freigegebene Händlermitgliedschaft.
Bei inhaltlichen Änderungen müssen `DOWNLOAD_TERMS_VERSION` und
`DEALER_DOWNLOAD_TERMS_VERSION` gemeinsam erhöht werden; alte Sitzungszustimmungen genügen dann nicht.

Die Texte sind ein für diesen Auftrag formulierter Nutzungsrahmen, keine neu vom Händlerbund
gelieferten Rechtstexte. Redaktionelle Grundlage für die ausdrücklich beschriebenen Nutzungsarten:
[§ 31 UrhG](https://www.gesetze-im-internet.de/urhg/__31.html).

## Weitere Messe-News 2027

Am 11.12.2026 auf den offiziellen Veranstalterseiten geprüft:

- HISWA te Water: 1.–5. September 2027, Bataviahaven Lelystad.
  [Veranstalter](https://www.hiswatewater.nl/)
- METSTRADE: 16.–18. November 2027, RAI Amsterdam.
  [Veranstalter](https://www.metstrade.com/registration)

Beide Karten enthalten keine unbekannten Standnummern. Die gelieferten Logos stehen rechts
auf weißem Grund mit 32px Innenabstand. Mobil folgen sie unter dem linksbündigen Text.
Die HISWA-Datei wurde unverändert übernommen. Für METSTRADE wurde die im gelieferten EPS
enthaltene 1920×504-Pixel-TIFF-Darstellung verlustfrei als PNG für Browser bereitgestellt.
Die Darstellung wurde visuell geprüft. Texte sind in DE/EN/FR/NL/ES vorhanden.

## Bilderpaket vom 11.12.2026

Die acht bereitgestellten Originalbilder werden ohne Neuberechnung mit lesbaren ASCII-Dateinamen
im ZIP gebündelt. Die Quelldateien auf dem Marketing-Laufwerk bleiben unverändert.
Download-ID `images` nutzt dieselbe Sitzungs-, Freigabe- und Zustimmungsprüfung wie Logos und Video.
Paket und Originale bleiben außerhalb von Webroot und Git; die Downloadkarte steht in allen fünf Sprachen bereit.
