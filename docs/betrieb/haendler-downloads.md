# Händlerressourcen

Der Händlerbereich bietet die Unterseiten `haendlerbereich/news/` und
`haendlerbereich/downloads/`, jeweils auch unter EN/FR/NL/ES. Die vorhandene
Website-Hülle und der getrennte Händlerlogin bleiben erhalten. Nicht nutzbare
Kacheln sind mit „Under Development“ gekennzeichnet.

## Geschützte Originaldateien

Die bereitgestellten Originale liegen ausschließlich im privaten Hetzner-Verzeichnis
`smartdock-private-live/dealer-downloads/` bzw. `smartdock-private-test/dealer-downloads/`:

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
