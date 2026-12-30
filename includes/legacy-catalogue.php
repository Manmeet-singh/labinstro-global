<?php
declare(strict_types=1);

// Run only after regular routing failed. Never guess a destination by prefix.
function redirect_legacy_catalogue(string $source): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true)) return;
    // Only handle known, retired paths. The ranges in $renamed require active products.
    $source = rawurldecode($source);
    [$renamed, $routes] = legacy_catalogue_rules();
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

// Shared with the authenticated website audit. Always check the real destination at request time.
function legacy_catalogue_rules(): array
{
    $renamed = [
        'biology-lab-equipment/filtration-glassware' => 'laboratory-glassware/filtration-glassware',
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
        'physics-lab-equipment/electricity-equipment' => 'physics-lab-equipment/electricity',
        'physics-lab-equipment/light-equipment' => 'physics-lab-equipment/light',
        'physics-lab-equipment/mechanics-equipment' => 'physics-lab-equipment/mechanics',
    ];
    // Historical path => [public target, required SKU when removed from slug].
    $routes = [
        // These renamed ranges offer buying guides and enquiries even without listed stock.
        'biology/centrifuges' => ['biology-lab-equipment/centrifuges', ''],
        'biology-lab-equipment/botany-models' => ['biology-lab-equipment/botany-models-and-teaching-aids', ''],
        'biology-lab-equipment/zoology-models' => ['biology-lab-equipment/zoology-models-and-teaching-aids', ''],
        'biology-lab-equipment/microscope-slides' => ['biology-lab-equipment/microscope-slides-and-accessories', ''],
        'biology-lab-equipment/microscopes' => ['biology-lab-equipment/microscopes-and-microscopy-equipment', ''],
        'educational-equipment/biology-kits' => ['biology-lab-equipment/biology-educational-kits', ''],
        'laboratory-instruments/centrifuges' => ['biology-lab-equipment/centrifuges', ''],
        'laboratory-instruments/incubators' => ['biology-lab-equipment/incubators', ''],
        // Additional product paths from the 30 December Search Console export.
        'buchner-filter-flask-ligla4-13' => ['product/buchner-filter-flask', 'ligla4-13'],
        'conical-flask-with-socket-ligla4-10' => ['product/conical-flask-with-socket', 'ligla4-10'],
        'flat-bottom-flask-single-neck-ligla4-02' => ['product/flat-bottom-flask-single-neck', 'ligla4-02'],
        'iodine-flask-ligla4-11' => ['product/iodine-flask', 'ligla4-11'],
        'kjeldahl-flask-with-socket-ligla4-09' => ['product/kjeldahl-flask-with-socket', 'ligla4-09'],
        'multi-socket-lid-reaction-flask-ligla4-15' => ['product/multi-socket-lid-reaction-flask', 'ligla4-15'],
        'multiple-adapters-two-parallel-necks-ligla3-03' => ['product/multiple-adapters-two-parallel-necks-ligla3-03', ''],
        'multiple-adapters-vertical-45-degree-ligla3-04' => ['product/multiple-adapters-vertical-45-degree-ligla3-04', ''],
        'pear-shape-flask-two-neck-ligla4-07' => ['product/pear-shape-flask-two-neck', 'ligla4-07'],
        'product/automatic-zero-burette-with-overflow-cup-ptfe-key-three-way-stopcock-class-a-liglb2-05' => ['product/automatic-zero-burette-with-overflow-cup-ptfe-key-three-way-stopcock-class-a', 'liglb2-05'],
        'product/straight-bore-burette-with-ptfe-needle-valve-stopcock-class-b-liglb1-04' => ['product/straight-bore-burette-with-ptfe-needle-valve-stopcock-class-b', 'liglb1-04'],
        'product/three-way-bore-burette-with-ptfe-needle-valve-stopcock-liglb1-10' => ['product/three-way-bore-burette-with-ptfe-needle-valve-stopcock', 'liglb1-10'],
        'products/allihn-condensers-for-soxhlet-apparatus-ligld15-1-1' => ['product/allihn-condensers-for-soxhlet-apparatus-ligld15-1-1', ''],
        'products/borosilicate-glass-water-still-ligli3-01' => ['product/borosilicate-glass-water-still-ligli3-01', ''],
        'products/carbaryl-content-determination-apparatus-ligli1-50' => ['product/carbaryl-content-determination-apparatus-ligli1-50', ''],
        'products/chromatography-absorption-assembly-50-cm-column-ligli5-03' => ['product/chromatography-absorption-assembly-50-cm-column-ligli5-03', ''],
        'products/chromatography-column-sintered-disc-ptfe-rotaflow-ligli5-08' => ['product/chromatography-column-sintered-disc-ptfe-rotaflow-ligli5-08', ''],
        'products/circulatory-cyclone-evaporator-similar-to-quickfit-no-20-ef-ligli1-45' => ['product/circulatory-cyclone-evaporator-similar-to-quickfit-no-20-ef-ligli1-45', ''],
        'products/climbing-film-evaporator-similar-to-quickfit-no-10-ef-ligli1-44' => ['product/climbing-film-evaporator-similar-to-quickfit-no-10-ef-ligli1-44', ''],
        'products/cone' => ['product/cone', ''],
        'products/contact-key' => ['product/contact-key', ''],
        'products/crompton-potentiometer' => ['product/crompton-potentiometer', ''],
        'products/cylindrical-magnet-with-hook' => ['product/cylindrical-magnet-with-hook', ''],
        'products/cylindrical-magnets' => ['product/cylindrical-magnets', ''],
        'products/decade-capacitance-box-2' => ['product/decade-capacitance-box-2', ''],
        'products/decade-resistance-box' => ['product/decade-resistance-box', ''],
        'products/digital-multimeters' => ['product/digital-multimeters', ''],
        'products/dimroth-condensers-for-soxhlet-apparatus-ligld1-15-2' => ['product/dimroth-condensers-for-soxhlet-apparatus-ligld1-15-2', ''],
        'products/double-coil-condensers-with-common-inlet-ligld1-05' => ['product/double-coil-condensers-with-common-inlet-ligld1-05', ''],
        'products/ether-condensers-ligld1-09' => ['product/ether-condensers-ligld1-09', ''],
        'products/finger-condenser-clamp-liglm18-01' => ['product/finger-condenser-clamp-liglm18-01', ''],
        'products/inland-revenue-condensers-ligld1-11' => ['product/inland-revenue-condensers-ligld1-11', ''],
        'products/preparation-assembly-round-bottom-flask-still-head-thermometer-liebig-condenser-and-receiver-adapter-ligli1-16' => ['product/preparation-assembly-round-bottom-flask-still-head-thermometer-liebig-condenser-and-receiver-adapter-ligli1-16', ''],
        'products/psychrometer-whirling-hygrometer-liglj23-01' => ['product/psychrometer-whirling-hygrometer-liglj23-01', ''],
        'products/soil-thermometer-brass-cone-liglj20-01' => ['product/soil-thermometer-brass-cone-liglj20-01', ''],
        'products/solvent-recovery-assembly-250-ml-round-bottom-flask-sloping-recovery-bend-liebig-condenser-and-receiver-adapter-ligli1-30' => ['product/solvent-recovery-assembly-250-ml-round-bottom-flask-sloping-recovery-bend-liebig-condenser-and-receiver-adapter-ligli1-30', ''],
        'products/spare-soxhlet-extractor-ligli4-02' => ['product/spare-soxhlet-extractor-ligli4-02', ''],
        'products/stainless-steel-anaerobic-culture-jar-with-gauge-liglk16-01' => ['product/stainless-steel-anaerobic-culture-jar-with-gauge-liglk16-01', ''],
        'products/stainless-steel-beaker-tongs-liglm2-01' => ['product/stainless-steel-beaker-tongs-liglm2-01', ''],
        'products/stainless-steel-flask-tongs-liglm1-01' => ['product/stainless-steel-flask-tongs-liglm1-01', ''],
        'products/swan-neck-tap-liglm11-01' => ['product/swan-neck-tap-liglm11-01', ''],
        'products/universal-condenser-clamp-75-mm-liglm17-01' => ['product/universal-condenser-clamp-75-mm-liglm17-01', ''],
        'products/wet-and-dry-hygrometer-liglj11-01' => ['product/wet-and-dry-hygrometer-liglj11-01', ''],
        'receiver-adapters-inclined-105-degree-ligla3-12' => ['product/receiver-adapters-inclined-105-degree', 'ligla3-12'],
        'receiver-adapters-multiple-connections-ligla3-13' => ['product/receiver-adapters-multiple-connections', 'ligla3-13'],
        'receiver-adapters-straight-vacuum-ligla3-10' => ['product/receiver-adapters-straight-vacuum-ligla3-10', ''],
        'recovery-bend-sloping-end-ligla3-15' => ['product/recovery-bend-sloping-end', 'ligla3-15'],
        'round-bottom-flask-two-neck-angled-ligla4-03' => ['product/round-bottom-flask-two-neck-angled', 'ligla4-03'],
        'splash-heads-pear-shape-sloping-ligla3-21' => ['product/splash-heads-pear-shape-sloping', 'ligla3-21'],
        'still-head-plain-thermometer-socket-ligla3-17' => ['product/still-head-plain-thermometer-socket', 'ligla3-17'],
        'straight-edge-3-meter-libt-9006-15' => ['product/straight-edge-3-meter-libt-9006-15', ''],
        'swan-neck-adapters-ligla3-06' => ['product/swan-neck-adapters-ligla3-06', ''],
        'wide-mouth-reaction-flask-flat-flange-ligla4-14' => ['product/wide-mouth-reaction-flask-flat-flange', 'ligla4-14'],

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
    return [$renamed, $routes];
}
