<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/auth.php';
require_admin();
require_once dirname(__DIR__).'/includes/legacy-catalogue.php';
[$expectedPaths, $legacyProducts] = legacy_catalogue_rules();
foreach ($legacyProducts as $oldPath => $rule) $expectedPaths[$oldPath] = $rule[0];
header('Cache-Control: no-store');
if (isset($_GET['links_after'])) {
    header('Content-Type: application/json');
    echo json_encode(public_product_rows(db_all('SELECT id,name,slug FROM products WHERE is_active=1 AND id>? ORDER BY id LIMIT 20', [max(0,(int)get('links_after'))])));
    exit;
}
$adminTitle='Website Audit';
$checks=['image'=>'Missing photo','large'=>'Large photo (>250 KB)','short'=>'Missing summary','desc'=>'Missing description',
    'titledup'=>'Repeated SEO title','metadup'=>'Repeated meta description','bodydup'=>'Repeated product description',
    'seo'=>'SEO fields empty','alt'=>'ALT field empty','duplicate'=>'Repeated name or code','link'=>'Product / category path'];
$counts=array_fill_keys(array_keys($checks),0);
$filter=get('issue');
if (!isset($checks[$filter])) $filter='';
$page=max(1,(int)get('page'));
$skip=($page-1)*40;
$total=$found=$cursor=$remote=0;
$results=[];
$duplicates=[];
$seoNames=[];
$expectedProducts=[];
$repeatFields=['seo_title'=>'titledup','meta_description'=>'metadup','description'=>'bodydup'];
foreach ($repeatFields as $field=>$issue) {
    foreach (db_all("SELECT SHA2(LOWER(TRIM($field)),256) AS fingerprint FROM products
        WHERE is_active=1 AND TRIM($field)<>'' GROUP BY fingerprint HAVING COUNT(*)>1") as $match) {
        $duplicates[$issue][$match['fingerprint']]=true;
    }
}
foreach (['name','product_code','slug'] as $column) {
    foreach (db_all("SELECT LOWER(TRIM($column)) AS value_found FROM products WHERE is_active=1 AND TRIM($column)<>''
        GROUP BY LOWER(TRIM($column)) HAVING COUNT(*)>1") as $duplicate) {
        $duplicates[$column][$duplicate['value_found']]=true;
    }
}
function audit_missing(?string $text): bool {
    return trim(str_replace(["\xc2\xa0",'&nbsp;'],' ',strip_tags((string)$text)))==='';
}
function local_asset(string $path): ?string {
    if (str_starts_with($path,SITE_URL.'/')) $path=substr($path,strlen(SITE_URL));
    if (preg_match('~^(https?:)?//~i',$path)) return null;
    $path=ltrim($path,'/');
    if (!$path || str_contains($path,'..') || str_contains($path,"\0")) return '';
    $resolved=realpath(ROOT_PATH.'/'.$path);
    return $resolved && str_starts_with($resolved,realpath(ROOT_PATH).'/') && is_file($resolved) ? $resolved : '';
}
do {
    $batch=db_all("SELECT p.id,p.name,p.slug,p.canonical_url,p.robots,p.main_image,p.product_code,p.image_alt,p.category_id,p.subcategory_id,p.sub_subcategory_id,
        LEFT(p.short_description,4096) brief,LEFT(p.description,4096) details,p.seo_title,p.meta_description,
        SHA2(LOWER(TRIM(p.seo_title)),256) titledup,
        SHA2(LOWER(TRIM(p.meta_description)),256) metadup,
        SHA2(LOWER(TRIM(p.description)),256) bodydup,
        c.slug cs,s.slug ss,t.slug ts
        FROM products p LEFT JOIN categories c ON c.id=p.category_id AND c.is_active=1
        LEFT JOIN subcategories s ON s.id=p.subcategory_id AND s.category_id=c.id AND s.is_active=1
        LEFT JOIN sub_subcategories t ON t.id=p.sub_subcategory_id AND t.category_id=c.id AND t.subcategory_id=s.id AND t.is_active=1
        WHERE p.is_active=1 AND p.id>? ORDER BY p.id LIMIT 250",[$cursor]);
    foreach ($batch as $r) {
        $cursor=(int)$r['id'];
        $total++;
        $issues=[];
        $seoNames[]=$r['name'];
        // Compare active, self-canonical products only. Respect intentional exclusions.
        if ($r['cs'] && preg_match('/^index\b/i', trim((string)$r['robots'])) && trim($r['slug']) !== '') {
            $slug = public_product_slug($r['slug']);
            $canonical = rtrim(trim((string)$r['canonical_url']),'/');
            if ($slug !== $r['slug'] || $canonical === '' || $canonical === SITE_URL.'/product/'.$slug) {
                $expectedProducts['/product/'.$slug.'/'] = true;
            }
        }
        foreach ($repeatFields as $issue) {
            if (isset($duplicates[$issue][$r[$issue]])) $issues[]=$issue;
        }
        $file=local_asset(trim((string)$r['main_image']));
        if ($file===null) $remote++;
        elseif (!$file || !filesize($file) || str_contains($file,'placeholder-product')) $issues[]='image';
        elseif (filesize($file)>256000) $issues[]='large';
        if (audit_missing($r['brief'])) $issues[]='short';
        if (audit_missing($r['details'])) $issues[]='desc';
        if (audit_missing($r['seo_title']) || audit_missing($r['meta_description'])) $issues[]='seo';
        if (audit_missing($r['image_alt'])) $issues[]='alt';
        foreach (['name','product_code'] as $key) {
            if (isset($duplicates[$key][mb_strtolower(trim((string)$r[$key]))])) {
                $issues[]='duplicate';
                break;
            }
        }
        if (!$r['cs'] || ($r['subcategory_id'] && !$r['ss']) || ($r['sub_subcategory_id'] && !$r['ts'])
            || !trim($r['slug']) || preg_match('~[/?#\s]~',$r['slug']) || isset($duplicates['slug'][mb_strtolower(trim($r['slug']))])) $issues[]='link';
        foreach ($issues as $i) $counts[$i]++;
        if (!$issues || ($filter && !in_array($filter,$issues,true))) continue;
        if ($found++ >= $skip && count($results)<40) $results[]=[$r,$issues];
    }
} while (count($batch)===250);
$badPdfs=[];
foreach (db_all('SELECT file_path,title FROM catalogues WHERE is_active=1') as $pdf) {
    if (!local_asset((string)$pdf['file_path'])) $badPdfs[]=$pdf['title'];
}
// Count saved quotation requests, not clicks, and never display unverified form text.
$quoteMarkets = [];
foreach (country_list_public() as $marketRow) $quoteMarkets[$marketRow['slug']] = $marketRow['name'];
$quoteCounts = [];
$quoteTotals = [0,0];
$recent = db()->query("SELECT source_url, CASE WHEN created_at >= NOW() - INTERVAL 30 DAY THEN 0 ELSE 1 END AS period_no
    FROM rfq_requests WHERE created_at >= NOW() - INTERVAL 60 DAY");
while ($entry = $recent->fetch(PDO::FETCH_ASSOC)) {
    $period = (int)$entry['period_no'];
    $quoteTotals[$period]++;
    $source = (string)$entry['source_url'];
    if (!str_starts_with($source,SITE_URL.'/request-quote.php?')) continue;
    parse_str((string)parse_url($source, PHP_URL_QUERY),$query);
    $key = $query['market'] ?? '';
    if (!is_string($key) || !isset($quoteMarkets[$key])) continue;
    $quoteCounts[$key] ??= [0,0];
    $quoteCounts[$key][$period]++;
}
$events=[];
if (db_one("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='sales_mail_events'")) {
    $events=db_all('SELECT * FROM sales_mail_events ORDER BY id DESC LIMIT 10');
}
// Check this web request, without exposing cached script names or other sites' statistics.
$opcacheReport = (static function (): string {
    if (!extension_loaded('Zend OPcache')) {
        return 'Not loaded for this PHP version. Ask your host about enabling the extension.';
    }
    $enabled = ini_get('opcache.enable');
    if ($enabled !== false && filter_var($enabled, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === false) {
        return 'Disabled in PHP settings. Ask your host about enabling OPcache for this domain.';
    }
    if (function_exists('opcache_get_status')) {
        try {
            // Shared hosting may restrict this API and emit a warning.
            $status = @opcache_get_status(false);
            if (isset($status['opcache_enabled'])) {
                return $status['opcache_enabled'] ? 'Active' : 'Inactive for this request';
            }
        } catch (Throwable $ignored) {
            // Keep the rest of the audit available if the host blocks the check.
        }
    }
    return 'Status unavailable. The extension is loaded, but the host may restrict status checks.';
})();
// Historical numeric suffixes are candidates only. Never redirect based on a name.
$candidates = [
    'eye-model-kit-2',
    'head-of-water-unit-lien-8000-26-2',
    'heat-conductivity-bar-set-lien-8000-28-2',
    'hope-s-apparatus-lien-8000-29-2',
    'hypsometer-regnault-s-lien-8000-30-2',
    'ice-melting-kit-lien-8000-31-2',
    'igen-hausz-s-apparatus-lien-8000-32-2',
    'immersion-heater-12-v-lien-8000-33-2',
    'lamp-unit-tripple-lien-8000-34-2',
    'polarimeter-tube-2',
    'polarimeter-tube-3',
    'ray-box-2',
    'spectrometer-student-2'
];
$slugs = array_values(array_unique(array_merge($candidates, preg_replace('/-[23]$/', '', $candidates))));
$slots = implode(',',array_fill(0,count($slugs),'?'));
$matches = [];
foreach (db_all("SELECT slug,product_code,is_active,canonical_url,robots FROM products WHERE slug IN ($slots)",$slugs) as $match) {
    $matches[$match['slug']][] = $match;
}
$productReview = [];
foreach ($candidates as $slug) {
    $base = substr($slug,0,-2);
    $original = $matches[$slug] ?? [];
    $preferred = $matches[$base] ?? [];
    $reason = 'Check both records';
    if (count($original)>1 || count($preferred)>1) $reason = 'Multiple rows for one URL';
    elseif (!$preferred || !$preferred[0]['is_active']) $reason = 'Base product unavailable';
    elseif (!$original || !$original[0]['is_active']) $reason = 'Old product absent or inactive';
    else {
        $code = trim((string)$original[0]['product_code']);
        $other = trim((string)$preferred[0]['product_code']);
        $canonical = rtrim(trim((string)$original[0]['canonical_url']),'/');
        if (!$code || !$other) $reason = 'Missing code. Check specifications';
        elseif (strcasecmp($code,$other)!==0) $reason = 'Different codes. Keep separate for review';
        elseif ($canonical===SITE_URL.'/product/'.$base) $reason = 'Matching code and canonical points to base';
        else $reason = 'Matching code. Compare specifications';
    }
    $productReview[] = ['slug'=>$slug,'base'=>$base,'assessment'=>$reason];
}
require __DIR__.'/layout-start.php';
?>
<style>
.audit{color:#10324e;max-width:1180px;margin:auto;padding:8px;overflow-wrap:anywhere}
.audit a{color:#07518b;text-decoration:underline}.audit .tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:10px}
.audit .tiles a,.audit section{border-radius:10px;padding:16px;background:white;border:1px solid #d7e1ec}
.audit .tiles a{text-decoration:none}.audit .tiles a:hover,.audit .tiles a[aria-current=true]{border-color:#07518b;background:#eaf5ff}
.audit strong{display:block;font-size:26px}.audit section{margin:16px 0;overflow:auto}.audit th,.audit td{padding:10px;text-align:left;border-bottom:1px solid #dae3eb;vertical-align:top}
.audit table{width:100%;min-width:550px}.audit p{line-height:1.5}.audit h2{font-size:20px}
</style>
<div class="audit">
<section id="link-check">
<h2>Live website check</h2>
<p>Check the enquiry pages, <?= count($expectedPaths) ?> old catalogue links and the sitemap in one run. Keep this tab open. The check runs one request at a time and never submits a form.</p>
<button type="button" class="btn" id="map-scan" disabled>Check website</button>
<button type="button" class="btn" id="map-quick" disabled>Check key pages and old links only</button>
<button type="button" class="btn" id="map-download" disabled>Download results</button>
<p><progress id="map-meter" aria-label="Links checked" value="0" max="1"></progress> <output id="map-progress">Loading sitemap…</output></p>
<small>Checks HTTP status, final address and the presence of the contact form. The old /contact.php redirect is tested separately. Google indexing and page content require separate review. An original page that still works can take priority over its redirect.</small>
<ul id="map-errors"></ul>
</section>

<section id="product-review">
<h2>Similar product URLs</h2>
<p>These <?= count($productReview) ?> pairs come from the December 22 export. The comparison uses the current catalogue. Check specifications before merging products. No records are changed.</p>
<details><summary>View comparisons</summary>
<table><thead><tr><th>Old product</th><th>Base product</th><th>Assessment</th></tr></thead><tbody>
<?php foreach ($productReview as $pair): ?>
<tr>
<?php foreach (['slug','base'] as $key): $item=$matches[$pair[$key]][0] ?? null; ?>
<td><?= e($pair[$key]) ?><br><?= e((string)($item['product_code'] ?? '')) ?>
<?php if (!empty($item['is_active'])): ?><a href="<?= e(SITE_URL.'/product/'.$pair[$key].'/') ?>">View</a> · <?= e((string)$item['robots']) ?><?php endif; ?></td>
<?php endforeach; ?>
<td><?= e($pair['assessment']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></details>
</section>
<section id="php-status">
<h2>PHP server status</h2>
<p><b>OPcache</b> · <?= e($opcacheReport) ?></p>
<p>PHP <?= e(PHP_VERSION) ?> · <?= PHP_SAPI === 'fpm-fcgi' ? 'PHP-FPM' : e(PHP_SAPI) ?> · Memory limit <?= e((string)ini_get('memory_limit')) ?></p>
<small>Checked on this page load. OPcache speeds up PHP execution. Browser and CDN caching are separate.</small>
</section>
<section id="seo">
<h2>SEO Manager</h2>
<h3>Latest IndexNow submission</h3>
<p><?= e(setting('indexnow_last_result', 'No response recorded yet. Check after the next published product change.')) ?></p>
<p>Receipt confirms delivery only. Search engines decide whether to index each URL.</p>
<p><a href="index-review.php">Indexing monitor and product variant review</a></p>
<p id="bing-result" data-bing="<?= e(trim(setting('bing_verification',''))) ?>">Checking Bing verification tag…</p>
<p><a href="https://www.bing.com/webmasters/" rel="noopener" target="_blank">Bing Webmaster Tools</a> · Import the verified Search Console property or save your Bing token in <a href="analytics.php">Analytics</a>. Check <a href="https://analytics.google.com/" target="_blank" rel="noopener">GA4 Realtime</a> to confirm events.</p>
<p>Missing titles, descriptions and image labels use product data on the public page. Custom fields take priority. Review repeated text before making changes.</p>
<h3>Google Search Console</h3>
<p id="ownership" data-token="<?= e(trim(setting('gsc_verification',''))) ?>">Checking verification tag…</p>
<p><a href="analytics.php">Save HTML tag content</a> ·
<a href="https://search.google.com/search-console?resource_id=<?= rawurlencode(SITE_URL.'/') ?>" target="_blank" rel="noopener">Verify the URL-prefix property</a> ·
<a href="https://search.google.com/search-console/sitemaps?resource_id=<?= rawurlencode(SITE_URL.'/') ?>" target="_blank" rel="noopener">Submit sitemap.xml</a></p>
<p>Check indexing and inbound links in Search Console. Tag detection alone cannot confirm ownership or DNS verification.</p>
<details><summary>Compare competitor keywords</summary>
<p>Paste public product titles or headings, one per line. This compares phrases against active product names in your catalogue. Counts are mentions, not search volume.</p>
<textarea id="headings" aria-label="Competitor headings" maxlength="12000" rows="5" style="width:100%"></textarea>
<button class="btn" id="compare-terms">Compare phrases</button>
<ol id="phrases"></ol></details>
<details><summary>Backlink opportunities</summary>
<p>Start with existing distributors, trade associations and exhibition profiles. Check whether each relevant listing links to your current category or product page. Only request accurate, editorial listings. Review new referring sites under Links in Search Console.</p>
<a href="https://search.google.com/search-console/links?resource_id=<?= rawurlencode(SITE_URL.'/') ?>" target="_blank" rel="noopener">Review referring sites</a></details>
</section>
<script>
(()=>{
 const words=text=>text.toLowerCase().match(/[\p{L}\p{N}]+/gu)||[];
 const catalog=new Set();
 function pairs(text,visit){
   const list=words(text);
   for(let i=1;i<list.length;i++)visit(list[i-1]+' '+list[i]);
 }
 for(const name of <?= json_encode($seoNames,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE) ?>) pairs(name,p=>catalog.add(p));
 document.querySelector('#compare-terms').onclick=()=>{
   const freq=new Map();
   for(const line of document.querySelector('#headings').value.split(/\n/))pairs(line,p=>freq.set(p,1+(freq.get(p)||0)));
   const out=document.querySelector('#phrases');
   out.textContent=freq.size?'':'Enter at least two words on one line.';
   for(const [phrase,count] of [...freq].sort((a,b)=>b[1]-a[1]).slice(0,30)){
     const li=document.createElement('li');
     li.textContent=phrase+' × '+count+(catalog.has(phrase)?' · In catalogue':' · Review relevance');
     out.append(li);
   }
 };
})();
</script>

<section>
<h2>Automatic checks on page load</h2>
<p>XML sitemap · <span id="xml-result" role="status">Checking…</span></p>
<p>Product URLs in sitemap · <span id="product-coverage">Awaiting a valid sitemap</span></p>
<small>Compares active products that allow indexing and have no alternate canonical. Google decides which URLs to index.</small>
<p>Google Analytics · <span id="ga-result" data-ga="<?= e(setting('ga4_id')) ?>" data-gtm="<?= e(setting('gtm_id')) ?>" role="status">Checking…</span></p>
<small>Checks sitemap structure and homepage markup. Use GA4 Realtime to confirm event delivery.</small>
</section>
<script>
(() => {
  const scan=document.querySelector('#map-scan');
  const expected=<?= json_encode($expectedPaths, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
  const download=document.getElementById('map-download');
  const meter=document.getElementById('map-meter');
  const progress=document.getElementById('map-progress');
  const errors=document.getElementById('map-errors');
  let productCoverage=null;
  const jobs=new Map();
  const origin=location.origin;
  for (const path of ['/', '/contact.php', '/request-quote.php', '/products.php', '/robots.txt']) {
    jobs.set(origin+path, '');
  }
  jobs.set(origin+'/contact/', '');
  jobs.set(origin+'/contact.php', origin+'/contact/');
  for (const [source, target] of Object.entries(expected)) {
    jobs.set(origin+'/'+source, origin+'/'+target+'/');
  }
  const quick=document.getElementById('map-quick');
  const keyPages=[...jobs];
  quick.onclick=()=>{
    queue=keyPages;
    meter.max=queue.length;
    scan.click();
  };
  let queue=[], offset=0, running=false, pause=false, issues=0;
  const results=[];
  function status(label) {
    meter.value=offset;
    progress.textContent=label+' · '+offset+' of '+queue.length+' checked · '+issues+' to review';
  }
  download.onclick=()=>{
    const data=JSON.stringify({productCoverage,mailAttempts:<?= json_encode(array_count_values(array_column($events,'result')), JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>,
      productReview:<?= json_encode($productReview, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>,checkedAt:new Date().toISOString(),total:queue.length,checked:offset,
      sitemap:document.getElementById('xml-result').textContent,results},null,2);
    const a=document.createElement('a');
    a.href=URL.createObjectURL(new Blob([data],{type:'application/json'}));
    a.download='Labinstro-website-check.json';
    a.click();
    setTimeout(()=>URL.revokeObjectURL(a.href),10000);
  };
  scan.onclick=async()=>{
    if(running){ pause=true; scan.disabled=true; return; }
    running=true;
    quick.disabled=true;
    pause=false;
    scan.textContent='Pause';
    let consecutiveErrors=0;
    while(offset<queue.length && !pause){
      const [url,target]=queue[offset];
      const row={url,target,status:null,finalUrl:'',issue:''};
      try {
        const request=method=>fetch(url,{method,mode:'same-origin',credentials:'omit',
          cache:'no-store',referrerPolicy:'no-referrer',signal:AbortSignal.timeout(15000)});
        const contact=url===origin+'/contact/';
        row.method=contact?'GET':'HEAD';
        let res=await request(row.method).catch(()=>null);
        // Retry only known public pages. Never GET arbitrary sitemap actions.
        if(target && (!res || [405,409,501].includes(res.status))){
          row.headStatus=res?.status ?? null;
          row.method='GET';
          res=await request('GET');
          if(res.body) await res.body.cancel().catch(()=>{});
        }
        if(!res) throw Error('No response');
        row.status=res.status;
        row.finalUrl=res.url;
        if(!res.ok) row.issue='HTTP '+res.status;
        else if(target && !res.redirected) row.issue='Original page still served';
        else if(target && res.url!==target) row.issue='Different destination';
        else if(!target && res.redirected) row.issue='Unexpected redirect';
        else if(!target && /\bnoindex\b/i.test(res.headers.get('X-Robots-Tag')||'')) row.issue='Noindex header';
        if(contact && !row.issue && !(await res.text()).includes('id="contact-enquiry"'))
          row.issue='Contact form missing';
      } catch { row.issue='Network, timeout or off-site redirect'; }
      if(row.issue){
        issues++;
        if(issues<=30){
          const li=document.createElement('li');
          li.textContent=row.issue+' · '+url;
          errors.append(li);
        } else if(issues===31) errors.append('Download results for the remaining entries.');
      }
      results.push(row);
      offset++;
      download.disabled=false;
      consecutiveErrors=(!row.status || row.status>=500) ? consecutiveErrors+1 : 0;
      if(row.status===429 || consecutiveErrors>=3) pause=true;
      status('Checking');
      if(!pause) await new Promise(resolve=>setTimeout(resolve,500));
    }
    running=false;
    scan.disabled=offset===queue.length;
    scan.textContent=scan.disabled?'Check complete':'Resume';
    status(scan.disabled?'Complete':(consecutiveErrors>=3 || results.at(-1)?.status===429?'Paused after server or network errors':'Paused'));
  };
  async function check(id,path,verify) {
    const result = document.getElementById(id);
    try {
      const response = await fetch(path,{cache:'no-store',signal:AbortSignal.timeout(20000)});
      if (!response.ok) throw Error('HTTP '+response.status);
      result.textContent = verify(await response.text(),result.dataset);
    } catch (err) {
      if(id==='ga-result')document.querySelector('#bing-result').textContent='Bing homepage check failed';
      if(id==='ga-result')document.querySelector('#ownership').textContent='Homepage check failed';
      result.textContent = 'Check failed · '+err.message;
    }
  }
  check('xml-result','../sitemap.xml',text => {
    const root = new DOMParser().parseFromString(text,'application/xml').documentElement;
    const ns = 'http://www.sitemaps.org/schemas/sitemap/0.9';
    if (root.localName !== 'urlset' || root.namespaceURI !== ns || !root.childElementCount)
      throw Error('Expected a nonempty sitemap urlset');
    if (root.childElementCount > 50000 || new Blob([text]).size > 52428800)
      throw Error('Split this sitemap into smaller files');
    const seen = new Set();
    let invalid = 0, duplicates = 0;
    for (const row of root.children) {
      const loc = row.getElementsByTagNameNS(ns,'loc');
      try {
        if (row.localName !== 'url' || row.namespaceURI !== ns || loc.length !== 1 || loc[0].parentNode !== row) throw Error();
        const value = loc[0].textContent.trim();
        const url = new URL(value);
        if (url.origin !== location.origin || url.hash || value.length >= 2048 || /\s/.test(value)) throw Error();
        if (seen.has(url.href)) duplicates++;
        seen.add(url.href);
      } catch { invalid++; }
    }
    for(const value of seen){
      const u=new URL(value);
      if(!u.search && !u.username && !u.password && !/^\/(admin|config|includes|database)(\/|$)/i.test(u.pathname)
          && !jobs.has(value)) jobs.set(value,'');
    }
    if (invalid || duplicates) return 'Review · '+invalid+' invalid entries, '+duplicates+' duplicates';
    if (!seen.has(new URL('../',location.href).href)) return 'Homepage missing';
    const paths=<?= json_encode(array_keys($expectedProducts), JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
    const missing=paths.filter(path=>!seen.has(origin+path));
    productCoverage={expected:paths.length,missing};
    document.getElementById('product-coverage').textContent=(paths.length-missing.length)+' of '+paths.length+
      (missing.length?' · Download results for missing URLs':'');
    return 'Passed · '+seen.size+' unique URLs';
  }).finally(()=>{
    queue=[...jobs];
    meter.max=queue.length;
    scan.disabled=quick.disabled=false;
    status('Ready');
  });
  check('ga-result','../',(text,{ga,gtm}) => {
    const bing=document.querySelector('#bing-result');
    const key=bing.dataset.bing;
    bing.textContent=!key?'Bing meta token empty. Check imported or DNS verification in Bing.':text.includes('<meta name="msvalidate.01" content="'+key+'"')?'Bing verification tag found. Confirm ownership in Bing.':'Bing tag missing from homepage.';
    const gsc=document.querySelector('#ownership');
    const token=gsc.dataset.token;
    gsc.textContent=!token?'No verification token saved.':text.includes('<meta name="google-site-verification" content="'+token+'"')?'Verification tag detected on homepage.':'Saved token missing from homepage.';
    if (!ga) {
      if (!gtm) return 'GA4 and Tag Manager IDs are empty';
      return /^GTM-[A-Z0-9]+$/.test(gtm) && text.includes('gtm.js') && text.includes(gtm)
        ? 'Tag Manager found. Verify GA4 inside the container.' : 'Check Tag Manager ID and homepage snippet';
    }
    if (!/^G-[A-Z0-9]+$/.test(ga)) return 'Invalid GA4 measurement ID format';
    if (!text.includes('https://www.googletagmanager.com/gtag/js?id='+ga+'"') || !text.includes('gtag("config","'+ga+'")'))
      return 'GA4 loader or configuration missing for '+ga;
    return 'GA4 tag found · '+ga+(gtm ? ' · Check for duplicate tracking via Tag Manager' : '');
  });
})();
</script>
<p><b><?= $total ?> active products</b> · Select a check to review products. Counts can overlap. SEO and ALT checks show blank fields even when the site displays fallback text.</p>
<div class="tiles">
<?php foreach ($checks as $k=>$label): ?><a aria-current="<?= $filter===$k?'true':'false' ?>" href="?issue=<?= e($k) ?>"><strong><?= $counts[$k] ?></strong><?= e($label) ?></a><?php endforeach; ?>
</div>
<section><h2><?= e($checks[$filter]??'Products to review') ?> · <?= $found ?></h2>
<p><a href="website-audit.php">All issues</a> · <a href="category-images.php">Bulk Image Upload</a> · <a href="../sitemap.xml" target="_blank" rel="noopener">Sitemap</a></p>
<p><?= function_exists("imagewebp") ? "WebP thumbnails supported." : "WebP thumbnails unavailable. Check PHP GD in hosting settings." ?> Local file and database checks only. <?= $remote ?> external images unverified. Repeated names may be valid variants. Review before editing.</p>
<?php if ($results): ?>
<table><thead><tr><th>Product</th><th>Review</th><th>Action</th></tr></thead><tbody>
<?php foreach ($results as [$r,$issues]): ?>
<tr><td><?= e($r['name']) ?><br><?= e($r['product_code']) ?></td>
<td><?= e(implode(' · ',array_map(fn($key)=>$checks[$key],$issues))) ?></td>
<td><a href="product-edit.php?id=<?= (int)$r['id'] ?>">Edit</a> · <a href="category-images.php?category=<?= (int)$r['category_id'] ?>&amp;sub=<?= (int)$r['subcategory_id'] ?>&amp;type=<?= (int)$r['sub_subcategory_id'] ?>">Images</a>
<?php if (!in_array('link',$issues,true)): ?> · <a href="../product/<?= rawurlencode(public_product_slug($r['slug'])) ?>/" target="_blank" rel="noopener">View</a><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php endif; ?>
<?php if ($page>1): ?><a href="?issue=<?= e($filter) ?>&amp;page=<?= $page-1 ?>">Previous</a><?php endif; ?>
<?php if ($found>$skip+40): ?><a href="?issue=<?= e($filter) ?>&amp;page=<?= $page+1 ?>">Next 40</a><?php endif; ?>
</section>
<section><h2>Check live product links</h2>
<p>Check up to 20 active product pages at a time. Each check requests a page on this site. Redirects are reported separately.</p>
<button class="btn" type="button" id="scan">Check next links</button>
<output id="progress" aria-live="polite"></output><ul id="failures"></ul>
<script>
(()=>{
 const button=document.getElementById('scan'), progress=document.getElementById('progress');
 let cursor=0,checked=0,problems=0;
 button.onclick=async()=>{
   button.disabled=true;
   try {
     const batch=await fetch('?links_after='+cursor);
     if(!batch.ok)throw Error();
     const items=await batch.json();
     for(const item of items){
       let issue='';
       const controller=new AbortController(), timer=setTimeout(()=>controller.abort(),10000);
       try {
         const response=await fetch('../product/'+encodeURIComponent(item.slug)+'/',{method:'HEAD',redirect:'manual',signal:controller.signal,cache:'no-store'});
         if(response.type==='opaqueredirect')issue='Redirect';
         else if(!response.ok)issue='HTTP '+response.status;
       } catch { issue='Network error or timeout' } finally { clearTimeout(timer) }
       if(issue){
         const line=document.createElement('li');
         line.textContent=issue+' · #'+item.id+' '+item.name;
         document.getElementById('failures').append(line);
         problems++;
       }
       cursor=item.id;
       progress.textContent=' Checked '+(++checked)+' · Review '+problems;
       await new Promise(resolve=>setTimeout(resolve,300));
     }
     if(items.length<20){button.textContent='Check complete';return}
   } catch { progress.textContent=' Reload this page to retry.' }
   button.disabled=false;
 };
})();
</script>
</section>
<section><h2>Missing catalogue files · <?= count($badPdfs) ?></h2>
<?php foreach ($badPdfs as $title): ?><p><?= e($title) ?></p><?php endforeach; ?></section>
<section id="export-enquiries">
<h2>Quotation requests</h2>
<p>Counts saved requests, including repeat submissions. Market rows count forms opened with a destination guide link. They do not identify the buyer’s location or search source.</p>
<table><thead><tr><th>Source</th><th>Last 30 days</th><th>Previous 30 days</th></tr></thead><tbody>
<tr><th>All requests</th><td><?= $quoteTotals[0] ?></td><td><?= $quoteTotals[1] ?></td></tr>
<?php foreach ($quoteCounts as $key=>$periods): ?>
<tr><td><?= e($quoteMarkets[$key]) ?> guide</td><td><?= $periods[0] ?></td><td><?= $periods[1] ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php if (!$quoteCounts): ?><p>No requests from tagged market links yet.</p><?php endif; ?>
</section>
<section><h2>Enquiry notifications</h2>
<p><a href="rfqs.php">RFQ records</a> · <a href="inquiries.php">Contact records</a> · <?= filter_var(setting('email',''),FILTER_VALIDATE_EMAIL)?'Recipient format valid':'Review recipient in Settings' ?> · <?= function_exists('mail')?'PHP mail available':'PHP mail unavailable' ?></p>
<p>Downloaded reports include status counts for up to 10 recent attempts, without customer details. Submission does not confirm inbox delivery. Check cPanel Track Delivery for the final result.</p>
<?php if (!$events): ?>No recorded attempts yet.<?php endif; ?>
<?php foreach ($events as $event): ?><p><?= e($event['logged'].' UTC · '.$event['kind'].' #'.$event['record_id'].' · '.$event['result']) ?></p><?php endforeach; ?>
</section></div>
<?php require __DIR__.'/layout-end.php'; ?>
