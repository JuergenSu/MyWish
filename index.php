<?php
declare(strict_types=1);
require __DIR__.'/src/bootstrap.php';
require __DIR__.'/src/Http.php';
require __DIR__.'/src/View.php';
use MyWish\App;
use MyWish\Problem;

$page=is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';
$showReceivedReservations=$page==='reservations' && ($_GET['showReceived'] ?? '')==='1';
if ($page==='admin' && !in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)) { header('Allow: GET, HEAD');http_response_code(405);exit('Diese Statistikseite erlaubt nur Lesezugriffe.'); }
$statistics=null;
$error=$_SESSION['authError'] ?? ''; unset($_SESSION['authError']); $form=[]; $preview=null; $state=null; $shared=null; $sharedMediaId=null;
try { $settings=$app->settings(); } catch (Throwable $ex) { if ($ex instanceof Problem && $ex->reason==='migration_required') { migrationNotice(); } bootFailure($ex instanceof Problem ? $ex->getMessage() : 'Die Daten können nicht gelesen werden.'); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $form=input(); $action=App::text($form,'action',30,true);
        if (in_array($action,['login','register'],true)) {
            $returnList=returnListId($form['returnList'] ?? '');
            if ($returnList!=='') { $_SESSION['returnListId']=$returnList; }
        }
        $result=mutate($app,$action,$form);
        if (in_array($action,['import','importImage','searchImage'],true)) {
            $preview=$result; $page='wish';
            $form=MyWish\Metadata::mergePreview($result,$form);
            if ($result['hasImage']) { $form['useImportedImage']='yes'; }
        } else {
            $_SESSION['flash']=$result['message'];
            $query=match ($action) {
                'login','register'=>afterLoginQuery(),
                'saveList'=>'page=list&id='.$result['id'],
                'saveWish','deleteWish','reserve','unreserve'=>'page=list&id='.$result['listId'],
                'setReceivedVisibility'=>'page=list&id='.$result['id'].'#received-visibility',
                'setWishReceived'=>'page=list&id='.$result['listId'].($result['isReceived'] ? '' : '#reservation-'.$result['id']),
                'saveReservationPrice'=>'page=reservations',
                'dismissReservationNotice'=>'page=reservations',
                'setReservationPurchased','saveReservationCategory','saveReservationDetails'=>'page=reservations#reservation-'.$result['id'],
                'account','unlinkGoogle'=>'page=account',
                default=>'',
            };
            if (in_array($action,['reserve','unreserve'],true) && ($form['returnPage'] ?? '')==='reservations') { $query='page=reservations'; }
            if ($showReceivedReservations && str_starts_with($query,'page=reservations')) { $query=str_replace('page=reservations','page=reservations&showReceived=1',$query); }
            header('Location: '.url($query),true,303); exit;
        }
    } catch (Throwable $ex) {
        [$status,$error]=safeError($ex); http_response_code($status);
        if (in_array($form['action'] ?? '',['import','importImage','searchImage'],true) && !isset($_SESSION['importImage'])) { unset($form['useImportedImage']); }
    }
    $settings=$app->settings();
}
$returnList=returnListId($_GET['returnList'] ?? ($form['returnList'] ?? ''));
if ($returnList!=='' && in_array($page,['login','register'],true)) { $_SESSION['returnListId']=$returnList; }
if (!$settings) { $page='setup'; }
else {
    try { $state=$page==='admin' ? $store->read(static fn(&$s)=>['user'=>App::publicUser(App::user($s))]) : $app->snapshot($showReceivedReservations); }
    catch (Problem $ex) { if ($ex->status===401) { if (!in_array($page,['login','register','share'],true)) { $page='login'; } } else { $error=$ex->getMessage(); http_response_code($ex->status); $page='error'; } }
}
if ($page==='share' && $settings) {
    header('X-Robots-Tag: noindex, nofollow');
    try {
        $shared=$app->sharedList(is_string($_GET['id'] ?? null) ? $_GET['id'] : '');
        if ($state) { header('Location: '.url('page=list&id='.$shared['list']['id']),true,303); exit; }
        $sharedMediaId=$shared['list']['id'];
    } catch (Throwable $ex) { [$status,$error]=safeError($ex); http_response_code($status); $page='error'; }
}
if ($state && in_array($page,['setup','login','register'],true)) { $page='home'; }
if ($page==='register' && ($settings['registration'] ?? '')!=='open') { $page='login'; $error='Die Registrierung ist geschlossen.'; }
$user=$state['user'] ?? null;
if ($page==='admin') {
    try { $statistics=$app->statistics(); }
    catch (Throwable $ex) { [$status,$error]=safeError($ex);http_response_code($status);$page='error'; }
}
$siteName=$settings['siteName'] ?? 'MyWish';
$titleList=$page==='share' ? ($shared['list'] ?? null) : null;
if ($page==='list' && $state) {
    foreach ($state['lists'] as $candidate) {
        if ($candidate['id']===($_GET['id'] ?? null)) { $titleList=$candidate;break; }
    }
    if ($titleList===null) { $page='error';$error='Die Liste wurde nicht gefunden.';http_response_code(404); }
}
$pageTitle=$titleList!==null ? 'myWish - '.$titleList['name'].' von '.$titleList['ownerName'] : ($page==='activity' ? $siteName.' · Änderungen der letzten 30 Tage' : $siteName.' · Wünsche verbinden');
$recentActivity=null;
if ($state && $_SERVER['REQUEST_METHOD']==='GET' && $page==='activity') {
    try { $recentActivity=$app->recentActivity(); }
    catch (Throwable $ex) { [$status,$error]=safeError($ex);http_response_code($status);$page='error'; }
}
$flash=$_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="de">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#635bdb"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="<?= e($siteName) ?>"><title><?= e($pageTitle) ?></title><link rel="icon" href="<?= e($base) ?>/assets/favicon.svg" type="image/svg+xml"><link rel="manifest" href="<?= e($base) ?>/manifest.webmanifest"><link rel="apple-touch-icon" sizes="180x180" href="<?= e($base) ?>/assets/icons/apple-touch-icon.png"><link rel="stylesheet" href="<?= e($base) ?>/assets/css/app.css?v=received-reservations"><script src="<?= e($base) ?>/assets/js/app.js?v=received-visibility-autosave" defer></script><script src="<?= e($base) ?>/assets/js/install.js" defer></script></head>
<body>
<a class="skip" href="#main">Zum Inhalt</a>
<?php if ($settings): ?>
<aside id="install-banner" class="install-banner" aria-labelledby="install-title" data-base="<?= e($base) ?>/" hidden>
<div class="shell install-inner"><img class="install-icon" src="<?= e($base) ?>/assets/icons/icon-192.png" alt="" width="44" height="44"><div class="install-copy"><h2 id="install-title"><?= e($siteName) ?> auf deinem Startbildschirm</h2><p>Deine Wünsche, nur einen Tipp entfernt.</p><p id="install-help" class="install-help" role="status" hidden></p></div><button id="install-button" type="button" class="button primary" aria-controls="install-help" aria-expanded="false">So geht’s</button><button id="install-dismiss" type="button" class="install-dismiss" aria-label="Installationshinweis schließen">×</button></div>
</aside>
<?php endif ?>
<header class="header"><div class="shell header-inner"><a class="brand" href="<?= e(url()) ?>"><span class="brand-icon"><?= icon('gift') ?></span><?= e($siteName) ?><span class="brand-dot">.</span></a>
<?php if ($user): ?><nav aria-label="Hauptnavigation"><a <?= in_array($page,['home','list','editList','wish'],true) ? 'aria-current="page"' : '' ?> href="<?= e(url()) ?>"><?= icon('grid') ?><span>Alle Listen</span></a><a <?= $page==='activity' ? 'aria-current="page"' : '' ?> href="<?= e(url('page=activity')) ?>"><?= icon('spark') ?><span>Änderungen</span></a><a <?= $page==='reservations' ? 'aria-current="page"' : '' ?> href="<?= e(url('page=reservations')) ?>"><?= icon('heart') ?><span>Meine Reservierungen</span></a></nav><a class="profile" aria-label="Mein Konto: <?= e($user['name']) ?>" href="<?= e(url('page=account')) ?>"><?= e(initials($user['name'])) ?></a>
<?php else: ?><span class="header-note">Kleine Wünsche. Große Freude.</span><?php endif ?></div></header>
<main id="main" class="shell main" tabindex="-1">
<?php if ($flash): ?><div class="notice success" role="status"><?= icon('check') ?><span><?= e($flash) ?></span></div><?php endif ?>
<?php if ($error): ?><div class="notice error" role="alert"><?= icon('info') ?><span><?= e($error) ?></span></div><?php endif ?>
<?php try {
if (in_array($page,['setup','login','register'],true)):
    $setup=$page==='setup'; $register=$page==='register';
    $googleTabs=!$setup && $google->available();
    $passwordAuth=!$googleTabs || $register || ($_GET['method'] ?? '')==='password' || in_array($form['action'] ?? '',['login','register'],true);
    $authReturn=$returnList!=='' ? '&returnList='.$returnList : ''; ?>
<section class="auth-layout"><div class="auth-story"><span class="eyebrow">SCHENKEN BEGINNT MIT EINEM WUNSCH</span><h1>Mehr Vorfreude.<br>Weniger Rätselraten.</h1><p>Sammle deine Herzenswünsche und mach den Menschen, die dich beschenken möchten, eine kleine Freude.</p><div class="gift-scene" aria-hidden="true"><span class="spark s1">✦</span><span class="spark s2">✧</span><div class="present p-back"></div><div class="present p-front"><span>♡</span></div><span class="spark s3">✦</span></div><div class="story-note"><?= icon('heart') ?> Die schönsten Geschenke bleiben eine Überraschung.</div></div>
<div class="panel auth-panel"><span class="mini-icon"><?= icon($setup ? 'gift' : 'heart') ?></span><h2><?= $setup ? 'Dein MyWish beginnt hier' : ($register ? 'Platz für deine Wünsche' : 'Schön, dass du da bist') ?></h2><p class="muted"><?= $setup ? 'Einmal einrichten, gemeinsam Vorfreude teilen.' : ($register ? 'Erstelle dein Konto – ganz ohne E-Mail-Versand.' : 'Melde dich an und entdecke, was Freude macht.') ?></p>
<?php if ($googleTabs): ?><nav class="auth-tabs" aria-label="Anmeldemethode"><a href="<?= e(url('page=login&method=google'.$authReturn)) ?>" <?= !$passwordAuth ? 'aria-current="page"' : '' ?>>Mit Google</a><a href="<?= e(url('page=login&method=password'.$authReturn)) ?>" <?= $passwordAuth ? 'aria-current="page"' : '' ?>>Mit Passwort</a></nav><?php endif ?>
<?php if (!$passwordAuth): ?>
<?= googleButton('login','Mit Google anmelden') ?><p class="field-help google-help">Schon ein Konto mit Passwort? Melde dich im Tab „Mit Passwort“ an und verknüpfe Google unter „Mein Konto“.</p>
<?php else: ?>
<form method="post" class="stack">
<?= hidden('action',$setup ? 'setup' : ($register ? 'register' : 'login')) ?><?= csrf() ?><?= hidden('returnList',$returnList) ?>
<?php if ($setup): ?><?= field('siteName','Name deiner Wunschwelt',$form['siteName'] ?? 'MyWish','text',true,80) ?><?php endif ?>
<?php if ($setup || $register): ?><?= field('name','Dein Anzeigename',$form['name'] ?? '','text',true,100) ?><?php endif ?>
<?= field('username','Benutzername oder E-Mail',$form['username'] ?? '','text',true,120,'username') ?>
<?= field('password','Passwort','','password',true,72,$setup || $register ? 'new-password' : 'current-password') ?>
<?php if ($setup || $register): ?><p class="field-help"><?= e(App::PASSWORD_HINT) ?></p><?php endif ?>
<?php if ($setup): ?><label>Registrierung<select name="registration"><option value="open">Offen – neue Nutzer können sich registrieren</option><option value="closed" <?= ($form['registration'] ?? '')==='closed' ? 'selected' : '' ?>>Geschlossen – nur dieses Konto</option></select></label><p class="field-help">Alle angemeldeten Nutzer sehen alle Listen. Es gibt keine privaten Listen. Admins können zusätzlich eine Statistik ansehen. Registrierung später nur durch den Betreiber per Konfigurationsdatei ändern.</p><?php endif ?>
<button class="button primary full" type="submit"><?= $setup ? 'MyWish einrichten' : ($register ? 'Konto erstellen' : 'Anmelden') ?><?= icon('arrow') ?></button></form>
<?php if (!$setup): ?><p class="auth-switch"><?= $register ? 'Schon dabei?' : 'Noch kein Konto?' ?> <?php if ($register || ($settings['registration'] ?? '')==='open'): ?><a href="<?= e(url('page='.($register ? 'login&method=password' : 'register').($returnList!=='' ? '&returnList='.$returnList : ''))) ?>"><?= $register ? 'Jetzt anmelden' : 'Jetzt registrieren' ?></a><?php else: ?>Registrierung geschlossen.<?php endif ?></p><?php else: ?><p class="field-help">PHP und Storage geprüft · Keine Datenbank erforderlich</p><?php endif ?>
<?php endif ?></div></section>
<?php elseif ($page==='home' && $state):
    $q=is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $lists=array_filter($state['lists'],fn($l)=>$q==='' || stripos($l['name'].' '.$l['ownerName'],$q)!==false);
    $mine=array_filter($lists,fn($l)=>$l['ownerUserId']===$user['id']); $others=array_filter($lists,fn($l)=>$l['ownerUserId']!==$user['id']); ?>
<div class="page-heading"><div><span class="eyebrow">DEINE KLEINE WUNSCHWELT</span><h1>Hallo <?= e($user['name']) ?><span class="wave"> ☀</span></h1><p class="muted">Wünsche sammeln. Freude schenken. Gemeinsam vorfreuen.</p></div><a class="button primary" href="<?= e(url('page=editList')) ?>"><?= icon('plus') ?>Liste erstellen</a></div>
<section class="welcome-banner"><div><span class="eyebrow">FÜR DIE MENSCHEN, DIE DIR WICHTIG SIND</span><h2>Ein guter Wunsch ist der<br>Anfang einer schönen Überraschung.</h2><p>Alle Listen an einem Ort. Einzelne Reservierungen bleiben für den Eigentümer unsichtbar.</p></div><div class="banner-gift" aria-hidden="true"><?= icon('gift') ?><span>✦</span></div></section>
<form method="get" class="search" role="search"><label class="sr-only" for="search">Listen oder Personen suchen</label><?= icon('search') ?><input id="search" name="q" type="search" maxlength="160" placeholder="Nach Listen oder Personen suchen …" value="<?= e($q) ?>"><button type="submit" class="button quiet">Suchen</button><?php if ($q): ?><a href="<?= e(url()) ?>">Zurücksetzen</a><?php endif ?></form>
<section class="list-section"><div class="section-heading"><h2>Meine Listen <span class="count"><?= count($mine) ?></span></h2><span class="muted">Deine Wünsche, deine Vorfreude</span></div><div class="card-grid"><?php foreach ($mine as $l) { listCard($l,true); } ?><?php if (!$mine): ?><a class="new-card" href="<?= e(url('page=editList')) ?>"><span class="circle-plus"><?= icon('plus') ?></span><strong><?= $q ? 'Keine passende eigene Liste' : 'Deine erste Wunschliste' ?></strong><span>Ein Anlass, viele kleine Glücksmomente.</span></a><?php endif ?></div></section>
<section class="list-section"><div class="section-heading"><h2>Freude schenken <span class="count"><?= count($others) ?></span></h2><span class="muted">Entdecke die Wünsche der anderen</span></div><div class="card-grid"><?php foreach ($others as $l) { listCard($l,false); } ?></div><?php if (!$others): ?><?= emptyState('Noch ganz viel Platz für Vorfreude',$q ? 'Keine Liste passt zu deiner Suche.' : 'Sobald andere ihre Listen erstellen, findest du sie hier. Alle angemeldeten Nutzer sehen jede Liste.') ?><?php endif ?></section>
<?php elseif ($page==='activity' && $state && $recentActivity!==null): ?>
<div class="page-heading"><div><span class="eyebrow">NEUIGKEITEN</span><h1 id="recent-heading">Änderungen der letzten 30 Tage</h1></div></div>
<section class="panel recent-activity" aria-labelledby="recent-heading">
<p class="muted">Neue und geänderte Listen und Wünsche anderer Personen, mit direkten Links.</p>
<?php if (!$recentActivity['entries']): ?><p>In den letzten 30 Tagen gibt es keine gespeicherten Änderungen anderer Personen.</p>
<?php else: foreach (activityByDate($recentActivity['entries']) as $activityDate=>$dayEntries): ?>
<section class="activity-day" aria-labelledby="activity-day-<?= e($activityDate) ?>"><h2 id="activity-day-<?= e($activityDate) ?>"><time datetime="<?= e($activityDate) ?>"><?= e(dateDE($activityDate)) ?></time></h2><ul class="activity-list">
<?php foreach ($dayEntries as $event):
    $d=$event['details'] ?? null;$isWish=str_starts_with($event['type'],'wish');$target=$event['target'];
    $link=$target ? url('page=list&id='.$target['listId'].($target['wishId'] ? '#reservation-'.$target['wishId'] : '')) : null;
    $subjectLink=$link && (!$isWish || $event['targetIsWish']); ?>
<li class="activity-entry"><div class="activity-meta"><strong><?= e($event['name']) ?></strong><time datetime="<?= e($event['at']) ?>"><?= e(activityTime($event['at'],'H:i')) ?></time></div>
<p><?= e(activityDescription($event['type'])) ?><?php if ($d): ?>: <?php if ($subjectLink): ?><a href="<?= e($link) ?>"><?= e($d['title']) ?></a><?php else: ?><strong><?= e($d['title']) ?></strong><?php endif ?><?php endif ?></p>
<?php if ($d && $isWish): ?><p class="field-help">Liste: <?php if ($target): ?><a href="<?= e(url('page=list&id='.$target['listId'])) ?>"><?= e($d['listTitle']) ?></a><?php else: ?><?= e($d['listTitle']) ?><?php endif ?></p><?php endif ?>
<?php if ($d && $d['changes']): ?><ul class="activity-changes"><?php foreach ($d['changes'] as $field=>$change): ?><li><?= e(activityFieldLabel($field)) ?><?php if ($change===null): ?> geändert<?php else: ?>: <?= e(activityValue($field,$change['before'])) ?> → <?= e(activityValue($field,$change['after'])) ?><?php endif ?></li><?php endforeach ?></ul>
<?php elseif (!$d && $event['type']!=='userRegistered'): ?><p class="field-help">Für diesen älteren Eintrag wurden noch keine Details gespeichert.</p><?php endif ?>
</li><?php endforeach ?></ul></section><?php endforeach; endif ?>
<?php if ($recentActivity['limited']): ?><p class="field-help">Die Übersicht ist auf 500 gespeicherte Änderungen begrenzt. Weitere Änderungen können fehlen.</p><?php endif ?>
</section>
<?php elseif ($page==='editList' && $state):
    $id=is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
    $l=$id ? App::find($state['lists'],$id) : [];
    if ($l && $l['ownerUserId']!==$user['id']) { throw new Problem(403,'Nur der Eigentümer darf diese Liste bearbeiten.'); }
    $f=$form ?: $l; ?>
<?= backLink($id ? 'page=list&id='.$id : '', 'Zurück zu deinen Listen') ?>
<div class="form-heading"><span class="eyebrow">VORFREUDE HAT EINEN PLATZ</span><h1><?= $id ? 'Liste bearbeiten' : 'Eine neue Wunschliste' ?></h1><p class="muted">Für einen besonderen Anlass. Oder einfach so.</p></div>
<form class="panel edit-panel stack" method="post" enctype="multipart/form-data"><?= csrf() ?><?= hidden('action','saveList') ?><?= hidden('id',$id) ?>
<?= field('name','Name der Liste',$f['name'] ?? '','text',true,160) ?>
<div class="form-row"><label>Anlass<select name="occasion"><?php foreach (['Geburtstag','Weihnachten','Hochzeit','Anderes'] as $o): ?><option <?= ($f['occasion'] ?? '')===$o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach ?></select></label><?= field('eventDate','Datum (optional)',$f['eventDate'] ?? '','date') ?></div>
<?= textarea('description','Ein paar Worte zur Liste (optional)',$f['description'] ?? '') ?>
<fieldset><legend>Deine Coverfarbe</legend><div class="cover-options"><?php foreach (['lavender'=>'Lavendel','peach'=>'Pfirsich','mint'=>'Minze','sky'=>'Himmel'] as $key=>$label): ?><label class="cover-option <?= e($key) ?>"><input type="radio" name="cover" value="<?= e($key) ?>" <?= ($f['cover'] ?? 'lavender')===$key ? 'checked' : '' ?>><?= e($label) ?></label><?php endforeach ?></div></fieldset>
<?= imageField($l['image'] ?? false) ?>
<div class="notice soft"><?= icon('info') ?><span>Alle angemeldeten Nutzer und jeder mit dem Teilen-Link können diese Liste sehen. Nur du bearbeitest sie. Einzelne Reservierungen bleiben für dich unsichtbar.</span></div><div class="form-actions"><button class="button primary">Liste speichern</button><a class="button secondary" href="<?= e(url($id ? 'page=list&id='.$id : '')) ?>">Abbrechen</a></div></form>
<?php elseif (($page==='list' && $state) || ($page==='share' && $shared)):
    $id=is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
    $guest=$page==='share';
    $l=$guest ? $shared['list'] : App::find($state['lists'],$id); $own=!$guest && $l['ownerUserId']===$user['id'];
    $wishes=$guest ? $shared['wishes'] : array_filter($state['wishes'],fn($w)=>$w['listId']===$id);
    $receivedWishes=array_filter($wishes,fn($w)=>$w['isReceived'] ?? false);
    $openWishes=array_filter($wishes,fn($w)=>!($w['isReceived'] ?? false)); ?>
<?php if (!$guest): ?><?= backLink('', 'Alle Wunschlisten') ?><?php else: ?><div class="notice soft"><?= icon('info') ?><span>Geteilte Wunschliste · Zum Reservieren bitte <a href="<?= e(url('page=login&returnList='.$id)) ?>">anmelden</a>.</span></div><?php endif ?>
<section class="list-hero <?= e($l['cover']) ?>"><?php if ($l['image']): ?><img class="hero-cover" src="<?= e(media('lists',$id)) ?>" alt=""><?php endif ?><div class="list-hero-content"><span class="pill"><?= e($l['occasion']) ?><?= $l['eventDate'] ? ' · '.e(dateDE($l['eventDate'])) : '' ?></span><h1><?= e($l['name']) ?></h1><p>Eine Wunschliste von <strong><?= e($l['ownerName']) ?></strong></p><?php if ($l['description']): ?><p class="description"><?= nl2br(e($l['description'])) ?></p><?php endif ?></div><div class="hero-art" aria-hidden="true"><?= icon('gift') ?></div></section>
<?php if ($l['hasManyReservations']): ?><div class="notice reservation-notice" role="note"><?= icon('info') ?><strong><?= $own ? 'Achtung, auf dieser Liste ist schon viel reserviert, überleg mal ob dir noch weitere Wünsche einfallen.' : 'Achtung, auf dieser Liste ist schon viel reserviert.' ?></strong></div><?php endif ?>
<div class="section-heading wishes-heading"><div><h2>Offene Wünsche <span class="count"><?= count($openWishes) ?></span></h2><p class="muted"><?= $own ? 'Deine Reservierungen bleiben eine Überraschung.' : 'Mit Liebe aussuchen. Eine Reservierung ist keine Bestellung.' ?></p></div><div class="button-group"><?= shareControl($l) ?><?php if ($own): ?><a class="button secondary" href="<?= e(url('page=editList&id='.$id)) ?>"><?= icon('edit') ?>Liste bearbeiten</a><a class="button primary" href="<?= e(url('page=wish&listId='.$id)) ?>"><?= icon('plus') ?>Wunsch hinzufügen</a><?php endif ?></div></div>
<div id="open-wishes" class="card-grid wish-grid"><?php foreach ($openWishes as $w) { wishCard($w,$l,$own,false,$guest); } ?></div>
<?php if (!$openWishes && $receivedWishes): ?><p class="notice soft">Alle Wünsche auf dieser Liste sind bereits erhalten.</p><?php endif ?>
<?php if ($receivedWishes || $own): ?><details class="received-wishes panel"><summary><h2>Bereits erhaltene Wünsche <span class="count"><?= count($receivedWishes) ?></span></h2></summary><p class="muted"><?= $receivedWishes ? 'Diese Wünsche sind bereits erfüllt und können nicht mehr reserviert werden.' : 'Hier erscheinen deine bereits erhaltenen Wünsche.' ?></p><?php if ($own): ?><form id="received-visibility" class="received-visibility" method="post"><?= csrf() ?><?= hidden('action','setReceivedVisibility') ?><?= hidden('id',$id) ?><label class="check"><input type="checkbox" name="visible" value="yes" aria-describedby="received-visibility-help" <?= ($l['receivedVisibleToAll'] ?? true) ? 'checked' : '' ?>>Für alle sichtbar</label><p id="received-visibility-help" class="field-help"><span class="autosave-help" hidden>Änderungen werden sofort gespeichert. </span>Ohne Haken bleiben erhaltene Wünsche für andere in der Wunschliste und im Teilen-Link verborgen. Wer einen Wunsch reserviert hat, kann ihn weiterhin unter „Meine Reservierungen“ ansehen.</p><noscript><button class="button secondary">Sichtbarkeit speichern</button></noscript></form><?php endif ?><div class="card-grid wish-grid"><?php foreach ($receivedWishes as $w) { wishCard($w,$l,$own,false,$guest); } ?></div></details><?php endif ?>
<?php if (!$wishes): ?><?= emptyState('Hier ist noch Platz für Wünsche',$own ? 'Ein Buch, ein Erlebnis oder etwas ganz Eigenes – dein erster Wunsch wartet schon.' : 'Bald gibt es hier Geschenkideen zu entdecken.') ?><?php if ($own): ?><div class="center"><a class="button primary" href="<?= e(url('page=wish&listId='.$id)) ?>">Ersten Wunsch hinzufügen</a></div><?php endif ?><?php endif ?>
<?php if ($own): ?><details class="danger-zone"><summary>Liste löschen</summary><p>Diese Liste mit allen Wünschen und eventuell vorhandenen Reservierungen dauerhaft löschen.</p><form method="post"><?= csrf() ?><?= hidden('action','deleteList') ?><?= hidden('id',$id) ?><label class="check"><input type="checkbox" name="confirm" value="yes" required>Ich möchte die gesamte Liste unwiderruflich löschen.</label><button class="button danger">Liste endgültig löschen</button></form></details><?php endif ?>
<?php elseif ($page==='wish' && $state):
    $id=is_string($_GET['id'] ?? null) ? $_GET['id'] : ($form['id'] ?? '');
    $w=$id ? App::find($state['wishes'],$id) : [];
    $listId=$w['listId'] ?? ($_GET['listId'] ?? $form['listId'] ?? '');
    if (!is_string($listId)) { throw new Problem(422,'Ungültige Listen-ID.'); }
    $l=App::find($state['lists'],$listId);
    if ($l['ownerUserId']!==$user['id']) { throw new Problem(403,'Nur der Eigentümer darf Wünsche bearbeiten.'); }
    $f=$form ?: $w;
    if (!$form && isset($w['priceCents'])) { $f['price']=number_format($w['priceCents']/100,2,',',''); } ?>
<?= backLink('page=list&id='.$listId,$l['name']) ?>
<div class="form-heading"><span class="eyebrow">WAS MACHT DICH GLÜCKLICH?</span><h1><?= $id ? 'Wunsch bearbeiten' : 'Ein neuer Herzenswunsch' ?></h1><p class="muted">Mit Produktlink oder ganz aus deiner Fantasie.</p></div>
<form class="panel edit-panel stack" id="wish-form" method="post" enctype="multipart/form-data" data-image-api="<?= e($base) ?>/api/index.php" data-image-auto="<?= $imageSearch->available() && ($action ?? '')==='import' && $preview && !$preview['hasImage'] && empty($w['image']) && ($f['title'] ?? '')!=='' ? 'yes' : 'no' ?>"><?= csrf() ?><?= hidden('id',$id) ?><?= hidden('listId',$listId) ?>
<div class="import-box"><label for="productUrl">Produktlink (optional)</label><div class="import-row"><input id="productUrl" name="productUrl" type="text" inputmode="url" pattern="\s*([Hh][Tt][Tt][Pp][Ss]?://\S+)?\s*" title="Gib einen gültigen Link mit http:// oder https:// ein." maxlength="2048" value="<?= e($f['productUrl'] ?? '') ?>" placeholder="Gib einen Link ein …"><button class="button secondary" name="action" value="import" formnovalidate><?= icon('spark') ?>Daten übernehmen</button></div><p class="field-help">Wir versuchen Titel, Preis und Bild zu finden. Bereits ausgefüllte Texte bleiben erhalten. Bitte alle Angaben prüfen.</p></div>
<?php if ($preview): ?><div class="notice <?= !empty($preview['warning']) ? 'soft' : 'success' ?>" role="status"><?= e($preview['warning'] ?: 'Vorschau geladen. Bitte prüfen und erst danach speichern.') ?></div><?php endif ?>
<?= field('title','Dein Wunsch',$f['title'] ?? '','text',true,200) ?>
<?= textarea('description','Beschreibung (optional)',$f['description'] ?? '') ?>
<div class="form-row"><?= field('price','Preis in EUR (optional)',$f['price'] ?? '','text',false,12) ?><?= field('quantity','Gewünschte Menge',$f['quantity'] ?? 1,'number',true,2) ?></div>
<?php if ($id): ?><p class="field-help">Wenn du die Menge änderst, werden eventuell vorhandene Reservierungen zurückgesetzt. Dies geschieht unabhängig vom Reservierungsstand.</p><?php endif ?>
<div id="imported-image-box" data-preview-url="<?= e($base) ?>/media.php?type=preview"><?php if (($f['useImportedImage'] ?? '')==='yes'): ?><?php if (isset($_SESSION['importImage']['image']['sourceUrl'])): ?><label class="check"><input type="checkbox" name="useImportedImage" value="yes" checked>Dieses Bild übernehmen</label><?php else: ?><?= hidden('useImportedImage','yes') ?><?php endif ?><img class="image-preview" src="<?= e($base) ?>/media.php?type=preview" alt="Importierte Bildvorschau"><?= imageSourceLink($_SESSION['importImage']['image']['sourceUrl'] ?? '') ?><p class="field-help">Importiertes Bild wird beim Speichern übernommen.</p><?php elseif ($w['imageSourceUrl'] ?? ''): ?><?= imageSourceLink($w['imageSourceUrl']) ?><?php endif ?></div>
<?php if ($imageSearch->available()): ?><div class="import-box"><button class="button secondary" id="openai-image-search" name="action" value="searchImage" formnovalidate><?= icon('search') ?>Bild mit OpenAI suchen</button><p class="field-help">Produktname und bereinigter Produktlink werden zur Bildsuche an OpenAI gesendet. Bitte das vorgeschlagene Modell prüfen.</p><p id="openai-image-status" role="status" class="field-help"></p></div><?php endif ?>
<div class="import-box"><label for="imageUrl">Bildadresse (optional)</label><div class="import-row"><input id="imageUrl" name="imageUrl" type="text" inputmode="url" pattern="\s*([Hh][Tt][Tt][Pp][Ss]?://\S+)?\s*" title="Gib einen gültigen Link mit http:// oder https:// ein." maxlength="2048" value="<?= e($f['imageUrl'] ?? '') ?>" placeholder="Gib einen Link ein …"><button class="button secondary" name="action" value="importImage" formnovalidate>Bild übernehmen</button></div><p class="field-help">Die direkte Adresse einer JPEG-, PNG- oder WebP-Datei einfügen. Das Bild wird geprüft und lokal gespeichert.</p>
</div>
<?= imageField($w['image'] ?? false) ?>
<div class="form-actions"><button class="button primary" name="action" value="saveWish">Wunsch speichern</button><a class="button secondary" href="<?= e(url('page=list&id='.$listId)) ?>">Abbrechen</a></div></form>
<?php if ($id): ?><details class="danger-zone narrow"><summary>Wunsch löschen</summary><p>Der Wunsch und eventuell vorhandene Reservierungen werden endgültig entfernt.</p><form method="post"><?= csrf() ?><?= hidden('action','deleteWish') ?><?= hidden('id',$id) ?><label class="check"><input type="checkbox" name="confirm" value="yes" required>Endgültige Löschung bestätigen</label><button class="button danger">Wunsch löschen</button></form></details><?php endif ?>
<?php elseif ($page==='reservations' && $state):
    $reserved=array_filter($state['wishes'],fn($w)=>($w['reservedByMe'] ?? false) && ($showReceivedReservations || !($w['isReceived'] ?? false)));
    $recipientGroups=[];$reservationSummaries=array_column($state['reservationSummary'],null,'ownerUserId');
    foreach ($reserved as $w) {
        $l=App::find($state['lists'],$w['listId']);$ownerId=$l['ownerUserId'];
        $recipientGroups[$ownerId] ??= ['name'=>$l['ownerName'],'wishes'=>[],'categories'=>[]];
        $recipientGroups[$ownerId]['wishes'][]=$w;
        $recipientGroups[$ownerId]['categories'][$w['reservationCategory'] ?? 'Sonstiges'][]=$w;
    } ?>
<div class="page-heading"><div><span class="eyebrow">VORFREUDE VERSCHENKEN</span><h1>Meine Reservierungen</h1><p class="muted">Deine kleinen Geheimnisse. Eine Reservierung löst keine Bestellung aus.</p></div><span class="round-emblem"><?= icon('heart') ?></span></div>
<form method="get" class="reservation-filter"><?= hidden('page','reservations') ?><?php if (!$showReceivedReservations): ?><?= hidden('showReceived','1') ?><?php endif ?><button class="button secondary" aria-pressed="<?= $showReceivedReservations ? 'true' : 'false' ?>"><?= $showReceivedReservations ? 'Bereits erhaltene ausblenden' : 'Bereits erhaltene einblenden' ?></button></form>
<?php if ($showReceivedReservations): ?><p class="field-help">Bereits erhaltene Wünsche werden zusätzlich angezeigt. Sie zählen weiterhin nicht zu den offenen Reservierungen oder verplanten Beträgen.</p><?php endif ?>
<?php if ($state['reservationNotices']): ?><section class="reservation-deletions" aria-labelledby="deletion-heading"><h2 id="deletion-heading">Gelöschte Wünsche</h2><p class="muted">Diese Wünsche hattest du reserviert. Sie sind nicht mehr in deinen Reservierungen oder Summen enthalten. Die Hinweise bleiben, bis du sie bestätigst.</p>
<?php foreach ($state['reservationNotices'] as $notice): ?><article class="notice reservation-notice deletion-notice" data-notice-id="<?= e($notice['id']) ?>"><?= icon('info') ?><div><p><strong><?= e($notice['ownerName']) ?></strong> hat „<?= e($notice['wishTitle']) ?>“ von der Wunschliste „<?= e($notice['listTitle']) ?>“ gelöscht. Du hattest diesen Artikel reserviert.</p><p class="field-help"><time datetime="<?= e($notice['createdAt']) ?>"><?= e(activityTime($notice['createdAt'])) ?></time></p><form method="post"><?= csrf() ?><?= hidden('action','dismissReservationNotice') ?><?= hidden('id',$notice['id']) ?><button class="button secondary">Verstanden</button></form></div></article><?php endforeach ?></section><?php endif ?>
<?php foreach ($recipientGroups as $ownerId=>$group):
    $showError=$_SERVER['REQUEST_METHOD']==='POST' && $error!=='' && in_array($form['id'] ?? '',array_column($group['wishes'],'id'),true);
    $receivedCount=count(array_filter($group['wishes'],fn($w)=>$w['isReceived'] ?? false));$openCount=count($group['wishes'])-$receivedCount; ?>
<details class="recipient-reservations" data-owner-id="<?= e($ownerId) ?>" aria-labelledby="recipient-heading-<?= e($ownerId) ?>"<?= $showError ? ' open' : '' ?>><summary><h2 id="recipient-heading-<?= e($ownerId) ?>">Für <?= e($group['name']) ?></h2><span class="muted"><?php if ($openCount): ?><?= $openCount ?> <?= $openCount===1 ? 'Reservierung' : 'Reservierungen' ?><?php endif ?><?= $openCount && $receivedCount ? ' · ' : '' ?><?= $receivedCount ? $receivedCount.' bereits erhalten' : '' ?></span></summary>
<div id="recipient-<?= e($ownerId) ?>" class="recipient-categories">
<?php foreach (App::RESERVATION_CATEGORIES as $categoryIndex=>$category): if (!isset($group['categories'][$category])) { continue; } $categoryWishes=$group['categories'][$category];$headingId='category-'.$ownerId.'-'.$categoryIndex;$budget=$reservationSummaries[$ownerId]['categories'][$category] ?? null;$receivedCount=count(array_filter($categoryWishes,fn($w)=>$w['isReceived'] ?? false)); ?>
<section class="reservation-category" data-category="<?= e($category) ?>" aria-labelledby="<?= e($headingId) ?>"><header class="reservation-category-heading"><h3 id="<?= e($headingId) ?>"><?= e($category) ?></h3><div class="reservation-category-stats"><?php if ($budget): ?><p class="budget-total"><?= e(number_format($budget['totalCents']/100,2,',','.')) ?> € verplant</p><p class="reservation-count"><?= $budget['reservationCount'] ?> reserviert</p><p class="purchase-progress"><?= $budget['purchasedCount'] ?> gekauft</p><?php endif ?><?php if ($receivedCount): ?><p class="received-count"><?= $receivedCount ?> bereits erhalten</p><?php endif ?></div><?php if ($budget['unpricedCount'] ?? 0): ?><p class="field-help"><?= $budget['unpricedCount'] ?> ohne Preis, noch nicht eingerechnet.</p><?php endif ?></header><div class="card-grid wish-grid"><?php foreach ($categoryWishes as $w) { $l=App::find($state['lists'],$w['listId']);wishCard($w,$l,false,true); } ?></div></section>
<?php endforeach ?></div></details>
<?php endforeach ?>
<?php if (!$reserved): ?><?= emptyState($state['reservationNotices'] ? 'Keine aktiven Reservierungen' : 'Noch kein Geschenk ins Auge gefasst?','Entdecke die Listen deiner Lieblingsmenschen und reserviere eine Einheit eines Wunsches.') ?><div class="center"><a class="button primary" href="<?= e(url()) ?>">Wunschlisten entdecken</a></div><?php endif ?>
<?php elseif ($page==='account' && $state): ?>
<?= backLink('', 'Alle Wunschlisten') ?><div class="form-heading"><span class="eyebrow">DEIN PLATZ BEI MYWISH</span><h1>Mein Konto</h1><p class="muted"><?= e($user['username']) ?> · Keine E-Mail-Benachrichtigungen, keine Tracker.</p></div>
<?php if ($user['isAdmin']): ?><div class="narrow"><a class="button secondary" href="<?= e(url('page=admin')) ?>">Admin-Statistik</a></div><?php endif ?>
<?php if ($google->available() && !$user['hasLocalPassword']): ?><div class="panel edit-panel stack google-account"><h2>Google-Anmeldung bestätigen</h2><p class="muted">Für Änderungen und Kontolöschung bitte dein Google-Konto erneut bestätigen. Die Bestätigung gilt fünf Minuten.</p><?= googleButton('reauthenticate','Mit Google erneut bestätigen') ?></div><?php endif ?>
<form class="panel edit-panel stack" method="post"><?= csrf() ?><?= hidden('action','account') ?><?= field('name','Anzeigename',$form['name'] ?? $user['name'],'text',true,100) ?><?php if ($user['hasLocalPassword']): ?><?= field('currentPassword','Aktuelles Passwort','','password',true,72,'current-password') ?><?php endif ?><?= field('newPassword',$user['hasLocalPassword'] ? 'Neues Passwort (optional)' : 'Lokales Passwort festlegen (optional)','','password',false,72,'new-password') ?><p class="field-help"><?= e(App::PASSWORD_HINT) ?> Leer lassen, um dein Passwort zu behalten. Nach Änderung werden deine anderen Sitzungen ungültig.</p><button class="button primary">Änderungen speichern</button></form>
<?php if ($google->available()): ?><section class="panel edit-panel stack google-account"><h2>Google-Konto</h2>
<?php if ($user['googleLinked']): ?><p>Verknüpft mit <?= e($user['googleEmail']) ?>.</p><?php if ($user['hasLocalPassword']): ?><form method="post" class="stack"><?= csrf() ?><?= hidden('action','unlinkGoogle') ?><?= field('currentPassword','Aktuelles Passwort zum Trennen','','password',true,72,'current-password') ?><button class="button secondary">Google-Verknüpfung trennen</button></form><?php else: ?><p class="muted">Zum Trennen zuerst nach Google-Bestätigung ein lokales Passwort festlegen.</p><?php endif ?>
<?php else: ?><p class="muted">Verknüpfe dein Google-Konto, um deine bisherigen Listen auch über „Mit Google anmelden“ zu erreichen.</p><form method="post" action="<?= e($base) ?>/auth/google/start.php" class="stack"><?= csrf() ?><?= hidden('purpose','link') ?><?= field('currentPassword','Aktuelles Passwort zum Verknüpfen','','password',true,72,'current-password') ?><button class="button google-button"><img src="<?= e($base) ?>/assets/google-g.svg" alt="" width="20" height="20">Google-Konto verknüpfen</button></form><?php endif ?></section><?php endif ?>
<div class="narrow account-footer"><form method="post"><?= csrf() ?><?= hidden('action','logout') ?><button class="button secondary">Abmelden</button></form><details class="danger-zone"><summary>Konto löschen</summary><p>Dein Konto, deine Listen und Wünsche sowie deine Reservierungen werden dauerhaft gelöscht. Sicherungen des Betreibers können ältere Daten enthalten.</p><form method="post" class="stack"><?= csrf() ?><?= hidden('action','deleteAccount') ?><?php if ($user['hasLocalPassword']): ?><?= field('currentPassword','Aktuelles Passwort','','password',true,72,'current-password') ?><?php else: ?><p>Vorher oben „Mit Google erneut bestätigen“ verwenden.</p><?php endif ?><label class="check"><input type="checkbox" name="confirm" value="yes" required>Ich bestätige die endgültige Löschung.</label><button class="button danger">Konto endgültig löschen</button></form></details></div>
<?php elseif ($page==='admin' && $statistics!==null): ?>
<?= backLink('page=account','Mein Konto') ?>
<div class="form-heading"><span class="eyebrow">ADMIN-BEREICH</span><h1>Statistik</h1><p class="muted">Zusammengefasste Zahlen zum aktuellen Datenbestand. Diese Seite dient nur zur Ansicht.</p></div>
<dl class="card-grid admin-statistics">
<?php foreach ($statistics as $label=>$value): ?><div class="panel"><dt><?= e($label) ?></dt><dd><?= e(number_format($value,0,',','.')) ?></dd></div><?php endforeach ?>
</dl><p class="field-help">Konten mit Google und Passwort können in beiden Gruppen gezählt sein. Reservierungen und Angaben zu einzelnen Personen, Listen oder Wünschen werden hier nicht angezeigt.</p>
<?php elseif ($page==='error'): ?><?= emptyState('MyWish ist gerade nicht verfügbar','Bitte die angezeigte Meldung prüfen und später erneut versuchen.') ?>
<?php else: throw new Problem(404,'Diese Seite wurde nicht gefunden.'); endif;
} catch (Throwable $ex) { [$status,$message]=safeError($ex); http_response_code($status); ?><div class="notice error" role="alert"><?= e($message) ?></div><a class="button secondary" href="<?= e(url()) ?>">Zur Übersicht</a><?php } ?>
</main><footer class="footer shell"><a class="brand small" href="<?= e(url()) ?>"><?= icon('gift') ?><?= e($siteName) ?></a><span>Mit Wünschen fängt Freude an.</span><span><?php if ($user['isAdmin'] ?? false): ?><a href="<?= e(url('page=admin')) ?>">Admin-Statistik</a> · <?php endif ?><a href="<?= e($base) ?>/anleitung.php">Anleitung</a> · Listen sind auch über ihren Teilen-Link sichtbar. <a href="<?= e(url('page=account')) ?>">Mein Konto</a></span></footer>
</body></html>
