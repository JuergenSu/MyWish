# JSON-API

`api/index.php?action=…`, keine Rewrite-Regeln. `GET session` liefert Einrichtungs-/Registrierungsstatus und ein Session-CSRF-Token; `GET state` liefert den angemeldeten Benutzer (ohne Hash, mit eigenem Boolean `isAdmin`), alle Listen und Wünsche. Unangemeldete erhalten 401, vor Setup nur `installed:false`. `lists[].wishCount` zählt ausschließlich offene Wünsche (`isReceived` fehlt oder false), pro Listeneintrag und unabhängig von Stückzahl, Betrachter oder Sichtbarkeit des Erhalten-Bereichs. Bereits erhaltene Wünsche zählen auch beim Besitzer und mit eingeschalteter Reservierungshistorie nicht mit.

Änderungen ausschließlich `POST`, JSON (`Content-Type: application/json`) oder Formular. CSRF über `X-CSRF-Token` oder Formularfeld `csrf`, Session-Cookie mitsenden. Token nach Login/Logout erneuern (jede Antwort liefert `csrf`). Keine CORS-Freigabe.

Erfolg: `{"ok":true,"data":{…},"csrf":"…"}`. Fehler: `{"ok":false,"error":{"message":"…"},"csrf":"…"}`. 200 Änderung, 201 Anlage, 400 defektes JSON, 401 Anmeldung nötig, 403 Rechte/CSRF, 404 Objekt, 405 Methode, 409 Konflikt, 413 Requestgröße, 422 Eingaben, 429 Rate Limit, 500 interner Fehler, 503 Speicher/Schema/Hostingfehler. Startupfehler können noch kein CSRF enthalten.

| Aktion | Felder |
|---|---|
| setup | siteName, name, username, password, registration=open/closed |
| register | name, username, password |
| login | username, password |
| logout | – |
| account | name, currentPassword, newPassword optional |
| deleteAccount | currentPassword, confirm=yes |
| saveList | id optional, name, occasion, eventDate optional ISO, description optional, cover=lavender/peach/mint/sky |
| deleteList | id, confirm=yes |
| saveWish | id optional, listId, title, description optional, price optional (39,99), productUrl optional, quantity=1…99 |
| deleteWish | id, confirm=yes |
| setReceivedVisibility | id (Liste), visible=true/false bzw. yes/no; fehlende Checkbox bedeutet false; nur Eigentümer |
| setWishReceived | id (Wunsch), received=true/false (JSON) bzw. yes/no (Formular); erforderlich; ausschließlich Eigentümer |
| reserve / unreserve | id (Wunsch) |
| setReservationPurchased | id (Wunsch), purchased=true/false (JSON) oder yes/no (Formular; fehlende Checkbox bedeutet false) |
| saveReservationPrice | id (Wunsch), purchasePrice optional (EUR, z. B. 12,34; leer entfernt den Kaufpreis) |
| saveReservationCategory | id (Wunsch), category=Ostern/Geburtstag/Nikolaus/Weihnachten/Sonstiges; fehlend, null oder leer setzt Sonstiges |
| saveReservationDetails | id (Wunsch), category optional (Standard Sonstiges), purchasePrice optional (EUR; leer entfernt Kaufpreis), purchased=true/false bzw. yes/no (fehlend bedeutet false) |
| importImage | imageUrl (direkte HTTP(S)-Bilddatei), productUrl optional; geprüfte Vorschau mit hasImage |
| import | productUrl; liefert unverbindliche Vorschau title/description/price/productUrl/hasImage |

Bei Listen/Wünschen optional Multipart-Upload `image` (JPEG/PNG/WebP, maximal 8 MB); `removeImage=yes` entfernt ein Bild. `useImportedImage=yes` übernimmt das zur selben Sitzung gehörende Vorschau-Bild (30 Minuten). Kein Base64-Upload und keine frei wählbaren Dateipfade in der API. Bilddaten werden über `media.php?type=lists|wishes&id=…` ausgeliefert, nach Anmeldung beziehungsweise mit passendem Teilen-Link und festem MIME; Snapshot enthält lediglich `image:true/false`.

`import` liefert zusätzlich `warning` (leer bei vollständiger Vorschau). Bei Shop-Ausfall oder Amazon-Prüfseite bleibt eine manuell ergänzbare Vorschau mit Link verfügbar; dies wird ausdrücklich als Warnung angezeigt. Sicherheitsfehler wie private Ziele oder ungültige Protokolle bleiben 4xx. Amazon.de-Produktlinks werden auf `https://www.amazon.de/dp/ASIN` normalisiert; Titel aus dem URL-Pfad sind bei blockiertem Abruf nur ein gekennzeichneter Vorschlag.

Neue Passwörter bei `setup`, `register` und `account.newPassword` benötigen mindestens **8 Zeichen**. Maximal 72 UTF-8-Bytes; keine Pflicht zu Sonderzeichen, Großbuchstaben oder Ziffern. Bestehende Passwörter bleiben beim Login und als `currentPassword` gültig. Ein leeres `newPassword` behält das bisherige Passwort.

`state.wishes`: Bei fremden Listen zusätzlich `available` und `reservedByMe`; bei eigenen Listen fehlen diese Felder vollständig. Es gibt keine API für die Reservierungstabelle, fremde Kontodaten, Nutzerlisten oder Eigentümerübertragung. IDs ersetzen keine Rechteprüfung. Alle Eigentümerprüfungen und Reservierungen laufen in derselben Storage-Transaktion.

`state.lists[].hasManyReservations` und das Listenobjekt der öffentlichen Teilen-Ansicht enthalten für alle denselben berechneten booleschen Wert. Er ist genau dann true, wenn mindestens die Hälfte der insgesamt gewünschten Stücke dieser Liste reserviert ist. Leere Listen ergeben false. Kaufstatus, Kaufpreise und Reservierungskategorien ändern die Berechnung nicht. Es werden keine zusätzlichen Zähler, Prozentsätze, Nutzer-IDs oder Reservierungsdetails ausgegeben. Das Feld ist die ausdrückliche Ausnahme vom Verbergen der Reservierungsstände vor Eigentümern und Gästen.

Die Antworten auf `reserve` und `unreserve` enthalten ebenfalls `hasManyReservations`. Wechselt die Schwelle bei einer Änderung über JavaScript, lädt die Oberfläche die aktuelle Listenansicht neu und zeigt beziehungsweise entfernt den Hinweis. Es gibt keine regelmäßige Hintergrundabfrage anderer Nutzeraktionen.


Google-Anmeldung ist kein frei aufrufbarer Login-API-Token: `POST auth/google/start.php` mit `csrf`, `purpose=login|link|reauthenticate` und bei Verknüpfung dem aktuellen Passwort startet die Weiterleitung. `GET auth/google/callback.php` verarbeitet nur den gebundenen einmaligen OAuth-State und Code. Client-Secret/ID-Token gehören niemals in Browser-API-Payloads. `account` und `deleteAccount` verlangen bei Google-only-Konten eine höchstens fünf Minuten alte Google-Reauthentifizierung statt eines lokalen Passworts. `POST unlinkGoogle` benötigt ein bestehendes lokales Passwort als `currentPassword`.

Die eigene `state.user`-Antwort enthält zusätzlich `hasLocalPassword`, `googleLinked` und die eigene `googleEmail` (oder null). Google-Subject, Passworthash und Provider-Tokens werden nicht ausgeliefert. Andere Nutzer sehen nur den Anzeigenamen des Eigentümers. Einrichtung: [GOOGLE_LOGIN.md](GOOGLE_LOGIN.md).

`importImage` benötigt Anmeldung und CSRF wie der Produktimport. Die Bildadresse wird mit denselben DNS-/Redirect-/Größenprüfungen geladen und anhand der Bytes als JPEG/PNG/WebP validiert. Erst `saveWish` mit `useImportedImage=yes` übernimmt sie dauerhaft. Der frühere Link zur manuellen Google-Bildersuche wurde entfernt.


## Öffentliche Listenansicht und Vorschauen

`GET index.php?page=share&id=LISTEN_ID` zeigt ohne Anmeldung genau eine Liste. Die bestehende zufällige 128-Bit-ID ist der Zugang zum geteilten Inhalt, es gibt keine öffentliche Listenübersicht oder zusätzliche JSON-API. Angezeigt werden Listen-/Wunschdaten und der Anzeigename sowie gegebenenfalls der allgemeine Hinweis auf viele Reservierungen. Einzelne Reservierungsstände und Kontodaten bleiben verborgen. `noindex, nofollow` und `no-store` verhindern reguläre Suchindexierung bzw. Cache-Kopien. Der Link ist weitergebbar und bleibt bis zum Löschen der Liste gültig.

Öffentliche Medien benötigen zusätzlich `&share=LISTEN_ID`; der Server prüft, dass Wunsch oder Cover zu genau dieser Liste gehört. `type=preview` und der vollständige `state` bleiben an die Anmeldung gebunden. Änderungen benötigen weiterhin Anmeldung und CSRF. Reservieren führt für Gäste zu `page=login&returnList=LISTEN_ID`; nach Passwort-Login, Registrierung oder Google-Login geht es zur Liste zurück. Eine Reservierung wird erst durch erneuten bewussten Klick ausgeführt. Rücksprünge erlauben ausschließlich gültige Listen-IDs, keine externen URLs.

Neue Bilder werden per GD dekodiert, ohne Zuschnitt auf maximal 1200 Pixel an der längsten Seite skaliert und neu kodiert. PNG-Transparenz bleibt erhalten; kleine Bilder werden nicht hochskaliert. Maximal 2 MB Vorschau werden als eigene Bilddatei im privaten Datenordner gespeichert, detailreiche PNGs bei Bedarf als WebP. Uploadlimit 8 MB, Requestlimit 10 MB, Quellbildlimit 6000 Pixel/Seite und 16 Megapixel; Import-Downloads weiterhin 2 MB. PHP benötigt GD und passende `upload_max_filesize`-/`post_max_size`-Werte. Fehlende GD-Unterstützung wird mit 503, beschädigte bzw. zu große Bilder mit 422 gemeldet.


Sitzungen und Cookies bleiben 14 Tage seit der letzten Nutzung gültig und werden mit jeder Anfrage erneuert. Die Anmeldung überlebt Browser-Neustarts. Die Anwendung verwendet geschützte Dateien unter `sessions/` im Datenordner, statt sich auf die PHP-Standardaufbewahrung zu verlassen. Nach Ablauf, Logout, ungültiger Sitzungsversion oder Kontolöschung liefert `GET state` weiterhin 401. Die Einführung dieser Sitzungsspeicherung erfordert einmalige Neuanmeldung.


Seit Schema 4 liefern die öffentlichen Endpunkte unverändert `image:true/false` und gegebenenfalls `imageSourceUrl`. Interne Dateinamen, Prüfsummen und private Ablagepfade werden nicht ausgegeben. Dauerhafte Bilder liegen separat und werden nach derselben Zugriffsprüfung über `media.php` gestreamt; es gibt keine öffentliche Route zu den privaten JSON-/Bilddateien. [Speicherkonzept](STORAGE.md).

Die Statistikseite `index.php?page=admin` erlaubt nur GET/HEAD und prüft `isAdmin === true` serverseitig bei jedem Zugriff. Keine öffentliche Statistik-API und keine frei aufrufbare Webfunktion zur Vergabe von Admin-Rechten. Die gezielte automatische Vergabe für `juergen.sussner@gmail.com` erfolgt ausschließlich nach erfolgreicher Prüfung der Google-Identität im OIDC-Callback. POST auf diese Seite liefert 405, reguläre angemeldete Konten erhalten 403.

## Private Kaufpreise und Budget

`saveReservationPrice` ändert ausschließlich die Reservierung des angemeldeten Nutzers für die Wunsch-ID; fremde oder nicht vorhandene eigene Reservierungen führen zu 403, unbekannte Wünsche zu 404. CSRF und POST sind Pflicht. `purchasePrice` wird als ganze Centzahl `purchasePriceCents` (null oder 0–999999999) gespeichert. Null beziehungsweise ein fehlendes Feld in Altbeständen bedeutet „kein Kaufpreis“. 0 ist ein gültiger Kaufpreis. Freigeben, Löschen des Wunsches oder Zurücksetzen der Reservierung entfernt auch den Betrag.

`GET state` liefert `purchasePriceCents` und `reservedAt` nur an eigenen reservierten Wünschen. `reservedAt` übernimmt unverändert das vorhandene `createdAt` der eigenen Reservierung; eine Migration oder ein neuer Speicherwert ist nicht nötig. „Meine Reservierungen“ zeigt dieses Datum als „Reserviert am DD.MM.YYYY“ in Europe/Berlin, auch für eingeblendete erhaltene Einträge. Eigentümer, andere Schenkende und geteilte Listen erhalten keine fremden Reservierungszeitpunkte. `reservationSummary` enthält nur die eigenen Reservierungen, gruppiert über alle Listen nach `ownerUserId`, mit `ownerName`, `totalCents`, `reservationCount`, `purchasedCount` und `unpricedCount`. Es zählt jeweils eine Einheit: Kaufpreis, falls vorhanden, sonst aktueller Wunschpreis. Fehlt beides, wird nichts addiert und unpricedCount erhöht. Eigentümer, andere Schenkende, öffentliche Teilen-Ansichten und Admin-Statistiken erhalten keine fremden Kaufpreise oder Budgets. Keine Schema-Migration erforderlich; das Reservierungsfeld ist additiv und optional.

`saveReservationCategory` benötigt Anmeldung, POST und CSRF und ändert ausschließlich die eigene Reservierung für die Wunsch-ID. Fremde Reservierungen führen zu 403, unbekannte Wünsche zu 404 und unbekannte Kategorien zu 422. Die Kategorie wird privat als optionales Reservierungsfeld `category` gespeichert und nur am eigenen reservierten Wunsch als `reservationCategory` ausgegeben. Bestehende Reservierungen ohne Feld gelten als `Sonstiges`; eine neue Reservierung nach Freigabe beginnt ebenfalls dort. Kaufpreise und Kaufstatus bleiben bei Kategorieänderungen unverändert. Die Kategorie richtet sich nicht nach dem Anlass der Liste und erzeugt keine öffentliche Aktivitätsmeldung.

Die Oberfläche verwendet `saveReservationDetails`, um Kategorie, Kaufpreis und Kaufstatus gemeinsam mit einem „Speichern“-Knopf zu übernehmen. Alle drei Werte werden vor der Änderung validiert und in derselben gesperrten Transaktion gespeichert. Ein ungültiger Wert verwirft den gesamten Speichervorgang (422). Anmeldung, eigene Reservierung und CSRF sind Pflicht. Fehlende Felder entsprechen einem vollständigen Formular mit Sonstiges, keinem Kaufpreis und nicht gekauft; es ist keine Teiländerung. Die bisherigen Einzelaktionen bleiben für API-Aufrufer verfügbar. „Reservierung freigeben“ bleibt ein unabhängiges Formular und übernimmt keine ungespeicherten Änderungen.

Jeder Eintrag in `reservationSummary` enthält zusätzlich `categories`, ein Objekt mit den belegten Kategorien als Schlüssel. Jede Kategorie enthält `totalCents`, `reservationCount`, `purchasedCount` und `unpricedCount`. Die bisherigen Summenfelder pro Person bleiben für bestehende API-Aufrufer erhalten. Die Oberfläche zeigt Betrag, Reservierungsanzahl und Kaufanzahl direkt in der Kopfzeile jeder Kategoriegruppe innerhalb einer Person, in der Reihenfolge Ostern, Geburtstag, Nikolaus, Weihnachten, Sonstiges. Eine separate Zusammenfassung oben oder eine Gesamtsumme über Kategorien wird nicht angezeigt.

Der optionale Reservierungswert `isPurchased` ist streng boolesch und gilt bei Altbeständen als false, auch wenn bereits ein Kaufpreis vorliegt. `setReservationPurchased` setzt den gewünschten Zustand explizit und idempotent, nur an eigenen Reservierungen mit Anmeldung/CSRF. `GET state` zeigt `isPurchased` ausschließlich an eigenen reservierten Wünschen. Kaufpreis und Budgetbetrag bleiben unabhängig; `purchasedCount` zählt nur die eigenen als gekauft markierten Reservierungen pro beschenkter Person; Freigeben oder Zurücksetzen entfernt auch den Kaufstatus. Öffentliche, Eigentümer- und fremde Ansichten erhalten ihn nicht.

## Erhaltene Wünsche

`isReceived` ist ein öffentliches Boolean-Feld pro Wunsch. Fehlende Werte werden als false ausgegeben; neue Wünsche starten offen. `setWishReceived` setzt den Status explizit und idempotent mit Session, POST und CSRF. Nur der aktuelle Listenbesitzer darf ihn ändern, auch Admins haben kein Sonderrecht. Fehlende oder ungültige Werte ergeben 422, fremde Listen 403. `saveWish` erhält den bestehenden Status; der Status wird über diese Aktion nicht aus Formulardaten übernommen.

Die Listenansicht trennt offene und erhaltene Wünsche; der erhaltene Bereich ist zunächst eingeklappt. Auch `GET state` und geteilte Listen liefern den Status für alle Wünsche, die der jeweilige Betrachter sehen darf. Erhaltene Wünsche enthalten standardmäßig im Snapshot keine aktiven Reservierungs- oder Kaufdaten und werden immer aus `reservationSummary` ausgeschlossen. Mit `GET state&includeReceivedReservations=1` werden zusätzlich ausschließlich die eigenen gespeicherten Reservierungsdaten erhaltener Wünsche ausgegeben (`reservedByMe: true`, `reservedAt`, `purchasePriceCents`, `isPurchased`, `reservationCategory`); fremde Daten und Verfügbarkeitszahlen bleiben verborgen. Ohne genau `1` bleibt das bisherige Verhalten erhalten. Die Oberfläche nutzt `page=reservations&showReceived=1` zum Einblenden innerhalb der bisherigen Personen- und Kategoriegruppen. Erhaltene Einträge werden separat gekennzeichnet und nur angezeigt; Summen und aktive Zähler ändern sich nicht. Für tatsächlich selbst reservierte erhaltene Wünsche gilt in dieser Opt-in-Projektion eine private Leseausnahme, auch bei `receivedVisibleToAll: false`. Die normale Wunschlistenansicht, deren Wunschzähler, geteilte Listen und der Aktivitätsverlauf blenden diese Wünsche weiterhin aus. Die Ausnahme erfordert eine aktuell gespeicherte eigene Reservierung und gewährt keine Bearbeitungsrechte. `reserve` und private Reservierungsbearbeitungen für sichtbare erhaltene Wünsche ergeben 409, `unreserve` bleibt für die eigene Reservierung möglich. Reservierungen bleiben gespeichert, werden bei Rücknahme wieder berücksichtigt und geben dem Besitzer keine privaten Daten preis. Die Reservierungswarnung berechnet sich nur aus offenen Wünschen. Der Status gilt für den gesamten Wunsch; keine Teilmengen. Der öffentliche Aktivitätsverlauf enthält den Statuswechsel mit before/after, unabhängig von privaten Kaufmarkierungen.

## Sichtbarkeit erhaltener Wünsche

`setReceivedVisibility` speichert pro Liste die Sichtbarkeit des gesamten Erhalten-Bereichs. Nur der Besitzer kann sie mit Session, POST und CSRF ändern; Admins haben kein Sonderrecht. Fehlende Werte entsprechen einer nicht gesetzten Checkbox (false), explizit sind nur Boolean bzw. yes/no erlaubt. Wiederholte identische Werte schreiben keine neue Revision. `receivedVisibleToAll` wird im eigenen Listen-Snapshot als Boolean ausgegeben; bei Bestandsdaten ohne Feld gilt true. Normales Bearbeiten einer Liste erhält den gespeicherten Wert.

Bei false enthalten fremde Standard-Snapshots und geteilte Listen keine erhaltenen Wünsche dieser Liste; deren Anzahl wird auch nicht im fremden `wishCount` mitgezählt. Offene Wünsche bleiben öffentlich, der Besitzer behält den vollständigen Zugriff. Direkte Bildanfragen und Reservierungsbearbeitungen fremder verborgener Wünsche liefern 404. Ausschließlich `media.php?type=wishes&id=…&reservation=1` erlaubt das Bild eines selbst reservierten erhaltenen Wunsches mit gültiger Sitzung; der Server prüft die tatsächliche Reservierung bei jedem Abruf. `share` schließt diese Ausnahme aus. Nach Freigabe der Reservierung oder Löschung des Wunsches entfällt der private Bild-/Historienzugriff. Eigene alte Reservierungen können weiterhin freigegeben werden. Persönliche Summen schließen erhaltene Wünsche wie bisher aus, unabhängig von deren Sichtbarkeit.

Der öffentliche Aktivitätsverlauf blendet sämtliche Einträge zu aktuell verborgenen erhaltenen Wünschen aus. Beim Löschen eines solchen Wunsches oder seiner Liste werden die zugehörigen Wunsch-Ereignisse entfernt, damit dessen Inhalt nach dem Löschen nicht erneut sichtbar wird. Die Einstellung selbst erzeugt kein öffentliches Ereignis.
