#!/usr/bin/env python3
"""Isolated copy-deployment, HTTP contract, privacy and concurrency tests. No dependencies."""
import concurrent.futures, http.cookiejar, json, os, pathlib, shutil, socket, subprocess, tempfile, time, urllib.request, urllib.error, urllib.parse
from html.parser import HTMLParser
from storage_helpers import data_directory,disk_state
ROOT=pathlib.Path(__file__).resolve().parents[1]
PHP=os.environ.get('PHP_BIN','php')
checks=0

def check(condition,label):
 global checks
 if not condition: raise AssertionError(label)
 checks+=1

class Client:
 def __init__(self,base):
  self.base=base; self.csrf=''; self.jar=http.cookiejar.CookieJar(); self.opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
  self.get('session')
 def request(self,path,data=None,headers=None):
  req=urllib.request.Request(self.base+path,data=data,headers=headers or {})
  try:
   with self.opener.open(req,timeout=30) as response: return response.status,response.read(),response.headers
  except urllib.error.HTTPError as error: return error.code,error.read(),error.headers
 def get(self,action):
  code,body,headers=self.request('api/index.php?action='+action)
  data=json.loads(body); self.csrf=data.get('csrf',self.csrf); return code,data
 def post(self,action,payload=None,expected=200,token=None):
  code,body,headers=self.request('api/index.php?action='+action,json.dumps(payload or {}).encode(),{'Content-Type':'application/json','X-CSRF-Token':self.csrf if token is None else token})
  try: data=json.loads(body)
  except Exception: raise AssertionError((code,body.decode(errors='replace')[:1000]))
  self.csrf=data.get('csrf',self.csrf)
  check(code==expected,f'{action}: expected {expected}, got {code}: {data}')
  check(data['ok']==(expected<400),f'{action} envelope')
  return data.get('data',data.get('error'))

def scenario(base):
 owner=Client(base); guest=Client(base)
 code,body,headers=guest.request('anleitung.php')
 check(code==200 and b'<html lang="de">' in body,'Public guide is available under root and subdirectory without login')
 check('Set-Cookie' not in headers and b'<form' not in body,'Public guide requires no session or account form')
 check(guest.request('index.php')[1].count(b'/anleitung.php')==1,'App links public guide before setup')
 guest.post('saveList',{},401)
 for invalid in ['abcdef!', 'abcdefg', 'äöüßéa!']:
  owner.post('setup',{'name':'Antonia','username':'antonia','password':invalid,'siteName':'MyWish Test','registration':'open'},422)
 owner.post('setup',{'name':'Antonia','username':'antonia','password':' Abcdefgh ','siteName':'MyWish Test','registration':'open'},201)
 owner.post('setup',{'name':'Intruder'},409)
 owner.post('saveList',{},403,token='wrong')
 owner.post('saveList',{'name':'','occasion':'Geburtstag'},422)
 owner.post('saveList',{'name':'Bad date','occasion':'Geburtstag','eventDate':'2026-02-30'},422)
 a=owner.post('saveList',{'name':'Geburtstag & <script>alert(1)</script>','occasion':'Geburtstag','eventDate':'2026-12-12','description':'Alles, was Freude macht.'},201)['id']
 b=owner.post('saveList',{'name':'Weihnachten','occasion':'Weihnachten'},201)['id']
 wish=owner.post('saveWish',{'listId':a,'title':'Buch <img src=x onerror=alert(1)>','price':'39,99','quantity':1},201)['id']
 multi=owner.post('saveWish',{'listId':a,'title':'Drei Tassen','quantity':3,'price':'0'},201)['id']
 owner.post('saveWish',{'listId':a,'title':'bad','price':'-1'},422)
 owner.post('saveWish',{'listId':a,'title':'bad','productUrl':'file:///etc/passwd'},422)
 linked=owner.post('saveWish',{'listId':a,'title':'Produkt mit Link','productUrl':'https://shop.example/check?sku=123'},201)['id']
 message=owner.post('saveWish',{'listId':a,'title':'Doppelt','productUrl':'https://shop.example/check?utm_source=mail&sku=123#details'},409)
 check('bereits in dieser Liste' in message['message'],'API explains duplicate product link')
 owner.post('saveWish',{'id':linked,'listId':a,'title':'Bearbeitet','productUrl':'https://shop.example/check?sku=123'})
 owner.post('saveWish',{'id':wish,'listId':a,'title':'Anderer Wunsch','productUrl':'https://shop.example/check?sku=123'},409)
 fields={'action':'saveWish','csrf':owner.csrf,'listId':a,'title':'Eingabe bleibt erhalten','productUrl':'https://shop.example/check?sku=123'}
 code,body,_=owner.request('index.php?page=wish&listId='+a,urllib.parse.urlencode(fields).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==409 and b'bereits in dieser Liste' in body and b'value="Eingabe bleibt erhalten"' in body,'Native form explains duplicate and preserves input')
 owner.post('deleteWish',{'id':linked,'confirm':'yes'})
 owner.post('reserve',{'id':wish},403)
 for bad in ['http://127.0.0.1','http://169.254.169.254','file:///etc/passwd','http://10.1.1.1']:
  owner.post('import',{'productUrl':bad},422)
 code,activity_guest,_=guest.request('index.php?page=activity')
 check(code==200 and b'Anmelden' in activity_guest and b'activity-entry' not in activity_guest,'Anonymous activity link requires login and exposes no feed')
 code,body,headers=guest.request('index.php?page=list&id='+a)
 check(code==200 and b'Anmelden' in body and b'Buch &lt;' not in body,'Guest cannot view lists')
 check(b'myWish - Geburtstag' not in body,'Private list name is not exposed in the login title')
 code,public_before,headers=guest.request('index.php?page=share&id='+a)
 check(code==200 and b'Buch &lt;img' in public_before and b'Weihnachten' not in public_before,'Public link shows exactly the chosen list and escapes stored content')
 expected_title=b'<title>myWish - Geburtstag &amp; &lt;script&gt;alert(1)&lt;/script&gt; von Antonia</title>'
 check(expected_title in public_before,'Shared list title includes escaped list name and owner')
 check(headers['X-Robots-Tag']=='noindex, nofollow' and 'no-store' in headers['Cache-Control'],'Public view avoids search indexing and shared caches')
 check(b'reservation-form' not in public_before and b'available' not in public_before and b'reservedByMe' not in public_before and b'Wunsch bearbeiten' not in public_before,'Public view has no mutations or reservation state')
 check(('page=login&amp;returnList='+a).encode() in public_before,'Public reserve links lead to login with a scoped return target')
 for bad in ['', 'not-an-id', 'f'*32, ['array']]:
  query=urllib.parse.urlencode({'page':'share','id':bad},doseq=True)
  check(guest.request('index.php?'+query)[0]==404,'Missing and invalid shared lists return 404')
 check(guest.get('state')[0]==401,'Sharing does not unlock the full snapshot')
 guest.post('reserve',{'id':wish},401)
 code,body,headers=owner.request('index.php?page=list&id='+a)
 check(code==200 and b'&lt;script&gt;' in body and b'<script>alert' not in body,'Stored XSS escaped')
 check(expected_title in body,'Authenticated list has the same dynamic browser title')
 check('frame-ancestors' in headers['Content-Security-Policy'],'CSP present')
 for invalid in ['abcdef!', 'abcdefg', 'äöüßéa!']:
  guest.post('register',{'name':'Invalid','username':'invalid','password':invalid},422)
 users=[]
 for i in range(10):
  u=Client(base); u.post('register',{'name':'Schenkender '+str(i),'username':'giver'+str(i),'password':'abcdefgh'},201); users.append(u)
 # Import form exercised against deterministic Amazon HTML, never a live shop.
 class Inputs(HTMLParser):
  def __init__(self,html): super().__init__(); self.values={}; self.feed(html)
  def handle_starttag(self,tag,attrs):
   attrs=dict(attrs)
   if tag=='input' and 'name' in attrs:self.values[attrs['name']]=attrs.get('value','')
 def import_form(product,**values):
  payload={'action':'import','csrf':owner.csrf,'listId':a,'id':'','productUrl':product,**values}
  code,body,_=owner.request('import-test.php?page=wish&listId='+a,urllib.parse.urlencode(payload).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
  check(code==200,'Import form HTTP status')
  return body.decode(),Inputs(body.decode()).values
 html,form=import_form('https://www.amazon.de/Orzly-Lenkrader-Kompatibel-Joy-Geschenkbox/dp/B0FLM3M1JJ/')
 check(form['title']=='Orzly Lenkräder – kompatibel mit Joy-Con, Geschenkbox' and form['price']=='19.99','Amazon fields populate the actual form')
 check(form['useImportedImage']=='yes' and 'Vorschau geladen' in html,'Actual form offers checked image preview')
 html,form=import_form('https://www.amazon.de/dp/B0FLM3M1JJ',title='Mein eigener Titel',price='0',quantity='2')
 check(form['title']=='Mein eigener Titel' and form['price']=='0' and form['quantity']=='2','Form preserves manual overrides')
 # Google search remains an explicit external link; chosen images are fetched safely by PHP.
 check('google-image-search' not in html,'Search hint hidden when an imported image exists')
 payload={'action':'importImage','csrf':owner.csrf,'listId':a,'id':'','productUrl':'https://www.amazon.de/dp/B0FLM3M1JJ','title':'Eigenes Bild','price':'0','imageUrl':'https://images.example/manual.png'}
 code,body,_=owner.request('import-test.php?page=wish&listId='+a,urllib.parse.urlencode(payload).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 chosen=Inputs(body.decode()).values
 check(code==200 and chosen['useImportedImage']=='yes' and chosen['title']=='Eigenes Bild' and chosen['price']=='0','Manual image address preserves wish fields')
 image_wish=owner.post('saveWish',{'listId':a,'title':chosen['title'],'price':chosen['price'],'productUrl':chosen['productUrl'],'useImportedImage':'yes'},201)['id']
 code,bytes,headers=owner.request('media.php?type=wishes&id='+image_wish)
 check(code==200 and bytes.startswith(b'\x89PNG') and headers['Content-Type']=='image/png','Chosen image is served locally after save')
 owner.post('deleteWish',{'id':image_wish,'confirm':'yes'})
 payload['imageUrl']='https://images.example/invalid.svg';payload['useImportedImage']='yes'
 code,body,_=owner.request('import-test.php?page=wish&listId='+a,urllib.parse.urlencode(payload).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==422 and 'useImportedImage' not in Inputs(body.decode()).values,'Unsafe image rejected without stale preview')
 owner.post('importImage',{'imageUrl':'http://127.0.0.1/private.png'},422)
 guest.post('importImage',{'imageUrl':'https://images.example/manual.png'},401)
 html,form=import_form('https://shop.example/product-large')
 check(form['title']=='Große Shopseite' and form.get('useImportedImage')=='yes','Page above 4 MB with broken first image and lazy fallback populates the actual form')
 recovered=owner.post('saveWish',{'listId':a,'title':form['title'],'productUrl':form['productUrl'],'useImportedImage':'yes'},201)['id']
 code,bytes,headers=owner.request('media.php?type=wishes&id='+recovered)
 check(code==200 and bytes.startswith(b'\x89PNG') and headers['Content-Type']=='image/png','Recovered image persists and is served locally')
 owner.post('deleteWish',{'id':recovered,'confirm':'yes'})
 html,form=import_form('https://www.amazon.de/SONOFF-SNZB-02LD-Temperatursensor/dp/B0FCG8N5NC?ref=test')
 check(form['title']=='SONOFF SNZB 02LD Temperatursensor' and form['price']=='','Unavailable Amazon page preserves title proposal without inventing a price')
 check(form.get('useImportedImage')=='yes' and 'Amazon-Artikelnummer' in html and 'Amazon liefert gerade keine auslesbaren Produktdaten' in html,'Direct ASIN image appears with partial-import and verification notice')
 check('m.media-amazon.com' not in html and 'google-image-search' not in html,'ASIN fallback uses local preview without browser hotlinking or missing-image hint')
 asin_wish=owner.post('saveWish',{'listId':a,'title':form['title'],'productUrl':form['productUrl'],'useImportedImage':'yes'},201)['id']
 code,bytes,headers=owner.request('media.php?type=wishes&id='+asin_wish)
 check(code==200 and bytes.startswith(b'\x89PNG') and headers['Content-Type']=='image/png','ASIN image survives explicit save and is served locally')
 check(owner.get('state')[1]['data']['wishes'][-1]['productUrl']=='https://www.amazon.de/dp/B0FCG8N5NC','ASIN fallback preserves canonical product link')
 owner.post('deleteWish',{'id':asin_wish,'confirm':'yes'})
 html,form=import_form('https://www.amazon.de/Cuisinart-Farb-Touchscreen-Toaster/dp/B0G1586BZG/?th=1')
 check('Platzhalter (1 × 1 Pixel)' in html and 'useImportedImage' not in form,'Reported toaster shows actual placeholder reason instead of a successful or stale image preview')
 check('google-image-search' not in html and form['title']=='Cuisinart Farb Touchscreen Toaster','Placeholder result retains title proposal without Google search')
 html,form=import_form('https://www.amazon.de/Manuell-speichern/dp/B000000503/')
 check('Amazon liefert gerade keine auslesbaren Produktdaten' in html and 'Vorschau geladen' not in html,'503 fallback is not claimed as a successful import')
 check('useImportedImage' not in form and form['title']=='Manuell speichern','Failed import never reuses old image')
 fallback_wish=owner.post('saveWish',{'listId':a,'title':form['title'],'productUrl':form['productUrl']},201)['id']
 check(owner.get('state')[1]['data']['wishes'][-1]['productUrl']=='https://www.amazon.de/dp/B000000503','Failed import remains manually saveable')
 owner.post('deleteWish',{'id':fallback_wish,'confirm':'yes'})
 code,state=users[0].get('state'); check(len(state['data']['lists'])==2,'All lists visible to signed-in user')
 users[0].post('saveList',{'id':a,'name':'Hacked','occasion':'Anderes'},403)
 users[0].post('saveWish',{'id':wish,'listId':a,'title':'Hacked'},403)
 users[0].post('deleteList',{'id':a,'confirm':'yes'},403)
 users[0].post('unreserve',{'id':wish},403)
 # Independent sessions ensure PHP session locking cannot serialize these requests.
 def reserve(u,w):
  code,body,_=u.request('api/index.php?action=reserve',json.dumps({'id':w}).encode(),{'Content-Type':'application/json','X-CSRF-Token':u.csrf})
  check(json.loads(body)['ok']==(code==200),'Concurrent envelope'); return code
 with concurrent.futures.ThreadPoolExecutor(max_workers=10) as pool: statuses=list(pool.map(lambda u:reserve(u,wish),users))
 check(statuses.count(200)==1 and statuses.count(409)==9,'Exactly one winner among 10 requests: '+str(statuses))
 winner=users[statuses.index(200)]; winner.post('reserve',{'id':wish},409)
 check(guest.request('index.php?page=share&id='+a)[1]==public_before,'Anonymous view stays byte-identical after reserving: no surprise leaked')
 before=owner.get('state')[1]['data']
 check(all('available' not in w and 'reservedByMe' not in w for w in before['wishes']),'Owner API has no reservation fields')
 check('reservations' not in before and 'passwordHash' not in json.dumps(before),'No private table or hash exposure')
 winner.post('saveReservationPrice',{'id':wish,'purchasePrice':'12,34'},403,token='wrong')
 guest.post('saveReservationPrice',{'id':wish,'purchasePrice':'12,34'},401)
 owner.post('saveReservationPrice',{'id':wish,'purchasePrice':'12,34'},403)
 other_giver=next(u for u in users if u is not winner)
 other_giver.post('saveReservationPrice',{'id':wish,'purchasePrice':'12,34'},403)
 winner.post('saveReservationPrice',{'id':wish,'purchasePrice':'12,345'},422)
 winner.post('saveReservationPrice',{'id':wish,'purchasePrice':'12,34'})
 own_state=winner.get('state')[1]['data']
 check(own_state['reservationSummary'][0]['totalCents']==1234,'Own API exposes precise private budget')
 check(owner.get('state')[1]['data']==before and guest.request('index.php?page=share&id='+a)[1]==public_before,'Purchase amount changes neither owner nor public view')
 check('purchasePriceCents' not in json.dumps(other_giver.get('state')[1]['data']),'Purchase amount hidden from other givers')
 check(next(w for w in own_state['wishes'] if w['id']==wish)['reservationCategory']=='Sonstiges','New reservation defaults to Sonstiges')
 winner.post('saveReservationCategory',{'id':wish,'category':'Ostern'},403,token='wrong')
 guest.post('saveReservationCategory',{'id':wish,'category':'Ostern'},401)
 owner.post('saveReservationCategory',{'id':wish,'category':'Ostern'},403)
 other_giver.post('saveReservationCategory',{'id':wish,'category':'Ostern'},403)
 winner.post('saveReservationCategory',{'id':wish,'category':'Invalid'},422)
 winner.post('saveReservationCategory',{'id':wish,'category':'Weihnachten'})
 category_state=winner.get('state')[1]['data']
 check(category_state['reservationSummary'][0]['categories']['Weihnachten']['totalCents']==1234,'API budget uses the selected category')
 check(owner.get('state')[1]['data']==before and guest.request('index.php?page=share&id='+a)[1]==public_before,'Category changes leak nothing to recipient or public view')
 check('reservationCategory' not in json.dumps(other_giver.get('state')[1]['data']),'Category hidden from other givers')
 code,html,_=winner.request('index.php?page=reservations',urllib.parse.urlencode({'action':'saveReservationCategory','id':wish,'category':'Nikolaus','csrf':winner.csrf}).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==200 and b'>Nikolaus</h3>' in html and b'>Weihnachten</h3>' not in html,'Native form saves category and moves subtotal')
 check(next(w for w in winner.get('state')[1]['data']['wishes'] if w['id']==wish)['reservationCategory']=='Nikolaus','Native Nikolaus category survives redirect')
 check(b'<section class="reservation-category" data-category="Nikolaus"' in html,'Native reservation page groups the wish under Nikolaus')
 check(b'class="reservation-budget"' not in html and b'class="reservation-category-heading"' in html and b'12,34' in html and b'1 reserviert' in html and b'0 gekauft' in html,'Reservation page places metrics in category headings without an overview above')
 code,html,_=winner.request('index.php?page=reservations',urllib.parse.urlencode({'action':'saveReservationPrice','id':wish,'purchasePrice':'0','csrf':winner.csrf}).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==200 and b'0,00' in html and winner.get('state')[1]['data']['reservationSummary'][0]['totalCents']==0,'Native form saves free purchase and returns updated budget')
 winner.post('saveReservationPrice',{'id':wish,'purchasePrice':''})
 check(winner.get('state')[1]['data']['reservationSummary'][0]['totalCents']==next(w['priceCents'] for w in before['wishes'] if w['id']==wish),'Clearing purchase amount restores wish estimate')
 winner.post('setReservationPurchased',{'id':wish,'purchased':True},403,token='wrong')
 guest.post('setReservationPurchased',{'id':wish,'purchased':True},401)
 other_giver.post('setReservationPurchased',{'id':wish,'purchased':True},403)
 owner.post('setReservationPurchased',{'id':wish,'purchased':True},403)
 winner.post('setReservationPurchased',{'id':wish,'purchased':'true'},422)
 winner.post('setReservationPurchased',{'id':wish,'purchased':True})
 check(next(w for w in winner.get('state')[1]['data']['wishes'] if w['id']==wish)['isPurchased'] is True,'Own purchase check is persisted')
 check(owner.get('state')[1]['data']==before and guest.request('index.php?page=share&id='+a)[1]==public_before,'Purchase check leaks nothing to owner or public')
 check('isPurchased' not in json.dumps(other_giver.get('state')[1]['data']),'Other givers cannot read purchase check')
 code,html,_=winner.request('index.php?page=reservations',urllib.parse.urlencode({'action':'setReservationPurchased','id':wish,'csrf':winner.csrf}).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==200 and next(w for w in winner.get('state')[1]['data']['wishes'] if w['id']==wish)['isPurchased'] is False,'Native unchecked form removes purchase check')
 winner.post('saveReservationDetails',{'id':wish,'category':'Ostern','purchasePrice':'19,99','purchased':True},403,token='wrong')
 guest.post('saveReservationDetails',{'id':wish},401)
 owner.post('saveReservationDetails',{'id':wish},403)
 other_giver.post('saveReservationDetails',{'id':wish},403)
 winner.post('saveReservationDetails',{'id':wish,'category':'Weihnachten','purchasePrice':'19,99','purchased':True})
 saved=next(w for w in winner.get('state')[1]['data']['wishes'] if w['id']==wish)
 check(saved['reservationCategory']=='Weihnachten' and saved['purchasePriceCents']==1999 and saved['isPurchased'] is True,'Combined API save persists all three fields')
 payload={'action':'saveReservationDetails','id':wish,'category':'Ostern','purchasePrice':'bad','purchased':'yes','csrf':winner.csrf}
 code,html,_=winner.request('index.php?page=reservations',urllib.parse.urlencode(payload).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==422 and b'value="bad"' in html and b'value="Ostern" selected' in html,'Invalid combined form preserves entered price and category')
 check(next(w for w in winner.get('state')[1]['data']['wishes'] if w['id']==wish)==saved,'Invalid combined form never partially updates reservation')
 payload['purchasePrice']='0';payload.pop('purchased')
 code,html,_=winner.request('index.php?page=reservations',urllib.parse.urlencode(payload).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 saved=next(w for w in winner.get('state')[1]['data']['wishes'] if w['id']==wish)
 check(code==200 and saved['reservationCategory']=='Ostern' and saved['purchasePriceCents']==0 and saved['isPurchased'] is False,'Native combined form applies zero price and unchecked status')
 check(owner.get('state')[1]['data']==before and guest.request('index.php?page=share&id='+a)[1]==public_before,'Combined save does not expose private data')
 with concurrent.futures.ThreadPoolExecutor(max_workers=10) as pool: statuses=list(pool.map(lambda u:reserve(u,multi),users))
 check(statuses.count(200)==3 and statuses.count(409)==7,'Quantity three has exactly three winners')
 heavy=owner.get('state')[1]['data']
 expected=json.loads(json.dumps(before));next(l for l in expected['lists'] if l['id']==a)['hasManyReservations']=True
 check(heavy==expected,'Owner sees only the coarse threshold boolean when more than half is reserved')
 for viewer,path in [(owner,'index.php?page=list&id='+a),(winner,'index.php?page=list&id='+a),(guest,'index.php?page=share&id='+a)]:
  code,html,_=viewer.request(path)
  notice='Achtung, auf dieser Liste ist schon viel reserviert, überleg mal ob dir noch weitere Wünsche einfallen.' if viewer is owner else 'Achtung, auf dieser Liste ist schon viel reserviert.'
  check(code==200 and html.count(notice.encode())==1 and ('weitere Wünsche'.encode() in html)==(viewer is owner),'Only owner receives the invitation to add more wishes')
 winner.post('unreserve',{'id':wish}); check(owner.get('state')[1]['data']==expected,'Notice remains while three out of four units are reserved')
 users[0].post('reserve',{'id':wish}); users[0].post('unreserve',{'id':wish})
 owner.post('deleteWish',{'id':multi},422)
 owner.post('deleteWish',{'id':multi,'confirm':'yes'})
 for u in users:
  data=u.get('state')[1]['data']; check(all(w['id']!=multi for w in data['wishes']),'Deleted wish disappears')
 # Private deletion notices survive separately from articles, budgets and public history.
 notice_list=owner.post('saveList',{'name':'Liste <script>notice</script>','occasion':'Anderes'},201)['id']
 notice_title='Wunsch <img src=x onerror=alert(1)>'
 notice_wish=owner.post('saveWish',{'listId':notice_list,'title':notice_title,'quantity':'2','price':'10'},201)['id']
 second_notice_wish=owner.post('saveWish',{'listId':notice_list,'title':'Zweiter gelöschter Wunsch'},201)['id']
 owner.post('saveWish',{'listId':notice_list,'title':'Nicht reserviert'},201)
 users[0].post('reserve',{'id':notice_wish});users[1].post('reserve',{'id':notice_wish})
 users[0].post('reserve',{'id':second_notice_wish})
 users[0].post('saveReservationDetails',{'id':notice_wish,'category':'Ostern','purchasePrice':'7,50','purchased':True})
 check(b'1 ohne Preis, noch nicht eingerechnet.' in users[0].request('index.php?page=reservations')[1],'Category heading explains missing prices rather than treating them as free')
 budget_before=users[0].get('state')[1]['data']['reservationSummary'][0]['totalCents']
 owner.post('deleteWish',{'id':notice_wish,'confirm':'yes'})
 notice_data=users[0].get('state')[1]['data']
 notice=next(n for n in notice_data['reservationNotices'] if n['wishTitle']==notice_title)
 check(notice_data['reservationSummary'][0]['totalCents']==budget_before-750,'Deleted purchased wish no longer contributes to budget')
 check(notice['ownerName']=='Antonia' and notice['listTitle']=='Liste <script>notice</script>','Private notice contains deletion context')
 check(notice['id'] not in json.dumps(owner.get('state')[1]['data']) and notice['id'] not in json.dumps(users[2].get('state')[1]['data']),'Owner and uninvolved people cannot see private notices')
 check(b'class="notice reservation-notice deletion-notice"' not in guest.request('index.php?page=share&id='+notice_list)[1],'Public list never shows private warnings')
 guest.post('dismissReservationNotice',{'id':notice['id']},401)
 owner.post('dismissReservationNotice',{'id':notice['id']},404)
 users[1].post('dismissReservationNotice',{'id':notice['id'],'userId':notice_data['user']['id']},404)
 users[0].post('dismissReservationNotice',{'id':notice['id']},403,token='wrong')
 check(users[0].request('api/index.php?action=dismissReservationNotice&id='+notice['id'])[0]==405,'Acknowledgment requires POST')
 code,notice_html,_=users[0].request('index.php?page=reservations')
 check(code==200 and b'Wunsch &lt;img' in notice_html and b'Liste &lt;script&gt;notice&lt;/script&gt;' in notice_html and b'<img src=x' not in notice_html,'Reservation warning escapes deleted titles')
 other_notice=next(n for n in users[1].get('state')[1]['data']['reservationNotices'] if n['wishTitle']==notice_title)
 users[0].post('logout',{});users[0].post('login',{'username':'giver0','password':'abcdefgh'})
 check(any(n['id']==notice['id'] for n in users[0].get('state')[1]['data']['reservationNotices']),'Warning survives logout and new login')
 payload={'action':'dismissReservationNotice','id':notice['id'],'csrf':users[0].csrf}
 code,notice_html,_=users[0].request('index.php?page=reservations',urllib.parse.urlencode(payload).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==200 and b'Hinweis best' in notice_html and notice['id'].encode() not in notice_html,'Native acknowledgment returns to reservations and removes only chosen warning')
 check(any(n['id']==other_notice['id'] for n in users[1].get('state')[1]['data']['reservationNotices']),'Other recipient retains independent warning')
 owner.post('deleteList',{'id':notice_list,'confirm':'yes'})
 check(any(n['wishTitle']=='Zweiter gelöschter Wunsch' for n in users[0].get('state')[1]['data']['reservationNotices']),'Deleting an entire list also notifies reserving people')
 check(all(n['wishTitle']!='Nicht reserviert' for n in users[0].get('state')[1]['data']['reservationNotices']),'Unreserved deletions produce no warning')
 private=data_directory(doc/urllib.parse.urlparse(base).path.strip('/')/'storage')
 manifest=json.loads((private/'manifest.json').read_text())
 code,body,_=guest.request('storage/layout.php');check(code==404 and str(private).encode() not in body,'Protected locator does not expose the private data path')
 for path in ['storage/manifest.json','storage/records/'+manifest['collections']['users'],'../'+private.name+'/manifest.json']:
  code,body,headers=guest.request(path);safe_fallback=code==200 and headers.get('Content-Type','').startswith('text/html') and body.startswith(b'<!doctype html>');check((code in [400,403,404] or safe_fallback) and b'passwordHash' not in body and b'"collections"' not in body,'Plain JSON has no public route')
 code,body,_=guest.request('storage/state.php'); check(code==404 and b'passwordHash' not in body and b'Antonia' not in body,'Guarded storage not downloadable')
 code,body,_=guest.request('api/index.php?action=reserve&id='+wish); check(code==405,'No mutating GET')
 code,body,_=owner.request('api/index.php?action=saveWish',b'{oops',{'Content-Type':'application/json','X-CSRF-Token':owner.csrf}); check(code==400 and not json.loads(body)['ok'],'Malformed JSON')
 code,body,_=guest.request('media.php?type=wishes&id='+wish); check(code==401,'Media requires login')
 # Multipart signatures are authoritative, not filenames or browser MIME headers.
 def upload(content, filename, mime, expected, extra=None):
  boundary='mywish-boundary-123456'
  fields={'action':'saveWish','listId':a,'title':'Bildtest','csrf':owner.csrf,**(extra or {})}
  body=b''
  for key,value in fields.items():
   body+=f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode()
  body+=f'--{boundary}\r\nContent-Disposition: form-data; name="image"; filename="{filename}"\r\nContent-Type: {mime}\r\n\r\n'.encode()+content+f'\r\n--{boundary}--\r\n'.encode()
  code,result,_=owner.request('api/index.php',body,{'Content-Type':'multipart/form-data; boundary='+boundary})
  check(code==expected,f'Upload signature: {code} {result[:200]}')
  return json.loads(result)
 upload(b'<?php echo "hack";','image.png','image/png',422)
 upload(b'<svg onload="alert(1)"></svg>','image.png','image/png',422)
 import base64
 image=upload(base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWNgYGAAAAAEAAGjChXjAAAAAElFTkSuQmCC'),'image.png','application/octet-stream',201)['data']['id']
 code,body,headers=guest.request('media.php?type=wishes&id='+image+'&share='+a)
 check(code==200 and headers['Content-Type']=='image/png','Shared wish image is readable without login')
 check(guest.request('media.php?type=wishes&id='+image+'&share='+b)[0]==404,'Other list IDs do not unlock an image')
 check(guest.request('media.php?type=preview&share='+a)[0]==401,'Public link never unlocks session previews')
 upload(base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWNgYGAAAAAEAAGjChXjAAAAAElFTkSuQmCC'),'cover.png','image/png',200,{'action':'saveList','id':b,'name':'Weihnachten','occasion':'Weihnachten'})
 check(guest.request('media.php?type=lists&id='+b+'&share='+b)[0]==200,'Shared list cover is readable without login')
 check(guest.request('media.php?type=lists&id='+b+'&share='+a)[0]==404,'Public cover access is scoped to its list')
 import struct,zlib
 def png_chunk(kind,data): return struct.pack('>I',len(data))+kind+data+struct.pack('>I',zlib.crc32(kind+data)&0xffffffff)
 screenshot=b'\x89PNG\r\n\x1a\n'+png_chunk(b'IHDR',struct.pack('>IIBBBBB',1080,2400,8,2,0,0,0))+png_chunk(b'IDAT',zlib.compress((b'\0'+b'\x80\x40\xff'*1080)*2400))+png_chunk(b'IEND',b'')
 screenshot+=b'x'*(8*1024*1024-len(screenshot))
 screenshot_id=upload(screenshot,'Handy-Screenshot.png','image/png',201)['data']['id']
 _,resized,_=owner.request('media.php?type=wishes&id='+screenshot_id)
 check(struct.unpack('>II',resized[16:24])==(540,1200) and len(resized)<2097152,'Real 8 MB multipart upload is stored as a small preview')
 upload(screenshot+b'x','zu-gross.png','image/png',422)
 owner.post('deleteWish',{'id':screenshot_id,'confirm':'yes'})
 code,body,headers=users[0].request('media.php?type=wishes&id='+image)
 check(code==200 and headers['Content-Type']=='image/png' and body.startswith(b'\x89PNG'),'Authorized fixed MIME media')
 owner.post('saveWish',{'id':image,'listId':a,'title':'Unchanged image','_image':{'tmp_name':'/etc/passwd','error':0,'size':100}})

 owner.post('account',{'name':'Antonia Neu','currentPassword':'wrong'},403)
 other=Client(base); other.post('login',{'username':'antonia','password':' Abcdefgh '})
 for invalid in ['abcdef!', 'abcdefg', 'äöüßéa!']:
  owner.post('account',{'name':'Antonia Neu','currentPassword':' Abcdefgh ','newPassword':invalid},422)
 check(other.get('state')[0]==200,'Rejected password changes preserve active sessions')
 owner.post('account',{'name':'Antonia Neu','currentPassword':' Abcdefgh ','newPassword':''})
 other.post('login',{'username':'antonia','password':' Abcdefgh '})
 owner.post('account',{'name':'Antonia Neu','currentPassword':' Abcdefgh ','newPassword':'Changed1'})
 check(other.get('state')[0]==401,'Password change invalidates other sessions')
 returning=Client(base)
 returning.request('index.php?page=login&returnList='+a)
 failed={'action':'login','csrf':returning.csrf,'username':'giver0','password':'wrong','returnList':a}
 check(returning.request('index.php?page=login',urllib.parse.urlencode(failed).encode(),{'Content-Type':'application/x-www-form-urlencoded'})[0]==401,'Failed password login retains the login page')
 failed['password']='abcdefgh'
 code,body,_=returning.request('index.php?page=login',urllib.parse.urlencode(failed).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==200 and b'Buch &lt;img' in body and b'reservation-form' in body,'Successful form login returns to the shared list')
 registered=Client(base)
 code,body,_=registered.request('index.php?page=register&returnList='+a,urllib.parse.urlencode({'action':'register','csrf':registered.csrf,'returnList':a,'name':'Neuer Gast','username':'shared-new','password':'abcdefgh'}).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==200 and b'Buch &lt;img' in body,'New registrations also return to the shared list')
 # Persistent login across a browser restart and simulated days of inactivity.
 persistent=Client(base);persistent.post('login',{'username':'giver1','password':'abcdefgh'})
 cookie=next(c for c in persistent.jar if c.name.startswith('mywish_'))
 check(not cookie.discard and 14*86400-5<=cookie.expires-time.time()<=14*86400,'Login cookie persists for 14 days')
 check(cookie.path==urllib.parse.urlparse(base).path and cookie.has_nonstandard_attr('HttpOnly') and cookie.get_nonstandard_attr('SameSite')=='Lax','Cookie path, HttpOnly and SameSite remain protected')
 jar_path=doc/'browser-restart.cookies';saved=http.cookiejar.LWPCookieJar(str(jar_path))
 for entry in persistent.jar:saved.set_cookie(entry)
 saved.save(ignore_discard=False,ignore_expires=False)
 reopened=Client(base);reopened.jar=http.cookiejar.LWPCookieJar(str(jar_path));reopened.jar.load(ignore_discard=False,ignore_expires=False)
 reopened.opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(reopened.jar))
 check(reopened.get('state')[0]==200,'Restarted browser keeps the authenticated session')
 install=doc/urllib.parse.urlparse(base).path.strip('/')
 session_dir=install/'storage/sessions';session_file=session_dir/('session-'+cookie.value+'.php')
 code,body,_=guest.request('storage/sessions/'+session_file.name)
 check(code==404 and b'csrf' not in body and b'userId' not in body,'Session file guard blocks direct web access')
 def age_session(seconds):
  script="require $argv[1].'/src/Store.php';require $argv[1].'/src/SessionStore.php';$h=new MyWish\\SessionStore($argv[2]);session_set_save_handler($h,true);session_id($argv[3]);session_start();$_SESSION['seen']=time()-(int)$argv[4];session_write_close();touch($argv[2].'/session-'.$argv[3].'.php',time()-(int)$argv[4]);"
  subprocess.run([PHP,'-r',script,str(install),str(session_dir),cookie.value,str(seconds)],check=True,capture_output=True)
 age_session(13*86400)
 check(reopened.get('state')[0]==200,'13 inactive days do not require a new login')
 check(session_file.stat().st_mtime>=time.time()-3,'Using the app renews the server-side session lifetime')
 age_session(14*86400)
 check(reopened.get('state')[0]==401,'14 inactive days require a new login')
 persistent.get('session');persistent.post('login',{'username':'giver1','password':'abcdefgh'})
 old_cookie=next(c for c in persistent.jar if c.name.startswith('mywish_'))
 persistent.post('logout',{})
 check(persistent.get('state')[0]==401,'Logout invalidates a persistent session immediately')
 replay=Client(base);replay.jar.clear();replay.jar.set_cookie(old_cookie)
 check(replay.get('state')[0]==401,'Replaying the old login cookie cannot undo logout')
 # Login rate limiting; repeated wrong attempts share an IP as in production.
 for i in range(10): guest.post('login',{'username':'missing','password':'wrong'},401)
 guest.post('login',{'username':'missing','password':'wrong'},429)
 # Public owner-controlled received state and reversible hiding of reservations.
 received_list=owner.post('saveList',{'name':'Erhalten <script>Liste</script>','occasion':'Anderes'},201)['id']
 received_wish=upload(base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWNgYGAAAAAEAAGjChXjAAAAAElFTkSuQmCC'),'received.png','image/png',201,{'listId':received_list,'title':'Geschenk <img src=x>','price':'10'})['data']['id']
 remaining=owner.post('saveWish',{'listId':received_list,'title':'Noch offen'},201)['id']
 users[0].post('reserve',{'id':received_wish})
 users[0].post('saveReservationDetails',{'id':received_wish,'category':'Nikolaus','purchasePrice':'5','purchased':True})
 totals_before=sum(p['totalCents'] for p in users[0].get('state')[1]['data']['reservationSummary'])
 guest.post('setWishReceived',{'id':received_wish,'received':True},401)
 users[0].post('setWishReceived',{'id':received_wish,'received':True},403)
 owner.post('setWishReceived',{'id':received_wish,'received':True},403,token='wrong')
 owner.post('setWishReceived',{'id':received_wish,'received':'true'},422)
 check(owner.request('api/index.php?action=setWishReceived&id='+received_wish)[0]==405,'Received status requires POST')
 payload={'action':'setWishReceived','id':received_wish,'received':'yes','csrf':owner.csrf}
 code,html,_=owner.request('index.php?page=list&id='+received_list,urllib.parse.urlencode(payload).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==200 and b'Wunsch als erhalten markiert.' in html and b'<details class="received-wishes panel">' in html,'Owner native form marks received and initially collapses the completed section')
 for viewer,path in [(owner,'index.php?page=list&id='+received_list),(users[0],'index.php?page=list&id='+received_list),(guest,'index.php?page=share&id='+received_list)]:
  code,html,_=viewer.request(path)
  open_html,archive=html.split(b'<details class="received-wishes panel">',1)
  check(code==200 and received_wish.encode() not in open_html and received_wish.encode() in archive and remaining.encode() in open_html,'All viewers see received wishes separately below open wishes')
  check(b'Geschenk &lt;img src=x&gt;' in archive and b'<img src=x>' not in html,'Received titles remain escaped')
  if viewer is not owner: check(b'received-control' not in archive and b'reservation-form' not in archive and 'Für mich reservieren'.encode() not in archive,'Other viewers cannot mark or reserve received wishes')
  check(b'Achtung, auf dieser Liste ist schon viel reserviert' not in html,'Received wishes do not affect the threshold warning')
 own=users[0].get('state')[1]['data'];archived=next(w for w in own['wishes'] if w['id']==received_wish)
 check(archived['isReceived'] is True and 'reservedByMe' not in archived and 'purchasePriceCents' not in archived,'Received state is public while archived reservation data stays out of the active projection')
 check(sum(p['totalCents'] for p in own['reservationSummary'])==totals_before-500,'Received wish disappears from planned totals')
 check(received_wish.encode() not in users[0].request('index.php?page=reservations')[1],'Received wish is absent from My Reservations HTML')
 code,archive_html,_=users[0].request('index.php?page=reservations&showReceived=1')
 check(code==200 and received_wish.encode() in archive_html and b'Bereits erhalten' in archive_html and b'data-category="Nikolaus"' in archive_html,'Opt-in reservations HTML includes the archived wish in its own category')
 archived=next(w for w in users[0].get('state&includeReceivedReservations=1')[1]['data']['wishes'] if w['id']==received_wish)
 check(archived['reservedByMe'] is True and archived['purchasePriceCents']==500 and archived['reservationCategory']=='Nikolaus' and 'available' not in archived,'API opt-in returns only own archived reservation details without availability')
 check(users[0].get('state&includeReceivedReservations=1')[1]['data']['reservationSummary']==own['reservationSummary'],'Opt-in never changes active reservation amounts and counts')
 check('reservedByMe' not in next(w for w in users[0].get('state&includeReceivedReservations=true')[1]['data']['wishes'] if w['id']==received_wish),'Only explicit opt-in enables archived reservation data')
 check(guest.get('state&includeReceivedReservations=1')[0]==401,'Archived reservation opt-in requires authentication')
 users[0].post('reserve',{'id':received_wish},409)
 users[0].post('saveReservationDetails',{'id':received_wish,'category':'Ostern'},409)
 # Per-list privacy controls protect pages, API projections, history and media URLs.
 guest.post('setReceivedVisibility',{'id':received_list,'visible':False},401)
 users[0].post('setReceivedVisibility',{'id':received_list,'visible':False},403)
 owner.post('setReceivedVisibility',{'id':received_list,'visible':False},403,token='wrong')
 owner.post('setReceivedVisibility',{'id':received_list,'visible':'nope'},422)
 check(owner.request('api/index.php?action=setReceivedVisibility&id='+received_list)[0]==405,'Archive visibility requires POST')
 payload={'action':'setReceivedVisibility','id':received_list,'csrf':owner.csrf}
 code,private_html,_=owner.request('index.php?page=list&id='+received_list,urllib.parse.urlencode(payload).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==200 and received_wish.encode() in private_html and 'nur für dich sichtbar'.encode() in private_html,'Unchecked native checkbox saves owner-only visibility and retains owner archive')
 check(next(l for l in owner.get('state')[1]['data']['lists'] if l['id']==received_list)['receivedVisibleToAll'] is False,'Visibility setting persists in the owner projection')
 for viewer,path in [(users[0],'index.php?page=list&id='+received_list),(guest,'index.php?page=share&id='+received_list)]:
  code,private_html,_=viewer.request(path)
  check(code==200 and received_wish.encode() not in private_html and b'Geschenk &lt;img' not in private_html and b'class="received-wishes panel"' not in private_html and remaining.encode() in private_html,'Private completed wishes disappear from authenticated and shared HTML')
 other_state=users[0].get('state')[1]['data']
 check(all(w['id']!=received_wish for w in other_state['wishes']) and next(l for l in other_state['lists'] if l['id']==received_list)['wishCount']==1,'Other API clients receive neither archived contents nor their count')
 check(received_wish.encode() not in users[0].request('index.php?page=activity')[1],'Earlier activity links do not reveal hidden received wishes')
 code,private_history,_=users[0].request('index.php?page=reservations&showReceived=1')
 check(code==200 and received_wish.encode() in private_history and b'reservation=1' in private_history,'Own received reservation and scoped image URL remain visible in opted-in history despite owner-only archive')
 archived=next(w for w in users[0].get('state&includeReceivedReservations=1')[1]['data']['wishes'] if w['id']==received_wish)
 check(archived['reservedByMe'] is True and archived['purchasePriceCents']==500 and archived['reservationCategory']=='Nikolaus','Own private history includes the original reservation details')
 check(received_wish.encode() not in users[0].request('index.php?page=reservations')[1],'Private received history is still hidden by default')
 check(all(w['id']!=received_wish for w in users[1].get('state&includeReceivedReservations=1')[1]['data']['wishes']),'Opt-in never exposes another giver\'s hidden received wish')
 check(owner.request('media.php?type=wishes&id='+received_wish)[0]==200,'Owner retains access to private received images')
 check(users[0].request('media.php?type=wishes&id='+received_wish)[0]==404 and guest.request('media.php?type=wishes&id='+received_wish+'&share='+received_list)[0]==404,'Known private image URLs are blocked for other people and shared links')
 history_image='media.php?type=wishes&id='+received_wish+'&reservation=1'
 check(users[0].request(history_image)[0]==200,'Own received-reservation context permits the hidden product image')
 check(users[1].request(history_image)[0]==404 and guest.request(history_image)[0]==401,'Hidden history image requires a session and own reservation')
 check(users[0].request(history_image+'&share='+received_list)[0]==404 and guest.request(history_image+'&share='+received_list)[0]==404,'Shared image requests cannot use the private reservation exception')
 users[0].post('reserve',{'id':received_wish},404)
 users[0].post('saveReservationDetails',{'id':received_wish},404)
 payload['visible']='yes'
 code,public_html,_=owner.request('index.php?page=list&id='+received_list,urllib.parse.urlencode(payload).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
 check(code==200 and 'für alle sichtbar'.encode() in public_html,'Checked native checkbox restores public archive visibility')
 check(received_wish.encode() in guest.request('index.php?page=share&id='+received_list)[1] and guest.request('media.php?type=wishes&id='+received_wish+'&share='+received_list)[0]==200,'Public archive and image access are restored together')
 owner.post('saveWish',{'id':received_wish,'listId':received_list,'title':'Edited received gift'})
 check(next(w for w in owner.get('state')[1]['data']['wishes'] if w['id']==received_wish)['isReceived'] is True,'Editing does not reset received state')
 owner.post('setWishReceived',{'id':received_wish,'received':False})
 restored=next(w for w in users[0].get('state')[1]['data']['wishes'] if w['id']==received_wish)
 check(restored['reservedByMe'] is True and restored['purchasePriceCents']==500 and restored['isPurchased'] is True and restored['reservationCategory']=='Nikolaus','Undo restores original private reservation details')
 owner.post('setWishReceived',{'id':received_wish,'received':True})
 owner.post('setWishReceived',{'id':remaining,'received':True})
 check('Alle Wünsche auf dieser Liste sind bereits erhalten.'.encode() in guest.request('index.php?page=share&id='+received_list)[1],'List with only received wishes has an explicit empty-open state')
 owner.post('setReceivedVisibility',{'id':received_list,'visible':False})
 users[0].post('unreserve',{'id':received_wish})
 check(users[0].request(history_image)[0]==404 and all(w['id']!=received_wish for w in users[0].get('state&includeReceivedReservations=1')[1]['data']['wishes']),'Releasing a hidden received reservation revokes its history and image access immediately')
 owner.post('deleteList',{'id':received_list,'confirm':'yes'})
 owner.post('deleteList',{'id':a,'confirm':'yes'})
 check(guest.request('index.php?page=share&id='+a)[0]==404,'Deleting a list invalidates its public link')
 owner.post('deleteAccount',{'currentPassword':'Changed1','confirm':'yes'})
 check(owner.get('state')[0]==401,'Account deletion invalidates session')

with tempfile.TemporaryDirectory(prefix='mywish-http-') as temp:
 doc=pathlib.Path(temp)/'public';doc.mkdir()
 for dest in [doc,doc/'mywish']:
  shutil.copytree(ROOT,dest,dirs_exist_ok=True,ignore=shutil.ignore_patterns('.git','state.php','layout.php','lock.php','tmp-*.php','config.php','.artifacts','__pycache__'))
 for dest in [doc,doc/'mywish']:
  (dest/'import-test.php').write_text("<?php require __DIR__.'/tests/fixtures/import-transport.php'; require __DIR__.'/index.php';")
 for dest in [doc,doc/'mywish']:
  (dest/'config.php').write_text("<?php return ['data'=>"+json.dumps(str(pathlib.Path(temp)/('data-root' if dest==doc else 'data-sub')))+'];')
 # Distinct stores for fresh root/subdirectory installs.
 sock=socket.socket(); sock.bind(('127.0.0.1',0)); port=sock.getsockname()[1]; sock.close()
 env=dict(os.environ,PHP_CLI_SERVER_WORKERS='4')
 log=open(doc/'server.log','w')
 process=subprocess.Popen([PHP,'-d','opcache.enable=0','-d','opcache.enable_cli=0','-d','upload_max_filesize=8M','-d','post_max_size=10M','-S',f'127.0.0.1:{port}','-t',str(doc)],env=env,stdout=log,stderr=log,start_new_session=True)
 try:
  for i in range(100):
   try:
    urllib.request.urlopen(f'http://127.0.0.1:{port}/api/index.php?action=session',timeout=1); break
   except Exception: time.sleep(.05)
  for path in ['/','/mywish/']:
   scenario(f'http://127.0.0.1:{port}'+path)
   print('PASS copy deployment, permissions, privacy and races:',path)
  # Rolling 30-day history is detailed, linked, read-only and never consumed by visits.
  activity_app=doc/'activity-test';shutil.copytree(ROOT,activity_app,ignore=shutil.ignore_patterns('.git','config.php','state.php','layout.php','lock.php','.artifacts','__pycache__'))
  (activity_app/'config.php').write_text("<?php return ['data'=>"+json.dumps(str(pathlib.Path(temp)/'data-activity'))+'];')
  activity_base=f'http://127.0.0.1:{port}/activity-test/'
  viewer=Client(activity_base)
  viewer.post('setup',{'name':'Viewer','username':'viewer','password':'abcdefgh','siteName':'Activity','registration':'open'},201)
  home=viewer.request('index.php')[1]
  check(b'class="panel recent-activity"' not in home and b'page=activity' in home,'Homepage links to the activity page instead of rendering its feed')
  check('Änderungen der letzten 30 Tage'.encode() in viewer.request('index.php?page=activity')[1],'Activity page uses a rolling 30-day window immediately')
  actor=Client(activity_base);actor.post('register',{'name':'Neue <script>Person</script>','username':'actor','password':'abcdefgh'},201)
  activity_list=actor.post('saveList',{'name':'Ideas','occasion':'Anderes'},201)['id']
  activity_wishes=[actor.post('saveWish',{'listId':activity_list,'title':'New '+str(i)},201)['id'] for i in range(5)]
  activity_manifest=data_directory(activity_app/'storage')/'manifest.json'
  before_activity_read=activity_manifest.read_bytes()
  viewer.get('state');viewer.get('session')
  code,html,_=viewer.request('index.php?page=activity')
  check(code==200 and html.count(b'Wunsch hinzugef')==5 and b'Hat sich registriert.' in html,'Activity page lists registration and each new wish individually')
  for i,wish_id in enumerate(activity_wishes):
   check(('page=list&amp;id='+activity_list+'#reservation-'+wish_id).encode() in html and ('New '+str(i)).encode() in html,'Activity links directly to each added wish')
  check(b'Neue &lt;script&gt;Person&lt;/script&gt;' in html and b'<script>Person</script>' not in html,'Activity names are escaped')
  check(viewer.request('index.php?page=activity')[1].count(b'Wunsch hinzugef')==5,'Refreshing does not consume the 30-day history')
  viewer.request('index.php?page=list&id='+activity_list)
  check(viewer.request('index.php?page=activity')[1].count(b'Wunsch hinzugef')==5,'Visiting a list does not consume history')
  check(activity_manifest.read_bytes()==before_activity_read,'Activity and ordinary views never advance or write a visit cursor')
  actor.post('saveWish',{'id':activity_wishes[0],'listId':activity_list,'title':'Changed <script>wish</script>','price':'12,34','quantity':'2','description':'New description'})
  code,html,_=viewer.request('index.php?page=activity')
  check('Preis: ohne Preis → 12,34 €'.encode() in html and 'Menge: 1 Stück → 2 Stück'.encode() in html,'Activity shows precise changed values')
  check(b'Changed &lt;script&gt;wish&lt;/script&gt;' in html and b'<script>wish</script>' not in html,'Titles and changed values are escaped')
  viewer.post('logout',{});viewer=Client(activity_base);viewer.post('login',{'username':'viewer','password':'abcdefgh'})
  check(b'Changed &lt;script&gt;' in viewer.request('index.php?page=activity')[1],'Re-login still shows the same rolling history')
  check(viewer.request('index.php?page=list&id='+'f'*32)[0]==404,'Invalid list link fails normally')
  check(b'Changed &lt;script&gt;' in viewer.request('index.php?page=activity')[1],'Invalid link does not alter history')
  actor.post('deleteWish',{'id':activity_wishes[1],'confirm':'yes'})
  code,html,_=viewer.request('index.php?page=activity')
  check(b'Wunsch gel' in html and ('#reservation-'+activity_wishes[1]).encode() not in html,'Removed wish has historical title without a dead wish link')
  actor_before=actor.request('index.php?page=activity')[1]
  viewer.post('reserve',{'id':activity_wishes[0]})
  check(actor.request('index.php?page=activity')[1]==actor_before,'Private reservation never adds public activity')
  # Operator registration override is enforced server-side.
  (doc/'config.php').write_text("<?php return ['data'=>"+json.dumps(str(pathlib.Path(temp)/'data-root'))+",'registration'=>'closed'];")
  closed=Client(f'http://127.0.0.1:{port}/')
  closed.post('register',{'name':'Blocked','username':'blocked','password':'Closed!1'},403)
  (doc/'config.php').write_text("<?php return ['data'=>"+json.dumps(str(pathlib.Path(temp)/'data-root'))+'];')
  # Bad storage permissions produce a JSON startup diagnostic, never a fatal page.
  (doc/'storage').chmod(0o500)
  code,body,_=closed.request('api/index.php?action=state')
  check(code==503 and not json.loads(body)['ok'],'Read-only storage diagnostic')
  (doc/'storage').chmod(0o700)
  # Two first-setup requests cannot create two bootstrap accounts.
  race=doc/'setup-race'; shutil.copytree(ROOT,race,ignore=shutil.ignore_patterns('.git','state.php','layout.php','lock.php','config.php','.artifacts','__pycache__'))
  (race/'config.php').write_text("<?php return ['data'=>"+json.dumps(str(pathlib.Path(temp)/'data-race'))+'];')
  starters=[Client(f'http://127.0.0.1:{port}/setup-race/') for _ in range(2)]
  def initialize(client):
   payload={'name':'First','username':'first','password':'Setup123','siteName':'Race','registration':'open'}
   return client.request('api/index.php?action=setup',json.dumps(payload).encode(),{'Content-Type':'application/json','X-CSRF-Token':client.csrf})[0]
  with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool: codes=list(pool.map(initialize,starters))
  check(sorted(codes)==[201,409],'Atomic first setup: '+str(codes))
  # Admin role is server-owned; page access is checked afresh on every request.
  admin=Client(f'http://127.0.0.1:{port}/setup-race/')
  admin.post('login',{'username':'first','password':'Setup123'})
  check(admin.request('index.php?page=admin')[0]==403,'Normal user cannot open statistics')
  outsider=Client(admin.base)
  check(b'ADMIN-BEREICH' not in outsider.request('index.php?page=admin')[1],'Anonymous user receives no statistics')
  outsider.post('register',{'name':'Regular','username':'regular','password':'abcdefgh','isAdmin':True},201)
  check(outsider.get('state')[1]['data']['user']['isAdmin'] is False,'Registration cannot assign admin rights')
  admin.post('account',{'name':'First','currentPassword':'Setup123','newPassword':'','isAdmin':True})
  check(admin.get('state')[1]['data']['user']['isAdmin'] is False,'Account changes cannot promote users')
  def role(flag):
   return subprocess.run([PHP,str(race/'tools/set-admin.php'),'--web-root='+str(doc),'--username=first',flag],check=True,capture_output=True)
  role('--enable')
  manifest=data_directory(race/'storage')/'manifest.json';before=manifest.read_bytes()
  code,html,_=admin.request('index.php?page=admin')
  check(code==200 and b'ADMIN-BEREICH' in html and html.count(b'<dt>')==12,'Granted role opens aggregate statistics without a new login')
  check(b'<form' not in html and b'Admin-Statistik' in html,'Statistics page has navigation but no mutation forms')
  check(manifest.read_bytes()==before,'Statistics GET performs no dataset writes')
  code,_,headers=admin.request('index.php?page=admin',urllib.parse.urlencode({'action':'deleteAccount','confirm':'yes','csrf':admin.csrf,'currentPassword':'Setup123'}).encode(),{'Content-Type':'application/x-www-form-urlencoded'})
  check(code==405 and headers.get('Allow')=='GET, HEAD' and manifest.read_bytes()==before,'POST to admin page is rejected without mutations')
  check(outsider.request('index.php?page=admin')[0]==403,'Other authenticated user remains denied')
  check(outsider.request('tools/set-admin.php')[0]==404,'Role assignment tool cannot run over HTTP')
  role('--disable');check(admin.request('index.php?page=admin')[0]==403,'Revocation applies to an existing session immediately')
  # A hash from the previous policy remains valid without a special character.
  legacy_file=race/'storage/state.php'
  guard=legacy_file.read_text().split('\n',1)[0]
  legacy_state=disk_state(race/'storage');legacy_state['schemaVersion']=3
  shutil.rmtree(data_directory(race/'storage'));(race/'storage/layout.php').unlink()
  legacy_state['users'][0]['passwordHash']=subprocess.check_output([PHP,'-r','echo password_hash($argv[1], PASSWORD_DEFAULT);','Previously valid passphrase'],text=True)
  legacy_file.write_text(guard+'\n'+json.dumps(legacy_state))
  subprocess.run([PHP,str(ROOT/'tools/migrate-storage.php'),'--storage='+str(race/'storage'),'--data='+str(pathlib.Path(temp)/'data-race'),'--web-root='+str(doc)],check=True,capture_output=True)
  legacy=Client(f'http://127.0.0.1:{port}/setup-race/')
  legacy.post('login',{'username':'first','password':'Previously valid passphrase'})
  legacy.post('account',{'name':'First updated','currentPassword':'Previously valid passphrase','newPassword':''})
  legacy.post('account',{'name':'First updated','currentPassword':'Previously valid passphrase','newPassword':'abcdefg'},422)
  # A consistent directory backup includes current JSON and every referenced image.
  reset="require $argv[1].'/src/Store.php';$s=new MyWish\\Store($argv[2]);$s->transaction(function(&$state){$state['attempts']=[];});"
  subprocess.run([PHP,'-r',reset,str(ROOT),str(doc/'storage')],check=True,capture_output=True)
  backup=pathlib.Path(temp)/'portable-backup'
  subprocess.run([PHP,str(ROOT/'tools/backup-storage.php'),'--storage='+str(doc/'storage'),'--target='+str(backup),'--web-root='+str(doc)],check=True,capture_output=True)
  check(subprocess.run([PHP,str(ROOT/'tools/check-backup.php'),str(backup)],capture_output=True).returncode==0,'Directory backup roundtrip validates')
  restored=doc/'restored';shutil.copytree(ROOT,restored,ignore=shutil.ignore_patterns('.git','state.php','layout.php','lock.php','config.php','.artifacts','__pycache__'))
  (restored/'config.php').write_text("<?php return ['data'=>"+json.dumps(str(backup))+'];')
  restored_client=Client(f'http://127.0.0.1:{port}/restored/')
  restored_client.post('login',{'username':'giver1','password':'abcdefgh'})
  check(restored_client.get('state')[0]==200,'Restored JSON/image snapshot is usable in another installation')
  private=data_directory(doc/'mywish/storage')
  (private/'manifest.json').write_text('{broken')
  code,body,_=Client(f'http://127.0.0.1:{port}/').request('mywish/api/index.php?action=state')
  check(code==503 and not json.loads(body)['ok'],'Corrupt JSON manifest gives controlled error')
  print(f'OK: {checks} HTTP/integration checks')
 finally:
  import signal
  os.killpg(process.pid,signal.SIGTERM); process.wait(); log.close()
