<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/auth.php';
require_admin();
header('Cache-Control: no-store');
$baseline=require __DIR__.'/index-baseline.php';
$aliases=require dirname(__DIR__).'/includes/product-aliases.php';
$changes=[];
foreach ($aliases as $old=>$new) $changes["product/$old/"]="product/$new/";
$slugs=array_merge(...$baseline['pairs']);
$slots=implode(',',array_fill(0,count($slugs),'?'));
$products=array_column(db_all("SELECT id,name,slug,product_code,model,is_active,
    SHA2(TRIM(description),256) bodyhash,LENGTH(TRIM(description)) bodylen
    FROM products WHERE slug IN ($slots)",$slugs),null, 'slug');
$adminTitle='Indexing monitor';
require __DIR__.'/layout-start.php';
?>
<style>
.monitor{background:white;padding:22px;margin:16px auto;max-width:1120px;border-radius:14px;overflow:auto}
.monitor td,.monitor th{padding:12px;border-bottom:1px solid #ccdce8;text-align:left;vertical-align:top}
.monitor li,.monitor td{overflow-wrap:anywhere}.monitor input{width:auto;max-width:100%}
.monitor a{color:#005992;text-decoration:underline}
</style>
<section class="monitor">
<h2>746 URLs · 18 December 2026</h2>
<p>Search Console baseline for “Discovered – currently not indexed”. Check the current sitemap or compare a newer export from the same report. A URL leaving this list does not establish indexing.</p>
<p id="map-state">Checking the sitemap…</p>
<label>Choose Table.csv from the extracted Search Console CSV download
<input type="file" accept=".csv" id="gsc-file"></label>
<p>Files are compared in this browser. Reloading clears the imported data.</p>
<p role="status" id="delta"></p>
<label>Show <select id="subset"><option value="all">All baseline URLs</option>
<option value="missing">Not in current sitemap</option><option value="changed">Shortened product links</option>
<option value="still">Still in new report</option><option value="gone">Absent from new report</option>
<option value="new">New in report</option></select></label>
<label>Filter path <input type="search" id="path-search"></label>
<p id="matching"></p><ol id="review-list"></ol>
<button class="btn" id="prev">Previous</button> <button class="btn" id="next">Next</button>
</section>
<section class="monitor">
<h2>33 possible variant pairs</h2>
<p>Review product codes, models, images and specifications before merging. A shared description or suffix alone does not establish duplication. No automatic changes are made.</p>
<table><tr><th>Base product</th><th>Possible variant</th><th>Checks</th></tr>
<?php foreach ($baseline['pairs'] as [$first,$second]):
    $left=$products[$first]??null;
    $right=$products[$second]??null;
?>
<tr>
<?php foreach ([$first,$second] as $slug): $item=$products[$slug]??null; ?>
<td><?php if ($item): ?>
<a href="product-edit.php?id=<?= (int)$item['id'] ?>"><?= e($item['name']) ?></a><br>
<?= e($item['product_code'].' · '.$item['model']) ?> · <?= $item['is_active']?'Active':'Inactive' ?>
<?php else: ?>Record missing or renamed<br><?= e($slug) ?><?php endif; ?></td>
<?php endforeach; ?>
<td><?php if ($left && $right): ?>
<?= trim((string)$left['product_code'])!=='' && $left['product_code']===$right['product_code']?'Same SKU':'Distinct or missing SKUs' ?><br>
<?= $left['bodylen'] && $left['bodyhash']===$right['bodyhash']?'Same description':'Different or blank descriptions' ?>
<?php else: ?>Check catalogue history<?php endif; ?></td></tr>
<?php endforeach; ?></table></section>
<script>
(()=>{
 const original=<?= json_encode($baseline['paths'],JSON_HEX_TAG) ?>;
 const changes=<?= json_encode($changes,JSON_HEX_TAG) ?>;
 const canonical=p=>Object.hasOwn(changes,p)?changes[p]:p;
 const start=new Set(original.map(canonical));
 const $=id=>document.getElementById(id);
 let current, latest, offset=0;
 function show(){
   const mode=$('subset').value;
   const term=$('path-search').value.toLowerCase();
   const rows=(mode==='new'?[...(latest||[])]:original).filter(p=>{
     const path=canonical(p);
     if (!p.toLowerCase().includes(term)) return false;
     switch(mode){
       case 'changed':return p!==path;
       case 'missing':return current && !current.has(path);
       case 'still':return latest && latest.has(path);
       case 'gone':return latest && !latest.has(path);
       case 'new':return !start.has(path);
       default:return true;
     }
   });
   const list=$('review-list');
   list.replaceChildren();
   list.start=offset+1;
   for(const p of rows.slice(offset,offset+20)){
     const li=document.createElement('li'), a=document.createElement('a');
     const path=canonical(p);
     a.href='/'+path;a.textContent=path;a.target='_blank';a.rel='noopener';
     li.append(a);
     if(path!==p)li.append(' · Previously '+p);
     if(current)li.append(current.has(path)?' · In sitemap':' · Check sitemap');
     list.append(li);
   }
   $('matching').textContent=!latest && ['still','gone','new'].includes(mode)?'Choose a new CSV first.':rows.length+' results';
   $('prev').disabled=offset===0;$('next').disabled=offset+20>=rows.length;
 }
 function reset(){offset=0;show()}
 $('prev').onclick=()=>{offset=Math.max(0,offset-20);show()};
 $('next').onclick=()=>{offset+=20;show()};
 $('subset').onchange=$('path-search').oninput=reset;
 $('gsc-file').onchange=async e=>{
   latest=null;reset();
   const file=e.target.files[0];
   if(!file || file.size>5000000){$('delta').textContent='Choose Table.csv under 5 MB.';return}
   const found=new Set();
   for(const line of (await file.text()).split(/\r?\n/)){
     const match=line.trim().match(/^"?https:\/\/www\.labinstroglobal\.com\/([a-zA-Z0-9_./%-]*)"?(?:[,;\t]|$)/);
     if(match && !match[1].startsWith('/') && !match[1].includes('..'))found.add(canonical(match[1]));
   }
   if(!found.size){$('delta').textContent='No matching public www URLs. Check the file and domain.';return}
   latest=found;
   const still=[...start].filter(p=>latest.has(p)).length;
   $('delta').textContent=still+' still listed · '+(start.size-still)+' absent · '+(found.size-still)+' new. Compares clean HTTPS www paths only, with known aliases grouped. Export limits can affect totals.';
   reset();
 };
 show();
 fetch('../sitemap.xml',{cache:'no-store'}).then(r=>r.text()).then(text=>{
   const xml=new DOMParser().parseFromString(text,'application/xml');
   const paths=[...xml.querySelectorAll('url > loc')].map(n=>new URL(n.textContent).pathname.slice(1));
   if (!paths.length || xml.querySelector('parsererror'))throw Error();
   current=new Set(paths);
   $('map-state').textContent=[...start].filter(p=>current.has(p)).length+' of '+start.size+' expected paths in current sitemap after URL changes.';
   reset();
 }).catch(()=>{$('map-state').textContent='Sitemap could not be checked.'});
})();
</script>
<?php require __DIR__.'/layout-end.php'; ?>
