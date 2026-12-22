<?php
declare(strict_types=1);

require_once __DIR__.'/visitor-location.php';

const VA_MARKETS = ['all'=>'All countries','international'=>'International','india'=>'India','unknown'=>'Unknown'];
const VA_COUNTRY_UNKNOWN = "v.country IN ('','ZZ','XX')";

function va_filters(int $days): array
{
    $from = get('from',gmdate('Y-m-d', time()-86400*min(29,$days-1)));
    $to = get('to',gmdate('Y-m-d'));
    $market = get('market','all');
    if (!isset(VA_MARKETS[$market])) throw new InvalidArgumentException('Unknown visitor report.');
    $country = strtoupper(get('country'));
    $humans = get('humans') === '1';
    foreach ([$from,$to] as $date) {
        if (!preg_match('/^\d{4}-\d\d-\d\d$/D',$date) || gmdate('Y-m-d',(int)strtotime($date.' UTC')) !== $date)
            throw new InvalidArgumentException('Invalid report dates.');
    }
    if ($to < $from || ($country !== '' && !preg_match('/^[A-Z]{2}$/D',$country)))
        throw new InvalidArgumentException('Check date range and country.');
    $where = 'v.started >= ? AND v.started < ?';
    $args = [max(time()-86400*$days,strtotime($from.' UTC')),strtotime($to.' UTC')+86400];
    if (isset($_SESSION['va_filter'])) { $where .= ' AND v.ip_key=?'; $args[]=$_SESSION['va_filter']; }
    // Navigation counts cover the same time and IP search across all countries.
    $scope = [$where,$args];
    $where .= match($market) {
        'international' => " AND v.country <> 'IN' AND NOT (".VA_COUNTRY_UNKNOWN.")",
        'india' => " AND v.country='IN'",
        'unknown' => ' AND '.VA_COUNTRY_UNKNOWN,
        default => '',
    };
    if ($country !== '') { $where .= ' AND v.country=?'; $args[]=$country; }
    if ($humans) $where .= ' AND v.bot=0';
    $history = max(0,(int)get('history'));
    if ($history) {
        $where .= ' AND v.visitor=(SELECT visitor FROM va_events WHERE id=?)';
        $args[] = $history;
    }
    return compact('from','to','country','where','args','history','market','scope','humans');
}

function va_market_counts(string $where,array $args): array
{
    $unknown = VA_COUNTRY_UNKNOWN;
    return db_one("SELECT COUNT(DISTINCT visitor) AS total,
        COUNT(DISTINCT IF(v.country <> 'IN' AND NOT ($unknown),visitor,NULL)) AS international,
        COUNT(DISTINCT IF(v.country='IN',visitor,NULL)) AS india,
        COUNT(DISTINCT IF($unknown,visitor,NULL)) AS unlocated
        FROM va_events v WHERE $where AND v.bot=0",$args);
}

function va_international(string $where,array $args): array
{
    return db_all("SELECT v.country,COUNT(DISTINCT visitor) AS people,
        COUNT(DISTINCT IF(repeat_visit=1,visitor,NULL)) AS returning_count,
        COUNT(product_id) AS product_views,COUNT(rfq_id) AS quotes,
        COUNT(DISTINCT IF(rfq_id IS NOT NULL,visitor,NULL)) AS converted,
        MAX(seen) AS last_seen
        FROM va_events v WHERE $where AND v.bot=0 GROUP BY v.country
        ORDER BY quotes DESC,people DESC,v.country",$args);
}

function va_live(string $where,array $args): array
{
    $args[] = time()-90;
    $where .= ' AND v.seen>=?';
    $total = db_one("SELECT COUNT(DISTINCT IF(bot=0,visitor,NULL)) AS humans,
        COUNT(DISTINCT IF(bot=1,visitor,NULL)) AS bots FROM va_events v WHERE $where",$args);
    $rows = db_all("SELECT v.* FROM va_events v JOIN
        (SELECT MAX(v.id) latest FROM va_events v WHERE $where AND bot=0 GROUP BY v.visitor) a
        ON v.id=a.latest ORDER BY v.seen DESC LIMIT 250",$args);
    $devices = va_device_points($rows);
    $list = $markers = [];
    foreach ($rows as $row) {
        if (count($list)<10) $list[] = implode(' · ',[va_open($row['ip_box']),$row['country'],$row['city'],$row['page'],gmdate('H:i:s',(int)$row['seen'])]);
        $device = $devices[$row['id']] ?? null;
        $point = $device ?? va_ip_point($row['ip_box']);
        if (!$point) continue;
        [$lat,$lon,$radius] = $point;
        $type = $device ? 'Device' : 'IP';
        $key = "$lat,$lon,$type";
        $markers[$key] ??= compact('lat','lon','radius','type')+['count'=>0];
        if ($radius !== null) $markers[$key]['radius'] = max($markers[$key]['radius'],$radius);
        $markers[$key]['count']++;
    }
    return ['total'=>$total['humans'],'bots'=>$total['bots'],'list'=>$list,'markers'=>array_values($markers)];
}

function va_chart(string $title,array $rows): void
{
    $peak = max([1,...array_map('intval',array_column($rows,'n'))]);
    echo '<article><h3>'.e($title).'</h3><div class="va-bars">';
    if (!$rows) echo 'No activity';
    foreach ($rows as $row) {
        echo '<div><span>'.e($row['label'] ?: 'Unknown').'</span><meter min="0" max="'.$peak.'" value="'.(int)$row['n'].'"></meter><b>'.(int)$row['n'].'</b></div>';
    }
    echo '</div></article>';
}

function va_rows(string $where,array $args,int $limit,int $offset): array
{
    return db_all("SELECT v.*,p.name product FROM va_events v LEFT JOIN products p ON p.id=v.product_id
        WHERE $where ORDER BY v.started DESC,v.id DESC LIMIT $limit OFFSET $offset",$args);
}

function va_csv(string $where,array $args): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="visitors.csv"');
    header('X-Content-Type-Options: nosniff');
    session_write_close();
    $file = fopen('php://output','w');
    fputcsv($file,['UTC','Visitor','IP','Country','State','City','ISP','ASN organization','Device','Browser','Source','Path','Product','RFQ ID','Page seconds','Visit elapsed seconds','Returning','Bot'],',','"','');
    $cursor = null;
    do {
        $rows = va_rows($where.($cursor ? ' AND (v.started<? OR (v.started=? AND v.id<?))' : ''),
            $cursor ? array_merge($args,[$cursor['started'],$cursor['started'],$cursor['id']]) : $args,500,0);
        foreach ($rows as $r) {
            $cursor = $r;
            $fields = [gmdate('Y-m-d H:i:s',(int)$r['started']),substr($r['visitor'],0,16),va_open($r['ip_box']),
                $r['country'],$r['region'],$r['city'],$r['isp'],$r['network'],$r['device'],$r['browser'],$r['source'],
                $r['page'],$r['product'],$r['rfq_id'],$r['seen']-$r['started'],$r['seen']-$r['visit_start'],$r['repeat_visit'],$r['bot']];
            foreach ($fields as &$value) {
                if (preg_match('/^[\s\x00-\x1f]*[=+@-]/',(string)$value)) $value = "'".$value;
            }
            unset($value);
            fputcsv($file,$fields,',','"','');
        }
    } while (count($rows) === 500);
    exit;
}
