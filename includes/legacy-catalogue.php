<?php
declare(strict_types=1);

// Run only after regular routing failed. Never guess a destination by prefix.
function redirect_legacy_catalogue(string $source): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true)) return;
    // Only handle known, retired paths. A target must still have catalogue items.
    $source = rawurldecode($source);
    $renamed = [
        'biology-lab-equipment/botany-models' => 'biology-lab-equipment/botany-models-and-teaching-aids',
        'biology-lab-equipment/zoology-models' => 'biology-lab-equipment/zoology-models-and-teaching-aids',
        'biology-lab-equipment/microscope-slides' => 'biology-lab-equipment/microscope-slides-and-accessories',
        'biology-lab-equipment/microscopes' => 'biology-lab-equipment/microscopes-and-microscopy-equipment',
        'biology-lab-equipment/filtration-glassware' => 'laboratory-glassware/filtration-glassware',
        'educational-equipment/biology-kits' => 'biology-lab-equipment/biology-educational-kits',
        'laboratory-furniture' => 'lab-furniture',
        'laboratory-furniture/chemical-storage-cabinets' => 'lab-furniture/laboratory-storage-furniture/chemical-storage-cabinet',
        'laboratory-furniture/instrument-tables' => 'lab-furniture/laboratory-tables/instrument-table',
        'laboratory-furniture/laboratory-sinks' => 'lab-furniture/laboratory-sink-units',
        'laboratory-furniture/reagent-racks' => 'lab-furniture/reagent-racks-shelving',
        'laboratory-glassware/2-stoppers' => 'laboratory-glassware/stoppers',
        'laboratory-glassware/beakers' => 'laboratory-glassware/beakers-conical-flasks',
        'laboratory-glassware/conical-flasks' => 'laboratory-glassware/beakers-conical-flasks',
        'laboratory-glassware/laboratory-glassware-standard-joints' => 'laboratory-glassware/standard-joints',
        'laboratory-glassware/measuring-cylinders' => 'laboratory-glassware/measuring-cylinder',
        'laboratory-glassware/round-bottom-flasks' => 'laboratory-glassware/round-flat-bottom-flasks',
        'laboratory-glassware/volumetric-flasks' => 'laboratory-glassware/measuring-volumetric-flasks',
        'laboratory-instruments/centrifuges' => 'biology-lab-equipment/centrifuges',
        'laboratory-instruments/incubators' => 'biology-lab-equipment/incubators',
        'physics-lab-equipment/electricity-equipment' => 'physics-lab-equipment/electricity',
        'physics-lab-equipment/light-equipment' => 'physics-lab-equipment/light',
        'physics-lab-equipment/mechanics-equipment' => 'physics-lab-equipment/mechanics',
    ];
    if (isset($renamed[$source])) {
        $target = $renamed[$source];
        $parts = explode('/', $target);
        $sql = 'SELECT c.id FROM categories c JOIN products p ON p.category_id=c.id AND p.is_active=1';
        $where = ' WHERE c.slug=? AND c.is_active=1';
        if (isset($parts[1])) {
            $sql .= ' JOIN subcategories s ON s.id=p.subcategory_id AND s.category_id=c.id';
            $where .= ' AND s.slug=? AND s.is_active=1';
        }
        if (isset($parts[2])) {
            $sql .= ' JOIN sub_subcategories t ON t.id=p.sub_subcategory_id AND t.category_id=c.id AND t.subcategory_id=s.id';
            $where .= ' AND t.slug=? AND t.is_active=1';
        }
        if (!db_one($sql.$where.' LIMIT 1', $parts)) return;
        send_catalogue_redirect($target);
    }
    // Historical path => [public target, required SKU when removed from slug].
    $routes = [
        'adapter-socket-rubber-tubing-straight-ligla3-26' => ['product/adapter-socket-rubber-tubing-straight', 'ligla3-26'],
        'aggregate-testing-equipment' => ['testing-equipment/aggregate-testing-equipment', ''],
        'biology/biological-specimens' => ['biology-lab-equipment/biological-specimens', ''],
        'biology/electrophoresis-equipment' => ['biology-lab-equipment/electrophoresis-equipment', ''],
        'biology/entomology-equipment' => ['biology-lab-equipment/entomology-equipment', ''],
        'biology/homogenizers-and-stirrers' => ['biology-lab-equipment/homogenizers-and-stirrers', ''],
        'claisen-heads-sloping-2xb14-ligla3-18' => ['product/claisen-heads-sloping-2xb14-ligla3-18', ''],
        'laboratory-furniture/laboratory-work-benches' => ['lab-furniture/laboratory-work-benches', ''],
        'mixer-with-heating-jacket-libt-9006-8' => ['product/mixer-with-heating-jacket-libt-9006-8', ''],
        'product/class-a-volumetric-pipette-single-mark-liglb3-01' => ['product/class-a-volumetric-pipette-single-mark', 'liglb3-01'],
        'product/straight-bore-burette-with-glass-stopcock-class-a-liglb1-01' => ['product/straight-bore-burette-with-glass-stopcock-class-a', 'liglb1-01'],
        'products/beaker-low-form-graduation-spout-ligle1-01' => ['product/beaker-low-form-graduation-spout-ligle1-01', ''],
        'products/beaker-tall-form-graduation-spout-ligle1-02' => ['product/beaker-tall-form-graduation-spout-ligle1-02', ''],
        'products/buchner-funnel-sintered-disc-plain-stem-liglf4-01' => ['product/buchner-funnel-sintered-disc-plain-stem-liglf4-01', ''],
        'products/cork-boring-machine-set-liglm6-01' => ['product/cork-boring-machine-set-liglm6-01', ''],
        'products/dropping-funnels-cylindrical-glass-stop-cock-liglc5-01' => ['product/dropping-funnels-cylindrical-glass-stop-cock-liglc5-01', ''],
        'products/laboratory-weighing-scoops-ligle7-01' => ['product/laboratory-weighing-scoops-ligle7-01', ''],
        'products/measuring-cylinders-hexagonal-base-class-b-liglb6-04' => ['product/measuring-cylinders-hexagonal-base-class-b', 'liglb6-04'],
        'products/measuring-cylinders-interchangeable-stopper-class-b-liglb6-07' => ['product/measuring-cylinders-interchangeable-stopper-class-b', 'liglb6-07'],
        'products/measuring-cylinders-round-base-class-b-liglb6-03' => ['product/measuring-cylinders-round-base-class-b', 'liglb6-03'],
        'products/measuring-graduated-mohr-type-pipettes-class-b-liglb4-04' => ['product/measuring-graduated-mohr-type-pipettes-class-b', 'liglb4-04'],
        'products/retort-clamp-pvc-covered-jaws-liglm22-01' => ['product/retort-clamp-pvc-covered-jaws-liglm22-01', ''],
        'products/solvent-recovery-assembly-50-ml-round-bottom-flask-recovery-bend-jacketed-coil-condenser-and-receiver-adapter-ligli1-29' => ['product/solvent-recovery-assembly-50-ml-round-bottom-flask-recovery-bend-jacketed-coil-condenser-and-receiver-adapter-ligli1-29', ''],
        'products/squibb-shape-separating-funnel-glass-stop-cock-liglc1-01' => ['product/squibb-shape-separating-funnel-glass-stop-cock', 'liglc1-01'],
    ];
    // Only the literal template instruction may be removed from a product URL.
    if (preg_match('~^product/([a-z0-9-]+)/To be set to the final published HTTPS product page URL\.$~iD', $source, $m)) {
        $routes[$source] = ['product/'.public_product_slug(strtolower($m[1])), ''];
    }
    if (!isset($routes[$source])) return;
    [$target,$sku] = $routes[$source];
    [$parent,$leaf] = explode('/', $target);
    if ($parent === 'product') {
        $stored = product_aliases()['stored'][$leaf] ?? $leaf;
        $row = db_one('SELECT p.product_code FROM products p
            JOIN categories c ON c.id=p.category_id AND c.is_active=1
            WHERE p.slug=? AND p.is_active=1', [$stored]);
        if (!$row) return;
        if ($sku !== '') {
            $code = preg_replace('/[^a-z0-9]/', '', strtolower((string)$row['product_code']));
            if ($code !== str_replace('-', '', $sku)) return;
        }
    } else {
        $row = db_one('SELECT s.id FROM subcategories s
            JOIN categories c ON c.id=s.category_id
            WHERE c.slug=? AND s.slug=? AND c.is_active=1 AND s.is_active=1', [$parent,$leaf]);
        if (!$row) return;
    }
    send_catalogue_redirect($target);
}

function send_catalogue_redirect(string $target): void
{
    $query = $_GET;
    unset($query['_route'], $query['slug']);
    $location = rtrim(SITE_URL,'/').'/'.$target.'/';
    header('Location: '.$location.($query ? '?'.http_build_query($query) : ''), true, 301);
    exit;
}
