'use strict';
const $=id=>document.getElementById(id);
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let csrf='',tools=[],availability=[],availableDates='',page='dashboard';
const dateNow=()=>{const p=Object.fromEntries(new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Jakarta',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date()).map(x=>[x.type,x.value]));return p.year+'-'+p.month+'-'+p.day;};
const formData=f=>Object.fromEntries(new FormData(f));
const statusName={dipesan:'Dipesan',diambil:'Diambil',kembali:'Kembali',batal:'Batal'};
function notice(str,error=false){$('notice').textContent=str;$('notice').className='notice'+(error?' error':'');$('notice').hidden=false;}
function clearNotice(){$('notice').hidden=true;}
async function api(resource,{method='GET',body,params={}}={}){
  const q=new URLSearchParams({resource,...params});
  const res=await fetch('api.php?'+q,{method,headers:{'Accept':'application/json',...(body!==undefined?{'Content-Type':'application/json'}:{}),...(csrf?{'X-CSRF-Token':csrf}:{})},...(body!==undefined?{body:JSON.stringify(body)}:{})});
  let obj;try{obj=await res.json();}catch{throw Error('Respons server tidak valid. Periksa PHP dan MySQL.');}
  if(!res.ok){if(res.status===401 && resource!=='login' && resource!=='session')showLogin();throw Error(obj?.error?.message||'Permintaan gagal: HTTP '+res.status);}
  return obj;
}
function showLogin(){csrf='';$('app').hidden=true;$('loginView').hidden=false;}
function showApp(data){csrf=data.csrf;$('userLabel').textContent=data.user;$('loginView').hidden=true;$('app').hidden=false;$('today').textContent=new Date().toLocaleDateString('id-ID',{timeZone:'Asia/Jakarta',weekday:'long',day:'numeric',month:'long',year:'numeric'});go('dashboard');}
async function run(btn,fn,onError=null){if(btn)btn.disabled=true;try{await fn();}catch(e){if(onError)onError(e.message);else notice(e.message,true);}finally{if(btn)btn.disabled=false;}}
$('loginForm').addEventListener('submit',e=>{e.preventDefault();$('loginError').textContent='';run(e.submitter,async()=>{const d=await api('login',{method:'POST',body:formData(e.target)});e.target.reset();showApp(d);},m=>$('loginError').textContent=m);});
$('logout').onclick=()=>run($('logout'),async()=>{await api('logout',{method:'POST',body:{}});showLogin();});
const titles={dashboard:'Pengembalian',booking:'Pesanan baru',equipment:'Data alat',history:'Riwayat penyewa'};
function go(p){page=p;clearNotice();document.querySelectorAll('.page').forEach(x=>x.hidden=x.id!==p);document.querySelectorAll('nav button').forEach(x=>x.classList.toggle('active',x.dataset.page===p));$('pageTitle').textContent=titles[p];if(p==='dashboard')loadRentals().catch(e=>notice(e.message,true));if(p==='equipment')loadEquipment().catch(e=>notice(e.message,true));}
document.querySelectorAll('[data-page],[data-go]').forEach(b=>b.onclick=()=>go(b.dataset.page||b.dataset.go));
function rentTable(rows,actions=false){
  if(!rows.length)return '<div class="empty">Belum ada pesanan.</div>';
  return '<table><thead><tr><th>Penyewa</th><th>Alat</th><th>Ambil</th><th>Kembali</th><th>Status</th>'+(actions?'<th>Tindakan</th>':'')+'</tr></thead><tbody>'+rows.map(r=>{
    const st=r.overdue?'Terlambat':r.returned_late?'Kembali · terlambat':statusName[r.status];
    let btns='';if(actions&&r.status==='dipesan')btns='<button class="secondary" data-status="diambil" data-id="'+Number(r.id)+'">Diambil</button><button class="secondary" data-status="batal" data-id="'+Number(r.id)+'">Batal</button>';if(actions&&r.status==='diambil')btns='<button class="primary" data-status="kembali" data-id="'+Number(r.id)+'">Kembali</button>';
    return '<tr><td><strong>'+esc(r.customer)+'</strong><br><small>'+esc(r.phone)+'</small></td><td>'+r.items.map(i=>esc(i.name)+' × '+esc(i.qty)).join('<br>')+'</td><td>'+esc(r.pickup_date)+'</td><td>'+esc(r.return_date)+(r.actual_return?'<br><small>Aktual: '+esc(r.actual_return)+'</small>':'')+'</td><td><span class="status '+(r.overdue||r.returned_late?'late':esc(r.status))+'">'+esc(st)+'</span></td>'+(actions?'<td class="actions">'+btns+'</td>':'')+'</tr>';
  }).join('')+'</tbody></table>';
}
async function loadRentals(){
  const {data}=await api('rentals');$('totalActive').textContent=data.length;$('totalLate').textContent=data.filter(r=>r.overdue).length;$('totalTaken').textContent=data.filter(r=>r.status==='diambil').length;
  $('rentalList').innerHTML=rentTable(data,true);
  $('rentalList').querySelectorAll('[data-status]').forEach(b=>b.onclick=()=>{if(!confirm('Ubah status pesanan menjadi '+statusName[b.dataset.status]+'?'))return;run(b,async()=>{const d=await api('status',{method:'PATCH',params:{id:b.dataset.id},body:{status:b.dataset.status}});await loadRentals();notice(d.message);});});
}
const booking=$('bookingForm');const dates=()=>{const d=formData(booking);return {pickup_date:d.pickup_date,return_date:d.return_date};};
function dateKey(){return JSON.stringify(dates());}
function resetChoices(){availableDates='';availability=[];$('toolChoices').innerHTML='';$('availabilityNote').textContent='Pilih tanggal lalu cek stok tersedia.';$('aiSuggestion').innerHTML='';$('aiMessage').textContent='';}
booking.elements.pickup_date.min=dateNow();booking.elements.return_date.min=dateNow();booking.elements.pickup_date.value=dateNow();booking.elements.return_date.value=dateNow();
booking.elements.pickup_date.onchange=()=>{booking.elements.return_date.min=booking.elements.pickup_date.value||dateNow();if(booking.elements.return_date.value<booking.elements.pickup_date.value)booking.elements.return_date.value=booking.elements.pickup_date.value;resetChoices();};
booking.elements.return_date.onchange=resetChoices;
function readChoices(){return Object.fromEntries([...$('toolChoices').querySelectorAll('input[data-id]')].map(x=>[x.dataset.id,Number(x.value)||0]));}
// Gambar ilustrasi produk lokal, ditentukan dari nama/jenis alat; database tidak diubah.
function gearPhoto(t){
  const n=String(t.name||'').toLowerCase(),c=String(t.category||'').toLowerCase();
  let slot=-1;
  if(n.includes('kompor')||c==='kompor')slot=0;
  else if(n.includes('flysheet')||n.includes('terpal'))slot=1;
  else if(n.includes('lampu')||n.includes('lantern'))slot=2;
  else if(n.includes('matras'))slot=3;
  else if(n.includes('sleeping bag')||n.includes('kantong tidur'))slot=4;
  else if(c==='tas'||n.includes('carrier'))slot=(n.includes('60')||String(t.capacity).includes('60'))?6:5;
  else if(c==='tenda'||n.includes('tenda'))slot=(n.includes('4 orang')||String(t.capacity).includes('4 orang'))?8:7;
  if(slot<0)return '<div class="gear-photo gear-placeholder" aria-label="Foto belum tersedia"><span>Foto belum tersedia</span></div>';
  return '<div class="gear-photo gear-'+slot+'" role="img" aria-label="Ilustrasi '+esc(t.name)+'"></div>';
}
function showChoices(values={}){
  $('toolChoices').innerHTML=availability.map(t=>'<div class="tool-choice">'+gearPhoto(t)+'<div class="choice-info"><strong>'+esc(t.name)+'</strong><p>'+esc(t.category)+(t.capacity?' · '+esc(t.capacity):'')+' · Tersedia '+esc(t.available)+'</p></div><input aria-label="Jumlah '+esc(t.name)+'" type="number" min="0" max="'+Number(t.available)+'" step="1" data-id="'+Number(t.id)+'" value="'+Math.min(Number(values[t.id]||0),Number(t.available))+'" '+(t.available===0?'disabled':'')+'></div>').join('');
  $('availabilityNote').textContent='Jumlah tersedia untuk seluruh periode sewa.';
}
async function loadAvailability(){
  const d=dates(),key=dateKey();if(!d.pickup_date||!d.return_date)throw Error('Isi kedua tanggal terlebih dahulu.');
  const saved=availableDates===key?readChoices():{};
  const result=await api('availability',{params:d});
  if(key!==dateKey())throw Error('Tanggal berubah. Cek ulang ketersediaan.');
  availability=result.data;availableDates=key;showChoices(saved);
}
$('checkAvailability').onclick=()=>run($('checkAvailability'),async()=>{await loadAvailability();clearNotice();});
$('askAI').onclick=()=>run($('askAI'),async()=>{
  const story=$('story').value.trim();if(!story)throw Error('Tulis cerita penyewa terlebih dahulu.');
  await loadAvailability();const key=dateKey();$('aiMessage').textContent='Meminta saran AI…';$('aiSuggestion').innerHTML='';
  const d=await api('ai',{method:'POST',body:{...dates(),story}});if(key!==dateKey())throw Error('Tanggal berubah. Minta saran ulang.');
  $('aiMessage').textContent=d.message;
  if(!d.items.length){$('aiMessage').textContent='AI tidak memberi saran yang valid. Pilih alat manual.';return;}
  $('aiSuggestion').innerHTML='<ul class="suggest-list">'+d.items.map(i=>'<li>'+esc(i.name)+' × '+esc(i.qty)+'</li>').join('')+'</ul><button type="button" class="secondary full" id="applySuggestion">Gunakan saran</button>';
  $('applySuggestion').onclick=()=>{if(key!==dateKey()){notice('Tanggal berubah, minta saran ulang.',true);return;}showChoices(Object.fromEntries(d.items.map(i=>[i.equipment_id,i.qty])));$('aiMessage').textContent='Saran dimasukkan. Periksa dan ubah jumlah sebelum menyimpan pesanan.';};
},m=>{$('aiMessage').textContent=m+' Pilihan manual tetap tersedia.';});
booking.onsubmit=e=>{e.preventDefault();run(e.submitter,async()=>{
  if(availableDates!==dateKey())throw Error('Cek ketersediaan dahulu.');
  const items=Object.entries(readChoices()).filter(([,qty])=>qty>0).map(([id,qty])=>({equipment_id:Number(id),qty}));
  if(!items.length)throw Error('Pilih minimal satu alat.');
  const d=await api('rentals',{method:'POST',body:{...formData(booking),items}});
  booking.reset();booking.elements.pickup_date.value=dateNow();booking.elements.return_date.value=dateNow();$('story').value='';resetChoices();go('dashboard');notice(d.message);
});};
async function loadEquipment(){
  const d=await api('equipment');tools=d.data;
  $('equipmentList').innerHTML=tools.length?tools.map(t=>'<article class="gear-card">'+gearPhoto(t)+'<div class="gear-details"><div class="gear-category">'+esc(t.category)+(t.capacity?' · '+esc(t.capacity):'')+'</div><h3>'+esc(t.name)+'</h3><div class="gear-footer"><span class="stock"><strong>'+esc(t.stock)+'</strong> unit</span><button class="secondary" data-edit="'+Number(t.id)+'">Ubah</button></div></div></article>').join(''):'<div class="empty">Belum ada alat.</div>';
  $('equipmentList').querySelectorAll('[data-edit]').forEach(b=>b.onclick=()=>openEquipment(tools.find(t=>Number(t.id)===Number(b.dataset.edit))));
}
function openEquipment(t={}){const f=$('equipmentForm');f.hidden=false;f.reset();f.scrollIntoView({behavior:'smooth',block:'start'});for(const k of ['id','name','category','capacity','stock'])if(t[k]!==undefined)f.elements[k].value=t[k];}
$('newTool').onclick=()=>openEquipment();$('cancelTool').onclick=()=>$('equipmentForm').hidden=true;
$('equipmentForm').onsubmit=e=>{e.preventDefault();run(e.submitter,async()=>{const b=formData(e.target),id=b.id;delete b.id;const d=await api('equipment',{method:id?'PUT':'POST',params:id?{id}:{},body:b});e.target.hidden=true;await loadEquipment();notice(d.message);});};
$('historyForm').onsubmit=e=>{e.preventDefault();run(e.submitter,async()=>{const d=await api('history',{params:formData(e.target)});$('historyList').innerHTML=rentTable(d.data);});};
api('session').then(showApp).catch(showLogin);
