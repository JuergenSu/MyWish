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
$root=sys_get_temp_dir().'/mywish-visibility-'.bin2hex(random_bytes(8));mkdir($root,0700);
try {
    file_put_contents($root.'/state.php',Store::GUARD.json_encode(legacyState(3)));
    $store=new Store($root);$app=new App($store);$store->verify();
    $a=str_repeat('a',32);$b=str_repeat('b',32);$c=str_repeat('c',32);$list=str_repeat('d',32);$wish=str_repeat('f',32);$open=str_repeat('1',32);
    $set=fn($id,$visible)=>$app->act('setReceivedVisibility',['id'=>$id,'visible'=>$visible]);
    loginAs($a);$manifest=$store->dataDirectory().'/manifest.json';$before=file_get_contents($manifest);
    check(App::find($app->snapshot()['lists'],$list)['receivedVisibleToAll']===true,'Legacy lists retain public received wishes by default');
    check(file_get_contents($manifest)===$before,'Reading the default does not migrate or rewrite data');
    loginAs($b);denied(fn()=>$set($list,false),403);
    check(!array_key_exists('receivedVisibleToAll',App::find($app->snapshot()['lists'],$list)),'Visibility control is only projected to the list owner');
    $app->act('saveReservationDetails',['id'=>$wish,'category'=>'Nikolaus','purchasePrice'=>'12,34','purchased'=>true]);
    $reservations=$store->read(fn(&$s)=>$s['reservations']);
    $store->transaction(function(&$s) { $s['users'][2]['isAdmin']=true; });
    loginAs($c);denied(fn()=>$set($list,false),403);
    $_SESSION=[];denied(fn()=>$set($list,false),401);
    loginAs($a);foreach ([null,0,'false',[]] as $bad) { denied(fn()=>$set($list,$bad),422); }
    denied(fn()=>$set(str_repeat('0',32),false),404);
    $app->act('saveWish',['id'=>$wish,'listId'=>$list,'title'=>'Private received title','quantity'=>'3']);
    $log=$store->read(fn(&$s)=>$s['settings']['activity']);
    $set($list,'no');
    check($store->read(fn(&$s)=>$s['settings']['activity'])===$log,'Changing archive visibility creates no public event');
    check(count($app->sharedList($list)['wishes'])===2,'Open wishes remain public when the archive is private');
    $after=file_get_contents($manifest);$set($list,false);check(file_get_contents($manifest)===$after,'Explicit visibility updates are idempotent');
    $app->act('setWishReceived',['id'=>$wish,'received'=>true]);
    $owner=$app->snapshot();$raw=$store->verify();$rawWish=App::find($raw['wishes'],$wish);$rawList=App::find($raw['lists'],$list);
    check(count($owner['wishes'])===2 && App::find($owner['lists'],$list)['wishCount']===1,'Owner retains the private archive while the overview counts only open wishes');
    check(App::canViewWish($rawWish,$rawList,$a) && !App::canViewWish($rawWish,$rawList,$b) && !App::canViewWish($rawWish,$rawList,null),'One visibility rule protects authenticated and anonymous reads');
    check(App::canViewReceivedReservation($raw,$rawWish,$b) && !App::canViewReceivedReservation($raw,$rawWish,$c) && !App::canViewReceivedReservation($raw,$rawWish,null),'Only the actual giver can read a hidden received reservation');
    check(array_column($app->sharedList($list)['wishes'],'id')===[$open],'Shared list excludes hidden received wishes');
    foreach ([$b,$c] as $viewer) {
        loginAs($viewer);$state=$app->snapshot();
        check(!in_array($wish,array_column($state['wishes'],'id'),true) && App::find($state['lists'],$list)['wishCount']===1,'Givers and admins receive neither private archive contents nor its count');
        $withReceived=$app->snapshot(true);
        check(in_array($wish,array_column($withReceived['wishes'],'id'),true)===($viewer===$b),'Opt-in includes hidden received wishes only for their own reserving user, without an admin override');
        if ($viewer===$b) {
            $archived=App::find($withReceived['wishes'],$wish);
            check($archived['reservedByMe']===true && $archived['purchasePriceCents']===1234 && $archived['reservationCategory']==='Nikolaus' && !array_key_exists('available',$archived),'Private received history retains only the giver\'s own details without availability');
            check($withReceived['reservationSummary']===$state['reservationSummary'],'Private received history never changes budgets');
        }
        check(!str_contains(json_encode($app->recentActivity()),$wish) && !str_contains(json_encode($app->recentActivity()),'Private received title'),'Public history also hides earlier events for the hidden wish');
    }
    loginAs($b);check($app->snapshot()['reservationSummary']===[],'Hidden received wishes remain excluded from personal budgets');
    foreach (['reserve','saveReservationDetails','saveReservationCategory','saveReservationPrice','setReservationPurchased'] as $action) { denied(fn()=>$app->act($action,['id'=>$wish]),404); }
    check($store->read(fn(&$s)=>$s['reservations'])===$reservations,'Visibility never destroys private reservation or purchase data');
    loginAs($a);$app->act('saveList',['id'=>$list,'name'=>'Edited list','occasion'=>'Anderes','receivedVisibleToAll'=>true]);
    check(App::find((new App(new Store($root)))->snapshot()['lists'],$list)['receivedVisibleToAll']===false,'List edits and reopening storage preserve the private setting');
    $set($list,'yes');
    loginAs($b);check(in_array($wish,array_column($app->snapshot()['wishes'],'id'),true) && count($app->sharedList($list)['wishes'])===2,'Enabling visibility restores public archive access');
    check(str_contains(json_encode($app->recentActivity()),$wish),'Existing public history becomes visible again when the archive is public');
    loginAs($a);$app->act('setReceivedVisibility',['id'=>$list]);
    $app->act('setWishReceived',['id'=>$wish,'received'=>false]);
    loginAs($b);$restored=App::find($app->snapshot()['wishes'],$wish);
    check($restored['reservedByMe']===true && $restored['isPurchased']===true && $restored['purchasePriceCents']===1234,'Reopening a wish restores its original reservation even when the archive is private');
    loginAs($a);$app->act('setWishReceived',['id'=>$wish,'received'=>true]);
    $otherList=$app->act('saveList',['name'=>'Another list','occasion'=>'Anderes'])['id'];
    $otherWish=$app->act('saveWish',['listId'=>$otherList,'title'=>'Public completed gift'])['id'];
    $app->act('setWishReceived',['id'=>$otherWish,'received'=>true]);
    loginAs($b);check(in_array($otherWish,array_column($app->snapshot()['wishes'],'id'),true),'Visibility is configured independently for each list');
    $app->act('unreserve',['id'=>$wish]);
    check(!in_array($wish,array_column($app->snapshot(true)['wishes'],'id'),true),'Releasing a hidden received reservation immediately removes the private read exception');
    loginAs($a);$app->act('deleteWish',['id'=>$wish,'confirm'=>'yes']);
    check(!str_contains(json_encode($store->read(fn(&$s)=>$s['settings']['activity'])),$wish),'Deleting a private archived wish removes its identifying public history');
    $set($list,true);
    loginAs($b);check(!str_contains(json_encode($app->recentActivity()),'Private received title'),'Deleted private titles cannot reappear after changing visibility');
    loginAs($a);$set($otherList,false);$app->act('deleteList',['id'=>$otherList,'confirm'=>'yes']);
    loginAs($b);check(!str_contains(json_encode($app->recentActivity()),$otherWish) && !str_contains(json_encode($app->recentActivity()),'Public completed gift'),'Deleting a whole private archive does not reveal hidden titles');
    $state=$store->verify();foreach ([null,1,'no',[]] as $bad) { $invalid=$state;$invalid['lists'][0]['receivedVisibleToAll']=$bad;denied(fn()=>Store::validate($invalid),503); }
    echo "OK: $checks received visibility/privacy checks\n";
} finally { removeTestTree($root); }
