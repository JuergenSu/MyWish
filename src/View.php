<?php
declare(strict_types=1);
function icon(string $name): string
{
    $paths=[
        'gift'=>'<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8h14v-8M12 8v12M12 8H8.5A2.5 2.5 0 1 1 11 5.5L12 8Zm0 0h3.5A2.5 2.5 0 1 0 13 5.5L12 8Z"/>',
        'heart'=>'<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>',
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'arrow'=>'<path d="M4 12h16m-6-6 6 6-6 6"/>',
        'back'=>'<path d="M20 12H4m6-6-6 6 6 6"/>',
        'search'=>'<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'info'=>'<circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10v1"/>',
        'edit'=>'<path d="m15 4 5 5M4 20l5-1L21 7a2 2 0 0 0-5-5L4 14v6Z"/>',
        'spark'=>'<path d="m12 3 2.7 6.3L21 12l-6.3 2.7L12 21l-2.7-6.3L3 12l6.3-2.7L12 3Z"/>',
        'external'=>'<path d="M14 3h7v7m0-7L10 14M10 3H4a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1v-6"/>',
        'share'=>'<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 10.5 6.8-4m-6.8 7 6.8 4"/>',
        'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 11h18"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name] ?? $paths['gift']).'</svg>';
}
function csrf(): string { return hidden('csrf',$_SESSION['csrf']); }
function hidden(string $key,string $value): string { return '<input type="hidden" name="'.e($key).'" value="'.e($value).'">'; }
function field(string $name,string $label,mixed $value='',string $type='text',bool $required=false,int $max=200,string $autocomplete=''): string
{
    $extra=$type==='number' ? ' min="1" max="99" step="1"' : ' maxlength="'.$max.'"';
    if ($type==='password' && $autocomplete==='new-password') {
        $extra.=' minlength="8" pattern=".{8,}" title="'.e(MyWish\App::PASSWORD_HINT).'"';
    }
    return '<label>'.e($label).'<input name="'.e($name).'" type="'.e($type).'" value="'.e(is_scalar($value) ? $value : '').'"'.($required ? ' required' : '').$extra.($autocomplete ? ' autocomplete="'.e($autocomplete).'"' : '').(in_array($name,['price','purchasePrice'],true) ? ' inputmode="decimal"' : '').'></label>';
}
function textarea(string $name,string $label,mixed $value): string { return '<label>'.e($label).'<textarea name="'.e($name).'" rows="4" maxlength="4000">'.e(is_scalar($value) ? $value : '').'</textarea></label>'; }
function imageField(bool $hasImage): string { return '<label>Eigenes Bild (optional)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><p class="field-help">JPEG, PNG oder WebP · max. 8 MB und 16 Megapixel. PNG-Screenshots sind erlaubt. Bilder werden auf maximal 1200 Pixel verkleinert und geschützt gespeichert.</p>'.($hasImage ? '<label class="check"><input type="checkbox" name="removeImage" value="yes">Vorhandenes Bild entfernen</label>' : ''); }
function media(string $type,string $id,bool $reservation=false): string { global $base,$sharedMediaId; return $base.'/media.php?type='.$type.'&id='.$id.(!empty($sharedMediaId) ? '&share='.$sharedMediaId : ($reservation ? '&reservation=1' : '')); }
function imageSourceLink(string $source): string { return $source==='' ? '' : '<p class="field-help">Bildvorschlag · <a href="'.e($source).'" target="_blank" rel="noopener noreferrer">Bildquelle<span class="sr-only"> (öffnet neuen Tab)</span></a></p>'; }
function initials(string $name): string { return function_exists('mb_substr') ? mb_strtoupper(mb_substr($name,0,1)) : strtoupper(substr($name,0,1)); }
function dateDE(string $date): string { return substr($date,8,2).'.'.substr($date,5,2).'.'.substr($date,0,4); }
function backLink(string $query,string $label): string { return '<a class="back-link" href="'.e(url($query)).'">'.icon('back').e($label).'</a>'; }
function emptyState(string $title,string $text): string { return '<div class="empty"><span class="empty-icon">'.icon('gift').'</span><h3>'.e($title).'</h3><p>'.e($text).'</p></div>'; }
function listCard(array $l,bool $own): void { ?>
<article class="list-card"><a class="card-link" href="<?= e(url('page=list&id='.$l['id'])) ?>"><div class="card-cover <?= e($l['cover']) ?>"><?php if ($l['image']): ?><img src="<?= e(media('lists',$l['id'])) ?>" alt="" loading="lazy"><?php else: ?><div class="cover-decoration" aria-hidden="true"><?= icon($l['occasion']==='Hochzeit' ? 'heart' : 'gift') ?><span class="decor-star">✦</span><span class="decor-dot">·</span></div><?php endif ?><span class="pill"><?= e($l['occasion']) ?></span></div><div class="card-body"><div class="card-person"><span class="avatar tiny"><?= e(initials($l['ownerName'])) ?></span><?= $own ? 'Für mich' : e($l['ownerName']) ?></div><h3><?= e($l['name']) ?></h3><div class="card-meta"><span><?= $l['eventDate'] ? icon('calendar').' '.e(dateDE($l['eventDate'])) : 'Für kleine & große Momente' ?></span><span><?= $l['wishCount'] ?> <?= $l['wishCount']===1 ? 'offener Wunsch' : 'offene Wünsche' ?></span></div></div></a><?= imageSourceLink($l['imageSourceUrl'] ?? '') ?><div class="list-share"><?= shareControl($l) ?></div></article>
<?php }
function wishCard(array $w,array $l,bool $own,bool $reservationPage=false,bool $guest=false): void { $wishMedia=media('wishes',$w['id'],$reservationPage && ($w['isReceived'] ?? false)); ?>
<article id="reservation-<?= e($w['id']) ?>" class="wish-card<?= $reservationPage && ($w['isPurchased'] ?? false) ? ' is-purchased' : '' ?>" data-wish-id="<?= e($w['id']) ?>" data-quantity="<?= $w['quantity'] ?>"><div class="wish-image <?= e($l['cover']) ?>"><?php if ($w['image']): ?><img class="wish-image-backdrop" src="<?= e($wishMedia) ?>" alt="" aria-hidden="true" loading="lazy" decoding="async"><img class="wish-image-main" src="<?= e($wishMedia) ?>" alt="<?= e($w['title']) ?>" loading="lazy" decoding="async"><?php else: ?><span class="wish-placeholder" aria-hidden="true"><?= icon('gift') ?></span><?php endif ?><?php if ($w['quantity']>1): ?><span class="quantity"><?= $w['quantity'] ?> Stück gewünscht</span><?php endif ?></div><div class="wish-body">
<?php if ($reservationPage && !($w['isReceived'] ?? false)): ?><p class="purchase-badge <?= ($w['isPurchased'] ?? false) ? 'purchased' : 'pending' ?>"><?= icon(($w['isPurchased'] ?? false) ? 'check' : 'gift') ?><?= ($w['isPurchased'] ?? false) ? 'Schon gekauft' : 'Noch zu kaufen' ?></p><?php endif ?>
<?php if ($reservationPage && isset($w['reservedAt'])): ?><p class="field-help">Reserviert am <time datetime="<?= e($w['reservedAt']) ?>"><?= e(activityTime($w['reservedAt'],'d.m.Y')) ?></time></p><?php endif ?>
<?php if ($reservationPage): ?><a class="wish-list-link" href="<?= e(url('page=list&id='.$l['id'])) ?>"><?= e($l['ownerName']) ?> · <?= e($l['name']) ?></a><?php endif ?>
<?= imageSourceLink($w['imageSourceUrl'] ?? '') ?><h3><?= e($w['title']) ?></h3><p class="price"><?= $w['priceCents']===null ? 'Ein Herzenswunsch' : e(number_format($w['priceCents']/100,2,',','.')).' €' ?></p>
<?php if ($w['description']): ?><p class="wish-description"><?= nl2br(e($w['description'])) ?></p><?php endif ?>
<?php if ($w['productUrl']): ?><a class="shop-link" href="<?= e($w['productUrl']) ?>" target="_blank" rel="noopener noreferrer">Zum Produkt <?= icon('external') ?><span class="sr-only"> (öffnet neuen Tab)</span></a><?php endif ?>
<div class="wish-actions" aria-live="polite">
<?php if ($w['isReceived'] ?? false): ?><p class="purchase-badge purchased"><?= icon('check') ?>Bereits erhalten</p><?php if ($own): ?><a class="button secondary full" href="<?= e(url('page=wish&id='.$w['id'])) ?>"><?= icon('edit') ?>Wunsch bearbeiten</a><?= receivedControl($w) ?><?php endif ?>
<?php elseif ($guest): ?><p class="field-help">Zum Reservieren bitte anmelden.</p><a class="button primary full" href="<?= e(url('page=login&returnList='.$l['id'])) ?>"><?= icon('heart') ?>Für mich reservieren</a>
<?php elseif ($own): ?><a class="button secondary full" href="<?= e(url('page=wish&id='.$w['id'])) ?>"><?= icon('edit') ?>Wunsch bearbeiten</a><?= receivedControl($w) ?>
<?php elseif ($reservationPage && ($w['reservedByMe'] ?? false)):
    $purchasePrice=isset($w['purchasePriceCents']) ? number_format($w['purchasePriceCents']/100,2,',','') : '';
    $selectedCategory=$w['reservationCategory'] ?? 'Sonstiges';$purchased=$w['isPurchased'] ?? false;
    if (($GLOBALS['form']['action'] ?? '')==='saveReservationDetails' && ($GLOBALS['form']['id'] ?? '')===$w['id']) {
        $submitted=$GLOBALS['form'];$purchasePrice=$submitted['purchasePrice'] ?? '';
        if (in_array($submitted['category'] ?? '',MyWish\App::RESERVATION_CATEGORIES,true)) { $selectedCategory=$submitted['category']; }
        $purchased=in_array($submitted['purchased'] ?? false,[true,'yes'],true);
    }
    $editorId='reservation-editor-'.$w['id']; ?>
<p class="availability mine"><?= icon('check') ?>Eine Einheit für dich reserviert</p>
<form id="<?= e($editorId) ?>" method="post" class="reservation-editor"><?= csrf() ?><?= hidden('action','saveReservationDetails') ?><?= hidden('id',$w['id']) ?>
<div class="reservation-fields"><div class="reservation-category-field"><label for="category-<?= e($w['id']) ?>">Kategorie</label><select id="category-<?= e($w['id']) ?>" name="category"><?php foreach (MyWish\App::RESERVATION_CATEGORIES as $category): ?><option value="<?= e($category) ?>" <?= $selectedCategory===$category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach ?></select></div>
<?= field('purchasePrice','Kaufpreis (€)',$purchasePrice,'text',false,12) ?></div>
<label class="check"><input type="checkbox" name="purchased" value="yes" <?= $purchased ? 'checked' : '' ?>>Schon gekauft</label>
<p class="field-help">Preis leer lassen: Wunschpreis verwenden. Diese Angaben siehst nur du.</p>
</form>
<div class="reservation-controls"><button type="submit" form="<?= e($editorId) ?>" class="button primary full">Speichern</button>
<form method="post" class="reservation-form" data-api="<?= e($GLOBALS['base']) ?>/api/index.php"><?= csrf() ?><?= hidden('action','unreserve') ?><?= hidden('id',$w['id']) ?><?= hidden('returnPage','reservations') ?><button type="submit" class="button secondary full">Reservierung freigeben</button></form></div>
<?php else: ?><p class="availability <?= $w['reservedByMe'] ? 'mine' : ($w['available']>0 ? 'free' : 'taken') ?>"><?= icon($w['reservedByMe'] ? 'check' : 'gift') ?><?= $w['reservedByMe'] ? 'Eine Einheit für dich reserviert' : ($w['available']>0 ? ($w['quantity']>1 ? $w['available'].' von '.$w['quantity'].' verfügbar' : 'Noch zu haben') : 'Bereits reserviert') ?></p>
<?php if ($w['reservedByMe'] || $w['available']>0): ?><form method="post" class="reservation-form" data-api="<?= e($GLOBALS['base']) ?>/api/index.php"><?= csrf() ?><?= hidden('action',$w['reservedByMe'] ? 'unreserve' : 'reserve') ?><?= hidden('id',$w['id']) ?><?= hidden('returnPage',$reservationPage ? 'reservations' : 'list') ?><button class="button <?= $w['reservedByMe'] ? 'secondary' : 'primary' ?> full"><?= icon($w['reservedByMe'] ? 'check' : 'heart') ?><?= $w['reservedByMe'] ? 'Reservierung freigeben' : ($w['quantity']>1 ? 'Eine Einheit reservieren' : 'Für mich reservieren') ?></button></form><?php else: ?><button class="button secondary full" disabled>Schon verplant</button><?php endif ?><?php endif ?>
</div></div></article>
<?php }

function receivedControl(array $wish): string
{
    $received=$wish['isReceived'] ?? false;
    return '<form method="post" class="received-control">'.csrf().hidden('action','setWishReceived').hidden('id',$wish['id']).hidden('received',$received ? 'no' : 'yes').'<button class="button secondary full">'.icon($received ? 'back' : 'check').($received ? 'Wieder als offen markieren' : 'Als erhalten markieren').'</button></form>';
}

function googleButton(string $purpose,string $label): string
{
    global $base;
    return '<form method="post" action="'.e($base.'/auth/google/start.php').'" class="google-form">'.csrf().hidden('purpose',$purpose).'<button type="submit" class="button google-button full"><img src="'.e($base).'/assets/google-g.svg" alt="" width="20" height="20">'.e($label).'</button></form>';
}

function shareControl(array $list): string
{
    $link=url('page=share&id='.$list['id']);
    $host=$_SERVER['HTTP_HOST'] ?? '';
    if (preg_match('/^[a-z0-9.\-]+(?::[0-9]{1,5})?$/iD',$host)) { $link=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off' ? 'https://' : 'http://').$host.$link; }
    return '<details class="share-control"><summary class="button secondary">'.icon('share').'Teilen<span class="sr-only">: '.e($list['name']).'</span></summary><div class="share-panel"><label>Öffentlicher Link<input class="share-url" type="text" readonly value="'.e($link).'" aria-label="Öffentlicher Link für '.e($list['name']).'"></label><div class="share-buttons"><button type="button" class="button primary" data-share-button data-share-title="'.e($list['name']).'" hidden>Link teilen</button><a class="button secondary" href="'.e($link).'">Liste öffnen</a></div><p class="field-help">Jeder mit diesem Link kann die Liste ohne Anmeldung ansehen. Zum Reservieren ist ein Konto nötig.</p><p class="share-feedback field-help" role="status" hidden></p></div></details>';
}

function activityDescription(string $type): string
{
    return match ($type) {
        'userRegistered'=>'Hat sich registriert.',
        'listAdded'=>'Liste hinzugefügt', 'listUpdated'=>'Liste geändert', 'listRemoved'=>'Liste gelöscht',
        'wishAdded'=>'Wunsch hinzugefügt', 'wishUpdated'=>'Wunsch geändert', 'wishRemoved'=>'Wunsch gelöscht',
    };
}
function activityTime(string $iso,string $format='d.m.Y H:i'): string
{
    return (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Europe/Berlin'))->format($format);
}
function activityByDate(array $entries): array
{
    $groups=[];
    foreach ($entries as $entry) { $groups[activityTime($entry['at'],'Y-m-d')][]=$entry; }
    krsort($groups,SORT_STRING);
    return $groups;
}
function activityFieldLabel(string $field): string
{
    return match ($field) {
        'title'=>'Titel', 'name'=>'Listenname', 'description'=>'Beschreibung', 'occasion'=>'Anlass',
        'eventDate'=>'Datum', 'cover'=>'Coverfarbe', 'image'=>'Bild', 'productUrl'=>'Produktlink',
        'isReceived'=>'Status', 'priceCents'=>'Preis', 'currency'=>'Währung', 'quantity'=>'Menge', 'listId'=>'Liste', 'ownerUserId'=>'Besitzer',
    };
}
function activityValue(string $field,mixed $value): string
{
    if ($field==='isReceived') { return $value ? 'Bereits erhalten' : 'Offen'; }
    if ($field==='priceCents') { return $value===null ? 'ohne Preis' : number_format($value/100,2,',','.').' €'; }
    if ($field==='quantity') { return $value.' Stück'; }
    if ($field==='cover') { return ['lavender'=>'Lavendel','peach'=>'Pfirsich','mint'=>'Minze','sky'=>'Himmel'][$value] ?? $value; }
    if ($field==='eventDate') { return $value==='' ? 'kein Datum' : (preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value) ? dateDE($value) : $value); }
    return $value==='' ? 'leer' : (string)$value;
}
