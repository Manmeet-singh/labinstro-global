<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/auth.php';
require_admin();
if (!in_array(current_admin()['role'] ?? '',['admin','superadmin'],true)) {
    http_response_code(403);
    exit('Administrator access required.');
}
require_once ROOT_PATH.'/includes/visitor-reports.php';
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
$adminTitle = 'Visitor Analytics';
$action = '';
$error = '';
$settings = null;
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $action = post('action');
        if ($action === 'install') va_install();
    }
    if (is_file(VA_DIR.'/key')) {
        $settings = va_settings();
        switch ($action) {
            case 'save':
                $days = (int)post('days');
                if ($days < 1 || $days > 365) throw new InvalidArgumentException('Choose 1 to 365 days.');
                db_exec('UPDATE va_settings SET enabled=?,days=?,cleanup=0 WHERE id=1',[(int)(post('enabled')==='1'),$days]);
                va_purge(va_settings());
                break;
            case 'search':
                if (post('ip') === '') unset($_SESSION['va_filter']);
                else $_SESSION['va_filter'] = va_hash(va_ip(post('ip')));
                break;
            case 'block':
                $box = null;
                if (post('kind')==='ip') {
                    $ip = va_ip(post('value'));
                    $key = va_hash($ip);
                    $box = va_box($ip);
                } else {
                    $key = strtoupper(post('value'));
                    if (!preg_match('/^[A-Z]{2}$/D',$key)) throw new InvalidArgumentException('Enter a two-letter country code.');
                }
                db_exec('INSERT INTO va_blocks(rule_key,ip_box,created) VALUES(?,?,?) ON DUPLICATE KEY UPDATE rule_key=rule_key',[$key,$box,time()]);
                break;
            case 'remove':
                db_exec('DELETE FROM va_blocks WHERE id=?',[(int)post('id')]);
                break;
        }
        if ($action && $action !== 'export') {
            header('Location: visitors.php'.($action==='search' ? '?'.http_build_query(array_intersect_key($_GET,array_flip(['from','to','country','market','humans','history']))) : ''),true,303);
            exit;
        }
        va_purge($settings);
        $filter = va_filters((int)$settings['days']);
        ['where'=>$where,'args'=>$args,'from'=>$from,'to'=>$to,'country'=>$country,'history'=>$history,'market'=>$market,'humans'=>$humans]=$filter;
        if ($action==='export') va_csv($where,$args);
        $live = va_live($where,$args);
        if (get('live')==='1') {
            header('Content-Type: application/json');
            exit(json_encode($live,JSON_INVALID_UTF8_SUBSTITUTE));
        }
        $pageNo = min(100000,max(1,(int)get('page','1')));
        $events = va_rows($where,$args,51,50*($pageNo-1));
        $more = count($events)>50;
        if ($more) array_pop($events);
        $base = compact('from','to','country','history','market','humans');
        $counts = va_market_counts(...$filter['scope']);
        $navCounts = ['all'=>$counts['total'],'international'=>$counts['international'],'india'=>$counts['india'],'unknown'=>$counts['unlocated']];
        $marketBase = compact('from','to','humans');
        $countries = $market==='international' ? va_international($where,$args) : [];
        $devices = va_device_points($events);
        $botStats = db_one("SELECT COUNT(DISTINCT visitor) AS bots,COUNT(*) AS hits FROM va_events v WHERE $where AND bot=1",$args);
        $stats = db_one("SELECT COUNT(DISTINCT visitor) visitors, COUNT(rfq_id) quotes,
            COUNT(DISTINCT IF(repeat_visit=1,visitor,NULL)) returning_count,
            COUNT(DISTINCT IF(rfq_id IS NOT NULL,visitor,NULL)) buyers,
            COUNT(DISTINCT IF(started>=?,visitor,NULL)) today,
            COUNT(DISTINCT IF(started>=?,visitor,NULL)) this_month
            FROM va_events v WHERE $where AND bot=0",array_merge([strtotime('today UTC'),strtotime(gmdate('Y-m-01').' UTC')],$args));
        $charts = [];
        foreach (['Daily unique visitors'=>'%Y-%m-%d','Monthly unique visitors'=>'%Y-%m'] as $label=>$format) {
            $charts[$label] = db_all("SELECT DATE_FORMAT(DATE_ADD('1970-01-01',INTERVAL started SECOND),'$format') label,
                COUNT(DISTINCT visitor) n FROM va_events v WHERE $where AND bot=0 GROUP BY label ORDER BY label DESC",$args);
        }
        foreach (['Country'=>'country','State / region'=>"CONCAT_WS(' · ',country,NULLIF(region,''))",
            'City'=>"CONCAT_WS(' · ',country,NULLIF(region,''),NULLIF(city,''))",'Traffic source'=>'source'] as $label=>$column) {
            $charts[$label] = db_all("SELECT $column label,COUNT(DISTINCT visitor) n FROM va_events v
                WHERE $where AND bot=0 GROUP BY label ORDER BY n DESC LIMIT 30",$args);
        }
        if ($market==='international') {
            $charts['Top products by unique visitors'] = db_all("SELECT COALESCE(p.name,CONCAT('Product #',v.product_id)) label,
                COUNT(DISTINCT v.visitor) n FROM va_events v LEFT JOIN products p ON p.id=v.product_id
                WHERE $where AND v.product_id IS NOT NULL AND v.bot=0
                GROUP BY v.product_id,p.name ORDER BY n DESC,label LIMIT 20",$args);
        }
        $rules = db_all('SELECT * FROM va_blocks ORDER BY id DESC');
    }
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
} catch (Throwable $e) {
    $error = 'Analytics unavailable. Check private folder permissions, original key, MySQL tables and PHP Sodium.';
}
require __DIR__.'/layout-start.php';
?>
<style>
@media(max-width:900px){.admin-shell{grid-template-columns:minmax(0,1fr);grid-template-rows:auto 1fr}.admin-side{position:static;display:flex;overflow-x:auto;align-items:center;padding:6px 0}.admin-side a{flex:none;white-space:nowrap}.admin-side h1,.admin-side .grp{display:none}.admin-main{padding:12px}}
.admin-main{min-width:0}.va label{max-width:100%}.va input{box-sizing:border-box}
.va{max-width:1200px;margin:auto;color:#0b3554}.va article,.va details{background:white;border:1px solid #d1dfea;border-radius:10px;padding:16px;margin:10px 0;min-width:0;overflow-wrap:anywhere}
.va summary{cursor:pointer;font-weight:bold}.va form,.va-flex{display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin:10px 0}
.va input,.va select{width:auto;max-width:100%;padding:8px;border:1px solid #a3b6c4;border-radius:6px}
.va button{background:#09578b;color:white;border:0;border-radius:6px;padding:10px;cursor:pointer}.va a{color:#075b96;text-decoration:underline}
.va-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:10px}
.va-flex article{flex:1;min-width:116px}.va strong{font-size:24px;display:block}
.va-bars,.va-table{overflow:auto;max-height:440px}.va-bars{max-height:200px}.va-bars div{display:grid;grid-template-columns:45% 35% 16%;gap:2%;align-items:center;padding:4px 0}.va meter{width:100%;height:20px}
.va td,.va th{text-align:left;white-space:normal;min-width:130px;vertical-align:top;padding:10px;border-bottom:1px solid #dae4ec}.va small{display:block}
.va-markets{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(155px,100%),1fr));gap:8px;margin:18px 0 6px}
.va-markets a{display:flex;justify-content:space-between;align-items:center;background:white;border:1px solid #bbd2e3;border-radius:9px;padding:14px;font-weight:600;text-decoration:none}
.va-markets a[aria-current=page]{background:#064c80;color:white;border-color:#064c80}
.va-markets b{font-size:20px}.va-markets a:hover{box-shadow:0 0 0 2px #69b0de}
.va .va-countries{width:100%;border-collapse:collapse}.va .va-countries :is(th,td){min-width:80px;text-align:right}
.va .va-countries :is(th,td):first-child{text-align:left;min-width:150px}
.va .va-countries th{position:sticky;top:0;background:#eaf5fc}
</style>
<section class="va">
<h1>Visitor Analytics</h1>
<?php if ($error): ?>
<article role="alert"><?= e($error) ?> <a href="visitors.php">Return to report</a></article>
<?php elseif (!$settings): ?>
<article>Initialize private IP encryption and analytics tables. Tracking stays off until enabled.
<form method="post"><?= csrf_field() ?><button name="action" value="install">Initialize analytics</button></form></article>
<?php else: ?>
<nav class="va-markets" aria-label="Visitor markets">
<?php foreach (VA_MARKETS as $key=>$name): ?>
<a href="?<?= e(http_build_query($marketBase+['market'=>$key])) ?>" <?= $market===$key ? 'aria-current="page"' : '' ?>><?= e($name) ?> <b><?= (int)$navCounts[$key] ?></b></a>
<?php endforeach; ?>
</nav>
<small>Unique human visitors for the selected dates and IP search. International excludes India and unknown locations. A browser can appear in multiple countries.</small>
<details <?= !$settings['enabled'] ? 'open' : '' ?>><summary>Tracking and blocking <?= $settings['enabled'] ? 'enabled' : 'disabled' ?> · <?= (int)$settings['days'] ?> days retention</summary>
<p>Enable only after reviewing your privacy notice and server IP configuration. Human tracking requires consent. Reducing retention permanently deletes older events.</p>
<form method="post"><?= csrf_field() ?>
<label><input type="checkbox" name="enabled" value="1" <?= $settings['enabled'] ? 'checked' : '' ?>> Enable tracking and blocking</label>
<label>Days <input type="number" name="days" min="1" max="365" required value="<?= (int)$settings['days'] ?>"></label>
<button name="action" value="save">Save settings</button></form>
<p>MaxMind local files in <code>.labinstro-visitors</code> beside the site directory</p>
<?php foreach (['GeoLite2-City','GeoLite2-ASN','GeoIP2-ISP'] as $edition): ?>
<div><?= $edition ?>.mmdb · <?= is_readable(VA_DIR.'/'.$edition.'.mmdb') ? 'Present' : 'Unavailable' ?></div>
<?php endforeach; ?>
<p>Locations are approximate. Country blocking requires City data. ASN organization may differ from the ISP. ISP requires the optional ISP database.</p>
</details>
<details><summary>Access rules (<?= count($rules) ?>)</summary>
<p>Rules apply to public PHP pages using the shared request handler. Rules remain until removed.</p>
<form method="post"><?= csrf_field() ?><select name="kind" aria-label="Rule type"><option value="ip">Exact IP</option><option value="country">Country code</option></select>
<input required name="value" maxlength="45" aria-label="IP or country code"><button name="action" value="block">Block</button></form>
<?php foreach ($rules as $rule): ?>
<form method="post"><?= csrf_field() ?><?= e($rule['ip_box'] ? va_open($rule['ip_box']) : $rule['rule_key']) ?>
<input type="hidden" name="id" value="<?= (int)$rule['id'] ?>"><button name="action" value="remove">Unblock</button></form>
<?php endforeach; ?></details>
<article><form method="get">
<input type="hidden" name="market" value="<?= e($market) ?>">
<label>From UTC <input type="date" name="from" value="<?= e($from) ?>"></label>
<label>Through <input type="date" name="to" value="<?= e($to) ?>"></label>
<?php if (in_array($market,['all','international'],true)): ?>
<label>Country <input name="country" placeholder="Code" maxlength="2" size="5" value="<?= e($country) ?>"></label>
<?php endif; ?>
<label><input type="checkbox" name="humans" value="1" <?= $humans ? 'checked' : '' ?>> Hide suspected bots</label>
<?php if ($history): ?><input type="hidden" name="history" value="<?= $history ?>"><?php endif; ?>
<button>Apply</button><a href="?market=<?= e($market) ?>">Reset dates and country</a></form>
<div class="va-flex"><form method="post"><?= csrf_field() ?><label>Exact IP <input name="ip" placeholder="<?= isset($_SESSION['va_filter']) ? 'Filtered · blank to clear' : 'IPv4 or IPv6' ?>"></label><button name="action" value="search">Search IP</button></form>
<form method="post"><?= csrf_field() ?><button name="action" value="export">Export <?= $market==='international' ? 'international' : 'filtered' ?> CSV</button></form></div>
<?php if ($history): ?><b>Visitor history including product views</b> · <a href="?<?= e(http_build_query(array_diff_key($base,['history'=>1]))) ?>">All visitors</a><?php endif; ?>
</article>
<?php if ($market==='international'): ?>
<article>
<h2>International visitors<?= $country ? ' · '.e($country) : '' ?></h2>
<p>Choose a country to see its live map, cities, sources, products and event history. These figures exclude suspected bots.</p>
<div class="va-flex">
<a href="?<?= e(http_build_query(array_replace($base,['country'=>'AE']))) ?>">United Arab Emirates (AE)</a>
<?php if ($country): ?><a href="?<?= e(http_build_query(array_replace($base,['country'=>'']))) ?>">All international countries</a><?php endif; ?>
</div>
<?php if (!$countries): ?>
<p>No matching international visitors. Check the date range, country and IP search.</p>
<?php else: ?>
<div class="va-table"><table class="va-countries"><thead><tr><th>Country</th><th>Visitors</th><th>Returning</th><th>Product views</th><th>RFQs</th><th>Converted</th><th>Last seen UTC</th></tr></thead>
<tbody><?php foreach ($countries as $entry): ?>
<tr><td><a data-iso="<?= e($entry['country']) ?>" href="?<?= e(http_build_query(array_replace($base,['country'=>$entry['country']]))) ?>"><?= e($entry['country']) ?></a></td>
<td><?= (int)$entry['people'] ?></td><td><?= (int)$entry['returning_count'] ?></td><td><?= (int)$entry['product_views'] ?></td><td><?= (int)$entry['quotes'] ?></td>
<td><?= round(100*$entry['converted']/max(1,$entry['people']),1) ?>%</td><td><?= gmdate('Y-m-d H:i',(int)$entry['last_seen']) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<script>
if (window.Intl && Intl.DisplayNames) {
 const regions = new Intl.DisplayNames(['en'], {type:'region'});
 document.querySelectorAll('.va-countries [data-iso]').forEach(link => {
   const code = link.dataset.iso;
   if (/^[A-Z]{2}$/.test(code)) link.textContent = regions.of(code)+' ('+code+')';
 });
}
</script>
<?php endif; ?>
</article>
<?php endif; ?>
<article><b>Active in the last 90 seconds · Human visitors <span id="va-number"><?= (int)$live['total'] ?></span><span <?= $humans ? 'hidden' : '' ?>> · Suspected bots <span id="va-bots"><?= (int)$live['bots'] ?></span></span></b>
<div id="va-live"><?php foreach ($live['list'] as $line): ?><div><?= e($line) ?></div><?php endforeach; ?></div>
<small id="va-status">Up to 10 recent visitors · updates every 30 seconds while viewing</small>
<h3>Live visitor map</h3>
<div id="va-world" style="position:relative;aspect-ratio:2;background:#eaf5fc url(visitor-world.svg) center/contain no-repeat;border-radius:8px"></div>
<p id="va-coverage" aria-live="polite"></p>
<small>Blue · IP estimate &nbsp; Orange · shared device location. Latest page per visitor, up to 250 active browsers. Select a point to see its radius. Bots are excluded.</small>
<output id="va-pin" style="display:block"></output></article>
<div class="va-flex">
<?php foreach (['Human visitors'=>$stats['visitors'],...($humans ? [] : ['Suspected bots'=>$botStats['bots'],'Bot events'=>$botStats['hits']]),'Today'=>$stats['today'],'This month'=>$stats['this_month'],'Returning'=>$stats['returning_count'],'RFQs'=>$stats['quotes'],'Converted'=>round(100*$stats['buyers']/max(1,$stats['visitors']),1).'%'] as $label=>$number): ?>
<article><?= e($label) ?><strong><?= e((string)$number) ?></strong></article>
<?php endforeach; ?></div>
<p>All metrics use the filters above. Unique visitors are consenting browsers. Returning means a new visit after 30 minutes of inactivity. Conversion is the share submitting an RFQ. Suspected bots are counted by distinct IP and excluded from human charts and conversion rates.</p>
<div class="va-grid"><?php foreach ($charts as $label=>$rows) va_chart($label,$rows); ?></div>
<article><h3>Event log · UTC</h3>
<p>Open a visitor’s history to see products and RFQs. Place names come from IP estimates. Device points are rounded and shown separately. Opening a Google Maps link shares that point with Google. Page duration uses visible heartbeats every 30 seconds. Visit time runs from the first page to the last activity recorded on each row.</p>
<div class="va-table"><table><thead><tr><th>Time / IP</th><th>Location</th><th>ISP / ASN</th><th>Client</th><th>Source</th><th>Page / product</th><th>Activity</th></tr></thead><tbody>
<?php foreach ($events as $row): ?>
<tr><td><?= gmdate('Y-m-d H:i:s',(int)$row['started']) ?><br><?= e(va_open($row['ip_box'])) ?><br>
<a href="?<?= e(http_build_query(array_replace($base,['history'=>$row['id']]))) ?>">History <?= e(substr($row['visitor'],0,8)) ?></a></td>
<td><?= e(implode(' · ',array_filter([$row['country'],$row['region'],$row['city']])) ?: 'Unknown') ?>
<?php va_map_link('IP',va_ip_point($row['ip_box'])); va_map_link('Device',$devices[$row['id']] ?? null); ?></td>
<td><?= e($row['isp'] ?: 'Unknown') ?><small>ASN <?= e($row['network'] ?: 'Unknown') ?></small></td>
<td><?= e($row['device'].' / '.$row['browser']) ?><b><?= $row['bot'] ? ' · Suspected bot' : ($row['repeat_visit'] ? ' · Returning' : '') ?></b></td>
<td><?= e($row['source']) ?></td><td><?= e($row['page']) ?><br><?= e($row['product']) ?></td>
<td><?= $row['rfq_id'] ? 'RFQ #'.(int)$row['rfq_id'] : ($row['seen']-$row['started']).' seconds' ?><small>Visit <?= (int)$row['seen']-(int)$row['visit_start'] ?> s</small></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php if ($pageNo>1): ?><a href="?<?= e(http_build_query($base+['page'=>$pageNo-1])) ?>">Previous</a><?php endif; ?>
<?php if ($more): ?><a href="?<?= e(http_build_query($base+['page'=>$pageNo+1])) ?>">Next</a><?php endif; ?>
</article>
<script>
(() => {
 const world = document.getElementById('va-world');
 const selected = document.getElementById('va-pin');
 function renderMap(markers) {
   let mapped = 0;
   selected.textContent = '';
   world.replaceChildren(...markers.map(point => {
     mapped += point.count;
     const pin = document.createElement('button');
     const size = Math.min(36, 14 + Math.sqrt(point.count)*4);
     Object.assign(pin.style, {
       position:'absolute',left:((point.lon+180)/3.6)+'%',top:((90-point.lat)/1.8)+'%',
       width:size+'px',height:size+'px',padding:'0',borderRadius:'50%',transform:'translate(-50%,-50%)',
       background:point.type==='IP'?'#085891':'#b54305',border:'2px solid white',boxShadow:'0 0 0 1px #14365755'
     });
     pin.type = 'button';
     pin.title = point.type+' · '+point.count+' active · '+point.lat+', '+point.lon+' · '+
       (point.radius===null?'Radius unknown':point.radius+' km radius');
     pin.setAttribute('aria-label',pin.title);
     pin.onclick = () => selected.textContent = pin.title;
     return pin;
   }));
   document.getElementById('va-coverage').textContent = mapped+' of '+document.getElementById('va-number').textContent+' active visitors mapped';
 }
 renderMap(<?= json_encode($live['markers'],JSON_HEX_TAG) ?>);
 const url = new URL(location.href);
 url.searchParams.set('live','1');
 let idle = Date.now();
 for (const name of ['pointerdown','keydown','scroll']) window.addEventListener(name,()=>idle=Date.now());
 const timer = setInterval(async () => {
   if (document.hidden || Date.now()-idle > 300000) return;
   try {
     const response = await fetch(url,{redirect:'error'});
     const data = await response.json();
     document.getElementById('va-number').textContent = data.total;
     document.getElementById('va-bots').textContent = data.bots;
     renderMap(data.markers);
     document.getElementById('va-live').replaceChildren(...data.list.map(line => {
       const div = document.createElement('div'); div.textContent = line; return div;
     }));
   } catch {
     clearInterval(timer);
     document.getElementById('va-status').textContent = 'Live updates paused. Refresh to reconnect.';
   }
 },30000);
})();
</script>
<?php endif; ?>
</section>
<?php require __DIR__.'/layout-end.php'; ?>
