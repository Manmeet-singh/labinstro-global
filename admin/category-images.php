<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/auth.php';
require_admin();
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

$category = (int)($_GET['category'] ?? 0);
$sub = (int)($_GET['sub'] ?? 0);
$type = (int)($_GET['type'] ?? 0);
$scope = 'p.category_id=?';
$params = [$category];
if ($sub) {
    $scope .= ' AND p.subcategory_id=? AND EXISTS (SELECT 1 FROM subcategories s WHERE s.id=p.subcategory_id AND s.category_id=p.category_id)';
    $params[] = $sub;
}
if ($type) {
    $scope .= ' AND p.sub_subcategory_id=? AND EXISTS (SELECT 1 FROM sub_subcategories t WHERE t.id=p.sub_subcategory_id AND t.subcategory_id=p.subcategory_id AND t.category_id=p.category_id)';
    $params[] = $type;
}
function photo_version(array $row): string {
    return hash('sha256',json_encode([$row['name'],$row['product_code'],$row['main_image']]));
}

// One request per product avoids pushing the whole batch through PHP upload limits.
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    header('Content-Type: application/json');
    $path = null;
    $committing = false;
    try {
        $id = (int)post('id');
        if ($id<1 || $category<1 || ($type && !$sub)) throw new DomainException('Select a category again.');
        $file = $_FILES['photo'] ?? [];
        $tmp = $file['tmp_name'] ?? '';
        if (($file['error'] ?? -1)!==UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)
            || filesize($tmp)>4194304) throw new DomainException('Check the upload size.');
        $img = @getimagesize($tmp);
        if (!$img || $img[2]!==IMAGETYPE_WEBP || min($img[0],$img[1])<1 || max($img[0],$img[1])>1200
            || preg_match('/<\?(?:php|=)/i',file_get_contents($tmp))) {
            throw new DomainException('Invalid WebP image.');
        }
        db()->beginTransaction();
        $row = db_one("SELECT p.name,p.product_code,p.main_image FROM products p WHERE p.id=? AND $scope FOR UPDATE",array_merge([$id],$params));
        if (!$row || !hash_equals(photo_version($row),post('version'))) throw new DomainException('Product changed. Refresh before replacing it.');
        $path = upload_image($file,'products');
        if (!$path) throw new RuntimeException();
        if (db_exec('UPDATE products SET main_image=? WHERE id=?',[$path,$id])!==1) throw new RuntimeException();
        $committing = true;
        db()->commit();
        $row['main_image']=$path;
        echo json_encode(['url'=>media_url($path),'version'=>photo_version($row)]);
    } catch (Throwable $err) {
        if (db()->inTransaction()) db()->rollBack();
        if ($path && !$committing) @unlink(ROOT_PATH.'/'.$path);
        http_response_code(422);
        echo json_encode(['error'=>$err instanceof DomainException ? $err->getMessage() : 'Save failed. Check upload limits and permissions.']);
    }
    exit;
}
$cats = db_all('SELECT id,name FROM categories ORDER BY name');
$subs = $category ? db_all('SELECT id,name FROM subcategories WHERE category_id=? ORDER BY name',[$category]) : [];
$types = $sub ? db_all('SELECT id,name FROM sub_subcategories WHERE category_id=? AND subcategory_id=? ORDER BY name',[$category,$sub]) : [];
$items = $category && (!$type || $sub) ? db_all("SELECT p.id,p.name,p.product_code,p.main_image,p.is_active FROM products p WHERE $scope ORDER BY p.name,p.id",$params) : [];
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Category images | Labinstro Global</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f6fa;color:#092e4d;font:16px/1.5 system-ui}
main,nav{max-width:1100px;margin:auto;padding:18px}header{background:#082c4d;color:white;border-bottom:4px solid #ea7629}
nav,.bar,.actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap}nav,.bar{justify-content:space-between}a{color:inherit}
h1{font-size:30px;margin:10px 0}p{margin:8px 0 16px}form,.row{display:grid;gap:16px;align-items:center;padding:18px;background:white;border:1px solid #dce4ed;border-radius:10px;margin:10px 0}
form{grid-template-columns:repeat(3,minmax(0,1fr))}select,button,input{border:1px solid #8095aa;border-radius:6px;padding:10px;font:inherit;color:inherit;background:white;max-width:100%}
select{display:block;width:100%;margin-top:6px}button{cursor:pointer;font-weight:600}button:disabled{opacity:.5;cursor:default}
.primary{background:#085594;color:white;border-color:#085594}.bar{position:sticky;top:0;background:#f3f6fa;padding:12px 0;z-index:1}
.row{grid-template-columns:2fr 1fr 1fr 1.2fr;overflow-wrap:anywhere}.row[hidden]{display:none}figure{margin:0;color:#435a72;font-size:14px}
img:not([src]){visibility:hidden}figure:has(img:not([src])){background:linear-gradient(#f2f6f9,#f2f6f9) bottom left/110px 90px no-repeat}img{display:block;object-fit:contain;width:110px;height:90px;border:1px solid #e2e7ea;border-radius:6px}
small,output{display:block;color:#405b74}.bad{color:#a62e10}.ok{color:#006448}#report{white-space:pre-line;overflow-wrap:anywhere;max-height:170px;overflow:auto}
@media(max-width:680px){form{grid-template-columns:1fr}.row{grid-template-columns:1fr 1fr}.name,.actions{grid-column:1/-1}.bar{position:static}}
</style>
<header><nav><strong>LABINSTRO GLOBAL</strong><a href="products.php">Back to products</a></nav></header>
<main><h1>Category images</h1>
<p>Choose a category, then narrow down by subcategory or product type.</p>
<form id="filters">
<?php foreach ([['category','Category',$cats,$category],['sub','Subcategory',$subs,$sub],['type','Product type',$types,$type]] as [$key,$label,$options,$selected]): ?>
<label><?= $label ?><select name="<?= $key ?>" <?= !$options?'disabled':'' ?>>
<option value="0"><?= $key==='category'?'Select category':'All' ?></option>
<?php foreach ($options as $option): ?><option value="<?= (int)$option['id'] ?>" <?= $selected===(int)$option['id']?'selected':'' ?>><?= e($option['name']) ?></option><?php endforeach; ?>
</select></label>
<?php endforeach; ?>
</form>
<?php if ($category && !$items): ?><p>No products in this selection.</p><?php endif; ?>
<?php if ($items): ?>
<p><b><?= count($items) ?> products</b> · Name files after the product name or code. Only unique matches are selected. Choose individual files for any others.</p>
<p>JPG, PNG or WebP · Up to 10 MB each · Converted to WebP, up to 1200 px. Save All replaces only the main photos shown in the preview column.</p>
<div id="csrf"><?= csrf_field() ?></div>
<div class="bar"><input type="file" multiple id="batch" aria-label="Match files" accept="image/png,image/jpeg,image/webp">
<strong id="count" aria-live="polite"></strong><button id="save" class="primary" disabled>Save All</button></div>
<output id="report" aria-live="polite"></output>
<?php foreach ($items as $item): ?>
<article class="row" data-id="<?= (int)$item['id'] ?>" data-version="<?= photo_version($item) ?>" data-code="<?= e($item['product_code']) ?>" data-name="<?= e($item['name']) ?>">
<div class="name"><strong><?= e($item['name']) ?></strong><small><?= e($item['product_code']) ?> · #<?= (int)$item['id'] ?><?= $item['is_active']?'':' · Inactive' ?></small><output></output></div>
<figure>Current<img loading="lazy" alt="<?= $item['main_image']?'Current':'No photo' ?>" <?= $item['main_image']?'src="'.e(media_url($item['main_image'])).'"':'' ?>></figure>
<figure>Preview<img alt="No change"></figure>
<div class="actions"><input type="file" hidden accept="image/png,image/jpeg,image/webp"><button class="pick">Choose photo</button><button class="undo" hidden>Undo</button></div>
</article>
<?php endforeach; endif; ?>
</main>
<script>
const pending=new Map(), filters=document.querySelector('#filters'), rows=[...document.querySelectorAll('article')];
const save=document.querySelector('#save'), batch=document.querySelector('#batch'), report=document.querySelector('#report');
let busy=false;
window.onbeforeunload=e=>{if(pending.size||busy){e.preventDefault();e.returnValue=''}};
filters.onchange=e=>{
 if(pending.size&&!confirm('Discard unsaved photos?')){filters.reset();return}
 pending.clear();
 const selects=[...filters.querySelectorAll('select')];
 selects.slice(selects.indexOf(e.target)+1).forEach(s=>s.value='0');
 filters.submit();
};
function lock(value){
 busy=value;
 document.querySelectorAll('button,input[type=file],select:not([data-empty])').forEach(el=>el.disabled=value);
 save.disabled=busy||!pending.size;
 document.querySelector('#count').textContent=pending.size+' ready';
}
function status(row,text,bad=false){
 const out=row.querySelector('output');out.className=bad?'bad':'ok';out.textContent=text;
}
function clearPhoto(row){
 const preview=row.querySelectorAll('img')[1];
 if(preview.src)URL.revokeObjectURL(preview.src);
 preview.removeAttribute('src');preview.alt='No change';pending.delete(row);
 row.querySelector('.undo').hidden=true;
}
async function prepare(row,file){
 clearPhoto(row);
 try{
  if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>10485760)throw Error();
  const bitmap=await createImageBitmap(file);
  const ratio=Math.min(1,1200/Math.max(bitmap.width,bitmap.height));
  const canvas=document.createElement('canvas');
  canvas.width=Math.max(1,Math.round(bitmap.width*ratio));canvas.height=Math.max(1,Math.round(bitmap.height*ratio));
  const ctx=canvas.getContext('2d');ctx.imageSmoothingQuality='high';
  ctx.drawImage(bitmap,0,0,canvas.width,canvas.height);bitmap.close();
  const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/webp',.85));
  if(!blob||blob.type!=='image/webp'||blob.size>4194304)throw Error();
  pending.set(row,blob);
  const preview=row.querySelectorAll('img')[1];preview.src=URL.createObjectURL(blob);preview.alt='New photo';
  row.querySelector('.undo').hidden=false;
  status(row,file.name+' → WebP · '+Math.ceil(blob.size/1024)+' KB');
  return true;
 }catch{status(row,'Cannot prepare photo. Choose a smaller JPG, PNG or WebP.',true);return false}
}
function key(text){return text.normalize('NFKC').toLowerCase().replace(/[\s_-]+/g,' ').trim()}
const lookup=new Map();
for(const row of rows){
 for(const text of [row.dataset.name,row.dataset.code]){
  const k=key(text);if(!k)continue;
  if(!lookup.has(k))lookup.set(k,new Set());lookup.get(k).add(row);
 }
 const input=row.querySelector('input');
 row.querySelector('.pick').onclick=()=>input.click();
 input.onchange=async()=>{if(!input.files.length)return;lock(true);await prepare(row,input.files[0]);input.value='';lock(false)};
 row.querySelector('.undo').onclick=()=>{clearPhoto(row);status(row,'');lock(false)};
}
if(rows.length){
 filters.querySelectorAll(':disabled').forEach(s=>s.dataset.empty='1');
 lock(false);
 batch.onchange=async()=>{
  lock(true);
  const matches=new Map(), skipped=[];
  for(const file of batch.files){
   const set=lookup.get(key(file.name.replace(/\.[^.]+$/,'')));
   if(set?.size!==1){skipped.push(file.name+' — '+(set?'multiple matches':'no match'));continue}
   const row=[...set][0];
   if(!matches.has(row))matches.set(row,[]);
   matches.get(row).push(file);
  }
  for(const [row,files] of matches){
   if(files.length>1||pending.has(row)){skipped.push(files.map(f=>f.name).join(', ')+' — duplicate or already selected');continue}
   report.textContent='Preparing '+files[0].name;
   if(!await prepare(row,files[0]))skipped.push(files[0].name+' — invalid image');
  }
  report.textContent=skipped.length?'Skipped · choose manually if needed\n'+skipped.join('\n'):'Review the previews before saving.';
  batch.value='';lock(false);
 };
 save.onclick=async()=>{
  if(!pending.size||!confirm('Update main photos for '+pending.size+' products?'))return;
  lock(true);
  const csrf=document.querySelector('#csrf input');
  let done=0,total=pending.size;
  for(const [row,blob] of [...pending]){
   report.textContent='Saving '+row.dataset.name;
   const form=new FormData();
   form.append(csrf.name,csrf.value);form.append('id',row.dataset.id);form.append('version',row.dataset.version);
   form.append('photo',blob,'product.webp');
   try{
    const res=await fetch(location.href,{method:'POST',body:form,redirect:'error'});
    if(!res.headers.get('content-type')?.includes('application/json'))throw Error();
    const data=await res.json();
    if(!res.ok||!data.url){status(row,data.error||'Not saved',true);continue}
    row.dataset.version=data.version;row.querySelector('img').src=data.url;row.querySelector('img').alt='Current';
    clearPhoto(row);status(row,'Saved');done++;
   }catch{status(row,'Save unconfirmed. Check login and connection.',true);break}
  }
  report.textContent='Saved '+done+' of '+total+'. '+(pending.size?'Review remaining rows before retrying.':'');
  lock(false);
 };
}
</script></html>
