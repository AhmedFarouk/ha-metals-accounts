'use strict';
(function(){
  var metal=document.getElementById('metal-select');
  var karatWrap=document.getElementById('karat-wrap');
  if(metal && karatWrap){
    var adjust=function(){karatWrap.hidden=metal.value!=='gold';};
    metal.addEventListener('change',adjust);adjust();
  }
  document.querySelectorAll('[data-print]').forEach(function(el){el.addEventListener('click',function(){window.print();});});
  // No client-side balance calculations: the PHP ledger is the single source of truth.
  document.querySelectorAll('[data-confirm]').forEach(function(el){el.addEventListener('click',function(event){if(!window.confirm(el.getAttribute('data-confirm') || 'هل أنت متأكد؟'))event.preventDefault();});});
})();
(function(){
 var bar=document.getElementById('header-prices');if(!bar||!window.fetch)return;
 var en=document.documentElement.lang==='en',busy=false,delay=Math.max(60,Number(bar.dataset.interval)||60)*1000,timer;
 var statuses={ok:['متصل','Connected'],partial:['تحديث جزئي','Partial update'],unavailable:['الأسعار غير متاحة','Prices unavailable'],pending:['بانتظار التحديث','Pending'],curl_missing:['امتداد cURL غير مفعّل','cURL missing']};
 var states={live:['حديث','Live'],degraded:['متأخر جزئيًا','Delayed'],stale:['سعر سابق','Stale'],manual:['يدوي','Manual'],retained:['آخر سعر محفوظ','Retained'],saved:['محفوظ','Saved']};
 var msg=document.getElementById('price-refresh-result'),button=document.getElementById('price-refresh-now'),status=document.getElementById('price-feed-status'),enabled=button?button.dataset.enabled==='1':true;
 function tr(pair){return pair[en?1:0];}
 function schedule(){clearTimeout(timer);timer=setTimeout(function(){if(document.hidden){schedule();return;}refresh(false);},delay);}
 function refresh(force){if(busy)return;busy=true;if(button)button.disabled=true;if(force&&msg)msg.textContent='جارٍ التحديث…';
 var payload=new URLSearchParams();payload.set('_csrf',bar.dataset.csrf);if(force)payload.set('force','1');
 fetch(bar.dataset.endpoint,{method:'POST',credentials:'same-origin',body:payload,cache:'no-store',headers:{'Accept':'application/json'}}).then(function(r){if(!r.ok)throw Error('request');return r.json();}).then(function(data){
 if(!data.items)throw Error('payload');enabled=data.enabled;delay=Math.max(60,Number(data.interval)||60)*1000;
 status.textContent=!data.enabled?tr(['التحديث الآلي متوقف','Manual mode']):tr(statuses[data.status]||['تعذر الاتصال بالمصدر','Connection error']);
 Object.keys(data.items).forEach(function(key){var el=bar.querySelector('[data-price-key="'+key+'"]');if(!el)return;var item=data.items[key],val=el.querySelector('.header-price-value'),state=el.querySelector('.header-price-state');val.textContent=item.value===null?'—':Number(item.value).toLocaleString('en-US',{minimumFractionDigits:4,maximumFractionDigits:4});var currency=document.createElement('small');currency.textContent=' EGP';val.appendChild(currency);state.textContent=item.value===null?tr(['غير متاح','Unavailable']):tr(states[item.state]||states.saved);state.title=item.updated||'';if(item.updated)state.textContent+=' · '+item.updated.slice(11,16);});
 if(msg)msg.textContent=status.textContent+' · '+tr(['آخر محاولة: ','Last attempt: '])+(data.attempt||'—');
 }).catch(function(){status.textContent=tr(['تعذر التحديث؛ آخر أسعار محفوظة','Refresh failed; saved prices retained']);if(msg&&force)msg.textContent=status.textContent;}).finally(function(){busy=false;if(button)button.disabled=!enabled;schedule();});}
 if(button)button.addEventListener('click',function(){if(enabled)refresh(true);});
 document.addEventListener('visibilitychange',function(){if(!document.hidden)refresh(false);});
 refresh(false);
})();
