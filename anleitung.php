<?php
declare(strict_types=1);
// Public help contains no account data and needs neither storage nor a session.
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
?>
<!doctype html>
<html lang="de">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="MyWish einfach erklärt: Wünsche sammeln, Listen teilen und Geschenke reservieren. Diese Anleitung ist ohne Anmeldung lesbar.">
  <title>MyWish · Anleitung</title>
  <link rel="stylesheet" href="assets/css/app.css?v=google-first-login">
  <link rel="stylesheet" href="assets/css/guide.css?v=1">
  <link rel="icon" href="assets/icons/icon-192.png">
</head>
<body>
<a class="skip" href="#inhalt">Zum Inhalt</a>
<header class="header"><div class="shell header-inner"><a class="brand" href="index.php">MyWish.</a><a class="button secondary" href="index.php">Zu MyWish</a></div></header>
<main id="inhalt" class="shell main guide">
  <div class="form-heading">
    <span class="eyebrow">SO GEHT’S</span>
    <h1>Deine Anleitung für MyWish</h1>
    <p>Mit MyWish sammelst du deine Wünsche in einer Liste. Andere können einen Wunsch als Geschenk reservieren. So kaufen nicht mehrere Personen dasselbe Geschenk.</p>
    <p>Du kannst diese Anleitung ohne Anmeldung lesen und den Link dazu weitergeben.</p>
  </div>

  <nav class="panel guide-section" aria-label="In dieser Anleitung">
    <h2>Was möchtest du machen?</h2>
    <ul class="guide-contents">
      <li><a href="#anmelden">Anmelden oder ein Konto erstellen</a></li>
      <li><a href="#neuigkeiten">Änderungen der letzten 30 Tage</a></li>
      <li><a href="#liste">Eine Wunschliste erstellen</a></li>
      <li><a href="#wunsch">Wünsche und Bilder hinzufügen</a></li>
      <li><a href="#teilen">Eine Liste teilen</a></li>
      <li><a href="#schenken">Ein Geschenk reservieren</a></li>
      <li><a href="#handy">MyWish auf dem Handy nutzen</a></li>
      <li><a href="#konto">Dein Konto verwalten</a></li>
      <li><a href="#hilfe">Hilfe bei Problemen</a></li>
    </ul>
  </nav>

  <section class="panel guide-section" aria-labelledby="anmelden">
    <h2 id="anmelden">1. Anmelden oder ein Konto erstellen</h2>
    <p>Öffne MyWish im Browser. Du brauchst ein Konto, um eigene Listen anzulegen oder Geschenke zu reservieren.</p>
    <p><strong>Mit Google:</strong> Wenn du „Mit Google anmelden“ siehst, tippe darauf. Wähle dein Google-Konto und folge den Schritten. Bei deiner ersten Anmeldung kann so ein MyWish-Konto entstehen, wenn neue Konten erlaubt sind.</p>
    <p><strong>Mit Passwort:</strong> Wähle den Tab „Mit Passwort“, falls er angezeigt wird. Gib deinen Benutzernamen oder deine E-Mail und dein Passwort ein. Tippe auf „Anmelden“.</p>
    <p><strong>Noch kein Konto?</strong> Wähle beim Passwort-Login „Jetzt registrieren“. Gib deinen Anzeigenamen, einen Benutzernamen oder deine E-Mail und ein Passwort ein. Das Passwort braucht mindestens 8 Zeichen. Ein Sonderzeichen ist nicht nötig.</p>
    <p>Wenn die Registrierung geschlossen ist, frage die Person, die diese MyWish-Seite betreibt.</p>
    <p>Hast du schon ein Passwort-Konto und möchtest Google nutzen? Melde dich zuerst mit deinem Passwort an. Verknüpfe Google danach unter „Mein Konto“. So bleiben deine Listen bei deinem bisherigen Konto.</p>
  </section>

  <section class="panel guide-section" aria-labelledby="neuigkeiten">
    <h2 id="neuigkeiten">Was hat sich in den letzten 30 Tagen geändert?</h2>
    <p>Nach der Anmeldung findest du oben zwischen „Alle Listen“ und „Meine Reservierungen“ den Menüpunkt „Änderungen“. Er öffnet die Seite „Änderungen der letzten 30 Tage“. Die Einträge sind nach Datum gruppiert. Jeder Tag hat eine eigene Datumsüberschrift. Die neuesten Tage und Einträge stehen oben. Alle Einträge werden direkt angezeigt. Dort stehen einzelne neue oder geänderte Listen und Wünsche mit Namen und Uhrzeit. Das Datum und die Uhrzeit richten sich nach der deutschen Zeitzone. Tippe auf den Namen einer Liste oder eines Wunsches, um ihn zu öffnen.</p>
    <p>Bei Änderungen steht dabei, was geändert wurde. Zum Beispiel siehst du den vorherigen und den neuen Preis oder die geänderte Menge. Bei einem neuen Bild, einer Beschreibung oder einem Produktlink steht nur, dass dieses Feld geändert wurde. Gelöschte Einträge werden benannt; du kannst nur noch vorhandene Listen und Wünsche öffnen.</p>
    <p>Die Einträge bleiben bei weiteren Besuchen sichtbar, solange sie noch keine 30 Tage alt sind. Eigene Änderungen, Reservierungen und Kaufdaten anderer Personen erscheinen nicht. Bei älteren Protokolleinträgen können Details fehlen. Wenn besonders viel passiert ist, kann die Übersicht begrenzt sein.</p>
  </section>
  <section class="panel guide-section" aria-labelledby="liste">
    <h2 id="liste">2. Eine Wunschliste erstellen</h2>
    <ol>
      <li>Öffne „Alle Listen“ und tippe auf „Liste erstellen“.</li>
      <li>Gib der Liste einen Namen, zum Beispiel „Mein Geburtstag“.</li>
      <li>Wähle einen Anlass. Du kannst auch ein Datum, eine Beschreibung und ein Bild ergänzen.</li>
      <li>Tippe auf „Liste speichern“.</li>
    </ol>
    <p>Du kannst mehrere Listen anlegen. Zum Ändern öffnest du deine Liste und wählst „Liste bearbeiten“.</p>
    <p>In „Alle Listen“ steht auf jeder Liste die Anzahl der offenen Wünsche. Bereits erhaltene Wünsche werden dort nicht mitgezählt. Das gilt auch für deine eigenen Listen.</p>
    <p><strong>Wer sieht deine Liste?</strong> Alle angemeldeten Personen dieser MyWish-Seite sehen alle Listen. Auch Personen mit dem Teilen-Link können die geteilte Liste lesen. Trage deshalb keine vertraulichen Informationen ein. Nur du kannst deine Liste bearbeiten.</p>
  </section>

  <section class="panel guide-section" aria-labelledby="wunsch">
    <h2 id="wunsch">3. Wünsche und Bilder hinzufügen</h2>
    <ol>
      <li>Öffne deine Liste und wähle „Wunsch hinzufügen“.</li>
      <li>Trage unter „Dein Wunsch“ ein, was du dir wünschst. Auch ein Erlebnis oder etwas Selbstgemachtes ist möglich.</li>
      <li>Ergänze bei Bedarf eine Beschreibung, einen Preis, die gewünschte Menge und ein Bild.</li>
      <li>Tippe auf „Wunsch speichern“.</li>
    </ol>
    <h3>Ein Wunsch ist erfüllt</h3>
    <p>Hast du ein Geschenk erhalten oder selbst gekauft? Öffne deine eigene Liste und tippe beim Wunsch auf „Als erhalten markieren“. Nur du als Besitzer kannst das. Die Markierung gilt für den ganzen Wunsch, auch wenn du mehrere Stück eingetragen hast.</p>
    <p>Offene Wünsche stehen oben. Erfüllte Wünsche findest du darunter unter „Bereits erhaltene Wünsche“. Tippe auf die Überschrift, um sie aufzuklappen. Standardmäßig sehen das auch andere Personen und Gäste mit dem Teilen-Link. Erhaltene Wünsche können nicht mehr reserviert werden.</p>
    <p>Du möchtest bereits erhaltene Wünsche nur selbst sehen? Klappe den Bereich auf, entferne den Haken bei „Für alle sichtbar“. Die Änderung wird sofort gespeichert. Die Einstellung gilt nur für diese Liste. Du kannst sie auch schon festlegen, bevor du den ersten Wunsch als erhalten markierst. Andere Personen und Gäste sehen dann in der Wunschliste nur die offenen Wünsche. Wer einen Wunsch bereits reserviert hat, kann ihn weiterhin unter „Meine Reservierungen“ einblenden. Setze den Haken wieder, um die erhaltenen Wünsche erneut für alle sichtbar zu machen. Wenn JavaScript ausgeschaltet ist, tippe nach dem Ändern auf „Sichtbarkeit speichern“.</p>
    <p>War die Markierung ein Versehen? Klappe den Bereich auf und wähle „Wieder als offen markieren“. Bestehende Reservierungen erscheinen dann wieder, solange sie nicht freigegeben oder durch eine Mengenänderung zurückgesetzt wurden. Die Markierung und das Rückgängigmachen stehen auch unter „Änderungen“.</p>
    <h3>Einen Link aus einem Shop verwenden</h3>
    <p>Kopiere den Link zur Produktseite in das Feld „Produktlink“. Tippe auf „Daten übernehmen“. MyWish versucht, den Namen, den Preis und ein Bild einzutragen.</p>
    <p>Ein Produktlink kann in derselben Liste nur einmal gespeichert werden. Ist der Link schon vorhanden, zeigt MyWish einen Hinweis. Bearbeite dann den vorhandenen Wunsch. In einer anderen Liste kannst du denselben Link verwenden.</p>
    <p>Prüfe die Angaben. Manche Shops lassen das Auslesen nicht zu. Du kannst fehlende Angaben selbst ergänzen. <strong>Erst „Wunsch speichern“ übernimmt den Wunsch in deine Liste.</strong></p>
    <h3>Ein Bild auswählen</h3>
    <p>Unter „Eigenes Bild“ kannst du ein Foto oder einen Handy-Screenshot auswählen. Erlaubt sind JPG, PNG und WebP bis 8 MB. Das Bild wird automatisch verkleinert.</p>
    <p>Wenn „Bild mit OpenAI suchen“ angezeigt wird, kannst du damit einen Bildvorschlag suchen lassen. Nach einem Import ohne Bild kann die Suche auch von selbst starten. Der Vorschlag kann ein ähnliches Produkt zeigen. Prüfe ihn und übernimm ihn nur, wenn er für deinen Wunsch passt.</p>
    <p>Zum Ändern wählst du „Wunsch bearbeiten“. Wenn du die gewünschte Menge änderst, werden vorhandene Reservierungen für diesen Wunsch zurückgesetzt.</p>
  </section>

  <section class="panel guide-section" aria-labelledby="teilen">
    <h2 id="teilen">4. Eine Liste teilen</h2>
    <ol>
      <li>Öffne die Liste und wähle „Teilen“.</li>
      <li>Wähle eine App zum Verschicken oder kopiere den angezeigten Link.</li>
      <li>Sende den Link an die Personen, die die Liste sehen sollen.</li>
    </ol>
    <p>Mit diesem Link lässt sich genau diese Liste <strong>ohne Anmeldung</strong> ansehen. Der Link kann weitergegeben werden.</p>
    <p>Zum Reservieren ist eine Anmeldung nötig. Ein Klick auf „Für mich reservieren“ führt ohne Anmeldung zuerst zur Anmeldeseite. Danach geht es zurück zur Liste.</p>
    <p>In der Ansicht ohne Anmeldung sieht niemand, welche Wünsche schon reserviert sind.</p>
    <p>Ist auf einer Liste schon viel reserviert, erscheint oben „Achtung, auf dieser Liste ist schon viel reserviert.“ Diesen allgemeinen Hinweis sehen andere angemeldete Personen und Gäste ohne Anmeldung. Wenn es deine eigene Liste ist, steht dort: „Achtung, auf dieser Liste ist schon viel reserviert, überleg mal ob dir noch weitere Wünsche einfallen.“ Der Hinweis nennt keine Anzahl oder Namen.</p>
  </section>

  <section class="panel guide-section" aria-labelledby="schenken">
    <h2 id="schenken">5. Ein Geschenk reservieren</h2>
    <ol>
      <li>Melde dich an und öffne die Liste der Person, die du beschenken möchtest.</li>
      <li>Suche dir einen verfügbaren Wunsch aus.</li>
      <li>Tippe auf „Für mich reservieren“. Bei mehreren gewünschten Stücken heißt der Knopf „Eine Einheit reservieren“.</li>
      <li>Unter „Meine Reservierungen“ findest du deine Auswahl wieder.</li>
    </ol>
    <p>Du reservierst pro Wunsch ein Stück. Andere angemeldete Schenkende sehen, ob noch etwas verfügbar ist. <strong>Die Person, der die Liste gehört, sieht keine einzelnen Reservierungen und nicht, wer reserviert hat.</strong> Sie sieht nur den allgemeinen Hinweis, wenn auf der Liste schon viel reserviert ist. Eigene Wünsche kannst du nicht selbst reservieren.</p>
    <p>Unter „Meine Reservierungen“ stehen deine Wünsche nach beschenkter Person geordnet. Innerhalb jeder Person sind die Wünsche nach Kategorie geordnet. Wünsche aus mehreren Listen derselben Person findest du gemeinsam in der passenden Kategorie. Bei jedem Artikel steht unter „Reserviert am“, wann du ihn reserviert hast. Das Datum siehst nur du. Es bleibt auch bei eingeblendeten erhaltenen Reservierungen sichtbar.</p>
    <p>Tippe auf die Überschrift einer Person, um ihre Reservierungen ein- oder auszuklappen. Name und Anzahl bleiben sichtbar. Die Gruppen sind zunächst eingeklappt. Das Ein- und Ausklappen funktioniert auch ohne JavaScript.</p>
    <h3>Ein reservierter Wunsch wurde gelöscht</h3>
    <p>Wenn jemand einen Wunsch löscht, den du reserviert hattest, siehst du oben unter „Meine Reservierungen“ einen gelben Hinweis. Dort stehen der Wunsch und die Liste. Das gilt auch, wenn die ganze Liste gelöscht wurde. Den Hinweis siehst nur du.</p>
    <p>Der gelöschte Wunsch steht nicht mehr in der Liste oder deinen Reservierungen und wird nicht mehr in den Summen mitgerechnet. Der Hinweis bleibt auch nach 30 Tagen und nach dem Abmelden erhalten. Tippe auf „Verstanden“, um ihn zu entfernen. Die Person, der die Liste gehört, erfährt weiterhin nicht, wer reserviert hatte.</p>
    <p>Markiert der Besitzer einen Wunsch als erhalten, wird er unter „Meine Reservierungen“ zunächst ausgeblendet und nicht mehr in Beträgen und Zählern mitgerechnet. Mit „Bereits erhaltene einblenden“ kannst du solche Reservierungen wieder ansehen. Sie stehen bei der passenden Person und Kategorie mit dem Hinweis „Bereits erhalten“. Die Beträge und Zähler berücksichtigen weiterhin nur offene Wünsche. Mit „Bereits erhaltene ausblenden“ kehrst du zur normalen Ansicht zurück. Deine eigenen Reservierungen kannst du hier auch dann einblenden, wenn der Besitzer erhaltene Wünsche nur für sich sichtbar gemacht hat. In seiner Wunschliste und über den Teilen-Link bleiben sie weiterhin verborgen. Die bisherigen Reservierungsdaten bleiben für ein mögliches Rückgängigmachen gespeichert. Dein privater Haken „Schon gekauft“ ist davon unabhängig: Er teilt dem Besitzer nicht mit, was du gekauft hast.</p>
    <h3>Kategorie wählen</h3>
    <p>Bei jeder Reservierung kannst du „Ostern“, „Geburtstag“, „Nikolaus“, „Weihnachten“ oder „Sonstiges“ wählen. Ohne Auswahl gilt „Sonstiges“, auch bei älteren Reservierungen. Die Kategorie siehst nur du. Sie ist unabhängig vom Anlass der Wunschliste.</p>
    <h3>Schon gekauft?</h3>
    <p>Unter „Meine Reservierungen“ kannst du bei einem Geschenk den Haken „Schon gekauft“ setzen oder entfernen. Unter den Artikeldetails stehen Kategorie, Kaufpreis und der Haken kompakt zusammen. Tippe anschließend unten auf „Speichern“, damit alle drei Angaben gemeinsam übernommen werden. Das funktioniert auch ohne JavaScript. Gekaufte Geschenke erkennst du danach am grünen Haken und am Text „Schon gekauft“.</p>
    <p>Den Kaufstatus siehst nur du. Er ändert weder deinen eingetragenen Kaufpreis noch die verplanten Summen. Eine Reservierung bleibt bestehen, auch wenn das Geschenk schon gekauft ist.</p>
    <h3>Kaufpreis und deine Summen</h3>
    <p>Unter „Meine Reservierungen“ kannst du bei jedem Wunsch unter „Kaufpreis (€)“ deinen tatsächlichen Preis eintragen. Tippe danach unten auf „Speichern“. Du kannst den Betrag später ändern. Lass das Feld leer, wenn du wieder den Preis aus dem Wunsch verwenden möchtest.</p>
    <p>Direkt neben dem Namen jeder Kategorie stehen der verplante Betrag und die Anzahl reservierter und gekaufter Geschenke, zum Beispiel „30,00 € verplant · 3 reserviert · 2 gekauft“. Wünsche aus mehreren Listen dieser Person werden innerhalb derselben Kategorie zusammengezählt. Es zählt dein eingetragener Kaufpreis, sonst der Preis aus dem Wunsch. Fehlt beides, steht dabei, wie viele Reservierungen noch keinen Preis haben. Diese sind noch nicht in der Summe enthalten.</p>
    <p>Deine Kaufpreise und deine Übersicht siehst nur du. Wenn du eine Reservierung freigibst, verschwindet auch ihr Kaufpreis und ihr Betrag wird nicht mehr mitgezählt.</p>
    <p><strong>Eine Reservierung ist kein Kauf.</strong> Bestelle oder kaufe das Geschenk selbst. „Zum Produkt“ öffnet den Shop, wenn ein Link hinterlegt ist.</p>
    <p>Du möchtest das Geschenk doch nicht kaufen? Wähle bei deinem reservierten Wunsch „Reservierung freigeben“. Dann können andere ihn wieder reservieren.</p>
  </section>

  <section class="panel guide-section" aria-labelledby="handy">
    <h2 id="handy">6. MyWish auf dem Handy nutzen</h2>
    <p>MyWish funktioniert direkt im Browser. Du brauchst keinen App-Store.</p>
    <p><strong>Android:</strong> Wenn oben „Hinzufügen“ angeboten wird, tippe darauf und bestätige. Sonst öffne das Browsermenü und suche nach „App installieren“ oder „Zum Startbildschirm hinzufügen“.</p>
    <p><strong>iPhone:</strong> Öffne MyWish in Safari. Tippe auf „Teilen“, dann auf „Zum Home-Bildschirm“ und „Hinzufügen“.</p>
    <p>Danach öffnest du MyWish über das lila Geschenk-Symbol. Die Namen der Menüpunkte können je nach Handy abweichen. Zum Nutzen brauchst du eine Internetverbindung.</p>
  </section>

  <section class="panel guide-section" aria-labelledby="konto">
    <h2 id="konto">7. Dein Konto verwalten</h2>
    <p>Tippe oben auf dein Profil mit deinem Anfangsbuchstaben. Unter „Mein Konto“ kannst du deinen Anzeigenamen und dein Passwort ändern. Falls Google angeboten wird, kannst du dort auch dein Google-Konto verknüpfen.</p>
    <p>Nach 14 Tagen ohne Nutzung musst du dich neu anmelden. Auf einem gemeinsam genutzten Gerät solltest du unter „Mein Konto“ auf „Abmelden“ tippen.</p>
    <p>Dort kannst du auch dein Konto löschen. Dabei werden deine Listen, Wünsche und Reservierungen gelöscht. Das lässt sich in der App nicht rückgängig machen. Ältere Sicherungen können noch bei der Person liegen, die MyWish betreibt.</p>
  </section>

  <section class="panel guide-section" aria-labelledby="hilfe">
    <h2 id="hilfe">8. Hilfe bei Problemen</h2>
    <h3>Der Produktlink liefert kein Bild oder keinen Preis.</h3>
    <p>Trage die Angaben selbst ein und wähle bei Bedarf ein eigenes Bild. Ein Wunsch funktioniert auch ohne Shop-Link, Preis oder Bild.</p>
    <h3>Ein Wunsch ist schon reserviert.</h3>
    <p>Wähle einen anderen Wunsch. Wenn mehrere Stück gewünscht sind, kannst du reservieren, solange noch ein Stück frei ist.</p>
    <h3>Ich habe mein Passwort vergessen.</h3>
    <p>Wenn du Google bereits mit deinem Konto verknüpft hast, versuche die Google-Anmeldung. Sonst wende dich an die Person, die diese MyWish-Seite betreibt. MyWish verschickt keine E-Mail zum Zurücksetzen des Passworts.</p>
    <h3>Ich sehe eine Fehlermeldung.</h3>
    <p>Lade die Seite neu und melde dich bei Bedarf erneut an. Bleibt das Problem bestehen, gib den Text der Meldung an die Person weiter, die MyWish betreibt. Sende dabei kein Passwort mit.</p>
  </section>
  <a class="button primary" href="index.php">Jetzt MyWish öffnen</a>
</main>
<footer class="footer shell"><a href="index.php">Zu MyWish</a><a href="#inhalt">Zum Anfang der Anleitung</a></footer>
</body>
</html>
