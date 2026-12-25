# MyWish 🎁

Eine kleine, selbst gehostete Wunschwelt für Freunde und Familie. PHP 8.2+, HTML, CSS, Vanilla JavaScript und private JSON-Dateien und separate Bilddateien. Keine Datenbank, kein Composer, kein Node, kein Cron und kein SMTP im Betrieb.

## V1

- Browser-Erstinstallation, Registrierung, Login, Abmelden, eigenes Konto und Passwort ändern, Konto löschen. Optional [mit Google anmelden](docs/GOOGLE_LOGIN.md), einschließlich ausdrücklicher Kontoverknüpfung.
- Neue Passwörter: mindestens 8 Zeichen, maximal 72 UTF-8-Bytes. Sonderzeichen sind optional. Bestehende Passwörter bleiben gültig.
- Jede Liste hat einen **Teilen**-Knopf mit öffentlichem Link auf Basis ihrer zufälligen ID. Empfänger sehen nur diese Liste ohne Anmeldung; zum Reservieren führt der Link zur Anmeldung und danach zurück. Auf Handys wird die native Teilen-Funktion genutzt, sonst der Link kopiert.
- Alle angemeldeten Nutzer sehen alle Listen. Genau ein Eigentümer bearbeitet eine Liste und ihre Wünsche. Andere Nutzer können eine Einheit pro Wunsch reservieren und ihre Reservierung wieder freigeben.
- Einzelne Reservierungen bleiben für Eigentümer und Gäste verborgen. Als allgemeiner Hinweis erscheint für alle „Achtung, auf dieser Liste ist schon viel reserviert.“, sobald mindestens die Hälfte der noch offenen gewünschten Stücke reserviert ist. Eigentümer sehen zusätzlich die Anregung „überleg mal ob dir noch weitere Wünsche einfallen“. Der Hinweis nennt keine Zahlen oder Namen. Es gibt keine privaten Listen oder Kinderprofile. Konten mit `isAdmin: true` können zusätzlich eine reine Statistikseite ansehen. Das V1-Grundmodell aus [Epic #3](https://github.com/JuergenSu/MyWish/issues/3) wird um öffentliche Teilen-Links ergänzt.
- Listen mit Anlass, Datum, Beschreibung und Cover; Wünsche mit optionalem Shoplink, Bild, EUR-Preis und Menge (1–99).
- Nur der Listenbesitzer kann einen Wunsch als erhalten (auch selbst gekauft) markieren oder wieder öffnen. Offene Wünsche stehen oben, erhaltene darunter in einem zunächst eingeklappten Bereich. Der Besitzer kann dort mit „Für alle sichtbar“ je Liste wählen, ob erhaltene Wünsche öffentlich oder nur für ihn sichtbar sind; Änderungen am Haken werden direkt gespeichert. Standardmäßig bleiben sie für alle sichtbar. Erhaltene Wünsche sind nicht neu reservierbar. Unter „Meine Reservierungen“ bleiben sie zunächst ausgeblendet und können mit „Bereits erhaltene einblenden“ zusätzlich angezeigt werden – für die eigenen Reservierungen auch dann, wenn der Listenbesitzer den Erhalten-Bereich nur für sich sichtbar gemacht hat. Sie zählen weiterhin nicht zu den offenen Reservierungen, Summen oder der 50-%-Warnung. Bestehende Reservierungsdaten bleiben für ein Rückgängigmachen gespeichert; der Status gilt für den gesamten Wunsch, auch bei mehreren Stück.
- Optionaler Produktimport mit Vorschau (OpenGraph, Twitter Cards, JSON-LD, Produktgalerien und Amazon.de-Produktfelder). Eingaben prüfen und explizit speichern; ein manueller Wunsch funktioniert immer.
- Meine Reservierungen nach beschenkter Person und darin nach Kategorie gruppiert, mit „Reserviert am“-Datum, privatem Haken „Schon gekauft“, privaten Kaufpreisen und Kategorien (Ostern, Geburtstag, Nikolaus, Weihnachten, Sonstiges; ohne Auswahl Sonstiges). Die Kopfzeilen der Kategoriegruppen zeigen verplante Beträge sowie reservierte und gekaufte Stücke (Kaufpreis, sonst Wunschpreis; fehlende Preise werden gekennzeichnet). Suche über Listen/Anzeigenamen, mobile Oberfläche und Formulare ohne JavaScript.
- Löscht jemand einen reservierten Wunsch oder die ganze Liste, erhalten die betroffenen Schenkenden unter „Meine Reservierungen“ einen privaten Hinweis mit Wunsch- und Listenname. Er bleibt unabhängig vom 30-Tage-Protokoll bis zur Bestätigung mit „Verstanden“ erhalten. Der gelöschte Wunsch verschwindet aus Listen, Reservierungen und Summen. Bereits vor diesem Update gelöschte Reservierungen lassen sich nicht nachträglich zuordnen.
- Installationsbanner auf dem Handy: Android-Installationsdialog oder iPhone-Anleitung für den Home-Bildschirm; App-Manifest und lokale Icons, auch im Unterordner.

## Änderungen der letzten 30 Tage

Die über den Menüpunkt „Änderungen“ erreichbare Seite zeigt die gespeicherten Änderungen anderer Personen der letzten 30 Tage nach Datum gruppiert, mit einer Datumsüberschrift je Tag und Uhrzeit je Eintrag (Europe/Berlin): neue Konten sowie hinzugefügte, geänderte und gelöschte Listen und Wünsche. Listen und vorhandene Wünsche sind direkt verlinkt. Bei Änderungen stehen die betroffenen Felder dabei; kurze Werte wie Titel, Preis und Menge werden mit vorherigem und neuem Wert angezeigt. Bei Beschreibungen, Produktlinks und Bildern wird nur das geänderte Feld genannt. Gelöschte Wünsche verweisen auf die verbleibende Liste; entfernte Listen erhalten keinen toten Link.

Die Übersicht bleibt bei weiteren Seitenaufrufen, Abmeldungen und Gerätewechseln sichtbar, bis die Einträge aus dem 30-Tage-Fenster fallen. Sie benötigt keinen ersten Besuch und verändert keine Benutzer- oder Besuchsdaten. Frühere activityCursor-Werte bleiben lesbar, werden aber nicht mehr verwendet. Öffentliche Erhalten-Markierungen und deren Rücknahme erscheinen als Statusänderung. Eigene Änderungen, Reservierungen, Kaufpreise, private Kaufmarkierungen, Kategorien, Anmeldungen und Rechteänderungen erscheinen nicht.

Noch vorhandene Ereignisse der letzten 30 Tage erscheinen automatisch; bereits aus dem begrenzten Protokoll entfernte Einträge werden nicht rekonstruiert. Die JSON-Ablage hält höchstens 500 Ereignisse vor; bei einem vollen Protokoll innerhalb des Zeitfensters weist die Oberfläche auf die Begrenzung hin. Neue Ereignisse speichern kompakte öffentliche Titel, interne IDs und ausgewählte frühere/neue öffentliche Werte, keine Bildbytes, vollständigen Beschreibungen oder Shoplinks. Ältere Ereignisse ohne Details bleiben im Zeitfenster sichtbar und werden entsprechend gekennzeichnet; fehlende Historie wird nicht erfunden. Gelöschte Konten werden aus der aktiven Ereignisliste entfernt. Kein erneuter Migrationslauf erforderlich.

## Admin-Statistik

Unter `index.php?page=admin` sehen ausschließlich angemeldete Konten mit **`isAdmin: true`** zusammengefasste Zahlen: Benutzer, Listen, Wünsche, gewünschte Stücke, Bilder, Produktlinks und Anmeldemöglichkeiten. Der Link **Admin-Statistik** erscheint für diese Konten unter „Mein Konto“ und am Seitenende. Die Seite enthält keine Änderungsfunktionen. Reservierungen und einzelne Konten oder Listen werden nicht angezeigt; Admins erhalten keine zusätzlichen Bearbeitungsrechte an fremden Listen.

Standardmäßig starten neue und bestehende Konten ohne Admin-Rechte. **Ausnahme:** Das Google-Konto mit der bestätigten Adresse `juergen.sussner@gmail.com` erhält bei Google-Anmeldung, Verknüpfung oder erneuter Google-Bestätigung automatisch `isAdmin: true`. Bei einem bestehenden Passwort-Konto zuerst anmelden und Google unter „Mein Konto“ verknüpfen. Ein frei eingegebener Benutzername oder eine normale Registrierung mit dieser Adresse reichen nicht aus. Die Rolle wird dauerhaft im Benutzer-Datensatz gespeichert. Eine manuelle Rückstufung wird bei der nächsten bestätigten Google-Anmeldung durch diese Regel wieder aufgehoben. Ein fehlendes Flag in vorhandenen Schema-4-Daten gilt als `false` und wird beim nächsten Schreiben ergänzt. Es ist keine erneute Browser-Migration nötig. Das Flag ist ausschließlich ein JSON-Boolean (`true` oder `false`), kein Text. Versionierte JSON-Dateien wegen ihrer Prüfsummen nicht direkt bearbeiten.

Der Betreiber kann ein vorhandenes Konto über die Kommandozeile freischalten. Das Werkzeug verwendet die bestehende `config.php` und schreibt unter der normalen Datensperre:

```sh
php tools/set-admin.php --web-root=/home/konto/public_html --username=kennung --enable
php tools/set-admin.php --web-root=/home/konto/public_html --username=kennung --disable
```

Den tatsächlichen DocumentRoot und die Benutzerkennung einsetzen. Der Datenbestand muss bereits eingerichtet oder migriert sein. Änderungen gelten sofort, auch für bestehende Sitzungen. Normale Registrierung und Kontoformulare können das Flag nicht vergeben oder ändern. Die Google-Anmeldung vergibt es ausschließlich für die oben genannte bestätigte Adresse. Das Werkzeug ist über HTTP nicht aufrufbar.

## Anleitung für Nutzer

Die öffentliche [Anleitung](anleitung.php) erklärt Anmeldung, Wunschlisten, Bilder, Teilen und Reservieren in einfacher Sprache. Nach dem Deploy ist sie unter `anleitung.php` im App-Ordner und über den Link **Anleitung** am Seitenende erreichbar. Sie benötigt keine Anmeldung und lässt sich direkt weitergeben oder über den Browser drucken.

## Auf dem Handy installieren

Nach der Einrichtung erscheint oben in der mobilen Browseransicht ein Hinweis. Unter Android öffnet **Hinzufügen** den Installationsdialog, sobald der Browser die App als installierbar meldet. Andernfalls zeigt **So geht’s** den Weg über das Browsermenü. Auf dem iPhone: **Teilen → Zum Home-Bildschirm → Hinzufügen** (bei fehlendem Menüeintrag in Safari öffnen).

Für die Installation ist HTTPS nötig; localhost funktioniert für Entwicklung ebenfalls. Im installierten App-Modus bleibt das Banner verborgen. Schließen blendet es auf diesem Browser für sieben Tage aus; der optionale lokale Speicher enthält dafür nur einen Zeitstempel pro Installationspfad. Browser und Betriebssystem bestimmen, ob und wie eine Installation angeboten wird, und benötigen die Bestätigung des Nutzers.

`manifest.webmanifest`, `sw.js` und `assets/icons/` mitkopieren. Der Service Worker verwendet ausschließlich das Netzwerk und legt **keine Offline-Kopien** privater Daten an. Die App benötigt eine Internetverbindung. Login, Berechtigungen und Sicherheitsheader gelten unverändert. Ohne JavaScript oder bei normalen unverschlüsselten HTTP-Seiten bleibt der Installationshinweis ausgeblendet.

Auf dem Startbildschirm erscheint das weiße Geschenk auf lila Hintergrund: Android nutzt die Manifest-Icons mit 192/512 px, iPhone das eigene Apple-Touch-Icon mit 180 px. Falls bereits eine ältere Verknüpfung mit einem anderen Icon besteht, diese entfernen und die App erneut zum Startbildschirm hinzufügen.

## Fehlendes Bild ergänzen

Optional kann MyWish fehlende Produktbilder mit der [OpenAI-Bildsuche](docs/OPENAI_IMAGES.md) finden. API-Key und Modell werden in `config.php` unter `openai` hinterlegt; ein leerer Key deaktiviert die Funktion. Nach einem erfolglosen Import startet mit JavaScript eine zweite Suchanfrage. Der Button **Bild mit OpenAI suchen** funktioniert auch ohne JavaScript. Bild und Quellenlink werden erst beim Speichern des Wunsches dauerhaft übernommen.

Die Suche darf bei fehlendem exaktem Treffer auch ähnliche Produkte oder allgemeine Beispielbilder verwenden. Gibt die API nur Quellseiten zurück, versucht MyWish daraus Bilder auszulesen. Bitte den Bildvorschlag prüfen; Marke, Farbe oder Modell können abweichen.

Beim Linkimport sucht MyWish zuerst auf der Produktseite: in strukturierten Produktdaten (auch JSON-LD-Graphen und ImageObjects), OpenGraph/Twitter-Metadaten, Microdata, markierten Produktgalerien, `picture`/`srcset` und verzögert geladenen Bildern. Unterstützt werden außerdem ausdrücklich markierte Produkt-JSON-Daten und `__NEXT_DATA__.props.pageProps.product`. Erkennbare Platzhalter, Trackingbilder und Empfehlungsgalerien werden übersprungen. Ist ein Bild defekt, zu groß oder in einem ungeeigneten Format, versucht MyWish weitere Bildadressen: maximal fünf Bildversuche und insgesamt 25 Sekunden für Seite und Bilder. Pro Abruf bleiben höchstens 10 Sekunden einschließlich Weiterleitungen.

Bei Amazon.de-Produktlinks wird als letzter Bildversuch die Artikelnummer (ASIN) verwendet: `https://m.media-amazon.com/images/P/ASIN.01.L.jpg`. Das funktioniert gegebenenfalls auch bei gesperrter Produktseite, ohne API-Key oder Suchdienst. Dafür werden einer der fünf Bildversuche und fünf Sekunden des Gesamtbudgets reserviert. Die Datei muss die übliche Bildprüfung bestehen und zusätzlich mindestens 64 Pixel pro Seite haben; winzige Platzhalter werden verworfen. Das Bild wird lokal als Vorschau gespeichert und erst beim Speichern des Wunsches übernommen. Bitte prüfen, ob das vorgeschlagene Bild zum Artikel passt. Titel und Preis werden dadurch nicht ermittelt; fehlende Produktdaten bleiben entsprechend gekennzeichnet. Liefert der Bildlink kein brauchbares Bild, bleibt die manuelle Ergänzung möglich.

Die direkte ASIN-Bildadresse liefert nicht für jeden Artikel ein Produktbild. Amazon kann trotz HTTP 200 lediglich ein unsichtbares 1×1-Pixel-GIF zurückgeben, auch wenn die Adresse auf `.jpg` endet. MyWish benennt diesen Platzhalter jetzt ausdrücklich; ein HTTP-Fehler beim Bildabruf wird mit Statuscode angezeigt. Ist zugleich die Produktseite gesperrt, lässt sich aus der Artikelnummer allein kein echtes Bild ermitteln. In diesem Fall eine direkte Bildadresse vom Hersteller oder ein eigenes Bild ergänzen.

Shopseiten dürfen bis **12 MB nach Dekomprimierung** groß sein (zuvor 4 MB); einzelne Bilder weiterhin bis 2 MB. Einzelne Skriptblöcke über 2 MB werden vor der HTML-Auswertung übersprungen, damit spätere Produktdaten lesbar bleiben. Es werden keine Skripte ausgeführt und keine zusätzlichen Suchdienste benötigt. Shops, die ihre Produktdaten erst nach JavaScript-Ausführung liefern oder den Abruf mit Captcha/403/503 blockieren, können weiterhin manuelle Ergänzungen erfordern. Eine größere Größenfreigabe umgeht solche Sperren nicht.

Die manuelle Google-Bildersuche ist entfernt. Eine bekannte direkte Bildadresse lässt sich weiterhin über **Bildadresse → Bild übernehmen** laden. Die optionale OpenAI-Bildsuche bleibt verfügbar.

**Eigene Bilder und Handy-Screenshots:** JPEG, PNG und WebP bis **8 MB**, 6000 Pixel pro Seite und 16 Megapixel. Neue Uploads und importierte Bilder werden mit GD serverseitig ohne Zuschnitt auf höchstens **1200 Pixel an der längsten Seite** verkleinert; kleine Bilder werden nicht vergrößert. PNG-Transparenz und die EXIF-Ausrichtung von Handy-JPEGs bleiben erhalten. Nur die Vorschau wird gespeichert, das Original verworfen. Bei besonders großen PNG-Vorschauen wird WebP verwendet, damit die bestehende Speichergrenze von 2 MB je Bild eingehalten wird. Bereits gespeicherte Bilder bleiben erhalten. Für Downloads per Produkt-/Bildimport gelten weiterhin 2 MB pro Bild; private Netzwerkziele und aktive Inhalte bleiben gesperrt.

## Installation durch Kopieren

1. PHP **8.2 oder neuer** aktivieren. Pflicht: cURL (für die Storage-Schutzprüfung), JSON, Session, Filter, Hash, OpenSSL, Standardfunktionen inklusive `getimagesizefromstring`, `flock`, `rename`. Für Import zusätzlich cURL und DOM/libxml; mbstring und intl sind optional. Für neue Bilder muss **GD mit JPEG-, PNG- und WebP-Unterstützung** aktiviert sein; Imagick ist nicht nötig. Ohne GD bleiben vorhandene Bilder lesbar, neue Uploads melden den fehlenden Hosting-Baustein.
2. Anwendung in einen frischen Webordner kopieren, z. B. `/` oder `/mywish/`. Entwicklungsordner `.git`, `tests`, `.github` und `docs` müssen nicht hochgeladen werden. `src`, `assets`, `auth`, `vendor` und **`storage/.htaccess`** gehören zur Anwendung; versteckte Dateien mitkopieren.
3. PHP muss `storage/` lesen/schreiben können. Möglichst nur dem PHP-Benutzer Rechte geben (Ordner 0700 bzw. passende Gruppenrechte; niemals pauschal 0777). Lokales Dateisystem mit funktionierendem `flock`/atomarem `rename` nutzen, kein ungetestetes NFS.
4. **Schema 4:** JSON-Dateien und separate Bilder liegen unter **`storage/data-v4/` im Webroot**, geschützt durch `storage/.htaccess` (`Require all denied`). Apache 2.4 muss die Regel erlauben, z. B. `AllowOverride AuthConfig` oder `All`. MyWish prüft den tatsächlichen HTTP-Zugriff vor dem Schreiben. PHP benötigt für diese einmalige Prüfung und das Löschen des Migrationsskripts auch Schreibrechte im App-Ordner. Alle Datenpfade bleiben beim Kopieren der Anwendung gültig. [Hosting, Migration und Backup](docs/STORAGE.md).
5. Im Browser über **HTTPS** `index.php` öffnen (alternativ `setup.php`). Site-Namen, erstes normales Konto und Registrierungsmodus festlegen. Setup wird atomar abgeschlossen und danach gesperrt. Bei offener Registrierung können andere sich selbst Konten anlegen. Bei geschlossener Registrierung bleibt es bei vorhandenen Konten.
6. Eine Liste und einen Wunsch erstellen. Mit einem zweiten Konto die Reservierung prüfen. Der Eigentümer darf keine einzelnen Reservierungen oder reservierenden Personen sehen; nur der allgemeine Schwellenhinweis ist sichtbar.

Keine Rewrite-Regeln nötig. Der Basis-Pfad wird aus dem ausgeführten PHP-Skript abgeleitet; alle Links/Assets/Formulare funktionieren auch in Unterordnern. Beim Serverwechsel keine URLs in den Daten ändern. HTTPS-Erkennung nutzt `HTTPS` vom Webserver; hinter einem Reverse Proxy dort korrekt setzen, nicht beliebigen Forwarded-Headern vertrauen.

**Vor öffentlicher Freigabe:** Installation nur selbst erreichbar machen (z. B. Webspace-Verzeichnisschutz), Setup abschließen, dann Schutz entfernen. Die erste Person mit Zugriff auf eine frische Installation kann sie initialisieren. PHP-Ausführung muss für `.php` überall sichergestellt sein. Ein Server, der PHP-Quelltext ausliefert, ist grundsätzlich unsicher.

### Bestehende Installation aktualisieren

Code aktualisieren und `storage/` sowie die bestehende `config.php` erhalten. Dann **`https://deine-domain/mywish/migrate-storage.php`** öffnen (bei Installation im Domain-Hauptordner entsprechend `/migrate-storage.php`) und **Migration starten** wählen. Die Anwendung zeigt bis dahin einen Wartungshinweis. Der Lauf prüft den Webserver-Schutz, erstellt eine bytegenaue Sicherung, übernimmt alle Daten und Bilder (auch einen bereits ausgelagerten Schema-4-Bestand) und **löscht anschließend das Migrationsskript selbst**. Bei einem Fehler bleiben der bisherige Bestand und das Skript für einen erneuten Versuch erhalten. Details und Speicherbedarf: [STORAGE.md](docs/STORAGE.md).

### PHP-Einstellungen

- `file_uploads=On`, **`upload_max_filesize=8M`**, **`post_max_size=10M`** oder größer. Die mitgelieferte `.user.ini` setzt diese Werte bei CGI/FPM-Hostern, sofern der Hoster sie zulässt; andernfalls im Hosting-Panel ändern. PHP-Konfigurationscaches können Änderungen verzögert übernehmen. Die App begrenzt einzelne Uploads auf 8 MB und ganze Anfragen auf 10 MB. Größere Bilder werden auf 1200 Pixel verkleinert; 6000 px pro Quellseite und 16 Megapixel begrenzen den Dekodieraufwand.
- Sitzungen bleiben **14 Tage seit der letzten Nutzung** gültig, auch nach Schließen des Browsers. Jede Anfrage erneuert Cookie und Frist. Geschützte Sitzungsdateien liegen unter `storage/sessions/` beziehungsweise im konfigurierten Datenordner; PHP muss diesen Unterordner anlegen und beschreiben dürfen. Die eigene Bereinigung ist unabhängig vom kürzeren PHP-Standardlimit des Hosters. Cookie: HttpOnly, SameSite=Lax, bei HTTPS Secure. Abmelden, Passwortwechsel und Kontolöschung behalten ihre sofortige Wirkung.
- `display_errors=Off`; technische Fehlerantworten enthalten keine Stacktraces. Serverlogs schützen. `memory_limit` passend zum Datenvolumen wählen (z. B. 128M oder mehr).
- Für den Standard-Storage muss der Webserver sich einmalig über seine lokale Adresse erreichen können. Weitere ausgehende Verbindungen sind optional. cURL-Import nutzt direkte, DNS-gepinnte öffentliche IPv4-Verbindungen; wenn der Hoster das blockiert, manuell erfassen. Es gibt keine externen Browser-Tracker, CDNs oder Hotlink-Bilder.

### Apache und Nginx

Apache: Standard-PHP-Hosting genügt. `.htaccess` schützt Storage zusätzlich, ist aber keine Voraussetzung des Dateischutzes. Optional auch `/src/`, `/tools/` und `/tests/` sperren bzw. nicht deployen (außer `src`).

Nginx: PHP-FPM für vorhandene `.php`-Dateien konfigurieren (`try_files $uri =404`, korrekter `SCRIPT_FILENAME`). Für Uploads `client_max_body_size 10m;` im passenden Server-/Location-Block erlauben. Den angepassten Speicherpfad zusätzlich sperren, z. B. bei Unterordnerbetrieb:

```nginx
location ^~ /mywish/storage/ { deny all; }
location ^~ /mywish/src/ { deny all; }
location ^~ /mywish/tests/ { deny all; }
location ^~ /mywish/tools/ { deny all; }
```

Die bestehenden PHP-FPM-Regeln des Hosters beibehalten. Kein pauschales `location ^~ /mywish/` anlegen, das PHP-Ausführung verhindert. `storage/state.php` muss bei direktem Aufruf 404/403 liefern und darf **keine** Daten enthalten.

## Backup, Wiederherstellung, Update

Das neue **Schema 4** trennt kleine JSON-Sammlungen und echte Bilddateien. Ein atomarer Manifestwechsel aktiviert Änderungen gemeinsam. Listen-/Kontoabfragen lesen keine Bildbytes; nur geänderte JSON-Sammlungen werden neu geschrieben. Identische Bilder werden dedupliziert. [Dateiaufbau und Details](docs/STORAGE.md).

Beim ersten Zugriff werden gültige alte Schemata 1–3 unter Lock und nach bytegenauem Backup migriert. Der neue Datenbestand wird vollständig geprüft, bevor die alte Datei abgelöst wird. Große Bestände können per CLI mit Prüflauf und höherem Speicherlimit migriert werden:

```sh
php -d memory_limit=512M tools/migrate-storage.php --storage=/alter/storage --data=/privater/datenordner --web-root=/public_html --dry-run
php -d memory_limit=512M tools/migrate-storage.php --storage=/alter/storage --data=/privater/datenordner --web-root=/public_html
```

Neue Backups umfassen **JSON-Dateien und Bilder**, nicht nur `state.php`:

```sh
php tools/backup-storage.php --storage=/storage --target=/privater/neuer-sicherungsordner --web-root=/public_html
php tools/check-backup.php /privater/neuer-sicherungsordner
```

Ohne CLI während der vollständigen Verzeichniskopie Schreibzugriffe stoppen. `config.php` separat sichern; Sitzungen und Suchcaches nicht übernehmen. Wiederherstellung zuerst in einer frischen geschützten Installation mit `data` auf die private Sicherung prüfen. Alte `state.php`-Sicherungen werden vom Prüfer weiterhin unterstützt. Ein Rollback benötigt alten Code und die passende alte Sicherung zusammen; neue Änderungen sind darin nicht enthalten. [Vorgehen und Wiederanlauf nach Abbruch](docs/STORAGE.md).

Bei Updates `storage/`, `config.php` und den privaten Datenordner erhalten. Die Migration bewahrt IDs, Konten, Google-Verknüpfungen und bestehende Sitzungsversionen. Die einmalige Neuanmeldung beim früheren Wechsel auf 14-Tage-Sitzungen gilt nicht erneut für diese Speichermigration.

Registrierungsmodus ändern: In `config.php` `'registration' => 'open'` oder `'closed'` setzen; `null` verwendet die ursprüngliche Setup-Einstellung. Die Änderung greift serverseitig sofort und benötigt keine Änderung der JSON-Daten. Kein Einladungsmodus in V1. Es gibt keinen E-Mail-Passwortreset; bei Passwortverlust zunächst eine noch aktive Sitzung verwenden oder der Betreiber ersetzt offline über eine `Store::transaction` den Hash durch einen lokal mit `password_hash` erzeugten Hash und erhöht `sessionVersion` (niemals Klartext speichern; versionierte JSON-Dateien nicht direkt bearbeiten). Dadurch werden keine Admin-Rechte vergeben.

## Verhaltensregeln und Grenzen

- Reservieren bedeutet **keinen Kauf**. Eine Person reserviert höchstens eine Einheit desselben Wunsches. Bei Menge 3 können drei verschiedene Nutzer reservieren.
- Listen-/Wunschlöschung entfernt zugehörige Reservierungen immer atomar. Mengenänderungen setzen **alle** Reservierungen dieses Wunsches zurück; die Regel gilt unabhängig davon, ob welche existieren. Eigentümer erhalten dadurch keine Statushinweise. Titel-/Preisänderungen behalten Reservierungen bei.
- Der Überraschungsschutz gilt für das Eigentümerkonto. Absichtliche Zweitkonten können bei offener Registrierung fremde Ansichten verwenden. Gegenüber dem Serverbetreiber ist Speicherung nicht anonym.
- Alle Listen sind für jedes angemeldete Konto und über ihren jeweiligen Teilen-Link sichtbar. Wer einen Link erhält, kann ihn weitergeben. Es gibt keinen gesonderten Freigabeschalter; Löschen der Liste macht den Link ungültig. Deshalb nur in einer vertrauenswürdigen Gruppe betreiben; keine vertraulichen Gesundheits-/Adressdaten eintragen.
- Amazon.de: Produkt-Titel, sichtbare Produktmerkmale, aktueller Preis und Hauptbild werden gezielt ausgelesen; Streich-/Empfehlungspreise und Platzhalterbilder bleiben außen vor. Tracking-/Mobil-Links mit ASIN werden vereinheitlicht. Bei 503, Captcha oder fehlenden Daten erscheint eine klare manuelle Vorschau statt einer vermeintlich erfolgreichen Übernahme. Bereits ausgefüllte Felder bleiben erhalten, Bilder eines vorherigen Imports werden nicht übernommen.
- Import ist Best-Effort, keine Preis- oder Verfügbarkeitsgarantie. Manche Shops blockieren automatisches Abrufen. V1 importiert nur öffentliche IPv4-Ziele auf Port 80/443; keine privaten Netze, SVGs oder aktiven Inhalte. Bilder werden lokal geprüft und gespeichert, nicht extern im Browser geladen.
- Kleine private Installation: JSON-Metadaten werden als Sammlungen gelesen; Bilder werden einzeln geladen. Keine Zusage für große Communities oder sehr große Metadatenbestände.
- Kontolöschung entfernt aktuelle Daten, nicht alte Betreiber-Backups. Betreiber bestimmt Speicherfrist und löscht abgelaufene Sicherungen.

## Entwicklung und Prüfungen

Nur für Entwicklung, keine Voraussetzung auf dem Webspace:

```sh
php -S 127.0.0.1:8080
php tests/unit.php
php tests/import.php
python3 tests/integration.py
# anderer PHP-Pfad: PHP_BIN=/pfad/php python3 tests/integration.py
```

Integrationstests kopieren die App in temporäre frische Root-/Unterordnerinstallationen und starten einen PHP-Testserver mit vier Workern (Linux/macOS). Produktionsdaten bleiben unberührt. PHP 8.2/8.3/8.4 wird in GitHub Actions geprüft.

Optionale Browserprüfung mit Node, Playwright, Chromium und axe-core:

```sh
npm install --no-save playwright axe-core
npx playwright install chromium
node tests/browser.cjs
node tests/install-banner.cjs
```

Browsertests erstellen eine isolierte Kopie und prüfen Einrichtung, Listen-/Wunschformulare, Reservieren, no-JS, Tastaturzugriff, axe und Overflow bei 320/360/768/1440 px. Screenshots landen in `tests/.artifacts/`. Siehe [Release-Nachweise](docs/RELEASE.md), [Sicherheitsmodell](docs/SECURITY.md), [API](docs/API.md).
