const KEY='kreka-office-v4';
const dateLocal=()=>new Date().toLocaleDateString('sv-SE');
const uid=(p='KC')=>p+'-'+Date.now().toString(36).toUpperCase()+'-'+Math.random().toString(36).slice(2,5).toUpperCase();
// V6 bridge: server is authoritative; localStorage only for cart/favorites.
const scope=location.pathname.startsWith('/admin')?'admin':'customer';
const api='/api/v1/state?scope='+scope;
let state=null;
function requestSync(url,method='GET',data){const xhr=new XMLHttpRequest();xhr.open(method,url,false);xhr.setRequestHeader('Accept','application/json');if(data!==undefined)xhr.setRequestHeader('Content-Type','application/json');xhr.send(data===undefined?null:JSON.stringify(data));let x;try{x=JSON.parse(xhr.responseText)}catch{throw Error('Server tidak mengembalikan JSON (HTTP '+xhr.status+'). Periksa Network.')};if(xhr.status===401&&scope==='admin'){location.href='/admin';throw Error('Login admin diperlukan')};if(xhr.status<200||xhr.status>=300)throw Error(x.error||'Server tidak tersedia');return x;}
try{state=requestSync(api)}catch(e){document.body.innerHTML='<main style="padding:30px;font:16px system-ui"><h1>Server belum siap</h1><p id="err"></p><button onclick="location.reload()">Coba lagi</button></main>';document.getElementById('err').textContent=e.message;throw e;}
function db(){if(!state)throw Error('Server belum siap');return structuredClone(state)}
function commit(x){try{state=requestSync(api,'POST',x)}catch(e){try{state=requestSync(api)}catch{}throw e}}
function readAux(k,d){return structuredClone(state.aux?.[k]??d)}
function writeAux(k,v){let x=db();if(!x.aux||Array.isArray(x.aux))x.aux={};x.aux[k]=v;commit(x)}
let refreshing=false;
async function refreshServer(){if(refreshing)return;refreshing=true;try{let r=await fetch(api,{cache:'no-store'});if(r.status===401&&scope==='admin'){location.href='/admin';return}if(!r.ok)return;let x=await r.json();if(x.rev>state.rev){state=x;window.dispatchEvent(new StorageEvent('storage',{key:KEY}));}}catch{}finally{refreshing=false}}
setInterval(refreshServer,2500);
async function logoutAdmin(){await fetch('/api/v1/logout',{method:'POST',headers:{'Content-Type':'application/json'},body:'{}'});location.href='/admin'}
function mutate(fn){let x=db();fn(x);commit(x);return x}
function n(v){return Math.max(0,Number(v)||0)}
function total(o){return Math.max(0,n(o.amount)-n(o.discount))+n(o.shipping)}
function paid(o){return (o.payments||[]).reduce((s,p)=>s+n(p.amount),0)}
function due(o){return Math.max(0,total(o)-paid(o))}
function payTarget(o){return (o.kind==='custom'||(o.kind==='manual'&&o.dpRate<100))?Math.ceil(Math.max(0,n(o.amount)-n(o.discount))*(o.dpRate??50)/100):total(o)}
function orderCost(o){return (o.items||[]).reduce((s,i)=>s+n(i.cost)*i.qty,0)}
function orderQty(o){return (o.items||[]).reduce((s,i)=>s+i.qty,0)||o.qty||0}
function log(o,status){o.status=status;(o.logs??=[]).push({status,date:new Date().toISOString()})}
function addPay(o,amount,method){amount=n(amount);if(!amount||amount>due(o))throw Error('Nominal pembayaran harus lebih dari nol dan tidak melebihi sisa tagihan.');(o.payments??=[]).push({amount,method,date:dateLocal()});if(['Menunggu pembayaran','DP belum cukup'].includes(o.status)&&paid(o)>=payTarget(o))log(o,'Siap diproses')}
function complete(o,x){if(o.status==='Selesai')throw Error('Pesanan sudah selesai');if(due(o)>0)throw Error('Pelunasan belum diterima');for(const i of o.items||[]){if(i.id&&i.config==='Desain standar'){let p=x.products.find(p=>p.id===i.id);let qty=(o.items||[]).filter(z=>z.id===i.id&&z.config==='Desain standar').reduce((s,z)=>s+z.qty,0);if(!p||p.stock<qty)throw Error('Stok tidak mencukupi: '+i.name)}}for(const i of o.items||[]){if(i.id&&i.config==='Desain standar')x.products.find(p=>p.id===i.id).stock-=i.qty}o.completed=dateLocal();log(o,'Selesai')}
function changeOrder(id,fn){return mutate(x=>{let o=x.orders.find(o=>o.id===id);if(!o)throw Error('Pesanan tidak ditemukan');fn(o,x)})}
