const $=s=>document.querySelector(s), form=$('#form'), city=$('#city'), districts=$('#districts'); let places=[];
const fa=n=>new Intl.NumberFormat('fa-IR').format(n);
const ranges=[['price','قیمت کل','تومان'],['size','متراژ','متر مربع'],['price_per_square','قیمت هر متر مربع','تومان'],['building-age','سن بنا','سال'],['floor','طبقه','شماره طبقه'],['floors_count','تعداد کل طبقات','طبقه'],['unit_per_floor','تعداد واحد در هر طبقه','واحد']];
for(const [id,title,unit] of ranges){const el=document.createElement('div');el.className='range';el.innerHTML=`<label>${title} <small>(${unit})</small></label><div class="pair"><input inputmode="numeric" type="text" placeholder="از" data-field="${id}" data-bound="minimum"><input inputmode="numeric" type="text" placeholder="تا" data-field="${id}" data-bound="maximum"></div>`;$('#ranges').append(el)}
function chips(selector,name,options){for(const [v,t] of options){const label=document.createElement('label');label.innerHTML=`<input type="checkbox" name="${name}" value="${v}"><span>${t}</span>`;$(selector).append(label)}}
chips('#rooms','rooms',[['یک','۱'],['دو','۲'],['سه','۳'],['چهار','۴'],['پنج','۵']]);chips('#direction','direction',[['north','شمالی'],['east','شرقی'],['south','جنوبی'],['west','غربی']]);
let selected=new Set(); function renderDistricts(){districts.replaceChildren();let q=$('#districtSearch').value.trim();const matches=places.filter(p=>p.type==='4' && String(p.parent)===city.value && p.name.includes(q));if(!city.value){districts.textContent='ابتدا شهر را انتخاب کنید.';return} if(!matches.length){districts.textContent='محله‌ای پیدا نشد.';return} for(const p of matches){const l=document.createElement('label'), c=document.createElement('input');c.type='checkbox';c.checked=selected.has(String(p.id));c.onchange=()=>{c.checked?selected.add(String(p.id)):selected.delete(String(p.id));$('#selectedCount').textContent=fa(selected.size)+' انتخاب'};l.append(c,document.createTextNode(' '+p.name));districts.append(l)}}
let requestNumber=0, citySource='', cityList=[];
function sourceMessage(source){return source==='stale'?'ارتباط با دیوار برقرار نشد؛ آخرین فهرست ذخیره‌شده نمایش داده می‌شود.':source==='bundled'?'دریافت از دیوار ممکن نشد؛ از فهرست همراه برنامه استفاده می‌شود.':''}
function normalizeCity(value){return value.trim().replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/[\u200c\u200d]/g,' ').replace(/\s+/g,' ')}
function renderCities(){
 const current=city.value, query=normalizeCity($('#citySearch').value); city.replaceChildren();
 const placeholder=document.createElement('option');placeholder.value='';placeholder.textContent='انتخاب شهر';city.append(placeholder);
 const matches=cityList.filter(p=>normalizeCity(p.name).includes(query));
 const count=matches.length, active=cityList.find(p=>String(p.id)===current);
 if(active && !matches.includes(active)) matches.unshift(active);
 for(const p of matches){const o=document.createElement('option');o.value=p.id;o.textContent=p.name;city.append(o)}
 city.value=active?current:'';
 $('#citySearchStatus').textContent=query ? (count ? fa(count)+' شهر مطابق جست‌وجو پیدا شد' : 'شهری مطابق جست‌وجو پیدا نشد') : '';
}
fetch('places.php').then(r=>{if(!r.ok)throw Error();return r.json()}).then(data=>{
 places=data.items;citySource=sourceMessage(data.source);$('#placesStatus').textContent=citySource||'فهرست شهرها دریافت شد.';
 cityList=[...data.items].sort((a,b)=>a.name.localeCompare(b.name,'fa'));renderCities();
 if(cityList.some(p=>String(p.id)==='5')){city.value='5';city.dispatchEvent(new Event('change'))}
}).catch(()=>{city.innerHTML='<option value="">خطا در دریافت شهرها</option>';$('#placesStatus').textContent='دریافت شهرها ناموفق بود. صفحه را دوباره بارگذاری کنید.'});
$('#citySearch').addEventListener('input',renderCities);
city.onchange=async()=>{const current=city.value,seq=++requestNumber;selected.clear();$('#selectedCount').textContent='۰ انتخاب';$('#districtSearch').value='';places=places.filter(p=>p.type==='2');if(!current){renderDistricts();return} districts.textContent='در حال دریافت محله‌ها...';try{const r=await fetch('places.php?city='+encodeURIComponent(current));if(!r.ok)throw Error();const data=await r.json();if(seq!==requestNumber)return;places=places.concat(data.items);$('#placesStatus').textContent=[citySource,sourceMessage(data.source)].filter((v,i,a)=>v&&a.indexOf(v)===i).join(' ')||'شهرها و محله‌ها به‌روز هستند.';renderDistricts()}catch(e){if(seq!==requestNumber)return;districts.textContent='دریافت محله‌ها ناموفق بود؛ دوباره شهر را انتخاب کنید.'}};$('#districtSearch').oninput=renderDistricts;
function digit(s){return s.replace(/[۰-۹٠-٩]/g,c=>{let n=c.charCodeAt(0);return String(n>1775?n-1776:n-1632)}).replace(/[٬,\s]/g,'')}
form.onsubmit=async e=>{e.preventDefault();const button=$('#submit'),result=$('#result');const data={city:city.value,districts:[...selected],parking:$('#parking').checked,elevator:$('#elevator').checked,rooms:[...document.querySelectorAll('[name="rooms"]:checked')].map(e=>e.value),building_direction:[...document.querySelectorAll('[name="direction"]:checked')].map(e=>e.value)};for(const [id] of ranges){data[id]={};for(const input of document.querySelectorAll(`[data-field="${id}"]`)){const v=digit(input.value.trim());if(v && !/^\d+$/.test(v)){alert('لطفاً برای بازه‌ها فقط عدد وارد کنید.');return}if(v)data[id][input.dataset.bound]=v;}}button.disabled=true;button.textContent='در حال بررسی آگهی‌ها...';result.hidden=false;result.textContent='در حال دریافت اطلاعات، لطفاً صبر کنید.';try{const response=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});const out=await response.json();if(!response.ok)throw Error(out.error||'خطا در دریافت اطلاعات');result.replaceChildren();const h=document.createElement('h2');h.textContent='نتیجه بررسی';result.append(h);const filtered=calculatePrices(out.ads, $('#removeOutliers').checked);const avg=document.createElement('div');avg.className='average';avg.textContent=filtered.average===null?'قیمت قابل محاسبه پیدا نشد':fa(filtered.average)+' تومان';result.append(avg);const detail=document.createElement('p');detail.className='stats';detail.textContent=filtered.message;result.append(detail);const note=document.createElement('p');note.textContent=`${fa(out.priced_count)} آگهی دارای قیمت مشخص از ${fa(out.count)} آگهی یکتا · ${fa(out.pages)} صفحه بررسی شد`+(out.has_more?' · آگهی‌های بیشتری وجود دارد؛ این میانگین مربوط به نمونه دریافت‌شده است.':'');result.append(note);if(out.warning){const p=document.createElement('p');p.className='warning';p.textContent=out.warning;result.append(p)}const list=document.createElement('div');list.className='ads';for(const ad of out.ads){const a=document.createElement('a');a.href='https://divar.ir/v/-/'+encodeURIComponent(ad.token);a.target='_blank';a.rel='noopener noreferrer';const t=document.createElement('strong');t.textContent=ad.title;const p=document.createElement('span');p.textContent=(ad.price_text||'قیمت نامشخص')+(filtered.excluded.has(ad.token)?' · پرت، حذف‌شده از میانگین':'');a.append(t,p);list.append(a)}result.append(list);result.scrollIntoView({behavior:'smooth'})}catch(err){result.textContent=err.message||'خطا در ارتباط با سرور.'}finally{button.disabled=false;button.innerHTML='محاسبه میانگین قیمت <span>←</span>'}};

// Inclusive percentile with linear interpolation: h = (n - 1) * p.
function calculatePrices(ads,enabled){
 const prices=ads.filter(a=>Number.isSafeInteger(a.price)&&a.price>0).map(a=>a.price).sort((a,b)=>a-b);
 const excluded=new Set();
 if(!prices.length)return {average:null,excluded,message:'قیمتی برای محاسبه موجود نیست.'};
 const mean=arr=>Math.round(arr.reduce((a,b)=>a+b,0)/arr.length);
 const percentile=p=>{const h=(prices.length-1)*p,lo=Math.floor(h),hi=Math.ceil(h);return prices[lo]+(prices[hi]-prices[lo])*(h-lo)};
 const original=mean(prices),median=percentile(.5);
 if(!enabled)return {average:original,excluded,message:'میانه قیمت: '+fa(Math.round(median))+' تومان · حذف قیمت پرت غیرفعال است.'};
 if(prices.length<8)return {average:original,excluded,message:'برای حذف قیمت پرت حداقل ۸ قیمت معتبر لازم است. میانگین همه قیمت‌ها نمایش داده شد.'};
 const q1=percentile(.25),q3=percentile(.75),iqr=q3-q1,low=q1-1.5*iqr,high=q3+1.5*iqr;
 const kept=prices.filter(p=>p>=low&&p<=high);
 for(const a of ads)if(Number.isSafeInteger(a.price)&&a.price>0&&(a.price<low||a.price>high))excluded.add(a.token);
 return {average:mean(kept),excluded,message:'میانگین قبل از حذف: '+fa(original)+' تومان · میانه: '+fa(Math.round(median))+' تومان · حذف‌شده: '+fa(excluded.size)+' آگهی · بازه پذیرفته‌شده: '+fa(Math.max(0,Math.ceil(low)))+' تا '+fa(Math.floor(high))+' تومان (روش IQR).'};
}
