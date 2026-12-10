# Freigabe selbst geänderter Firmendaten

Händler können Firmendaten im Profil zur Prüfung einreichen. Die öffentliche Firma,
ihr Kartenpunkt und ihre bisherige Händlerfinder-Freigabe werden dabei nicht verändert.
Dies gilt auch für Änderungen nur an Firmenname, Telefon oder Website. Persönliche
Kontaktdaten der Mitarbeiter werden weiterhin direkt im nicht öffentlichen Profil gespeichert.

Admins sehen beim Firmeneintrag eine grüne Kennzeichnung und einen Vergleich der bisherigen
und beantragten Daten. Sie können den Antrag freigeben oder ablehnen. Bei Adresswechseln
werden erst nach der Annahme alte Koordinaten entfernt; der neue Punkt und die öffentliche
Händlerfinder-Freigabe müssen danach separat geprüft werden. Unveränderte Standorte behalten
bei Annahme ihre bisherige Kartenfreigabe.

Anträge und Entscheidungen werden als unveränderliche Ereignisse im vorhandenen Auditjournal
protokolliert. Eine erneute Einreichung ersetzt den vorherigen offenen Antrag mit dokumentierter
Entscheidung. Eine Firmensperre, ein inzwischen gesperrter Antragsteller oder eine Änderung der
zugrunde liegenden Firmendaten verhindern die Freigabe eines veralteten Antrags. Ein Firmen-Lock
serialisiert Einreichung und Entscheidung. Derselbe Antrag kann nicht zweimal entschieden werden.
Eine neue Datenbankmigration ist nicht nötig.

Freigaben sind ausschließlich über die bestehende Adminanmeldung möglich. Die neue Regel
ändert keine Loginrechte oder MFA-Einstellungen. UI-Rückmeldungen sind in DE/EN/FR/NL/ES vorhanden.
