# Sicherheits- und Datenschutzmodell V1

## Vertrauensgrenzen

Ein normales Konto ist entweder Eigentümer oder Schenkender im Kontext einer Liste. Alle eingeloggten Konten sehen jede Liste. Über den Teilen-Link mit zufälliger 128-Bit-Listen-ID kann jeder genau diese Liste lesen. Die ID ist hier der weitergebbare Lesezugang; keine separaten Rollen/ACLs/Share-Tokens. Es gibt keine anonyme Auflistung aller Listen und keine öffentliche Änderung. Einzelne Reservierungen bleiben für Eigentümer und Gäste verborgen. Als ausdrücklich sichtbare Ausnahme erhalten alle den allgemeinen Listenhinweis, wenn mindestens die Hälfte der noch offenen gewünschten Stücke reserviert ist; dadurch wird diese Schwelleninformation bewusst offengelegt. Der Betreiber und sein Hosting haben Dateizugriff und sind vertrauenswürdig. Fremde Shops, Formulareingaben und Uploads sind nicht vertrauenswürdig. Eine frische Installation wird vor öffentlich möglicher Fremdeinrichtung per Hosting-Zugriffsschutz gesichert.

| Bedrohung | Umsetzung / Prüfung |
|---|---|
| IDOR / Rechteausweitung | Owner-ID kommt ausschließlich aus Session. CRUD und Reservierungen prüfen Eigentümer serverseitig unter Lock. Fremde Mutationen 403. HTTP-Tests. |
| Einzelne Reservierungen verraten | Snapshot baut Wunschfelder je Eigentümer auf. Keine Reservierungsfelder an eigenen Wünschen oder fremden Nutzer-IDs/Namen für Eigentümer. Nur das boolesche Listenfeld hasManyReservations darf beim Erreichen der Hälfte wechseln. Tests prüfen diese Ausnahme und ansonsten unveränderte Eigentümer-/Gastdaten. |
| Gleichzeitige Reservierung | Gemeinsamer Lock für Lesen, Mengenprüfung und Schreiben; atomarer Rename. Test: zehn unabhängige Sessions, genau ein bzw. drei Gewinner. |
| CSRF / Session Fixation | Zufallstoken, POST, HttpOnly/SameSite-Cookie, Secure bei HTTPS, strict_mode und ID-Wechsel bei Login/Logout/Passwortwechsel. 14 Tage Inaktivitätslimit mit erneuertem Cookie, geschützten Sitzungsdateien und Sitzungsversion. |
| Brute Force | Zehn erfolglose Logins je gehashter IP in 15 Minuten, 30 Registrierungen separat; Ablaufbereinigung bei Login/Registrierung. Keine Passwort-/Tokenlogs. NAT kann mehrere Nutzer betreffen. |
| XSS | Zentrales HTML-Escaping, URL-Scheme-Liste, kein innerHTML, lokale Skripte/CSS, CSP ohne unsafe-inline, kein SVG-Upload. Test mit aktiven HTML-Strings. |
| SSRF / DNS Rebinding | Nur HTTP(S), keine Credentials/Sonderports. DNS-A-Ziele auf öffentliche IPv4 prüfen, konkret per CURLOPT_RESOLVE pinnen, Proxy deaktiviert, jeden Redirect erneut prüfen (max. 3). Kein Wechsel des aufgelösten Ziels beim Verbinden. Keine IPv6-/Übergangstunnel. Zeitlimit, Größenlimit und TLS-Prüfung. |
| Fremde Bilder / Upload | Signatur, Dimensionen und vollständige GD-Dekodierung prüfen; auf maximal 1200 Pixel verkleinern und neu kodieren, kein Vertrauen in Browser-MIME/Dateiname. Bilddateien im privaten Datenordner, Prüfsummen und feste MIME-Auslieferung, nosniff. Keine frei wählbaren Pfade, nur echte PHP-Uploads. Bilder nie als Code eingebunden. |
| Rohdaten-Download | Standardmäßig storage/data-v4 im Webroot mit geprüfter Apache-.htaccess-Sperre. Vor Veröffentlichung Kontroll- und Deny-Proben per gepinnter lokaler HTTP-Verbindung; ohne Schutz keine Migration. Optional private Ablage außerhalb des Webroots. Runtime-Verweise, Sitzungen und Altsicherungen behalten den PHP-Abbruchschutz. |
| Fehler und Datenverlust | JSON-/Schema-/Referenz-/Prüfsummenprüfung, unbekannte Version sperrt. Unveränderliche JSON-/Bilddateien, temporär schreiben + flush/fsync, atomarer Manifestwechsel unter gemeinsamem Datenlock. Abbruch vor Commit erhält alte Bytes. Einheitliche Fehler ohne absolute Pfade/Stacktraces. |
| Backup / Restore | Nur vertrauenswürdiger Betreiber per CLI oder bei gestoppten Schreibzugriffen per SFTP/Dateimanager; JSON-Dateien und Bilder gemeinsam sichern. Vor Wiederherstellung neue Instanz prüfen und aktuellen Stand sichern; kein öffentlicher Restore-Endpunkt. |

## Grenzen

Das Startbildschirm-Banner verwendet nur einen lokalen Ausblend-Zeitstempel. Manifest und App-Icons sind öffentlich und enthalten keine Kontodaten. Der Service Worker liegt im jeweiligen Installationspfad, reicht Anfragen unverändert an das Netzwerk weiter und speichert keine Seiten, APIs oder Medien im Offline-Cache. Installation gewährt keine zusätzlichen Rechte; Anmeldung und serverseitige Zugriffskontrollen bleiben nötig.

Keine Garantie gegen absichtliche Zweitkonten, bösartigen Betreiber, kompromittiertes PHP-Hosting oder Analyse von Betriebssystem-/HTTP-Timing. Anmeldung, CSRF, Mengenprüfung und atomare Transaktionen verhindern die normalen V1-Zugriffsfehler. TLS-Terminierung, Session-Speicher, Dateirechte, Backupfristen und Serverlogs liegen beim Betreiber. Keine Telemetrie, externen Webfonts oder Tracking-Skripte. Import kontaktiert einen Shop erst auf ausdrücklichen Button-Klick serverseitig.

Die Tests ersetzen kein unabhängiges Penetration Testing. Echte Apache-/Nginx-Hostingkombinationen und mobile Safari müssen vor dem jeweiligen Livebetrieb anhand der Release-Checkliste geprüft werden.


## Optionale Google-Anmeldung

OAuth/OIDC-Codefluss mit PKCE, CSRF-geschütztem POST-Start, einmaligem Session-State und Nonce. Signierte ID-Tokens werden mit der mitgelieferten JWT-Bibliothek auf feste Google-Issuer, RS256, Audience, Zeitgrenzen und bestätigte E-Mail geprüft. Die dauerhafte Zuordnung nutzt die Google-Subject-ID; keine automatische Verknüpfung anhand der E-Mail. Verknüpfen verlangt die bisherige Authentifizierung und ist an User-ID/Sitzungsversion gebunden. Google-only-Konten müssen für Änderungen/Löschung frisch dasselbe Google-Konto bestätigen. Trennen ohne lokale Anmeldemöglichkeit ist gesperrt. Der Dummy-Hash zum zeitlich einheitlichen Passwortvergleich darf niemals eine Anmeldung bei einem Google-only-Konto ermöglichen.

Keine Access-/Refresh-/ID-Tokens in Storage oder Logs; nur ein geschützter öffentlicher JWK-Cache. Ohne Nutzerklick keine Google-Anfragen im Browser. Die CSP erlaubt bei konfiguriertem Provider lediglich die notwendige Formularweiterleitung nach `accounts.google.com`; Skripte und Bilder bleiben lokal. [Einrichtung und Nachweise](GOOGLE_LOGIN.md).

Die manuelle Google-Bildersuche wurde entfernt. Eingegebene direkte Bildadressen durchlaufen weiterhin dieselben öffentlichen DNS-/Redirect-/MIME-/Größenprüfungen wie Shop-Bilder und werden nur lokal ausgeliefert.

Öffentliche Listen enthalten außer dem allgemeinen booleschen Schwellenhinweis keine Reservierungsdetails oder Konto-/Sitzungsdaten. Medien enthalten weiterhin keine Reservierungsinformationen. Bilder mit `share` müssen zur zugehörigen Liste gehören; Sitzungs-Vorschauen bleiben geschützt. Rücksprünge nach Anmeldung akzeptieren nur Listen-IDs. Der öffentliche Link kann weitergegeben werden; kein Widerruf einzelner Empfänger ohne Löschen der Liste. Die Ansicht wird nicht im Offline-Cache gespeichert und ist für Suchmaschinen mit `noindex, nofollow` markiert.


## Dauerhafte Anmeldung

Das Cookie und die Sitzung gelten 14 Tage seit der letzten Nutzung. Der Server erneuert das Cookie bei jeder Anfrage; Browser-Neustarts beenden die Anmeldung nicht. Die App speichert Sitzungen in einem eigenen Ordner `sessions/` im konfigurierten Datenordner, unabhängig von `session.save_path` und von kürzeren Garbage-Collection-Fristen anderer PHP-Anwendungen. Sitzungsdateien haben den PHP-Abbruchschutz wie der übrige Storage, Dateirechte 0600 und einen exklusiven Lock während der Anfrage. Neue IDs haben 256 Bit Zufall; unbekannte, gelöschte und abgelaufene IDs werden im Strict Mode verworfen.

Nach exakt 14 Tagen ohne Nutzung liefern Dateien keine Anmeldedaten mehr, auch wenn die automatische Bereinigung noch nicht gelaufen ist. Logout und ID-Wechsel leeren die alte Datei unter demselben Lock; wartende Anfragen können sie nicht mit alten Zugangsdaten wiederherstellen. Passwort-/Provider-Änderungen und Kontolöschung werden weiter anhand der Sitzungsversion geprüft. Google-OAuth-State (zehn Minuten) und frische Kontobestätigung (fünf Minuten) behalten ihre bisherigen Fristen.

Bei diesem Update müssen Nutzer sich einmal neu anmelden; alte Sitzungen im PHP-Standardspeicher werden nicht migriert. Bei Umzug/Restore den Sitzungsordner nicht übernehmen. Wer Cookies oder den Sitzungsordner löscht, muss sich erneut anmelden.


## Schema 4: JSON und Bilder

Dauerhafte Bilder werden nicht mehr als Base64 in JSON gespeichert. JSON-Sammlungen und Bilddateien liegen standardmäßig im Webroot unter `storage/data-v4/`. Die mitkopierte Apache-Regel `Require all denied` wird vor dem ersten Schreiben per HTTP geprüft. Ein öffentlicher Zufallswert dient als Erreichbarkeitskontrolle, JSON-/Bild-Testdateien müssen HTTP 403 liefern. Proben enthalten keine Nutzerdaten und werden entfernt. Der Nachweis ist an Pfad, Host und Regeln gebunden; der Betreiber muss spätere Serverkonfigurationsänderungen prüfen. Ein PHP-geschützter relativer Verweis macht den Bestand kopierbar. APIs und öffentliche Teilen-Ansichten geben keine privaten Pfade oder internen Bilddateinamen aus.

Die Migration prüft alte Schemata 1–3, sichert die ursprünglichen Bytes und verifiziert alle neuen JSON-/Bildreferenzen vor dem Umschalten. Die alte Datei erhält einen Schema-4-Verweis, den alter Code ablehnt. Sitzungen, Konten und Reservierungen bleiben erhalten. Beschädigte Daten werden nicht still durch vorherige Generationen oder leere Dateien ersetzt. Für konsistente Verzeichnissicherungen sperrt das CLI-Werkzeug Schreibvorgänge; laufende ungefilterte SFTP-Kopien sind nicht konsistent. [Details](STORAGE.md).

Der einmalige Browser-Migrationslauf erlaubt nur die festgelegte Schema-Umstellung unter Lock, per CSRF-geschütztem POST und ohne frei wählbare Pfade oder Datenausgabe. Nach vollständiger Verifikation sperrt eine geschützte Abschlussmarkierung weitere Läufe; das Skript löscht sich. Scheitert die Löschung, wird ausdrücklich zum Entfernen aufgefordert.

## Admin-Statistik

`isAdmin` ist ein optionales, streng boolesches Benutzerfeld in Schema 4; fehlende Werte gelten als false. Betreiberwerkzeuge können es vergeben. Als gezielte Ausnahme wird nach erfolgreicher OIDC-Prüfung für `juergen.sussner@gmail.com` automatisch true gespeichert. Entscheidend ist ausschließlich die bestätigte E-Mail aus dem geprüften Google-ID-Token; frei eingegebene Benutzernamen, Formulardaten und ähnliche Adressen lösen keine Vergabe aus. Andere neue Konten über Setup, Registrierung oder Google erhalten false; Kontoformulare übernehmen das Feld nicht. Jede Statistikabfrage prüft den aktuellen Datensatz und die Sitzungsversion unter Lesesperre. Ein entzogenes Flag wirkt sofort. Die Seite akzeptiert nur GET/HEAD, zeigt keine Reservierungszahlen oder personenbezogene Details und erweitert keine Rechte an fremden Listen.

## Private Kaufpreise

Kaufpreise gehören zum Reservierungsdatensatz und werden ausschließlich über die aktuelle Session-User-ID unter exklusiver Datensperre geändert. Kein Rollen- oder Admin-Override. Der Snapshot ergänzt sie nur bei eigenen Reservierungen und berechnet nur daraus das persönliche Budget. Öffentliche Listen und Eigentümeransichten bleiben unverändert, auch wenn Kaufpreise gespeichert werden. Die Admin-Statistik enthält keine Kaufpreisdaten. Leere Eingaben werden als null, Beträge als ganze Centzahlen validiert; bestehende Reservierungen ohne Feld bleiben gültig.

Der Kaufstatus `isPurchased` ist ebenfalls privat und wird unabhängig vom Preis gespeichert. Die Änderung prüft dieselbe aktuelle Reservierungs-User-ID unter Transaktionssperre und erfordert POST sowie CSRF. Direkte Preisänderungen setzen oder löschen den Status nicht. Auch Admins erhalten keine fremden Kaufmarkierungen.

Die optionale Reservierungskategorie ist ebenfalls privat. Ändern kann sie ausschließlich der reservierende Nutzer per POST mit CSRF unter Transaktionssperre. Eigentümer, andere Schenkende, öffentliche Ansichten und Admin-Statistiken erhalten weder fremde Kategorien noch deren Teilsummen. Kategorieänderungen erzeugen keine öffentlichen Aktivitätsereignisse.

## Private Löschhinweise

Private Löschhinweise liegen als optionales Feld `reservationNotices` im jeweiligen Benutzerdatensatz. Beim Löschen eines Wunsches oder einer ganzen Liste werden die Empfänger vor dem Entfernen der Reservierungen ermittelt und die Hinweise im selben atomaren Commit gespeichert. Sie enthalten nur eine zufällige Hinweis-ID (die frühere Reservierungs-ID), die Eigentümer-ID, Wunsch-/Listentitel und Löschzeitpunkt, keine Bilder, Produktlinks, Kaufpreise oder Kaufmarkierungen. Der Snapshot gibt ausschließlich die eigenen Hinweise aus; öffentliche Benutzerprojektionen, geteilte Listen und Statistiken enthalten sie nicht. `dismissReservationNotice` bestätigt ausschließlich einen eigenen Hinweis per POST mit Session und CSRF; übergebene fremde User-IDs sind wirkungslos. Die Bestätigung erzeugt kein öffentliches Ereignis. Hinweise bleiben unabhängig von der 30-Tage-Ansicht und der 500-Ereignis-Grenze bis zur Bestätigung erhalten. Kontolöschung entfernt die eigenen Hinweise und anonymisiert Eigentümer-IDs in fremden Hinweisen; Wunsch-/Listentitel bleiben dort als privater Löschkontext erhalten. Bestehende Benutzer ohne dieses Feld bleiben gültig. Alte, bereits gelöschte Reservierungen werden nicht rekonstruiert.

## Änderungen der letzten 30 Tage

Die nur nach Anmeldung erreichbare Änderungsseite zeigt ausschließlich öffentliche Inhaltsänderungen und neue Konten mit Anzeigenamen, ohne E-Mail-/Provider-/Rolleninformationen. Eigene Aktionen werden ausgeblendet. Neue Objekt-Ereignisse speichern öffentliche Titel, interne Objekt-/Listen-IDs und ausgewählte öffentliche Vorher-/Nachher-Werte. Beschreibung, Bild und Produktlink werden nur als geänderte Felder protokolliert, ohne deren Inhalte zu kopieren. Die erlaubten Felder, Typen und Längen werden strikt validiert. Ausgaben werden als Text escaped und Links ausschließlich aus validierten internen IDs erzeugt; entfernte Objekte erhalten keine toten Links.

Das auf 500 Einträge begrenzte Protokoll wird aus dem validierten Datenstand im selben atomaren Commit erzeugt. Reservierungen, Kaufpreise, Kaufstatus und Kategorien können den öffentlichen Sequenzzähler nicht erhöhen. Nur Einträge der letzten 30 Tage bis zur aktuellen Serverzeit werden angezeigt. Zeitpunkte in der Zukunft werden nicht vorzeitig angezeigt. Besuche verbrauchen keine Einträge und schreiben keine Cursorwerte. Alte activityCursor-Werte bleiben privat und ungenutzt. Aktive Ereignisse gelöschter Nutzer werden entfernt; Sicherungen behalten ihre bisherige Aufbewahrung.

## Öffentlicher Erhalten-Status

`setWishReceived` erfordert die aktuelle Eigentümerschaft unter exklusiver Transaktionssperre, POST und CSRF. Admins und Schenkende haben keine Ausnahme. Explizite Werte vermeiden versehentliche Toggle-Wiederholungen. Der Status wird öffentlich angezeigt und protokolliert; er ist unabhängig von der privaten Kaufmarkierung `isPurchased`. Fehlende Bestandswerte gelten als false. Reservierungen, private Kaufpreise, Kategorien und Kaufmarkierungen bleiben beim Statuswechsel gespeichert, werden aber für erhaltene Wünsche standardmäßig nicht ausgegeben und niemals in persönliche Summen eingerechnet. Die Leseoption `includeReceivedReservations=1` ergänzt nur die eigenen gespeicherten Angaben an sichtbaren erhaltenen Wünschen. Sie erlaubt weder Zugriff auf fremde Kaufdaten noch auf vom Besitzer verborgene Einträge; insbesondere gewährt sie keine Admin-Ausnahme. Neue Reservierungen und Reservierungsbearbeitungen werden unter derselben Sperre mit 409 abgewiesen, auch bei veralteter Browseransicht; die eigene Freigabe bleibt möglich. Eine erneute Öffnung stellt nur noch vorhandene Reservierungen wieder her. Geteilte Listen und Eigentümer erfahren keine Reservierungsidentitäten. Der Erhalten-Status betrifft den ganzen Wunsch, nicht einzelne Stücke.

## Besitzerwahl für erhaltene Wünsche

`receivedVisibleToAll: false` beschränkt bereits erhaltene Wünsche einer Liste auf deren aktuellen Besitzer. Die Wahl ist pro Liste, wird strikt als Boolean validiert und kann ausschließlich der Besitzer per POST mit CSRF ändern. Admin-Rechte gewähren keinen Zugriff auf fremde verborgene Wünsche. Fehlende Bestandswerte gelten als true. Die gemeinsame Sichtbarkeitsprüfung schützt den Snapshot, geteilte Listen und Bildabrufe; fremde Wunschzähler schließen verborgene Einträge aus. Der Aktivitätsverlauf filtert auch frühere Ereignisse des aktuell verborgenen Wunsches. Bei dessen endgültigem Löschen werden die identifizierenden Ereignisse entfernt, damit sie nach Wegfall des Wunschdatensatzes nicht wieder erscheinen. Die Sichtbarkeitswahl selbst wird nicht öffentlich protokolliert. Offene Wünsche und öffentliche Listeninformationen bleiben sichtbar; die bisherigen Admin-Gesamtstatistiken zählen weiterhin alle gespeicherten Wünsche, ohne deren Inhalte auszugeben. Bereits zuvor von anderen Personen gelesene Inhalte können dadurch nicht zurückgenommen werden.
