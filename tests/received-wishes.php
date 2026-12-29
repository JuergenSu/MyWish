<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/Store.php';
require dirname(__DIR__).'/src/App.php';
require __DIR__.'/fixtures/legacy-state.php';
require __DIR__.'/fixtures/storage-helpers.php';
use MyWish\{Store,App,Problem};
$checks=0;
function check(bool $ok,string $label): void { global $checks;if (!$ok) { throw new RuntimeException($label); }$checks++; }
function denied(callable $fn,int $status): void { try { $fn(); } catch (Problem $e) { check($e->status===$status,'Expected status '.$status);return; }throw new RuntimeException('Expected rejection'); }
function loginAs(string $id): void { $_SESSION=['userId'=>$id,'version'=>3]; }
$root=sys_get_temp_dir().'/mywish-received-'.bin2hex(random_bytes(8));mkdir($root,0700);
try {
    file_put_contents($root.'/state.php',Store::GUARD.json_encode(legacyState(3)));
    $store=new Store($root);$app=new App($store);$store->verify();
    $a=str_repeat('a',32);$b=str_repeat('b',32);$c=str_repeat('c',32);$list=str_repeat('d',32);$wish=str_repeat('f',32);$second=str_repeat('1',32);
    $set=fn($id,$received)=>$app->act('setWishReceived',['id'=>$id,'received'=>$received]);
    loginAs($a);$manifest=$store->dataDirectory().'/manifest.json';$before=file_get_contents($manifest);
    check($app->snapshot()['wishes'][0]['isReceived']===false && $app->sharedList($list)['wishes'][0]['isReceived']===false,'Legacy wishes are open in authenticated and shared views');
    check(App::find($app->snapshot()['lists'],$list)['wishCount']===2,'Legacy wishes without a received flag still count as open');
    check(file_get_contents($manifest)===$before,'Reading legacy flags does not rewrite storage');
    loginAs($b);$app->act('saveReservationDetails',['id'=>$wish,'category'=>'Nikolaus','purchasePrice'=>'12,34','purchased'=>true]);$app->act('reserve',['id'=>$second]);
    check($app->snapshot()['wishes'][0]['isReceived']===false,'Private purchased marker never changes public received status');
    loginAs($c);$app->act('reserve',['id'=>$wish]);
    $store->transaction(function(&$s) { $s['users'][2]['isAdmin']=true; });
    denied(fn()=>$set($wish,true),403);
    loginAs($a);check(App::find($app->snapshot()['lists'],$list)['hasManyReservations']===true,'Three out of six open units trigger the notice');
    $reservations=$store->read(fn(&$s)=>$s['reservations']);
    foreach ([null,'',1,'true',[]] as $bad) { denied(fn()=>$set($wish,$bad),422); }
    denied(fn()=>$set(str_repeat('0',32),true),404);
    $set($wish,'yes');
    check($store->read(fn(&$s)=>$s['reservations'])===$reservations,'Marking received retains private reservations and their purchase details');
    $after=file_get_contents($manifest);$set($wish,true);check(file_get_contents($manifest)===$after,'Repeated explicit status is idempotent');
    check(App::find($app->snapshot()['lists'],$list)['hasManyReservations']===false,'Received units and their reservations are excluded from the threshold');
    check(App::find($app->snapshot()['lists'],$list)['wishCount']===1,'A public received wish is excluded from the owner overview count');
    $public=$app->sharedList($list);$publicWish=App::find($public['wishes'],$wish);
    check($publicWish['isReceived']===true && !isset($publicWish['isPurchased'],$publicWish['reservedByMe']),'Received status is public without private giver data');
    check(!array_key_exists('purchasePriceCents',App::find($app->snapshot()['wishes'],$wish)),'Owner never learns private purchase details');
    loginAs($b);$snapshot=(new App(new Store($root)))->snapshot();$received=App::find($snapshot['wishes'],$wish);
    check($received['isReceived']===true && !array_key_exists('reservedByMe',$received) && !array_key_exists('available',$received) && !array_key_exists('purchasePriceCents',$received),'Received wishes expose no active reservation projection');
    check($snapshot['reservationSummary'][0]['totalCents']===3999 && $snapshot['reservationSummary'][0]['reservationCount']===1 && $snapshot['reservationSummary'][0]['purchasedCount']===0,'Received wishes are excluded from all personal amounts and counters');
    $before=file_get_contents($manifest);$withReceived=$app->snapshot(true);$archived=App::find($withReceived['wishes'],$wish);
    check($archived['reservedByMe']===true && $archived['purchasePriceCents']===1234 && $archived['isPurchased']===true && $archived['reservationCategory']==='Nikolaus','Opt-in restores only the current giver\'s archived reservation details');
    check($archived['reservedAt']===$reservations[0]['createdAt'],'Received history retains the original reservation date');
    check(!array_key_exists('available',$archived) && $withReceived['reservationSummary']===$snapshot['reservationSummary'],'Opt-in does not expose archived availability or change active totals and counters');
    check(App::find($withReceived['lists'],$list)['wishCount']===1,'Showing own received reservations does not inflate overview counts');
    check(file_get_contents($manifest)===$before && $store->read(fn(&$s)=>$s['reservations'])===$reservations,'Showing archived reservations is read-only');
    loginAs($a);check(!array_key_exists('purchasePriceCents',App::find($app->snapshot(true)['wishes'],$wish)),'Opt-in never exposes giver data to the list owner');
    loginAs($b);
    $event=$app->recentActivity()['entries'][0];
    check($event['details']['changes']['isReceived']===['before'=>false,'after'=>true] && $event['target']['wishId']===$wish,'Public activity records status and retains its internal wish link');
    foreach (['saveReservationDetails','saveReservationCategory','saveReservationPrice','setReservationPurchased','reserve'] as $action) { denied(fn()=>$app->act($action,['id'=>$wish,'category'=>'Ostern','purchasePrice'=>'9','purchased'=>false]),409); }
    loginAs($c);check($app->snapshot()['reservationSummary']===[],'A giver with only received wishes has no active budget');
    $archived=App::find($app->snapshot(true)['wishes'],$wish);
    check($archived['reservedByMe']===true && $archived['purchasePriceCents']===null && $archived['isPurchased']===false && $archived['reservationCategory']==='Sonstiges','A second giver sees their own legacy defaults without another giver\'s price');
    $app->act('unreserve',['id'=>$wish]);denied(fn()=>$app->act('reserve',['id'=>$wish]),409);
    check(!array_key_exists('reservedByMe',App::find($app->snapshot(true)['wishes'],$wish)),'Released archived reservations disappear from the opt-in projection');
    loginAs($a);$app->act('saveWish',['id'=>$wish,'listId'=>$list,'title'=>'Edited received wish','quantity'=>'3']);
    check(App::find($app->snapshot()['wishes'],$wish)['isReceived']===true,'Editing a received wish preserves its status');
    $set($wish,'no');
    loginAs($b);$restored=App::find($app->snapshot()['wishes'],$wish);
    check($restored['reservedByMe']===true && $restored['isPurchased']===true && $restored['purchasePriceCents']===1234 && $restored['reservationCategory']==='Nikolaus','Undo restores preserved reservations with their original private details');
    check($app->snapshot()['reservationSummary'][0]['totalCents']===5233,'Undo restores the amount to the correct personal category');
    check(App::find($app->snapshot()['lists'],$list)['wishCount']===2,'Reopening a received wish restores its overview count');
    loginAs($c);check((App::find($app->snapshot()['wishes'],$wish)['reservedByMe'])===false,'A reservation released while archived does not reappear');
    loginAs($a);$set($wish,true);$set($second,true);
    check(App::find($app->snapshot()['lists'],$list)['hasManyReservations']===false,'A completely received list never triggers the reservation notice');
    check(App::find($app->snapshot()['lists'],$list)['wishCount']===0,'A completely received list has zero open wishes in the overview');
    $state=$store->verify();foreach ([null,1,'true',[]] as $bad) { $invalid=$state;$invalid['wishes'][0]['isReceived']=$bad;denied(fn()=>Store::validate($invalid),503); }
    $app->act('deleteList',['id'=>$list,'confirm'=>'yes']);
    loginAs($b);check($app->snapshot()['reservationNotices']===[],'Deleting completed wishes produces no obsolete active-reservation warning');
    $_SESSION=[];denied(fn()=>$set($wish,true),401);
    echo "OK: $checks received wish/undo/privacy checks\n";
} finally { removeTestTree($root); }
