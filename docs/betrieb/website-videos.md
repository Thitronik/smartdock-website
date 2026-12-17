# Website-Videos und zentrales Videoarchiv

Stand: 17.12.2026. Ausgang PR 112 / lokaler Commit e29e585.

## Motive und Auslieferung

Der Header behält das bestätigte alte Hafen-/Yachtmotiv aus
`Imagevideos/_Archiv/smartdock_home_video (1080p).mp4`. Die zwischenzeitliche
Ersetzung durch die Präsentation wurde korrigiert. Das wiederhergestellte
Full-HD-Original wurde bytegleich geprüft (13.547.564 Bytes). Für die laufende
Website wird derselbe Clip als kleinere 720p-Webkopie ohne Tonspur verwendet:
`/media/videos/smartdock-home-720p-web.mp4`, 4.272.165 Bytes. Motiv, Schnitt und
Bildfrequenz bleiben erhalten; die Auflösung und Kompression sind angepasst.
Das alte Original bleibt für zwischengespeicherte Einbindungen verfügbar.

Nur die untere Section verwendet die neue Präsentation aus
`presentingsmartdock_1920x1080_smartdock_20261112.mp4`, in allen fünf Sprachen.
Sie kommt jetzt aus dem bereits bestehenden Hetzner-Projekt **Thitronik Video**,
Bucket **thitronik-videoarchiv**, Standort Nürnberg, Unterordner **SMARTDOCK/website**:

https://thitronik-videoarchiv.nbg1.your-objectstorage.com/SMARTDOCK/website/smartdock-presentation-20261112-web.mp4

Die Full-HD-Webkopie hat 19.349.997 Bytes statt zuvor 53.544.400 Bytes. Beide
Webkopien wurden mit H.264, CRF 25, begrenzter Spitzenbitrate und Fast Start
(moov vor mdat) ohne Tonspur erzeugt. Die Originaldateien bleiben unverändert.
Der Speicherumzug allein ist kein garantierter Geschwindigkeitsgewinn; die
kleineren Dateien reduzieren zusätzlich die erforderliche Datenmenge.

## Einbindung und Kompatibilität

`src/site-video.js` enthält die getrennten Quellen für Header und Präsentation.
Beide starten automatisch, stumm und in Schleife, inline, ohne native Controls,
Klickpause, Tab-Fokus, Bild-in-Bild oder Fernwiedergabe. Der WiPro-Build übernimmt
dieselben Eigenschaften. Kein Vimeo-Aufruf und kein Eingriff in Formulare,
Versand, Konten oder Datenbanken. Geschützte Händlerdownloads bleiben unverändert.

`public/media/videos/.htaccess` leitet die fünf bisherigen Präsentationsadressen
auf das Videoarchiv um, damit zwischengespeicherte Pakete weiterhin funktionieren.
Das alte Header-Original ist ausdrücklich von dieser Weiterleitung ausgenommen.
Die neue Webkopie liegt separat im Object Storage und nicht im öffentlichen Git.
Bei neuen Hostinginstallationen muss die lokale Header-Webkopie zusätzlich zum
Code bereitgestellt werden. Bucket-Policy: nur GetObject auf die neue konkrete
Marketingdatei ergänzt; bestehende Richtlinien erhalten, keine öffentlichen
Schreibrechte oder Verzeichnisauflistung. Cache-Control: ein Jahr, immutable;
Inhaltsänderungen benötigen daher einen neuen Dateinamen.

## Veröffentlichung und Prüfung

Release `20261217storage1`, gezielter Patch aktueller Livepakete mit erhaltenen
zusätzlichen ACU-Inhalten. 115 Tests, Root-/Pages-Build, 60 Redirectfälle bestanden.
Root-Vorschau sowie Live und Test: beide Motive laden, Header 1280 Pixel und
Präsentation 1920 Pixel, readyState 4, ohne Controls und stumm. Alte Live-
Präsentationsadresse liefert HTTP 302 zum neuen Ziel, Object Storage HTTP 200
mit video/mp4 und Accept-Ranges. Endgültige Bereinigung und Widerruf des
vorübergehenden Uploadzugangs werden nach Freigabe im PR dokumentiert.
