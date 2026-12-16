# Händlerkarte auf kleinen Displays

Ausgang: `73f0a463817a761904c6b5c0c0e0a2f0435f9425` (Bilderpaket, PR 105).
Gemeldet: iPhone, Händlerauswahl im Konfigurator führt zu `Invalid LatLng object: (NaN, NaN)`.
Die elf am 16.12.2026 öffentlich ausgelieferten Händler haben gültige Koordinaten.

Die beiden Anwendungspakete starteten `flyTo` auch bei ausgeblendeter Karte. Die gemeinsame
Kartensteuerung wartet jetzt auf messbare Containermaße, aktualisiert Leaflets Größe und
zentriert ohne Fluganimation. ResizeObserver berücksichtigt den Wechsel Liste/Karte sowie
Bildschirmgrößenänderungen. Nicht endliche, leere und außerhalb des Bereichs liegende
Koordinaten werden weder als Marker noch für die Kartenansicht verwendet. Beide
Konfigurator-/Händlerfinder-Implementierungen verwenden dieselbe Prüfung.

Validierung: 110 Tests, Root-/Pages-Build, 60 Redirectfälle bestanden. Neue Fälle prüfen
versteckte/angezeigte Container, wiederholte Auswahl, Aufräumen und ungültige Koordinaten.
Lokaler Browser: Horn, Einbauservice, Thitronik, Wechsel Liste/Karte und Yachtservice Wedel
bei 390px ohne Fehler; anschließender Desktopvergleich ohne Absturz. Keine Anfrage abgesendet.
Ein physisches iPhone/Safari wurde nicht getestet; der Originalabsturz wurde in der
verfügbaren Browserengine nicht reproduziert. Die Korrektur beseitigt die identifizierten
Risiken der Kartensteuerung, ein iPhone-Nachtest bleibt notwendig.

Vor Veröffentlichung wurden aktuelle Live-Pakete gesichert. Sie enthalten zusätzliche
ACU-Installationsinhalte und Textänderungen, die noch nicht im lokalen Ausgangsbaum liegen.
Für Hetzner wird die Kartenkorrektur gezielt auf diese aktuellen Pakete angewandt; diese
fremden Änderungen werden nicht zurückgesetzt. Das GitHub-PR enthält nur die Kartenänderung.
