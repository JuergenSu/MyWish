<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/Store.php';
require dirname(__DIR__).'/src/App.php';
require __DIR__.'/fixtures/legacy-state.php';
require __DIR__.'/fixtures/storage-helpers.php';
use MyWish\{Store,App,Problem};
session_start();
$checks=0;
function check(bool $ok,string $label): void { global $checks;if (!$ok) { throw new RuntimeException($label); }$checks++; }
function denied(callable $fn,int $status): void { try { $fn(); } catch (Problem $ex) { check($ex->status===$status,'Expected rejection');return; }throw new RuntimeException('Expected failure'); }
function loginAs(string $id): void { $_SESSION=['userId'=>$id,'version'=>3]; }
$root=sys_get_temp_dir().'/mywish-deletions-'.bin2hex(random_bytes(8));mkdir($root,0700);
try {
    file_put_contents($root.'/state.php',Store::GUARD.json_encode(legacyState(3)));
    $store=new Store($root);$app=new App($store);$store->verify();
    $a=str_repeat('a',32);$b=str_repeat('b',32);$c=str_repeat('c',32);$list=str_repeat('d',32);$wish=str_repeat('f',32);
    loginAs($b);check($app->snapshot()['reservationNotices']===[],'Legacy users need no migration or manufactured notices');
    $app->act('saveReservationDetails',['id'=>$wish,'category'=>'Weihnachten','purchasePrice'=>'15','purchased'=>true]);
    loginAs($c);$app->act('reserve',['id'=>$wish]);
    denied(fn()=>$app->act('deleteWish',['id'=>$wish,'confirm'=>'yes']),403);
    loginAs($a);denied(fn()=>$app->act('deleteWish',['id'=>$wish]),422);
    loginAs($b);check($app->snapshot()['reservationNotices']===[],'Failed deletion cannot create a notice');
    loginAs($a);$app->act('deleteWish',['id'=>$wish,'confirm'=>'yes']);
    check($app->snapshot()['reservationNotices']===[],'Owner never learns who had reserved');
    check(array_column($app->sharedList($list)['wishes'],'id')===[str_repeat('1',32)],'Deleted wish disappears from the public list');
    $raw=$store->verify();check($raw['reservations']===[],'Actual reservations are deleted rather than left dangling');
    loginAs($b);$state=$app->snapshot();$notice=$state['reservationNotices'][0];
    check(count($state['reservationNotices'])===1 && $notice['wishTitle']==='Ein Produkt' && $notice['listTitle']==='Geburtstag' && $notice['ownerName']==='Person a','Recipient retains meaningful wish and owner labels');
    check($state['reservationSummary']===[],'Removed reservation is excluded from totals and purchase counts');
    check(array_keys($notice)===['id','wishTitle','listTitle','createdAt','ownerName'],'Notice contains no purchase details, images, links or recipient identifiers');
    check(!array_key_exists('reservationNotices',$state['user']),'Notices stay out of the public user projection');
    loginAs($c);$other=$app->snapshot()['reservationNotices'];
    check(count($other)===1 && $other[0]['id']!==$notice['id'],'Each reserving person receives a separate private notice');
    denied(fn()=>$app->act('dismissReservationNotice',['id'=>$notice['id'],'userId'=>$b]),404);
    loginAs($a);denied(fn()=>$app->act('dismissReservationNotice',['id'=>$notice['id']]),404);
    $_SESSION=[];denied(fn()=>$app->act('dismissReservationNotice',['id'=>$notice['id']]),401);
    $store->transaction(function(&$s) {
        foreach ($s['users'] as &$user) { foreach ($user['reservationNotices'] ?? [] as $i=>$notice) { $user['reservationNotices'][$i]['createdAt']=gmdate('c',time()-3*86400); } }unset($user);
        for ($i=0;$i<501;$i++) { $s['wishes'][]=array_replace($s['wishes'][0],['id'=>App::id(),'title'=>'Unreserved '.$i]); }
    });
    loginAs($b);$app=new App(new Store($root));
    check(count($app->snapshot()['reservationNotices'])===1 && !in_array('wishRemoved',array_column($app->recentActivity()['entries'],'type'),true),'Private notices survive reopening, more than 24 hours and public history pruning');
    $log=$store->read(fn(&$s)=>$s['settings']['activity']);
    $app->act('dismissReservationNotice',['id'=>$notice['id']]);
    check((new App(new Store($root)))->snapshot()['reservationNotices']===[],'Acknowledgment persists across store reopenings');
    denied(fn()=>$app->act('dismissReservationNotice',['id'=>$notice['id']]),404);
    check($store->read(fn(&$s)=>$s['settings']['activity'])===$log,'Acknowledgment produces no public activity');
    loginAs($c);check(count($app->snapshot()['reservationNotices'])===1,'One acknowledgment cannot remove another person’s notice');
    loginAs($a);$ids=[];
    foreach (['Reserved twice','Reserved once','Not reserved'] as $title) { $ids[]=$app->act('saveWish',['listId'=>$list,'title'=>$title,'quantity'=>'2'])['id']; }
    loginAs($b);foreach (array_slice($ids,0,2) as $id) { $app->act('reserve',['id'=>$id]); }
    loginAs($c);$app->act('reserve',['id'=>$ids[0]]);
    loginAs($a);$app->act('deleteList',['id'=>$list,'confirm'=>'yes']);
    check($app->snapshot()['reservationNotices']===[],'Deleting a complete list reveals no reservation recipients');
    loginAs($b);$notices=$app->snapshot()['reservationNotices'];
    check(count($notices)===2 && array_column($notices,'wishTitle')===['Reserved once','Reserved twice'],'Deleting a list records exactly the reserved wishes, newest first');
    loginAs($c);check(count($app->snapshot()['reservationNotices'])===2,'List deletion reaches every affected recipient');
    $raw=$store->verify();check($raw['wishes']===[] && $raw['reservations']===[],'List deletion keeps referential integrity without storing deleted articles');
    foreach ([null,'bad',[$raw['users'][1]['reservationNotices'][0],$raw['users'][1]['reservationNotices'][0]]] as $bad) {
        $invalid=$raw;$invalid['users'][1]['reservationNotices']=$bad;denied(fn()=>Store::validate($invalid),503);
    }
    foreach (['id'=>'bad','ownerUserId'=>$b,'wishTitle'=>str_repeat('x',201),'listTitle'=>null,'createdAt'=>'not-a-date','extra'=>'bad'] as $field=>$bad) {
        $invalid=$raw;$invalid['users'][1]['reservationNotices'][0][$field]=$bad;denied(fn()=>Store::validate($invalid),503);
    }
    $invalid=$raw;$invalid['users'][1]['reservationNotices'][0]['ownerUserId']=str_repeat('9',32);denied(fn()=>Store::validate($invalid),503);
    loginAs($c);$app->act('deleteAccount',['currentPassword'=>'abcdefgh','confirm'=>'yes']);
    check(!in_array($c,array_column($store->verify()['users'],'id'),true),'Deleting the recipient’s account removes its private notices');
    loginAs($a);$lastList=$app->act('saveList',['name'=>'Last list','occasion'=>'Anderes'])['id'];
    $lastWish=$app->act('saveWish',['listId'=>$lastList,'title'=>'Reserved before account deletion'])['id'];
    loginAs($b);$app->act('reserve',['id'=>$lastWish]);
    loginAs($a);$app->act('deleteAccount',['currentPassword'=>'abcdefgh','confirm'=>'yes']);
    loginAs($b);$notices=$app->snapshot()['reservationNotices'];
    check(count($notices)===3 && $notices[0]['ownerName']==='Ein ehemaliges Mitglied' && $notices[0]['wishTitle']==='Reserved before account deletion','Owner account deletion notifies recipients and keeps warnings without the deleted account identity');
    check(!str_contains(json_encode($store->verify()['users']),$a),'Deleted owner identifiers are cleared from retained private notices');
    $app->act('dismissReservationNotice',['id'=>$notices[0]['id']]);
    check(count($app->snapshot()['reservationNotices'])===2,'Warnings remain dismissible after owner deletion');
    echo "OK: $checks reservation deletion/persistence/privacy checks\n";
} finally { removeTestTree($root); }
