<?php
declare(strict_types=1);

// Round on both sides of the connection. Half the diagonal of a 0.01° cell is under 800 m.
function va_device_point(array $data): ?array
{
    $values = [];
    foreach (['lat'=>90,'lon'=>180,'accuracy'=>40075000] as $key=>$limit) {
        $number = $data[$key] ?? null;
        if (!is_numeric($number) || !is_finite((float)$number) || abs((float)$number)>$limit) return null;
        if ($key === 'accuracy' && (float)$number < 0) return null;
        $values[$key] = round((float)$number,2);
    }
    return [$values['lat'],$values['lon'],ceil(($values['accuracy']+800)/100)/10];
}

function va_save_device(int $id,string $identity,array $point): void
{
    $args = [$id,va_hash('visitor:'.$identity)];
    if (!db_one('SELECT id FROM va_events WHERE id=? AND visitor=? AND bot=0',$args)) {
        throw new RuntimeException('No matching view');
    }
    // Existing installations need no ALTER. Only the first explicit share creates the table.
    $insert = 'INSERT INTO va_device_locations (event_id,location_box) VALUES (?,?)
        ON DUPLICATE KEY UPDATE location_box=VALUES(location_box)';
    $params = [$id,va_box('device:'.$id.':'.json_encode($point,JSON_THROW_ON_ERROR))];
    try {
        db_exec($insert,$params);
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02') throw $e;
        db_exec('CREATE TABLE IF NOT EXISTS va_device_locations (
            event_id BIGINT UNSIGNED PRIMARY KEY, location_box VARBINARY(160) NOT NULL,
            FOREIGN KEY (event_id) REFERENCES va_events(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        db_exec($insert,$params);
    }
}

function va_device_points(array $rows): array
{
    static $missing = false;
    if (!$rows || $missing) return [];
    $ids = array_map('intval',array_column($rows,'id'));
    try {
        $boxes = db_all('SELECT * FROM va_device_locations WHERE event_id IN ('.implode(',',$ids).')');
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S02') throw $e;
        $missing = true;
        return [];
    }
    $points = [];
    foreach ($boxes as $box) {
        $id = $box['event_id'];
        $prefix = 'device:'.$id.':';
        $raw = va_open($box['location_box']);
        if (str_starts_with($raw,$prefix)) $points[$id] = json_decode(substr($raw,strlen($prefix)),true);
    }
    return $points;
}

function va_ip_point(string $box): ?array
{
    static $cache = [];
    $ip = va_open($box);
    if (!array_key_exists($ip,$cache)) {
        $geo = va_geo($ip,'GeoLite2-City')['location'] ?? [];
        $cache[$ip] = isset($geo['latitude'],$geo['longitude'])
            ? [round($geo['latitude'],2),round($geo['longitude'],2),$geo['accuracy_radius'] ?? null] : null;
    }
    return $cache[$ip];
}

function va_map_link(string $source, ?array $point): void
{
    if (!$point) return;
    [$lat,$lon,$km] = $point;
    $url = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode("$lat,$lon");
    echo '<small>'.e($source).' · '.($km === null ? 'Radius unknown' : e((string)$km).' km radius').
        ' · <a target="_blank" rel="noopener noreferrer" href="'.e($url).'">Google Maps</a></small>';
}
