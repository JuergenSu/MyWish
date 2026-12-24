<?php
declare(strict_types=1);
namespace MyWish;

/** Bounded public history. Never records reservations, prices paid or logins. */
final class Activity
{
    public const LIMIT=500;
    public const TYPES=['userRegistered','listAdded','listUpdated','listRemoved','wishAdded','wishUpdated','wishRemoved'];
    private const LIST_FIELDS=['name','description','occasion','eventDate','cover','image','ownerUserId'];
    private const WISH_FIELDS=['title','description','priceCents','currency','productUrl','quantity','image','listId','isReceived'];
    private const MARKERS=['description','image','productUrl','ownerUserId','listId'];

    private static function text(mixed $value,int $max): bool
    {
        return is_string($value) && strlen($value)<=$max && preg_match('//u',$value) && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/',$value);
    }
    private static function id(mixed $value): bool { return is_string($value) && preg_match('/^[a-f0-9]{32}$/D',$value); }
    private static function value(string $field,mixed $value): bool
    {
        return match ($field) {
            'priceCents'=>$value===null || (is_int($value) && $value>=0 && $value<=999999999),
            'isReceived'=>is_bool($value),
            'quantity'=>is_int($value) && $value>=1 && $value<=99,
            'title'=>self::text($value,200), 'name'=>self::text($value,160),
            'occasion'=>self::text($value,30), 'eventDate'=>self::text($value,10),
            'cover'=>self::text($value,20), 'currency'=>$value==='EUR', default=>false,
        };
    }
    private static function details(array $event): void
    {
        $d=$event['details'];$isList=str_starts_with($event['type'],'list');
        if ($event['type']==='userRegistered' || !is_array($d) || count($d)!==5
            || !self::id($d['id'] ?? null) || !self::id($d['listId'] ?? null)
            || ($isList && $d['id']!==$d['listId']) || !self::text($d['title'] ?? null,200)
            || !self::text($d['listTitle'] ?? null,160) || !is_array($d['changes'] ?? null)) {
            throw new Problem(503,'Ungültige Änderungsdetails.');
        }
        foreach ($d['changes'] as $field=>$change) {
            if (!in_array($field,$isList ? self::LIST_FIELDS : self::WISH_FIELDS,true)) { throw new Problem(503,'Ungültiges Änderungsfeld.'); }
            if (in_array($field,self::MARKERS,true)) {
                if ($change!==null) { throw new Problem(503,'Ungültige Änderungsdetails.'); }
            } elseif (!is_array($change) || count($change)!==2 || !array_key_exists('before',$change) || !array_key_exists('after',$change)
                || !self::value($field,$change['before']) || !self::value($field,$change['after'])) {
                throw new Problem(503,'Ungültige Änderungswerte.');
            }
        }
    }

    public static function validate(mixed $log): void
    {
        if (!is_array($log) || count($log)!==2 || !isset($log['sequence'],$log['events']) || !is_int($log['sequence']) || $log['sequence']<0 || !is_array($log['events']) || !array_is_list($log['events']) || count($log['events'])>self::LIMIT) { throw new Problem(503,'Ungültige Änderungsübersicht.'); }
        $last=0;
        foreach ($log['events'] as $event) {
            if (!is_array($event) || count($event)!==(array_key_exists('details',$event) ? 5 : 4) || !is_int($event['sequence'] ?? null) || $event['sequence']<=$last || $event['sequence']>$log['sequence'] || !self::id($event['actorId'] ?? null) || !in_array($event['type'] ?? '',self::TYPES,true) || !is_string($event['at'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/D',$event['at'])) { throw new Problem(503,'Ungültiger Änderungseintrag.'); }
            if (array_key_exists('details',$event)) { self::details($event); }
            $last=$event['sequence'];
        }
    }

    /** Called after image conversion, before the atomic manifest commit. */
    public static function record(array &$state,?array $before): void
    {
        // Migrating existing data is not an application event.
        if ($before===null || $state['settings']===null) { return; }
        $log=$before['settings']['activity'] ?? ['sequence'=>0,'events'=>[]];
        $users=array_column($state['users'],null,'id');$pending=[];$hiddenDeleted=[];
        $oldUsers=array_column($before['users'],null,'id');
        foreach ($users as $id=>$user) { if (!isset($oldUsers[$id])) { $pending[]=['type'=>'userRegistered','actorId'=>$id]; } }
        $lists=array_column($state['lists'],null,'id')+array_column($before['lists'],null,'id');
        foreach (['lists'=>'list','wishes'=>'wish'] as $table=>$prefix) {
            $old=array_column($before[$table],null,'id');$current=array_column($state[$table],null,'id');
            foreach ($current as $id=>$row) {
                $actor=$table==='lists' ? $row['ownerUserId'] : $lists[$row['listId']]['ownerUserId'];
                $changes=[];
                if (isset($old[$id])) {
                    foreach ($table==='lists' ? self::LIST_FIELDS : self::WISH_FIELDS as $field) {
                        $oldValue=$field==='isReceived' ? ($old[$id][$field] ?? false) : $old[$id][$field];
                        $newValue=$field==='isReceived' ? ($row[$field] ?? false) : $row[$field];
                        if ($oldValue!==$newValue) { $changes[$field]=in_array($field,self::MARKERS,true) ? null : ['before'=>$oldValue,'after'=>$newValue]; }
                    }
                    if (!$changes) { continue; }
                }
                $listId=$table==='lists' ? $id : $row['listId'];
                $pending[]=['type'=>$prefix.(isset($old[$id]) ? 'Updated' : 'Added'),'actorId'=>$actor,
                    'details'=>['id'=>$id,'listId'=>$listId,'title'=>$row[$table==='lists' ? 'name' : 'title'],'listTitle'=>$lists[$listId]['name'],'changes'=>$changes]];
            }
            foreach ($old as $id=>$row) {
                if (!isset($current[$id])) {
                    if ($table==='wishes' && ($row['isReceived'] ?? false) && !($lists[$row['listId']]['receivedVisibleToAll'] ?? true)) {
                        $hiddenDeleted[$id]=true;continue;
                    }
                    $actor=$table==='lists' ? $row['ownerUserId'] : $lists[$row['listId']]['ownerUserId'];
                    if (isset($users[$actor])) {
                        $listId=$table==='lists' ? $id : $row['listId'];
                        $pending[]=['type'=>$prefix.'Removed','actorId'=>$actor,
                            'details'=>['id'=>$id,'listId'=>$listId,'title'=>$row[$table==='lists' ? 'name' : 'title'],'listTitle'=>$lists[$listId]['name'],'changes'=>[]]];
                    }
                }
            }
        }
        // Account deletion removes its activity identifiers from the active dataset.
        $log['events']=array_values(array_filter($log['events'],fn($e)=>isset($users[$e['actorId']]) && !(str_starts_with($e['type'],'wish') && isset($hiddenDeleted[$e['details']['id'] ?? '']))));
        foreach ($pending as $event) {
            if ($log['sequence']===PHP_INT_MAX) { throw new Problem(503,'Der Änderungszähler ist ausgeschöpft.'); }
            $log['events'][]=['sequence'=>++$log['sequence'],'at'=>gmdate('c')]+$event;
        }
        $log['events']=array_slice($log['events'],-self::LIMIT);
        if ($pending || isset($before['settings']['activity'])) { $state['settings']['activity']=$log; }
    }

    public static function recent(array $state,string $userId,?int $now=null): array
    {
        $log=$state['settings']['activity'] ?? ['sequence'=>0,'events'=>[]];
        $now ??= time();$cutoff=$now-30*86400;$entries=[];$times=[];
        $users=array_column($state['users'],null,'id');
        $lists=array_column($state['lists'],null,'id');$wishes=array_column($state['wishes'],null,'id');
        foreach ($log['events'] as $event) {
            $at=strtotime($event['at']);if ($at===false) { continue; }$times[]=$at;
            $actor=$event['actorId'];
            if ($at<$cutoff || $at>$now || $actor===$userId || !isset($users[$actor])) { continue; }
            $event['name']=$users[$actor]['name'];$event['target']=null;$event['targetIsWish']=false;
            if (isset($event['details'])) {
                $d=$event['details'];$wish=str_starts_with($event['type'],'wish') ? ($wishes[$d['id']] ?? null) : null;
                if ($wish && ($wish['isReceived'] ?? false) && isset($lists[$wish['listId']]) && !($lists[$wish['listId']]['receivedVisibleToAll'] ?? true) && $lists[$wish['listId']]['ownerUserId']!==$userId) { continue; }
                if ($wish && isset($lists[$wish['listId']])) { $event['target']=['listId'=>$wish['listId'],'wishId'=>$wish['id']];$event['targetIsWish']=true; }
                elseif (isset($lists[$d['listId']])) { $event['target']=['listId'=>$d['listId'],'wishId'=>null]; }
            }
            $entries[]=$event;
        }
        usort($entries,fn($a,$b)=>strcmp($b['at'],$a['at']) ?: $b['sequence']<=>$a['sequence']);
        return ['entries'=>$entries,'limited'=>count($log['events'])===self::LIMIT && $times && min($times)>=$cutoff];
    }
}
