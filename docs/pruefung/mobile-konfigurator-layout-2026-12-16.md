# Mobile Konfiguratorbedienung

Auftrag: Vor/Zurück nebeneinander, Frage stellen in Schritt 1 neben Weiter,
Einbau-Aufpreis unter der Überschrift, Beträge mit Währung ohne Zeilenumbruch.
Ausgang: PR 106 / `70b286594d495c3b197b84d28ae60131256758d1`.

Die übernommenen Anwendungspakete erhalten nur zusätzliche Klassen an den
Konfigurator-Aktionsgruppen, Einbaukarte und Preisspannen. Lesbare CSS-Regeln
stehen in `src/configurator-mobile.css` und werden an beide Anwendungssheets angehängt.
Unter 640px stehen erster/letzter Navigationsbutton in zwei gleich breiten Spalten.
Frage stellen steht bei drei/vier Aktionen darunter, beim ersten Schritt links neben
Weiter. Der PDF-Button bleibt auf der Abschlussseite in einer eigenen Zeile.
Aufpreis wird unter der Überschrift links ausgerichtet. Preis und Währung bleiben
zusammen; Gesamtbetrag erhält kleinere responsive Schrift.

110 Tests, Root-/Pages-Build, 60 Redirectfälle erfolgreich. Browser lokal: 360px
Schritt 1 beide Buttons y=737,5; Systemauswahl Zurück/Weiter y=3503, Frage stellen
in der folgenden Zeile; Einbau +2.000,00 € einzeilig; Abschluss Zurück/Anfragen auf
gleicher Höhe. 320px: 3.250,00 € zusammenhängend, Dokumentbreite 320px ohne Überlauf.
Keine echte Anfrage abgesendet. Physisches Huawei P30 Pro nicht verfügbar.

Live-Pakete und Stylesheets werden vor der Veröffentlichung erneut gesichert und
gezielt ergänzt, damit parallel veröffentlichte ACU-/Text-/Kartenänderungen erhalten bleiben.
