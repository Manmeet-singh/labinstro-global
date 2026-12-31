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
        'graduated-pipette-delivery-marks' => [
            'item'=>'Graduated pipettes',
            'title'=>'Graduated pipettes: how to read delivery marks before ordering',
            'summary'=>'Compare Mohr and serological pipettes, check the scale and specify the delivery convention your laboratory uses.',
            'range'=>'laboratory-glassware/graduated-pipettes/',
            'sections'=>[
                'Where does the scale end?'=>'A Mohr pipette usually has a final graduation above the tip. The calibrated volume runs between marks. A serological pipette often has graduations extending to the tip. When replacing a set, send the supplier a photo showing both the printed legend and the lowest graduation.',
                'Read the interval, then the delivery marking'=>'On a scale increasing towards the tip, a change from 1.2 mL to 4.7 mL represents 3.5 mL. Check whether the instrument is marked TD or Ex for delivery, or TC or In for containment. For a full delivery, follow the specified drain time and blow-out instructions. The TD mark alone does not tell you to expel the last drop.',
                'Compare quotations on the same basis'=>'Two 10 mL pipettes with identical divisions can have different tolerances. Ask for the stated tolerance at the reference temperature, the applicable standard and the certificate supplied. If a method needs one fixed transfer repeatedly, compare a volumetric pipette for that volume.',
            ],
            'check'=>['Capacity and smallest division in mL','Position of the final mark and delivery convention','Tolerance, reference temperature and documentation','Compatible pipette filler, pack quantity and destination'],
            'example'=>'Please quote 24 graduated glass pipettes of 10 mL with 0.1 mL divisions for delivery between marks. Confirm tolerance, drain time and filler compatibility. Show the cost per pack and the number of packs needed.',
        ],
        'concrete-beam-testing-machine-selection' => [
            'item'=>'Concrete beam testing machine',
            'product'=>'flexure-testing-machine-motorised',
            'title'=>'Concrete beam testing machines: specify the span and loading fixture',
            'summary'=>'Check beam dimensions, support spacing and loading points before comparing flexural testing machines for concrete.',
            'range'=>'testing-equipment/concrete-testing-equipment/',
            'sections'=>[
                'Start with the specimen drawing'=>'Send the beam width, depth and overall length in millimetres. Mark the distance between support centres separately. A 500 mm long beam on a 450 mm support span has 25 mm beyond each support when centred. Giving only the overall length leaves the supplier guessing about the fixture.',
                'Specify the load arrangement'=>'Centre-point loading uses one upper loading point at midspan. Third-point loading uses two upper points. With a 450 mm span, the latter sit 150 mm and 300 mm from the first support. These dimensions illustrate the geometry only. Use the method and edition specified for your project.',
                'Check the working range'=>'Ask the laboratory for its expected failure loads and required loading rate. Request the verified force range for the proposed setup, including the lower limit. A high maximum capacity alone cannot establish whether a machine measures smaller loads accurately.',
                'If you already own a frame'=>'Include the frame model, clear opening and mounting details. Ask the supplier to confirm fixture compatibility and identify any adapter, software or calibration work required. Request a separate price for a complete machine so the two options can be compared.',
            ],
            'check'=>['Beam width, depth, length and support span','Test method, loading points and roller details','Expected force range and loading rate control','Calibration scope, power supply and delivery location'],
            'example'=>'Please quote a flexural testing setup for 100 × 100 × 500 mm beams with a 450 mm support span and third-point loading. Confirm the verified load range and list the rollers, controller, calibration and freight separately.',
        ],
    ];
    $marks = implode(',', array_fill(0, count($articles), '?'));
    foreach (db_all("SELECT slug FROM blogs WHERE slug IN ($marks)",array_keys($articles)) as $row) {
        unset($articles[$row['slug']]);
    }
    return $articles;
}
