<?php
declare(strict_types=1);
if (!isset($member['id'])) exit;
$monthly=db_all("SELECT month_key,currency,SUM(earned) earned,SUM(payout) payout FROM (
 SELECT DATE_FORMAT(confirmed,'%Y-%m') month_key,currency,commission earned,0 payout
 FROM partner_leads WHERE member_id=? AND confirmed IS NOT NULL
 UNION ALL
 SELECT DATE_FORMAT(paid,'%Y-%m'),currency,0,commission FROM partner_leads WHERE member_id=? AND paid IS NOT NULL
) entries GROUP BY month_key,currency ORDER BY month_key DESC,currency",[$member['id'],$member['id']]);
?>
<article><h2>Monthly earnings</h2>
<?php if (!$monthly): ?>Confirmed commissions and payouts will appear here.
<?php else: ?><table><tr><th>Month (UTC)</th><th>Currency</th><th>Earned</th><th>Paid out</th></tr>
<?php foreach ($monthly as $month): ?><tr><?php foreach ($month as $value): ?><td><?= e((string)$value) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</table><?php endif; ?></article>
<?php if ($member['status']==='active'): ?>
<div class="panels">
<article id="share"><h2>Share a product</h2>
<form method="get" action="#share"><label>Product name or code<input name="item" required maxlength="80" value="<?= e(get('item')) ?>"></label>
<button class="btn btn-primary">Find products</button></form>
<?php
$term=mb_substr(get('item'),0,80);
if ($term!==''):
    $like='%'.strtr($term,['!'=>'!!','_'=>'!_','%'=>'!%']).'%';
    $matches=db_all("SELECT name,product_code,slug FROM products WHERE is_active=1 AND
        (name LIKE ? ESCAPE '!' OR product_code LIKE ? ESCAPE '!') ORDER BY product_code=? DESC,name LIMIT 12",[$like,$like,$term]);
    if (!$matches) echo '<p>No matches. Try a shorter name.</p>';
    foreach ($matches as $product): ?>
<label><?= e($product['name'].' · '.$product['product_code']) ?>
<input readonly onclick="this.select()" value="<?= e(SITE_URL.'/product/'.rawurlencode(public_product_slug($product['slug'])).'/?ref='.$member['code']) ?>"></label>
<?php endforeach; endif; ?>
</article>
<article><h2>Commission calculator</h2>
<label>Currency <select id="calc-unit"><option>INR</option><option>USD</option></select></label>
<label>Eligible order amount<input id="calc-value" type="number" min="1" max="999999999999" step=".01" value="1000"></label>
<p>Estimate at <?= e($member['rate']) ?>%</p>
<h2><output id="estimate"></output></h2>
<p>Final earnings depend on payment confirmation and the rate recorded at enquiry time.</p></article>
</div>
<article><h2>Marketing banners</h2><p>Choose a size, download the PNG and link it to your referral URL. Disclose your commission when sharing.</p>
<label>Format <select id="creative"><option value="400">Wide · 1200 × 400</option><option value="1200">Square · 1200 × 1200</option></select></label>
<canvas id="art" width="1200" height="400" style="width:100%;max-width:600px;display:block;margin:16px 0" aria-label="Labinstro Global laboratory equipment banner"></canvas>
<a class="btn btn-primary" id="download" download="labinstro-partner.png">Download PNG</a></article>
<script>
(()=>{
 const value=document.querySelector('#calc-value'), unit=document.querySelector('#calc-unit');
 const calculate=()=>{
   const amount=Math.round(value.valueAsNumber*100);
   const result=amount>0 && value.validity.valid ? Number((BigInt(amount)*BigInt(<?= (int)round((float)$member['rate']*100) ?>)+5000n)/10000n)/100 : null;
   document.querySelector('#estimate').textContent=result===null?'Enter a valid amount':unit.value+' '+result.toFixed(2);
 };
 value.oninput=unit.onchange=calculate;
 calculate();
 const canvas=document.querySelector('#art'),ctx=canvas.getContext('2d'),format=document.querySelector('#creative');
 function render(){
  const h=canvas.height=Number(format.value);
  const square=h===1200;
  ctx.fillStyle='#082c49';ctx.fillRect(0,0,1200,h);
  ctx.fillStyle='#fb8034';ctx.fillRect(0,0,16,h);
  ctx.save();ctx.translate(square?600:990,square?355:195);
  if(square)ctx.scale(1.6,1.6);
  ctx.fillStyle='#104774';ctx.beginPath();ctx.arc(0,0,173,0,2*Math.PI);ctx.fill();
  ctx.strokeStyle='#fff';ctx.lineWidth=10;ctx.lineJoin='round';
  ctx.stroke(new Path2D('M-52 -116 H52 M-32 -116 V-42 L-100 78 Q-115 108 -80 108 H80 Q115 108 100 78 L32 -42 V-116'));
  ctx.fillStyle='#36c6cc';ctx.fill(new Path2D('M-51 26 Q-25 6 6 26 T51 26 L85 90 H-85 Z'));
  ctx.fillStyle='#ff8834';
  for(const [x,y,r] of [[-8,-16,10],[11,-50,6],[-12,-77,5]]){ctx.beginPath();ctx.arc(x,y,r,0,2*Math.PI);ctx.fill()}
  ctx.restore();
  ctx.fillStyle='#fff';ctx.font='bold 32px Arial';ctx.fillText('LABINSTRO GLOBAL',65,65);
  ctx.font='bold '+(square?82:62)+'px Georgia';ctx.fillText('Laboratory equipment',65,h-(square?435:218));
  ctx.font=(square?42:32)+'px Arial';ctx.fillStyle='#c4e6ff';ctx.fillText('Explore the catalogue and request a quote',65,h-(square?340:159));
  ctx.fillStyle='#ff8834';ctx.font='bold 36px Arial';ctx.fillText('labinstroglobal.com',65,h-(square?185:85));
  ctx.fillStyle='#fff';ctx.font='23px Arial';ctx.fillText('Affiliate link · I may earn a commission',65,h-32);
  document.querySelector('#download').href=canvas.toDataURL('image/png');
 }
 format.onchange=render;render();
})();
</script>
<?php endif; ?>
