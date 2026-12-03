"""Local HTTP test; use disposable server storage. Python standard library only."""
import os, json, urllib.request, urllib.error, http.cookiejar, sys, subprocess, time, pathlib, tempfile
BASE=os.environ.get('KREKA_TEST_BASE','http://127.0.0.1:5180')
def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def req(c,route,data=None,status=200):
    r=urllib.request.Request(BASE+route,data=None if data is None else json.dumps(data).encode(),headers={'Content-Type':'application/json'} if data is not None else {})
    try:resp=c.open(r,timeout=8)
    except urllib.error.HTTPError as e:resp=e
    assert resp.code==status,(route,resp.code,resp.read())
    return json.loads(resp.read())
def get(c,admin=False):return req(c,'/api/v1/state?scope='+('admin' if admin else 'customer'))
def save(c,s,admin=False,status=200):return req(c,'/api/v1/state?scope='+('admin' if admin else 'customer'),s,status)
def log(o,status):o['status']=status;o.setdefault('logs',[]).append({'status':status,'date':'2026-11-30T07:00:00+00:00'})
def run():
    c,a,b=client(),client(),client(); assert req(c,'/api/v1/health')['storage']=='file'
    req(c,'/api/v1/state?scope=admin',status=401);req(a,'/api/v1/login',{'password':'wrong'},401);req(a,'/api/v1/login',{'password':os.environ['KREKA_TEST_PASSWORD']})
    s=get(c); assert 'cost' not in s['products'][0];assert not s['orders'];assert not get(b)['orders'];
    s['orders']=[{'id':'KC-TEST-001','kind':'catalog','customer':'Pembeli uji','phone':'081234','delivery':'pickup','items':[{'id':2,'qty':2,'price':1,'config':'Desain standar'}]}];s=save(c,s);o=s['orders'][0];assert o['amount']==30000 and 'cost' not in o['items'][0];assert not get(b)['orders']
    astate=get(a,True);assert astate['orders'][0]['items'][0]['cost']==10000
    log(astate['orders'][0],'Siap diproses');save(a,astate,True,422)
    # Malicious customer cannot mark paid, reduce price, or change another customer order.
    s['orders'][0]['status']='Selesai';save(c,s,status=422);s=get(c);s['orders'][0]['pending']={'amount':30000,'method':'QRIS'};save(c,s)
    astate=get(a,True);o=astate['orders'][0];o['payments']=[o.pop('pending')];log(o,'Siap diproses');save(a,astate,True)
    astate=get(a,True);o=astate['orders'][0];log(o,'Selesai');save(a,astate,True,422)
    for stage in ['Printing','Finishing','QC','Siap dikirim']:
        astate=get(a,True);log(astate['orders'][0],stage);save(a,astate,True)
    astate=get(a,True);o=astate['orders'][0];log(o,'Selesai');save(a,astate,True,422)
    astate=get(a,True);o=astate['orders'][0];log(o,'Selesai');o['completed']='2026-11-30';next(p for p in astate['products'] if p['id']==2)['stock']-=2;save(a,astate,True)
    astate=get(a,True);astate['orders'][0]['customer']='Changed';save(a,astate,True,422)
    assert get(c)['orders'][0]['status']=='Selesai';assert next(p for p in get(c)['products'] if p['id']==2)['stock']==48
    # Custom flow with DP, revisions, payment gate.
    s=get(c);s['orders'].insert(0,{'id':'CR-TEST-002','kind':'custom','customer':'Pembeli uji','brief':{'qty':25,'type':'Keychain','idea':'Logo komunitas','date':'','file':''}});save(c,s)
    def ao(fn):
        st=get(a,True);fn(next(o for o in st['orders'] if o['id']=='CR-TEST-002'));return save(a,st,True)
    def co(fn):
        st=get(c);fn(next(o for o in st['orders'] if o['id']=='CR-TEST-002'));return save(c,st)
    def quote(o):o.update(amount=375000,items=[{'id':None,'name':'Keychain','qty':25,'price':15000,'cost':8000,'config':'Custom'}],dpRate=50,delivery='pickup');log(o,'Menunggu persetujuan harga')
    ao(quote);co(lambda o:log(o,'Menunggu desain'))
    def design(o):o.update(designVersion=1,designNote='Preview v1');log(o,'Menunggu persetujuan desain')
    ao(design);co(lambda o:log(o,'Menunggu pembayaran'));co(lambda o:o.update(pending={'amount':187500,'method':'Transfer'}))
    def verify(o):o['payments'].append(o.pop('pending'));log(o,'Siap diproses')
    ao(verify);ao(lambda o:log(o,'Printing'))
    st=get(a,True);o=next(o for o in st['orders'] if o['id']=='CR-TEST-002');log(o,'Selesai');save(a,st,True,422)
    co(lambda o:o.update(pending={'amount':187500,'method':'Transfer'}));ao(lambda o:o['payments'].append(o.pop('pending')))
    def done(o):log(o,'Selesai');o['completed']='2026-11-30'
    for stage in ['Finishing','QC','Siap dikirim']: ao(lambda o:log(o,stage))
    ao(done);assert next(o for o in get(c)['orders'] if o['id']=='CR-TEST-002')['status']=='Selesai'
    # POS manual: record shipping and payment; no owner leakage or double stock decrement.
    st=get(a,True);o={'id':'KC-POS-001','kind':'manual','channel':'WhatsApp','customer':'Pembeli kasir','name':'Capybara Clicker','date':'2026-11-30','delivery':'pickup','amount':15000,'discount':0,'shipping':0,'shippingActual':0,'dpRate':100,'items':[{'id':2,'name':'Capybara Clicker','qty':1,'price':15000,'cost':10000,'config':'Desain standar'}],'payments':[{'amount':15000,'method':'Tunai','date':'2026-11-30'}],'logs':[]};log(o,'Selesai');st['orders'].insert(0,o);save(a,st,True,422)
    next(p for p in st['products'] if p['id']==2)['stock']-=1;save(a,st,True)
    assert next(p for p in get(a,True)['products'] if p['id']==2)['stock']==47
    assert all(o['id']!='KC-POS-001' for o in get(c)['orders'])
    assert not get(b)['orders']
    # Revision conflict and admin logout.
    stale=get(a,True);fresh=get(a,True);fresh['aux']={'test':True};save(a,fresh,True);save(a,stale,True,409)
    req(a,'/api/v1/logout',{});req(a,'/api/v1/state?scope=admin',status=401)
    print('PASS HTTP: session auth, customer isolation, server pricing, catalogue & custom lifecycle, DP/pelunasan, stock, manual POS, revision conflict')
if __name__=='__main__':run()
