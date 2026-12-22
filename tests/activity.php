<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/Store.php';
require dirname(__DIR__).'/src/App.php';
require dirname(__DIR__).'/src/View.php';
require __DIR__.'/fixtures/legacy-state.php';
require __DIR__.'/fixtures/storage-helpers.php';
use MyWish\{Store,App,Activity,Problem};
$checks=0;
function check(bool $ok,string $label): void { global $checks;if (!$ok) { throw new RuntimeException($label); }$checks++; }
function denied(callable $fn,int $status): void { try { $fn(); } catch (Problem $e) { check($e->status===$status,'Expected controlled rejection');return; }throw new RuntimeException('Expected failure'); }
$root=sys_get_temp_dir().'/mywish-activity-'.bin2hex(random_bytes(8));mkdir($root,0700);
try {
    file_put_contents($root.'/state.php',Store::GUARD.json_encode(legacyState(3)));
    $store=new Store($root);$app=new App($store);$state=$store->verify();
    $a=str_repeat('a',32);$b=str_repeat('b',32);$list=str_repeat('d',32);$wish=str_repeat('f',32);
    check(!isset($state['settings']['activity']),'Migration never manufactures history');
    $_SESSION=[];denied(fn()=>$app->recentActivity(),401);
    $_SESSION=['userId'=>$b,'version'=>3];$manifest=$store->dataDirectory().'/manifest.json';$before=file_get_contents($manifest);
    check($app->recentActivity()['entries']===[],'Empty history needs no first-visit baseline');
    check(file_get_contents($manifest)===$before,'Reading activity never writes user or storage state');
    $store->transaction(function(&$s) use ($b) { foreach ($s['users'] as &$u) { if ($u['id']===$b) { $u['activityCursor']=PHP_INT_MAX; } }unset($u); });
    $_SESSION=['userId'=>$a,'version'=>3];$new=[];
    for ($i=0;$i<5;$i++) { $new[]=$app->act('saveWish',['listId'=>$list,'title'=>'Neu '.$i,'price'=>'1'])['id']; }
    check($app->recentActivity()['entries']===[],'Own changes remain excluded');
    $_SESSION=['userId'=>$b,'version'=>3];$feed=$app->recentActivity();
    check(count($feed['entries'])===5 && count(array_unique(array_column(array_column($feed['entries'],'details'),'id')))===5,'Same-second wishes appear individually with their identities');
    check($feed['entries'][0]['details']['id']===$new[4],'Newest sequence appears first when timestamps match');
    check($feed['entries'][0]['target']===['listId'=>$list,'wishId'=>$new[4]],'Wish activity points to the actual list and wish');
    check($feed['entries'][0]['details']['title']==='Neu 4','New wish has its recorded title');
    $before=file_get_contents($manifest);check($app->recentActivity()===$feed && (new App(new Store($root)))->recentActivity()===$feed,'Refresh and reopening do not consume the last 30 days');
    check(file_get_contents($manifest)===$before,'Legacy cursors are ignored without being rewritten');
    $newUser=App::id();$store->transaction(function(&$s) use ($newUser) { $s['users'][]=array_replace($s['users'][0],['id'=>$newUser,'username'=>'new-person','name'=>'Neue Person']); });
    check($app->recentActivity()['entries'][0]['type']==='userRegistered','Registration remains visible without profile details');
    $log=$store->read(fn(&$s)=>$s['settings']['activity']);
    $app->act('saveReservationDetails',['id'=>$wish,'category'=>'Ostern','purchasePrice'=>'123','purchased'=>true]);
    $app->act('unreserve',['id'=>$wish]);$app->act('reserve',['id'=>$wish]);
    $store->transaction(function(&$s) { $s['users'][0]['isAdmin']=true;$s['attempts']=[]; });
    check($store->read(fn(&$s)=>$s['settings']['activity'])===$log,'Reservations, paid prices, purchase checks, categories, roles and login counters never generate public events');
    $_SESSION=['userId'=>$a,'version'=>3];
    $app->act('saveWish',['id'=>$new[0],'listId'=>$list,'title'=>'Neu 0','price'=>'1']);
    check($store->read(fn(&$s)=>$s['settings']['activity'])===$log,'Unchanged public content produces no false update');
    $app->act('saveWish',['id'=>$new[0],'listId'=>$list,'title'=>'Geändert <script>','price'=>'2,50','quantity'=>'2','description'=>str_repeat('SECRET-LONG-TEXT ',100),'productUrl'=>'https://shop.example/new']);
    $event=$store->read(fn(&$s)=>array_slice($s['settings']['activity']['events'],-1)[0]);
    check($event['details']['changes']['title']===['before'=>'Neu 0','after'=>'Geändert <script>'],'Title before and after are recorded');
    check($event['details']['changes']['priceCents']===['before'=>100,'after'=>250],'Public wish price changes retain exact cents');
    check($event['details']['changes']['quantity']===['before'=>1,'after'=>2],'Quantity before and after are recorded');
    check($event['details']['changes']['description']===null && $event['details']['changes']['productUrl']===null,'Long descriptions and external links use compact change markers');
    check(!str_contains(json_encode($event),'SECRET-LONG-TEXT') && !str_contains(json_encode($event),'https://shop.example/new'),'History does not duplicate full descriptions or shop links');
    $store->transaction(function(&$s) use ($new) { foreach ($s['wishes'] as &$w) { if ($w['id']===$new[0]) { $w['image']=picture(0x225588); } }unset($w); });
    $event=$store->read(fn(&$s)=>array_slice($s['settings']['activity']['events'],-1)[0]);
    check($event['details']['changes']===['image'=>null] && !str_contains(json_encode($event),'sourceUrl'),'Image changes never copy image bytes or references');
    $app->act('saveList',['id'=>$list,'name'=>'Neue Liste','occasion'=>'Weihnachten','eventDate'=>'2026-12-25','cover'=>'mint']);
    $event=$store->read(fn(&$s)=>array_slice($s['settings']['activity']['events'],-1)[0]);
    check($event['details']['changes']['name']===['before'=>'Geburtstag','after'=>'Neue Liste'],'List renaming records the old and new name');
    check($event['details']['changes']['cover']===['before'=>'lavender','after'=>'mint'],'Other public list fields are detailed');
    $app->act('deleteWish',['id'=>$new[1],'confirm'=>'yes']);
    $_SESSION=['userId'=>$b,'version'=>3];$deleted=$app->recentActivity()['entries'][0];
    check($deleted['type']==='wishRemoved' && $deleted['details']['title']==='Neu 1','Deleted wish keeps its public title');
    check($deleted['target']===['listId'=>$list,'wishId'=>null] && !$deleted['targetIsWish'],'Deleted wish links to surviving list instead of a dead wish anchor');
    $_SESSION=['userId'=>$a,'version'=>3];$temporary=$app->act('saveList',['name'=>'Kurzzeitig','occasion'=>'Anderes'])['id'];
    $temporaryWish=$app->act('saveWish',['listId'=>$temporary,'title'=>'Kurzzeitig'])['id'];$app->act('deleteList',['id'=>$temporary,'confirm'=>'yes']);
    $_SESSION=['userId'=>$b,'version'=>3];$removed=array_filter($app->recentActivity()['entries'],fn($e)=>($e['details']['listId'] ?? '')===$temporary);
    check(count($removed)===4 && array_filter($removed,fn($e)=>$e['target']!==null)===[],'Deleted lists and wishes never leave broken targets');
    $state=$store->verify();$now=strtotime('2026-11-30T12:00:00+00:00');$template=$state['settings']['activity']['events'][0];$window=[];
    foreach ([$now-30*86400,$now-30*86400-1,$now-25*86400,$now,$now+1] as $i=>$timestamp) { $window[]=array_replace($template,['sequence'=>$i+1,'at'=>gmdate('c',$timestamp),'actorId'=>$a]); }
    $state['settings']['activity']=['sequence'=>5,'events'=>$window];
    check(array_column(Activity::recent($state,$b,$now)['entries'],'sequence')===[4,3,1],'Entries 25 and exactly 30 days old are included; older and future entries are excluded');
    check(activityValue('priceCents',250)==='2,50 €' && activityValue('priceCents',null)==='ohne Preis','Price values are human-readable');
    check(activityTime('2026-11-30T12:00:00+00:00')==='30.11.2026 13:00','Times are displayed in Europe/Berlin');
    $days=activityByDate([
        ['at'=>'2026-12-01T00:15:00+00:00','sequence'=>3],
        ['at'=>'2026-11-30T23:30:00+00:00','sequence'=>2],
        ['at'=>'2026-11-30T22:30:00+00:00','sequence'=>1],
    ]);
    check(array_keys($days)===['2026-12-01','2026-11-30'],'Groups use Berlin calendar days, newest day first');
    check(array_column($days['2026-12-01'],'sequence')===[3,2] && array_column($days['2026-11-30'],'sequence')===[1],'Entries across UTC midnight share the correct local day without reordering or duplication');
    check(array_keys(activityByDate([['at'=>'2026-07-01T22:30:00+00:00']]))===['2026-07-02'],'Summer time also uses the correct local calendar day');
    check(activityTime('2026-11-30T23:30:00+00:00','H:i')==='00:30' && activityByDate([])===[],'Grouped entries show local clock time and empty feeds produce no groups');
    $legacy=['sequence'=>1,'actorId'=>$a,'type'=>'wishUpdated','at'=>gmdate('c')];$state['settings']['activity']=['sequence'=>1,'events'=>[$legacy]];
    Activity::validate($state['settings']['activity']);$legacyFeed=Activity::recent($state,$b);
    check(count($legacyFeed['entries'])===1 && !isset($legacyFeed['entries'][0]['details']) && $legacyFeed['entries'][0]['target']===null,'Old events remain visible without invented titles, values or targets');
    $store->transaction(function(&$s) use ($list) { for ($i=0;$i<Activity::LIMIT+3;$i++) { $s['wishes'][]=array_replace($s['wishes'][0],['id'=>App::id(),'listId'=>$list,'title'=>'Batch '.$i,'image'=>null]); } });
    $feed=$app->recentActivity();check(count($feed['entries'])===Activity::LIMIT && $feed['limited'],'Detailed history stays bounded and the limit is explicit');
    $another=App::id();$store->transaction(function(&$s) use ($another) { $s['users'][]=array_replace($s['users'][0],['id'=>$another,'username'=>'temporary','name'=>'Temporary']); });
    check($app->recentActivity()['entries'][0]['actorId']===$another,'New registration is present before account deletion');
    $store->transaction(function(&$s) use ($another) { $s['users']=array_values(array_filter($s['users'],fn($u)=>$u['id']!==$another)); });
    check(!in_array($another,array_column($app->recentActivity()['entries'],'actorId'),true),'Deleted account activity is removed');
    $log=$store->read(fn(&$s)=>$s['settings']['activity']);$bad=$log;$bad['events'][0]['details']['changes']['purchasePriceCents']=null;denied(fn()=>Activity::validate($bad),503);
    $bad=$log;$bad['events'][0]['details']['id']='https://evil.example';denied(fn()=>Activity::validate($bad),503);
    $bad=$log;$bad['events'][0]['details']['extra']='hidden';denied(fn()=>Activity::validate($bad),503);
    $bad=$log;$bad['events'][0]['type']='reservationAdded';denied(fn()=>Activity::validate($bad),503);
    $bad=$log;$bad['events'][0]['sequence']=0;denied(fn()=>Activity::validate($bad),503);
    check(!array_key_exists('activityCursor',$app->snapshot()['user']),'Unused legacy cursor remains private');
    echo "OK: $checks 30-day activity/detail/privacy checks\n";
} finally { removeTestTree($root); }
