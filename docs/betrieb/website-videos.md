# Website-Videos ohne Vimeo

Stand: 17.12.2026, zweite Änderung. Ausgang: PR 111 / lokaler Commit ae4a5c8.

Alle eingebundenen Websitevideos verwenden jetzt dieselbe Präsentation:
`presentingsmartdock_1920x1080_smartdock_20261112.mp4`. Das gilt für den
Hintergrund oben und die Präsentation nach „Für Boote jeder Größe“ sowie für
DE/EN/FR/NL/ES. Damit ersetzt der neue Auftrag die vorherige Motiv-/Sprachauswahl.

Die Videos starten automatisch, stumm und in Endlosschleife. Native
Bedienelemente, Bild-in-Bild und Fernwiedergabe sind deaktiviert. Das Video ist
nicht per Tab fokussierbar, hat keine Klickbedienung und öffnet kein Video-
Kontextmenü. Die Darstellung bleibt oben flächig, unten vollständig sichtbar.
Anwendungsinhalte, Formulare und geschützte Händlerdownloads bleiben unverändert.

## Bereitstellung

`src/site-video.js` enthält die gemeinsamen Eigenschaften. Der gezielte Eingriff
im übernommenen Bündel entfernt die bisher ausdrücklich aktivierten Controls
und deaktiviert Pointerereignisse. Der WiPro-Build übernimmt dieselbe Änderung.
Lade-/Fehlerzustand reagiert weiterhin auf tatsächliche Videodaten.

Das Original liegt unter Smartdock/Bilder, Videos/Video/Imagevideos/_Presenting SMARTDOCK
in der Marketingablage und bleibt unverändert. Es enthält HEVC. Mit macOS
avconvert Preset1920x1080 wurde eine browserkompatible H.264-Kopie mit Fast Start
(moov vor mdat) erzeugt: 53.544.400 Bytes, Full HD.

Öffentlicher Websitepfad: `/media/videos/smartdock-presentation-20261112-h264.mp4`.
Die große Mediendatei wird separat auf Hetzner bereitgestellt und liegt nicht
im öffentlichen Git. Neue Hostinginstallationen benötigen diese Datei zusätzlich
zum Code. Bestehende ältere Medien werden nicht gelöscht.

Release: `20261217loop1`. Aktuelle Livepakete gezielt gepatcht, um zusätzliche
bestehende ACU-Inhalte zu erhalten. HTML-Einstiege erhalten nur die neue
Versionskennung. Keine Änderung an Konto-, Versand- oder Datenbankfunktionen.

Prüfung: 115 Tests, Root-/Pages-Build, 60 Redirectfälle und Syntax der gezielt
angepassten Livepakete bestanden. Tests prüfen gemeinsame Datei in allen Sprachen,
Autoplay, Mute, Loop, Inline, fehlende Controls, Fokus und Kontextmenübehandlung.
Browser- und Veröffentlichungsnachweise stehen im zugehörigen PR.
