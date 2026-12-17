# Website-Videos ohne Vimeo

Stand: 17.12.2026. Ausgang: PR 110 / lokaler Commit 37570d1.

Die Startseite verwendet native HTML-Videos. Der Hintergrund bleibt das vom
Auftraggeber bestätigte Motiv `smartdock_home_video (1080p).mp4` (19 Sekunden,
1920 × 1080), stumm, in Schleife und mit Inline-Wiedergabe auf Mobilgeräten.
Die Präsentation nach „Für Boote jeder Größe“ verwendet Französisch bei `fr`,
Englisch bei DE/EN/NL/ES. Ein Sprachwechsel tauscht das Video über einen React-Key
auch ohne Seitenneuladen. Das Präsentationsvideo hat native Bedienelemente;
der Hintergrund bleibt ohne Bedienelemente hinter den Seiteninhalten.

Die Einbindung und Sprachauswahl liegen in `src/site-video.js`. Im übernommenen
Anwendungspaket wurden nur die zwei Videoelemente, der Sprachbezug und ein Import
geändert. Fehler-/Ladeanzeige reagiert auf tatsächliche Videodaten statt iframe-load.
Der gesonderte WiPro-Build übernimmt dieselben Änderungen.

## Bereitstellung

Die großen Originalmedien liegen separat auf Hetzner, nicht im öffentlichen Git:

| Websitepfad | Original |
| --- | --- |
| `/media/videos/smartdock-home-1080p.mp4` | `Imagevideos/_Archiv/smartdock_home_video (1080p).mp4` |
| `/media/videos/smartdock-presentation-en-20260709-h264.mp4` | `_POS-Displays/posvideo_en_smartdock_20260709.mp4` |
| `/media/videos/smartdock-presentation-fr-20261113-h264.mp4` | `_POS-Displays/posvideo_fr_smartdock_20261113.mp4` |

Die Originale stammen aus der Marketingablage unter Smartdock/Bilder, Videos/Video.
Die öffentlichen Websitekopien sind von den geschützten Händlerdownloads getrennt;
deren Anmeldung und Nutzungsbedingungen bleiben erhalten. Es gibt keine Vimeo-
Playeraufrufe mehr. Alte beschreibende Datenschutzhinweise wurden nicht umgeschrieben.
Für eine neue Hostinginstallation müssen die drei Medien zusätzlich zum Code
bereitgestellt werden. Ohne sie liefert der Code allein keine Videoinhalte.

Veröffentlichung: gezielte Änderungen an den gesicherten aktuellen Livepaketen,
Version `20261217video2`, um zusätzliche bestehende ACU-Inhalte zu erhalten.
Seiteneinstiege behalten ihre bestehenden Inhalte und erhalten die neue Bundle-URL.
Die Medienarchive enthalten nur öffentliche Videodateien mit Dateirechten 0644.

Prüfung: 115 Tests, Root-/Pages-Build, 60 Redirectfälle und Syntax der gezielt
angepassten Livepakete bestanden. Browsernachweise werden nach Veröffentlichung
im PR ergänzt. Kein Eingriff in Formulare, Versand, Datenbanken oder Konten.

Die gelieferten EN-/FR-Originale enthalten HEVC. Die Website verwendet daraus
mit macOS avconvert Preset1920x1080 erzeugte H.264-Kopien mit Fast Start
(moov vor mdat); 57.518.903 bzw. 57.817.738 Bytes. Die Originale werden nicht
überschrieben. Root und Pages: beide Videos mit readyState 4 und 1920 Pixeln
Breite geprüft, keine iframe-Player; FR→EN wechselt auch im SPA korrekt.
Desktopwiedergabe sichtbar bestätigt. Die verfügbare Viewport-Umschaltung
veränderte die Browserbreite nicht; physisches Mobilgerät nicht geprüft.
Test-HTTPS ist durch Basic Auth geschützt; ohne erneute Anmeldung dort keine
öffentliche Browsersichtprüfung. Live-Nachprüfung im PR.
