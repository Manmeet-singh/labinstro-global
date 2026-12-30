<?php
declare(strict_types=1);

// Published through the existing knowledge centre. A CMS record always owns its slug.
function buyer_articles(): array
{
    static $articles = null;
    if ($articles !== null) return $articles;
    $articles = [
        'concrete-ndt-equipment-selection' => [
            'item'=>'Concrete NDT equipment',
            'title'=>'Concrete NDT equipment: which instrument answers your question?',
            'summary'=>'Compare rebound hammers, ultrasonic pulse velocity instruments and cover meters before requesting a concrete inspection kit.',
            'range'=>'testing-equipment/ndt-concrete-testing-equipment/',
            'sections'=>[
                'Start with the inspection question'=>'A bridge survey team needs to map reinforcement before fixing brackets. A second team wants to compare uniformity across several columns. Both might ask for a concrete tester, but they need different instruments. Write the question at the top of your equipment list before comparing prices.',
                'Reinforcement location and cover'=>'A cover meter helps locate steel and estimate the distance from the surface to reinforcement. Give the supplier your expected cover range, bar sizes and spacing. Closely spaced bars and multiple layers can affect readings. Ask how the proposed probe handles congested areas and whether a demonstration on a representative panel is possible.',
                'Surface rebound and pulse velocity'=>'A rebound hammer compares surface rebound. Finish, moisture and carbonation can affect the reading. Ultrasonic pulse velocity instruments measure travel time over a measured path. Tell the supplier whether opposite faces are accessible or both probes must sit on one face. The configuration affects how results can be compared.',
                'What a reading can establish'=>'Neither a rebound number nor a pulse velocity alone establishes design strength. Ask the responsible engineer which test method and project-specific correlation are required before ordering a strength assessment package.',
            ],
            'check'=>['Inspection objective and required test method','Available faces, path lengths and site conditions','Probe type, verification equipment and consumables','Report format, data export and calibration records'],
            'example'=>'We need to compare uniformity across 20 columns. Opposite faces are accessible. Please itemise the pulse velocity unit, transducers, cables, verification bar, couplant and data export options.',
        ],
        'blaine-apparatus-cement-fineness-checklist' => [
            'item'=>'Blaine air permeability apparatus',
            'title'=>'Blaine air permeability apparatus: a cement lab buying checklist',
            'summary'=>'Check the cell assembly, reference material and documentation before comparing quotes for a cement fineness apparatus.',
            'range'=>'testing-equipment/cement-testing-equipment/',
            'product'=>'blaines-air-permeability-apparatus',
            'sections'=>[
                'What does a Blaine result describe?'=>'The Blaine method estimates the specific surface of a cement powder from the resistance of a prepared bed to airflow. A lab may report the result in square metres per kilogram or square centimetres per gram. For example, 350 m²/kg equals 3,500 cm²/g. This is a unit conversion, not a recommended fineness target.',
                'Choose the measurement you need'=>'Two powders can have a similar specific surface and different particle size distributions. If a tender asks for the percentage retained on a specified sieve, a Blaine value alone will not supply that result. Confirm the reporting requirement with the laboratory before choosing the instrument.',
                'Compare complete assemblies'=>'When replacing an existing cell, give the manufacturer and model of the apparatus. Ask whether the cell, perforated disc and plunger are supplied together and what checks are needed after replacement. For a new instrument, compare the manual timing and automatic reporting options against the records your lab must retain.',
                'Separate instruments from consumables'=>'A quotation may include the apparatus but omit reference cement or filter papers. Ask for the reference material identification and certificate, pack quantities, shelf-life information and replenishment lead time. Confirm the applicable edition of ASTM C204 or EN 196-6 with your laboratory.',
            ],
            'check'=>['Test method, edition and reporting units','Cell, disc, plunger and timing arrangement','Reference material, filter papers and replacement parts','Documentation and price of consumables per pack'],
            'example'=>'Please quote one Blaine apparatus for cement fineness. List the cell assembly, reference material and filter papers separately. State the supported test method and include a sample report.',
        ],
        'rotary-sieve-shaker-stack-size' => [
            'item'=>'Rotary sieve shaker',
            'title'=>'How to size a rotary sieve shaker for an existing sieve stack',
            'summary'=>'Measure frame diameter, assembled height and loaded mass so a new shaker fits the sieves your laboratory already owns.',
            'range'=>'testing-equipment/soil-testing-equipment/',
            'product'=>'rotary-sieve-shaker-rotap-liat-9003-18',
            'sections'=>[
                'Measure the frames, not the mesh openings'=>'A 500 µm aperture describes the opening in the mesh. It says nothing about the diameter of the frame. Measure the outside diameter at the seating rim and record the frame series. A nominal 8-inch frame measures 203.2 mm, so check compatibility before assuming it will fit a 200 mm holder.',
                'Count the pan and lid'=>'Assemble the tallest stack you expect to use. Include the receiver and lid and measure from the base to the top of the lid. If a nested stack adds 45 mm per sieve, six sieves add 270 mm. A pan and lid adding another 65 mm bring the example total to 335 mm. Use the actual assembled height for your order.',
                'Check motion and load independently'=>'A clamp can fit the stack while the drive is unsuitable for its loaded mass. Give the supplier the combined mass of frames, pan, lid and sample. State whether the method calls for rotary motion, tapping or another action. Ask for confirmation of the motion and timer range in writing.',
                'Compare the complete cost'=>'Separate the machine, clamp, adapters and sieve set on the quotation. If two teams share one drive, a second pan and lid may allow one team to prepare its stack while the other records results.',
            ],
            'check'=>['Frame outside diameter and number of sieves','Assembled height with pan and lid','Total loaded mass and required motion','Voltage, frequency, timer and accessories'],
            'example'=>'Please confirm whether a 200 mm frame stack measuring 335 mm with lid and pan will fit. State the maximum loaded mass, motion, electrical requirements and price with and without sieves.',
        ],
    ];
    foreach (db_all('SELECT slug FROM blogs WHERE slug IN (?,?,?)',array_keys($articles)) as $row) {
        unset($articles[$row['slug']]);
    }
    return $articles;
}
