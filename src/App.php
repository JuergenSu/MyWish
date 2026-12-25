<?php
declare(strict_types=1);
namespace MyWish;

final class App
{
    private const AUTOMATIC_ADMIN_EMAIL = 'juergen.sussner@gmail.com';
    public const MAX_UPLOAD_BYTES = 8 * 1024 * 1024;
    public const PREVIEW_EDGE = 1200;
    public const PASSWORD_HINT = 'Mindestens 8 Zeichen.';
    public const RESERVATION_CATEGORIES = ['Ostern','Geburtstag','Nikolaus','Weihnachten','Sonstiges'];

    public function __construct(public Store $store, private ?string $registrationOverride = null)
    {
        if (!in_array($registrationOverride, [null,'open','closed'], true)) { throw new Problem(503,'Registrierungsmodus in config.php muss open oder closed sein.'); }
    }
    public static function id(): string { return bin2hex(random_bytes(16)); }
    public static function now(): string { return gmdate('c'); }
    public static function text(array $in, string $key, int $max = 200, bool $required = false): string
    {
        $label=match ($key) { 'productUrl'=>'Produktlink', 'imageUrl'=>'Bildlink', 'purchasePrice'=>'Gekauft für', 'category'=>'Kategorie', default=>$key };
        $value = $in[$key] ?? '';
        if (!is_string($value) || !preg_match('//u', $value)) { throw new Problem(422, 'Ungültige Eingabe: '.$label); }
        $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        if (class_exists('Normalizer')) { $value = \Normalizer::normalize($value) ?: $value; }
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value) || strlen($value) > $max || ($required && $value === '')) { throw new Problem(422, 'Bitte '.$label.' ausfüllen (maximal '.$max.' Bytes).'); }
        return $value;
    }
    public static function username(array $in): string
    {
        $name = strtolower(self::text($in, 'username', 120, true));
        if (!preg_match('/^[a-z0-9][a-z0-9._@+\-]{2,119}$/D', $name)) { throw new Problem(422, 'Benutzername: 3–120 Zeichen, Buchstaben a–z, Zahlen oder . _ @ + -'); }
        return $name;
    }
    public static function password(array $in, string $key = 'password'): string
    {
        $pass = $in[$key] ?? null;
        if (!is_string($pass) || strlen($pass) > 72 || str_contains($pass, "\0")
            || !preg_match('//u', $pass) || preg_match_all('/./us', $pass) < 8) {
            throw new Problem(422, self::PASSWORD_HINT.' Maximal 72 Bytes.');
        }
        return $pass;
    }
    public static function webUrl(string $value): string
    {
        if ($value === '') { return ''; }
        $p = parse_url($value);
        if (strlen($value)>2048 || !filter_var($value, FILTER_VALIDATE_URL) || !in_array(strtolower($p['scheme'] ?? ''), ['http','https'], true) || isset($p['user']) || isset($p['pass'])) { throw new Problem(422, 'Bitte einen gültigen Link mit http:// oder https:// ohne Zugangsdaten verwenden.'); }
        return $value;
    }
    private static function productLinkKey(string $url): string
    {
        $p=parse_url($url);$host=strtolower($p['host']);$scheme=strtolower($p['scheme']);
        $port=$p['port'] ?? null;
        if (($scheme==='http' && $port===80) || ($scheme==='https' && $port===443)) { $port=null; }
        if ($port===null && in_array($host,['amazon.de','www.amazon.de','m.amazon.de','smile.amazon.de'],true)
            && preg_match('~/(?:dp|gp/product|gp/aw/d)/([A-Z0-9]{10})(?:/|$)~i',$p['path'] ?? '',$asin)) {
            return 'amazon.de:'.strtoupper($asin[1]);
        }
        $parameters=[];
        foreach (explode('&',$p['query'] ?? '') as $part) {
            if ($part==='') { continue; }
            $pair=explode('=',$part,2);$name=urldecode($pair[0]);
            if (str_starts_with(strtolower($name),'utm_') || in_array(strtolower($name),['fbclid','gclid','dclid','msclkid','gbraid','wbraid','mc_cid','mc_eid','_ga','_gl'],true)) { continue; }
            $parameters[rawurlencode($name)][]=isset($pair[1]) ? '='.rawurlencode(urldecode($pair[1])) : '';
        }
        ksort($parameters,SORT_STRING);$query=[];
        foreach ($parameters as $name=>$values) { foreach ($values as $value) { $query[]=$name.$value; } }
        // Keep hash routes, which can identify different products in browser apps.
        $fragment=$p['fragment'] ?? '';
        if (!str_starts_with($fragment,'/') && !str_starts_with($fragment,'!')) { $fragment=''; }
        return json_encode([$host,$port,$p['path'] ?? '/',$query,$fragment],JSON_THROW_ON_ERROR);
    }
    public static function money(string $value): ?int
    {
        if ($value === '') { return null; }
        if (!preg_match('/^(0|[1-9][0-9]{0,6})(?:[.,]([0-9]{1,2}))?$/D', $value, $m)) { throw new Problem(422, 'Preis bitte z. B. als 39,99 angeben (keine Tausendertrennzeichen).'); }
        return (int)$m[1]*100 + (int)str_pad($m[2] ?? '', 2, '0');
    }
    public static function find(array $rows, string $id): array
    {
        foreach ($rows as $row) { if ($row['id'] === $id) { return $row; } }
        throw new Problem(404, 'Der Eintrag wurde nicht gefunden.');
    }
    public static function user(array $s): array
    {
        if (!isset($_SESSION['userId'])) { throw new Problem(401, 'Bitte zuerst anmelden.'); }
        foreach ($s['users'] as $u) {
            if ($u['id'] === $_SESSION['userId'] && $u['sessionVersion'] === ($_SESSION['version'] ?? null)) { return $u; }
        }
        throw new Problem(401, 'Die Sitzung ist abgelaufen. Bitte erneut anmelden.');
    }
    public static function publicUser(array $u): array { return array_intersect_key($u, array_flip(['id','name','username','googleEmail'])) + ['isAdmin'=>($u['isAdmin'] ?? false)===true,'hasLocalPassword'=>is_string($u['passwordHash']), 'googleLinked'=>$u['googleSub']!==null]; }
    private static function owner(array $s, string $listId, string $userId): array
    {
        $list = self::find($s['lists'], $listId);
        if ($list['ownerUserId'] !== $userId) { throw new Problem(403, 'Nur der Eigentümer darf diese Liste bearbeiten.'); }
        return $list;
    }
    private static function removeList(array &$s, string $id): void
    {
        $wishes=array_filter($s['wishes'], fn($w)=>$w['listId']===$id);
        self::recordDeletedReservations($s,$wishes);
        $wishIds = array_column($wishes, 'id');
        $s['reservations'] = array_values(array_filter($s['reservations'], fn($r)=>!in_array($r['wishId'], $wishIds, true)));
        $s['wishes'] = array_values(array_filter($s['wishes'], fn($w)=>$w['listId']!==$id));
        $s['lists'] = array_values(array_filter($s['lists'], fn($l)=>$l['id']!==$id));
    }
    // Capture recipients before the wish and its reservations disappear, in the same transaction.
    private static function recordDeletedReservations(array &$s,array $wishes): void
    {
        $wishes=array_column($wishes,null,'id');$lists=array_column($s['lists'],null,'id');
        $recipients=[];$now=self::now();
        foreach ($s['reservations'] as $reservation) {
            $wish=$wishes[$reservation['wishId']] ?? null;
            if ($wish===null || ($wish['isReceived'] ?? false)) { continue; }
            $list=$lists[$wish['listId']];
            $recipients[$reservation['userId']][]=['id'=>$reservation['id'],'ownerUserId'=>$list['ownerUserId'],
                'wishTitle'=>$wish['title'],'listTitle'=>$list['name'],'createdAt'=>$now];
        }
        foreach ($s['users'] as &$user) {
            if (isset($recipients[$user['id']])) {
                $user['reservationNotices']=array_merge($user['reservationNotices'] ?? [],$recipients[$user['id']]);
            }
        } unset($user);
    }
    public static function canViewWish(array $wish,array $list,?string $viewerId): bool
    {
        return !($wish['isReceived'] ?? false) || ($list['receivedVisibleToAll'] ?? true) || $list['ownerUserId']===$viewerId;
    }
    public static function canViewReceivedReservation(array $state,array $wish,?string $viewerId): bool
    {
        if ($viewerId===null || !($wish['isReceived'] ?? false)) { return false; }
        foreach ($state['reservations'] as $reservation) {
            if ($reservation['wishId']===$wish['id'] && $reservation['userId']===$viewerId) { return true; }
        }
        return false;
    }
    private static function visibleWish(array $state,string $id,string $viewerId): array
    {
        $wish=self::find($state['wishes'],$id);$list=self::find($state['lists'],$wish['listId']);
        if (!self::canViewWish($wish,$list,$viewerId)) { throw new Problem(404,'Der Eintrag wurde nicht gefunden.'); }
        return $wish;
    }
    private static function requireOpenWish(array $wish): void
    {
        if ($wish['isReceived'] ?? false) { throw new Problem(409,'Dieser Wunsch wurde bereits als erhalten markiert. Bitte die Liste aktualisieren.'); }
    }
    private static function reservationNotices(array $state): array
    {
        $wishLists=[];$quantities=[];$reserved=[];$notices=[];
        foreach ($state['wishes'] as $wish) {
            if ($wish['isReceived'] ?? false) { continue; }
            $listId=$wish['listId'];$wishLists[$wish['id']]=$listId;
            $quantities[$listId]=($quantities[$listId] ?? 0)+$wish['quantity'];
        }
        foreach ($state['reservations'] as $reservation) {
            $listId=$wishLists[$reservation['wishId']] ?? null;
            if ($listId!==null) { $reserved[$listId]=($reserved[$listId] ?? 0)+1; }
        }
        foreach ($quantities as $listId=>$quantity) { $notices[$listId]=2*($reserved[$listId] ?? 0)>=$quantity; }
        return $notices;
    }
    public function snapshot(bool $includeReceivedReservations=false): array
    {
        return $this->store->read(function (&$s) use ($includeReceivedReservations) {
            if (!$s['settings']) { return ['installed'=>false]; }
            $u = self::user($s);
            $lists = [];$notices=self::reservationNotices($s);
            foreach ($s['lists'] as $l) {
                $owner = self::find($s['users'], $l['ownerUserId']);
                $l['ownerName'] = $owner['name'];
                $l['wishCount'] = count(array_filter($s['wishes'], fn($w)=>$w['listId']===$l['id'] && self::canViewWish($w,$l,$u['id'])));
                if ($l['ownerUserId']===$u['id']) { $l['receivedVisibleToAll']=$l['receivedVisibleToAll'] ?? true; }
                else { unset($l['receivedVisibleToAll']); }
                $l['hasManyReservations']=$notices[$l['id']] ?? false;
                if (isset($l['image']['sourceUrl'])) { $l['imageSourceUrl']=$l['image']['sourceUrl']; }
                $l['image'] = $l['image'] !== null;
                $lists[] = $l;
            }
            $wishes = []; $summary=[];
            foreach ($s['wishes'] as $w) {
                $l = self::find($s['lists'], $w['listId']);
                if (!self::canViewWish($w,$l,$u['id']) && !($includeReceivedReservations && self::canViewReceivedReservation($s,$w,$u['id']))) { continue; }
                $w['isReceived']=$w['isReceived'] ?? false;
                if ($l['ownerUserId'] !== $u['id'] && (!$w['isReceived'] || $includeReceivedReservations)) {
                    $rs = array_filter($s['reservations'], fn($r)=>$r['wishId']===$w['id']);
                    $mine=array_values(array_filter($rs, fn($r)=>$r['userId']===$u['id']));
                    if (!$w['isReceived']) {
                        $w['available'] = $w['quantity'] - count($rs);
                        $w['reservedByMe'] = $mine!==[];
                    } elseif ($mine) { $w['reservedByMe']=true; }
                    if ($mine) {
                        $w['reservedAt']=$mine[0]['createdAt'];
                        $w['purchasePriceCents']=$mine[0]['purchasePriceCents'] ?? null;
                        $w['isPurchased']=$mine[0]['isPurchased'] ?? false;
                        $w['reservationCategory']=$mine[0]['category'] ?? 'Sonstiges';
                        if (!$w['isReceived']) {
                            $ownerId=$l['ownerUserId'];
                            $summary[$ownerId] ??= ['ownerUserId'=>$ownerId,'ownerName'=>self::find($s['users'],$ownerId)['name'],'totalCents'=>0,'reservationCount'=>0,'purchasedCount'=>0,'unpricedCount'=>0,'categories'=>[]];
                            $cost=$w['purchasePriceCents'] ?? $w['priceCents'];
                            $category=$w['reservationCategory'];
                            $summary[$ownerId]['categories'][$category] ??= ['totalCents'=>0,'reservationCount'=>0,'purchasedCount'=>0,'unpricedCount'=>0];
                            foreach (['reservationCount'=>1,'purchasedCount'=>(int)$w['isPurchased'],'unpricedCount'=>$cost===null ? 1 : 0,'totalCents'=>$cost ?? 0] as $key=>$amount) {
                                $summary[$ownerId][$key]+=$amount;
                                $summary[$ownerId]['categories'][$category][$key]+=$amount;
                            }
                        }
                    }
                }
                if (isset($w['image']['sourceUrl'])) { $w['imageSourceUrl']=$w['image']['sourceUrl']; }
                $w['image'] = $w['image'] !== null;
                $wishes[] = $w;
            }
            $notices=array_reverse($u['reservationNotices'] ?? []);$owners=array_column($s['users'],'name','id');
            foreach ($notices as &$notice) {
                $notice['ownerName']=$owners[$notice['ownerUserId'] ?? ''] ?? 'Ein ehemaliges Mitglied';
                unset($notice['ownerUserId']);
            } unset($notice);
            return ['installed'=>true,'siteName'=>$s['settings']['siteName'], 'user'=>self::publicUser($u), 'lists'=>$lists, 'wishes'=>$wishes, 'reservationSummary'=>array_values($summary),'reservationNotices'=>$notices];
        });
    }
    public function recentActivity(): array
    {
        return $this->store->read(fn(&$s)=>Activity::recent($s,self::user($s)['id']));
    }
    public function statistics(): array
    {
        return $this->store->read(function(&$s) {
            $user=self::user($s);
            if (($user['isAdmin'] ?? false)!==true) { throw new Problem(403,'Diese Seite ist nur für Admins zugänglich.'); }
            $listOwners=array_unique(array_column($s['lists'],'ownerUserId'));
            $wishLists=array_unique(array_column($s['wishes'],'listId'));
            return [
                'Benutzer'=>count($s['users']), 'Listen'=>count($s['lists']), 'Wünsche'=>count($s['wishes']),
                'Gewünschte Stücke'=>array_sum(array_column($s['wishes'],'quantity')),
                'Benutzer mit Listen'=>count($listOwners), 'Listen ohne Wünsche'=>count($s['lists'])-count($wishLists),
                'Listen mit Bild'=>count(array_filter($s['lists'],fn($l)=>$l['image']!==null)),
                'Wünsche mit Bild'=>count(array_filter($s['wishes'],fn($w)=>$w['image']!==null)),
                'Wünsche mit Produktlink'=>count(array_filter($s['wishes'],fn($w)=>$w['productUrl']!=='')),
                'Admins'=>count(array_filter($s['users'],fn($u)=>($u['isAdmin'] ?? false)===true)),
                'Konten mit Google'=>count(array_filter($s['users'],fn($u)=>$u['googleSub']!==null)),
                'Konten mit Passwort'=>count(array_filter($s['users'],fn($u)=>is_string($u['passwordHash']))),
            ];
        });
    }
    // Der zufällige Listen-Link erlaubt nur die Ansicht dieser einzelnen Liste.
    public function sharedList(string $id): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D',$id)) { throw new Problem(404,'Die geteilte Liste wurde nicht gefunden.'); }
        return $this->store->read(function(&$s) use ($id) {
            $list=self::find($s['lists'],$id);
            $owner=self::find($s['users'],$list['ownerUserId']);
            $public=array_intersect_key($list,array_flip(['id','name','description','occasion','eventDate','cover']));
            $public['ownerName']=$owner['name'];
            $public['image']=$list['image']!==null;
            $public['hasManyReservations']=self::reservationNotices($s)[$id] ?? false;
            $wishes=[];
            foreach ($s['wishes'] as $wish) {
                if ($wish['listId']!==$id || !self::canViewWish($wish,$list,null)) { continue; }
                $item=array_intersect_key($wish,array_flip(['id','listId','title','description','priceCents','currency','productUrl','quantity']));
                $item['isReceived']=$wish['isReceived'] ?? false;
                $item['image']=$wish['image']!==null;
                if (isset($wish['image']['sourceUrl'])) { $item['imageSourceUrl']=$wish['image']['sourceUrl']; }
                $wishes[]=$item;
            }
            return ['list'=>$public,'wishes'=>$wishes];
        });
    }
    public function settings(): ?array { $settings=$this->store->settings();return $settings===null ? null : array_replace($settings,$this->registrationOverride!==null ? ['registration'=>$this->registrationOverride] : []); }
    public function act(string $action, array $in): array
    {
        $result = $this->store->transaction(function (&$s) use ($action, $in) {
            if ($action === 'setup') {
                if ($s['settings'] !== null) { throw new Problem(409, 'MyWish ist bereits eingerichtet.'); }
                $name = self::text($in, 'name', 100, true);
                $username = self::username($in);
                $hash = password_hash(self::password($in), PASSWORD_DEFAULT);
                $registration = $in['registration'] ?? 'open';
                if (!in_array($registration, ['open','closed'], true)) { throw new Problem(422, 'Ungültiger Registrierungsmodus.'); }
                $s['settings'] = ['siteName'=>self::text($in, 'siteName', 80, true), 'registration'=>$registration, 'createdAt'=>self::now()];
                $u = ['id'=>self::id(),'username'=>$username,'name'=>$name,'passwordHash'=>$hash,'sessionVersion'=>1,'createdAt'=>self::now(),'googleSub'=>null,'googleEmail'=>null,'isAdmin'=>false];
                $s['users'][] = $u;
                return ['login'=>$u, 'message'=>'Willkommen bei MyWish!'];
            }
            if (!$s['settings']) { throw new Problem(409, 'Bitte MyWish zuerst einrichten.'); }
            if (in_array($action, ['login','register'], true)) {
                $ip = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'local'));
                $s['attempts'] = array_values(array_filter($s['attempts'], fn($a)=>$a['at'] > time()-900));
                if (count(array_filter($s['attempts'], fn($a)=>$a['ip']===$ip && ($a['kind'] ?? 'login')===$action))>=($action==='register' ? 30 : 10)) { return new Problem(429, 'Zu viele Versuche. Bitte nach 15 Minuten erneut versuchen.'); }
                $username = self::username($in);
                $existing = null;
                foreach ($s['users'] as $u) { if ($u['username'] === $username) { $existing = $u; } }
                if ($action === 'login') {
                    $pass = $in['password'] ?? '';
                    $valid = is_string($pass) && strlen($pass)<=72 && password_verify($pass, $existing['passwordHash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
                    if (!$existing || !is_string($existing['passwordHash']) || !$valid) { $s['attempts'][]=['ip'=>$ip,'at'=>time(),'kind'=>$action]; return new Problem(401, 'Anmeldung nicht möglich. Bitte Zugangsdaten prüfen.'); }
                    $s['attempts'] = array_values(array_filter($s['attempts'], fn($a)=>$a['ip']!==$ip || ($a['kind'] ?? 'login')!=='login'));
                    return ['login'=>$existing,'message'=>'Schön, dass du da bist!'];
                }
                if (($this->registrationOverride ?? $s['settings']['registration']) !== 'open') { throw new Problem(403, 'Die Registrierung ist geschlossen.'); }
                $s['attempts'][]=['ip'=>$ip,'at'=>time(),'kind'=>$action];
                if ($existing) { return new Problem(409, 'Dieses Benutzerkonto kann nicht registriert werden. Bitte einen anderen Namen verwenden.'); }
                $u=['id'=>self::id(),'username'=>$username,'name'=>self::text($in,'name',100,true),'passwordHash'=>password_hash(self::password($in), PASSWORD_DEFAULT),'sessionVersion'=>1,'createdAt'=>self::now(),'googleSub'=>null,'googleEmail'=>null,'isAdmin'=>false];
                $s['users'][]=$u;
                return ['login'=>$u,'message'=>'Dein Konto ist bereit.'];
            }
            $u=self::user($s); $uid=$u['id'];
            $id=self::text($in,'id',32);
            if ($id!=='' && !preg_match('/^[a-f0-9]{32}$/D',$id)) { throw new Problem(422,'Ungültige ID.'); }
            switch ($action) {
                case 'logout': return ['logout'=>true,'message'=>'Du bist abgemeldet.'];
                case 'dismissReservationNotice':
                    foreach ($s['users'] as &$row) {
                        if ($row['id']!==$uid) { continue; }
                        $notices=$row['reservationNotices'] ?? [];
                        if (!in_array($id,array_column($notices,'id'),true)) { throw new Problem(404,'Der Hinweis wurde nicht gefunden.'); }
                        $row['reservationNotices']=array_values(array_filter($notices,fn($notice)=>$notice['id']!==$id));
                    } unset($row);
                    return ['message'=>'Hinweis bestätigt.'];
                case 'account':
                    if (!self::verifyCurrent($in,$u)) { throw new Problem(403,'Bitte dein aktuelles Passwort bestätigen oder dich erneut mit Google anmelden.'); }
                    foreach ($s['users'] as &$row) { if ($row['id']===$uid) {
                        $row['name']=self::text($in,'name',100,true);
                        if (($in['newPassword'] ?? '')!=='') { $row['passwordHash']=password_hash(self::password($in,'newPassword'),PASSWORD_DEFAULT); $row['sessionVersion']++; }
                        $updated=$row;
                    } } unset($row);
                    return ['login'=>$updated,'message'=>'Konto aktualisiert.'];
                case 'unlinkGoogle':
                    if (!is_string($u['passwordHash']) || !self::verifyCurrent($in,$u)) { throw new Problem(403,'Zum Trennen zuerst ein lokales Passwort festlegen und bestätigen.'); }
                    foreach ($s['users'] as &$row) { if ($row['id']===$uid) { $row['googleSub']=null; $row['googleEmail']=null; $row['sessionVersion']++; $updated=$row; } } unset($row);
                    return ['login'=>$updated,'message'=>'Google-Verknüpfung getrennt.'];
                case 'deleteAccount':
                    self::confirm($in);
                    if (!self::verifyCurrent($in,$u)) { throw new Problem(403,'Bitte dein aktuelles Passwort bestätigen oder dich erneut mit Google anmelden.'); }
                    foreach ($s['lists'] as $l) { if ($l['ownerUserId']===$uid) { self::removeList($s,$l['id']); } }
                    $s['reservations']=array_values(array_filter($s['reservations'],fn($r)=>$r['userId']!==$uid));
                    $s['users']=array_values(array_filter($s['users'],fn($r)=>$r['id']!==$uid));
                    foreach ($s['users'] as &$row) {
                        if (!isset($row['reservationNotices'])) { continue; }
                        foreach ($row['reservationNotices'] as &$notice) { if ($notice['ownerUserId']===$uid) { $notice['ownerUserId']=null; } } unset($notice);
                    } unset($row);
                    return ['logout'=>true,'message'=>'Dein Konto und deine Listen wurden gelöscht.'];
                case 'saveList':
                    if ($id!=='') { $old=self::owner($s,$id,$uid); }
                    $occasion=self::text($in,'occasion',30,true);
                    if (!in_array($occasion,['Geburtstag','Weihnachten','Hochzeit','Anderes'],true)) { throw new Problem(422,'Bitte einen gültigen Anlass wählen.'); }
                    $date=self::text($in,'eventDate',10);
                    if ($date!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date) || !checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4)))) { throw new Problem(422,'Bitte ein gültiges Datum eingeben.'); }
                    $l=['id'=>$id ?: self::id(),'ownerUserId'=>$uid,'name'=>self::text($in,'name',160,true),'description'=>self::text($in,'description',4000),'occasion'=>$occasion,'eventDate'=>$date,'cover'=>self::cover($in),'receivedVisibleToAll'=>$old['receivedVisibleToAll'] ?? true,'image'=>self::image($in,$old['image'] ?? null),'createdAt'=>$old['createdAt'] ?? self::now(),'updatedAt'=>self::now()];
                    self::upsert($s['lists'],$l); return ['id'=>$l['id'],'message'=>'Liste gespeichert.'];
                case 'setReceivedVisibility':
                    $list=self::owner($s,$id,$uid);$visible=array_key_exists('visible',$in) ? $in['visible'] : false;
                    if (!in_array($visible,[true,false,'yes','no'],true)) { throw new Problem(422,'Bitte eine gültige Sichtbarkeit angeben.'); }
                    $visible=$visible===true || $visible==='yes';
                    if (($list['receivedVisibleToAll'] ?? true)!==$visible) {
                        $list['receivedVisibleToAll']=$visible;$list['updatedAt']=self::now();self::upsert($s['lists'],$list);
                    }
                    return ['id'=>$id,'message'=>$visible ? 'Erhaltene Wünsche sind für alle sichtbar.' : 'Erhaltene Wünsche sind nur für dich sichtbar.'];
                case 'deleteList': self::confirm($in); self::owner($s,$id,$uid); self::removeList($s,$id); return ['message'=>'Liste gelöscht.'];
                case 'saveWish':
                    $listId=self::text($in,'listId',32,true); self::owner($s,$listId,$uid);
                    if ($id!=='') { $old=self::find($s['wishes'],$id); if ($old['listId']!==$listId) { throw new Problem(403,'Dieser Wunsch gehört zu einer anderen Liste.'); } }
                    $productUrl=self::webUrl(self::text($in,'productUrl',2048));
                    if ($productUrl!=='') {
                        $linkKey=self::productLinkKey($productUrl);
                        // Existing duplicates remain editable; only new conflicts are rejected.
                        if (!isset($old) || $old['productUrl']==='' || self::productLinkKey($old['productUrl'])!==$linkKey) {
                            foreach ($s['wishes'] as $existing) {
                                if ($existing['listId']===$listId && $existing['id']!==$id && $existing['productUrl']!=='' && self::productLinkKey($existing['productUrl'])===$linkKey) {
                                    throw new Problem(409,'Dieser Link ist bereits in dieser Liste gespeichert. Bitte bearbeite den vorhandenen Wunsch oder verwende einen anderen Link.');
                                }
                            }
                        }
                    }
                    $qty=$in['quantity'] ?? '1';
                    if (!is_scalar($qty) || !preg_match('/^[1-9][0-9]?$/D',(string)$qty)) { throw new Problem(422,'Die Menge muss zwischen 1 und 99 liegen.'); }
                    $w=['id'=>$id ?: self::id(),'listId'=>$listId,'title'=>self::text($in,'title',200,true),'description'=>self::text($in,'description',4000),'priceCents'=>self::money(self::text($in,'price',12)),'currency'=>'EUR','productUrl'=>$productUrl,'quantity'=>(int)$qty,'isReceived'=>$old['isReceived'] ?? false,'image'=>self::image($in,$old['image'] ?? null),'createdAt'=>$old['createdAt'] ?? self::now(),'updatedAt'=>self::now()];
                    // Jede Mengenänderung setzt Reservierungen zurück, unabhängig von ihrem Bestand.
                    if (isset($old) && $old['quantity']!==$w['quantity']) { $s['reservations']=array_values(array_filter($s['reservations'],fn($r)=>$r['wishId']!==$id)); }
                    self::upsert($s['wishes'],$w); return ['id'=>$w['id'],'listId'=>$listId,'message'=>'Wunsch gespeichert.'];
                case 'setWishReceived':
                    $w=self::find($s['wishes'],$id);self::owner($s,$w['listId'],$uid);
                    $received=$in['received'] ?? null;
                    if (!in_array($received,[true,false,'yes','no'],true)) { throw new Problem(422,'Bitte einen gültigen Erhalten-Status angeben.'); }
                    $received=$received===true || $received==='yes';
                    if (($w['isReceived'] ?? false)!==$received) {
                        $w['isReceived']=$received;$w['updatedAt']=self::now();self::upsert($s['wishes'],$w);
                    }
                    return ['id'=>$id,'listId'=>$w['listId'],'isReceived'=>$received,'message'=>$received ? 'Wunsch als erhalten markiert.' : 'Wunsch ist wieder offen.'];
                case 'deleteWish':
                    self::confirm($in); $w=self::find($s['wishes'],$id); self::owner($s,$w['listId'],$uid);
                    self::recordDeletedReservations($s,[$w]);
                    $s['wishes']=array_values(array_filter($s['wishes'],fn($r)=>$r['id']!==$id));
                    $s['reservations']=array_values(array_filter($s['reservations'],fn($r)=>$r['wishId']!==$id));
                    return ['listId'=>$w['listId'],'message'=>'Wunsch gelöscht.'];
                case 'saveReservationDetails':
                    $w=self::visibleWish($s,$id,$uid);self::requireOpenWish($w);
                    foreach ($s['reservations'] as &$reservation) {
                        if ($reservation['wishId']===$id && $reservation['userId']===$uid) {
                            $category=self::text($in,'category',30);$category=$category==='' ? 'Sonstiges' : $category;
                            if (!in_array($category,self::RESERVATION_CATEGORIES,true)) { throw new Problem(422,'Bitte Ostern, Geburtstag, Nikolaus, Weihnachten oder Sonstiges wählen.'); }
                            $price=self::money(self::text($in,'purchasePrice',12));
                            $purchased=array_key_exists('purchased',$in) ? $in['purchased'] : false;
                            if (!in_array($purchased,[true,false,'yes','no'],true)) { throw new Problem(422,'Bitte einen gültigen Kaufstatus angeben.'); }
                            $reservation['category']=$category;$reservation['purchasePriceCents']=$price;
                            $reservation['isPurchased']=$purchased===true || $purchased==='yes';
                            return ['id'=>$id,'listId'=>$w['listId'],'message'=>'Reservierung gespeichert.'];
                        }
                    }
                    throw new Problem(403,'Du kannst nur deine eigenen Reservierungen bearbeiten.');
                case 'saveReservationCategory':
                    $w=self::visibleWish($s,$id,$uid);self::requireOpenWish($w);
                    foreach ($s['reservations'] as &$reservation) {
                        if ($reservation['wishId']===$id && $reservation['userId']===$uid) {
                            $category=self::text($in,'category',30);$category=$category==='' ? 'Sonstiges' : $category;
                            if (!in_array($category,self::RESERVATION_CATEGORIES,true)) { throw new Problem(422,'Bitte Ostern, Geburtstag, Nikolaus, Weihnachten oder Sonstiges wählen.'); }
                            $reservation['category']=$category;
                            return ['id'=>$id,'message'=>'Kategorie gespeichert.'];
                        }
                    }
                    throw new Problem(403,'Du kannst nur die Kategorie deiner eigenen Reservierungen ändern.');
                case 'setReservationPurchased':
                    $w=self::visibleWish($s,$id,$uid);self::requireOpenWish($w);
                    foreach ($s['reservations'] as &$reservation) {
                        if ($reservation['wishId']===$id && $reservation['userId']===$uid) {
                            $value=array_key_exists('purchased',$in) ? $in['purchased'] : false;
                            if (!in_array($value,[true,false,'yes','no'],true)) { throw new Problem(422,'Bitte einen gültigen Kaufstatus angeben.'); }
                            $reservation['isPurchased']=$value===true || $value==='yes';
                            return ['id'=>$id,'listId'=>$w['listId'],'message'=>$reservation['isPurchased'] ? 'Als gekauft markiert.' : 'Kaufmarkierung entfernt.'];
                        }
                    }
                    throw new Problem(403,'Du kannst nur deine eigenen Reservierungen als gekauft markieren.');
                case 'saveReservationPrice':
                    $w=self::visibleWish($s,$id,$uid);self::requireOpenWish($w);
                    foreach ($s['reservations'] as &$reservation) {
                        if ($reservation['wishId']===$id && $reservation['userId']===$uid) {
                            $reservation['purchasePriceCents']=self::money(self::text($in,'purchasePrice',12));
                            return ['listId'=>$w['listId'],'message'=>'Kaufpreis gespeichert.'];
                        }
                    }
                    throw new Problem(403,'Du kannst nur den Kaufpreis deiner eigenen Reservierung speichern.');
                case 'reserve': case 'unreserve':
                    $w=self::find($s['wishes'],$id); $l=self::find($s['lists'],$w['listId']);
                    if ($l['ownerUserId']===$uid) { throw new Problem(403,'Eigene Wünsche können nicht reserviert werden.'); }
                    $rs=array_filter($s['reservations'],fn($r)=>$r['wishId']===$id);
                    $mine=array_filter($rs,fn($r)=>$r['userId']===$uid);
                    if ($action==='reserve') {
                        if (!self::canViewWish($w,$l,$uid)) { throw new Problem(404,'Der Eintrag wurde nicht gefunden.'); }
                        self::requireOpenWish($w);
                        if ($mine || count($rs)>=$w['quantity']) { throw new Problem(409,'Bereits reserviert. Bitte die Liste aktualisieren.'); }
                        $s['reservations'][]=['id'=>self::id(),'wishId'=>$id,'userId'=>$uid,'createdAt'=>self::now(),'purchasePriceCents'=>null,'isPurchased'=>false,'category'=>'Sonstiges'];
                    } else {
                        if (!$mine) { throw new Problem(403,'Du kannst nur eigene Reservierungen freigeben.'); }
                        $s['reservations']=array_values(array_filter($s['reservations'],fn($r)=>!($r['wishId']===$id && $r['userId']===$uid)));
                    }
                    return ['listId'=>$w['listId'],'available'=>$w['quantity']-count($rs)+($action==='reserve' ? -1 : 1),'reservedByMe'=>$action==='reserve','hasManyReservations'=>self::reservationNotices($s)[$l['id']] ?? false,'message'=>$action==='reserve' ? 'Eine Einheit ist für dich reserviert. Dies löst keine Bestellung aus.' : 'Reservierung freigegeben.'];
                default: throw new Problem(404,'Diese Aktion gibt es nicht.');
            }
        });
        if ($result instanceof Problem) { throw $result; }
        if ($action==='saveWish') { unset($_SESSION['importImage']); }
        if (isset($result['login'])) {
            self::establishSession($result['login']); unset($result['login']);
        }
        if (isset($result['logout'])) { $_SESSION=[]; session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(32)); unset($result['logout']); }
        return $result;
    }
    public static function establishSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['userId']=$user['id']; $_SESSION['version']=$user['sessionVersion']; $_SESSION['csrf']=bin2hex(random_bytes(32));
        unset($_SESSION['googleReauthenticatedUser'],$_SESSION['googleReauthenticatedSub'],$_SESSION['googleReauthenticatedAt']);
    }

    // Ausschließlich nach Prüfung des Google-ID-Tokens durch den OIDC-Callback aufrufen.
    public function googleIdentity(array $identity,string $purpose,array $pending): array
    {
        $user=$this->store->transaction(function(&$s) use ($identity,$purpose,$pending) {
            // Identity comes only from the validated Google OIDC callback, never a form.
            $finish=static function(array $user) use (&$s,$identity): array {
                if (strtolower($identity['email'])===self::AUTOMATIC_ADMIN_EMAIL) {
                    foreach ($s['users'] as &$row) { if ($row['id']===$user['id']) { $row['isAdmin']=true; } }unset($row);
                    $user['isAdmin']=true;
                }
                return $user;
            };
            if (!$s['settings']) { throw new Problem(409,'Bitte MyWish zuerst einrichten.'); }
            $linked=null;
            foreach ($s['users'] as $row) { if ($row['googleSub']===$identity['sub']) { $linked=$row; } }
            if ($purpose!=='login') {
                $current=self::user($s);
                if ($current['id']!==($pending['userId'] ?? null) || $current['sessionVersion']!==($pending['version'] ?? null)) { throw new Problem(403,'Deine Sitzung hat sich geändert. Bitte erneut beginnen.'); }
                if ($purpose==='reauthenticate') {
                    if ($current['googleSub']!==$identity['sub']) { throw new Problem(403,'Bitte dasselbe Google-Konto wie bei deiner Anmeldung verwenden.'); }
                    return $finish($current);
                }
                if ($purpose!=='link' || ($linked && $linked['id']!==$current['id']) || ($current['googleSub']!==null && $current['googleSub']!==$identity['sub'])) { throw new Problem(409,'Dieses Google-Konto kann nicht verknüpft werden.'); }
                foreach ($s['users'] as &$row) { if ($row['id']===$current['id']) {
                    $row['googleSub']=$identity['sub']; $row['googleEmail']=$identity['email']; $row['sessionVersion']++; $current=$row;
                } } unset($row);
                return $finish($current);
            }
            if ($linked) {
                foreach ($s['users'] as &$row) { if ($row['id']===$linked['id']) { $row['googleEmail']=$identity['email']; $linked=$row; } } unset($row);
                return $finish($linked);
            }
            if (($this->registrationOverride ?? $s['settings']['registration'])!=='open') { throw new Problem(403,'Die Registrierung ist geschlossen. Bestehende Konten können weiterhin angemeldet werden.'); }
            $ip=hash('sha256',$_SERVER['REMOTE_ADDR'] ?? 'local');
            $s['attempts']=array_values(array_filter($s['attempts'],fn($a)=>$a['at']>time()-900));
            if (count(array_filter($s['attempts'],fn($a)=>$a['ip']===$ip && $a['kind']==='register'))>=30) { throw new Problem(429,'Zu viele Registrierungen. Bitte später erneut versuchen.'); }
            $username=strtolower($identity['email']);
            if (!preg_match('/^[a-z0-9][a-z0-9._@+\-]{2,119}$/D',$username)) { $username='google-'.substr(hash('sha256',$identity['sub']),0,24); }
            foreach ($s['users'] as $row) { if ($row['username']===$username) { throw new Problem(409,'Es gibt bereits ein Konto mit dieser Kennung. Bitte mit deinem bisherigen Passwort anmelden und Google unter Mein Konto verknüpfen.'); } }
            $user=['id'=>self::id(),'username'=>$username,'name'=>$identity['name'],'passwordHash'=>null,'sessionVersion'=>1,'createdAt'=>self::now(),'googleSub'=>$identity['sub'],'googleEmail'=>$identity['email'],'isAdmin'=>false];
            $s['users'][]=$user; $s['attempts'][]=['ip'=>$ip,'at'=>time(),'kind'=>'register']; return $finish($user);
        });
        self::establishSession($user);
        if ($purpose==='reauthenticate') {
            $_SESSION['googleReauthenticatedUser']=$user['id']; $_SESSION['googleReauthenticatedSub']=$user['googleSub']; $_SESSION['googleReauthenticatedAt']=time();
        }
        return self::publicUser($user);
    }

    public static function verifyCurrent(array $in,array $user): bool
    {
        $pass=$in['currentPassword'] ?? null;
        if (is_string($user['passwordHash'])) { return is_string($pass) && strlen($pass)<=72 && password_verify($pass,$user['passwordHash']); }
        return ($_SESSION['googleReauthenticatedUser'] ?? null)===$user['id'] && ($_SESSION['googleReauthenticatedSub'] ?? null)===$user['googleSub'] && ($_SESSION['googleReauthenticatedAt'] ?? 0)>time()-300;
    }
    private static function confirm(array $in): void { if (($in['confirm'] ?? '')!=='yes') { throw new Problem(422,'Bitte die Löschung ausdrücklich bestätigen.'); } }
    private static function upsert(array &$rows,array $new): void { foreach ($rows as &$row) { if ($row['id']===$new['id']) { $row=$new; return; } } unset($row); $rows[]=$new; }
    private static function cover(array $in): string { $v=self::text($in,'cover',20) ?: 'lavender'; if (!in_array($v,['lavender','peach','mint','sky'],true)) { throw new Problem(422,'Ungültiges Cover.'); } return $v; }
    public static function image(array $in,?array $old): ?array
    {
        if (($in['removeImage'] ?? '')==='yes') { return null; }
        if (($in['useImportedImage'] ?? '')==='yes' && isset($_SESSION['importImage']) && time()-$_SESSION['importImage']['at']<1800) { $old=$_SESSION['importImage']['image']; }
        $file=$in['_image'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) { return $old; }
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name']) || ($file['error'] ?? 1)!==UPLOAD_ERR_OK || ($file['size'] ?? 0)>self::MAX_UPLOAD_BYTES) { throw new Problem(422,'Bild bitte als JPEG, PNG oder WebP mit maximal 8 MB hochladen. Bei kleineren Serverlimits bitte upload_max_filesize=8M und post_max_size=10M einstellen.'); }
        $bytes=@file_get_contents($file['tmp_name']);
        return self::imageBytes($bytes ?: '');
    }
    public static function imageBytes(string $bytes): array
    {
        if (strlen($bytes)>self::MAX_UPLOAD_BYTES) { throw new Problem(422,'Das Bild ist zu groß (maximal 8 MB).'); }
        $info=@getimagesizefromstring($bytes);
        if (!$info || !in_array($info['mime'],['image/jpeg','image/png','image/webp'],true) || $info[0]>6000 || $info[1]>6000 || $info[0]*$info[1]>16000000) { throw new Problem(422,'Ungültiges Bild. Erlaubt sind JPEG, PNG und WebP bis 16 Megapixel und 6000 Pixel pro Seite.'); }
        if (!extension_loaded('gd')) { throw new Problem(503,'Zum Verkleinern von Bildern bitte die PHP-Erweiterung GD beim Webhoster aktivieren.'); }
        $orientation=$info['mime']==='image/jpeg' ? self::jpegOrientation($bytes) : 1;
        if ($orientation>=5) { [$info[0],$info[1]]=[$info[1],$info[0]]; }
        $ratio=min(1,self::PREVIEW_EDGE/max($info[0],$info[1]));
        $width=max(1,(int)round($info[0]*$ratio)); $height=max(1,(int)round($info[1]*$ratio));
        // Vor dem Dekodieren genug Platz für Quellbild, Zielbild und PHP-Puffer lassen.
        $memory=ini_get('memory_limit'); $limit=$memory==='-1' ? -1 : ini_parse_quantity($memory);
        $needed=$info[0]*$info[1]*($orientation!==1 ? 10 : 6)+$width*$height*8+strlen($bytes)*2+16*1024*1024;
        if ($limit>0 && memory_get_usage(true)+$needed>$limit) { throw new Problem(422,'Das Bild benötigt zu viel Arbeitsspeicher. Bitte ein kleineres Bild wählen oder memory_limit beim Webhoster erhöhen.'); }
        $source=@imagecreatefromstring($bytes);
        if (!$source) { throw new Problem(422,'Die Bilddatei ist beschädigt oder kann nicht gelesen werden. Bitte als PNG, JPEG oder WebP erneut exportieren.'); }
        $target=null;
        try {
            // EXIF-Ausrichtung vor dem Entfernen der Metadaten in die Pixel übernehmen.
            if (in_array($orientation,[2,5,7],true)) { imageflip($source,IMG_FLIP_HORIZONTAL); }
            elseif ($orientation===4) { imageflip($source,IMG_FLIP_VERTICAL); }
            $angle=match($orientation) { 3=>180,5,8=>90,6,7=>-90,default=>0 };
            if ($angle!==0) {
                $rotated=imagerotate($source,$angle,0);
                if (!$rotated) { throw new Problem(422,'Das Bild konnte nicht ausgerichtet werden.'); }
                $source=$rotated; unset($rotated);
            }
            $target=imagecreatetruecolor($width,$height);
            imagealphablending($target,false); imagesavealpha($target,true);
            imagefill($target,0,0,imagecolorallocatealpha($target,0,0,0,127));
            if (!imagecopyresampled($target,$source,0,0,0,0,$width,$height,$info[0],$info[1])) { throw new Problem(422,'Das Bild konnte nicht verkleinert werden.'); }
            $mime=$info['mime'];
            $encode=static function($image,string $mime): string {
                ob_start();
                try {
                    $ok=match($mime) { 'image/png'=>imagepng($image,null,6), 'image/webp'=>function_exists('imagewebp') && imagewebp($image,null,85), default=>imagejpeg($image,null,85) };
                    $data=ob_get_contents();
                } finally { ob_end_clean(); }
                if (!$ok || $data==='') { throw new Problem(422,'Das Vorschaubild konnte nicht gespeichert werden.'); }
                return $data;
            };
            $data=$encode($target,$mime);
            // Auch sehr detailreiche PNG-Screenshots müssen in den bestehenden
            // Bildspeicher (2 MB je Vorschau) passen. WebP erhält Transparenz.
            if (strlen($data)>2*1024*1024) {
                if (!function_exists('imagewebp')) { throw new Problem(503,'Für dieses Bild bitte GD mit WebP-Unterstützung aktivieren.'); }
                $mime='image/webp'; $data=$encode($target,$mime);
            }
            if (strlen($data)>2*1024*1024) { throw new Problem(422,'Das Vorschaubild ist zu groß. Bitte ein weniger detailreiches Bild wählen.'); }
            return ['mime'=>$mime,'data'=>base64_encode($data)];
        } finally { unset($source,$target); }
    }

    private static function jpegOrientation(string $bytes): int
    {
        // Nur das kurze EXIF-IFD0-Feld lesen; keine Dateipfade oder Zusatzbibliothek.
        $offset=2; $length=strlen($bytes);
        while ($offset+4<=$length && $bytes[$offset]==="\xff") {
            while ($offset<$length && $bytes[$offset]==="\xff") { $offset++; }
            if ($offset>=$length) { break; }
            $marker=ord($bytes[$offset++]);
            if (in_array($marker,[0xDA,0xD9],true)) { break; }
            if ($marker===0x01 || ($marker>=0xD0 && $marker<=0xD7)) { continue; }
            if ($offset+2>$length) { break; }
            $size=unpack('n',substr($bytes,$offset,2))[1];
            if ($size<2 || $offset+$size>$length) { break; }
            if ($marker===0xE1 && $size>=16 && substr($bytes,$offset+2,6)==="Exif\0\0") {
                $tiff=substr($bytes,$offset+8,$size-8); $endian=substr($tiff,0,2);
                if (!in_array($endian,['II','MM'],true)) { return 1; }
                $short=static fn(int $at)=>$at>=0 && $at+2<=strlen($tiff) ? unpack($endian==='II' ? 'v' : 'n',substr($tiff,$at,2))[1] : null;
                $long=static fn(int $at)=>$at>=0 && $at+4<=strlen($tiff) ? unpack($endian==='II' ? 'V' : 'N',substr($tiff,$at,4))[1] : null;
                if ($short(2)!==42) { return 1; }
                $ifd=$long(4); if ($ifd===null || $ifd<8 || $ifd+2>strlen($tiff)) { return 1; }
                $count=min($short($ifd),256);
                for ($i=0;$i<$count;$i++) {
                    $entry=$ifd+2+$i*12; if ($entry+12>strlen($tiff)) { break; }
                    if ($short($entry)===0x0112 && $short($entry+2)===3 && $long($entry+4)===1) {
                        $value=$short($entry+8); return $value>=1 && $value<=8 ? $value : 1;
                    }
                }
                return 1;
            }
            $offset+=$size;
        }
        return 1;
    }
}
