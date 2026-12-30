<?php
declare(strict_types=1);

// Suggested handover points for enquiries. Availability and charges require a quotation.
return [
    'united-states' => [
        'heading' => 'Comparing freight to a US port and a laboratory address',
        'description' => 'Request laboratory equipment pricing for the United States. Compare port collection with delivery to a ZIP code and specify electrical and unloading needs.',
        'copy' => 'A port quote may leave inland freight and unloading to your forwarder. For a campus or testing lab, include the ZIP code and say whether the receiving dock has a forklift or needs a liftgate. For powered machines, give the voltage, frequency and phase available at the installation point.',
        'points' => ['newark'=>'Port Newark', 'houston'=>'Houston', 'los-angeles'=>'Los Angeles'],
        'ranges' => ['testing-equipment/concrete-testing-equipment'=>'Concrete testing equipment', 'testing-equipment/soil-testing-equipment'=>'Soil testing equipment'],
    ],
    'saudi-arabia' => [
        'heading' => 'Quoting for Riyadh, Jeddah or Dammam',
        'description' => 'Compare laboratory equipment quotations for Saudi Arabia. Specify a Riyadh delivery address or port collection in Jeddah or Dammam and list tender documents.',
        'copy' => 'If a contractor is collecting at Jeddah or Dammam, ask for packed dimensions and weights to price transport to the project site. For delivery to Riyadh, include the district and receiving address. Match each instrument to a tender line and list any calibration or conformity documents your importer needs to review.',
        'points' => ['riyadh'=>'Riyadh', 'jeddah'=>'Jeddah port', 'dammam'=>'Dammam port'],
        'ranges' => ['testing-equipment/ndt-concrete-testing-equipment'=>'Non-destructive concrete testing', 'laboratory-glassware/thermometers'=>'Laboratory thermometers'],
    ],
    'united-kingdom' => [
        'heading' => 'Preparing a UK laboratory purchasing list',
        'description' => 'Send a UK laboratory equipment list with a delivery postcode, quantities and calibration needs. Compare an itemised quote with your own freight arrangement.',
        'copy' => 'Give the full delivery postcode and tell us whether the receiving team can accept pallets. For split university orders, group items by department and specify which cartons need separate labels. For measuring equipment, include the range, accuracy and calibration points requested by your lab.',
        'points' => ['london'=>'London', 'manchester'=>'Manchester', 'felixstowe'=>'Port of Felixstowe'],
        'ranges' => ['laboratory-glassware/thermometers'=>'Laboratory thermometers', 'laboratory-glassware/burettes'=>'Laboratory burettes'],
    ],
    'kuwait' => [
        'heading' => 'Planning delivery to a hospital or laboratory in Kuwait',
        'description' => 'Request a quote for hospital or laboratory equipment for Kuwait City. Compare site delivery with collection at Shuwaikh Port and specify packing needs.',
        'copy' => 'For a hospital project, group equipment by ward and list the accessories required for each unit. Include the narrowest door and lift dimensions for large items. If your forwarder collects at Shuwaikh Port, ask for crate dimensions and confirm who handles the final move into the building.',
        'points' => ['kuwait-city'=>'Kuwait City', 'shuwaikh'=>'Shuwaikh Port'],
        'ranges' => ['hospital-equipment'=>'Hospital equipment', 'laboratory-glassware/thermometers'=>'Laboratory thermometers'],
    ],
    'kenya' => [
        'heading' => 'Comparing delivery to Mombasa and Nairobi',
        'copy' => 'For a Nairobi laboratory, compare a quote to the receiving address with one ending at Mombasa port. Ask who arranges clearance, inland haulage and unloading. For a school project, list the equipment needed per workstation and how many classes use the lab at once.',
        'points' => ['nairobi'=>'Nairobi', 'mombasa'=>'Mombasa port'],
    ],
    'ghana' => [
        'heading' => 'Planning a laboratory order through Tema',
        'copy' => 'If your forwarder collects at Tema port, ask for the packed dimensions and gross weight so you can price the onward trip to Accra or Kumasi. For a multi-campus order, group quantities by campus and ask whether cartons can be labelled separately.',
        'points' => ['tema'=>'Tema port', 'accra'=>'Accra', 'kumasi'=>'Kumasi'],
    ],
    'tanzania' => [
        'heading' => 'Quoting for Dar es Salaam or an inland campus',
        'copy' => 'For a laboratory in Arusha, specify whether your agent collects in Dar es Salaam or you need delivery to the campus. List fragile glassware separately from heavy instruments and ask for a packing breakdown before comparing freight quotes.',
        'points' => ['dar'=>'Dar es Salaam', 'arusha'=>'Arusha'],
    ],
    'uganda' => [
        'heading' => 'Receiving instruments in Uganda',
        'copy' => 'For urgent instruments, ask for the air freight cost to Entebbe and the onward cost to your receiving address. For a consolidated order to Kampala, identify the final delivery point and ask which transit charges are included.',
        'points' => ['kampala'=>'Kampala', 'entebbe'=>'Entebbe airport'],
    ],
    'bahrain' => [
        'heading' => 'Comparing freight quotes for Bahrain',
        'copy' => 'For a Manama delivery, provide the building, floor and loading access for large equipment. If a broker will collect at Khalifa Bin Salman Port, request carton dimensions and ask where responsibility for local transport changes hands.',
        'points' => ['manama'=>'Manama', 'kbsp'=>'Khalifa Bin Salman Port'],
    ],
    'ethiopia' => [
        'heading' => 'Specifying the handover point for Ethiopia',
        'copy' => 'For an Addis Ababa project, distinguish airport collection from delivery to the laboratory. If your agent proposes a sea shipment via Djibouti, ask for separate transit and inland costs and confirm the documentation with the agent before dispatch.',
        'points' => ['addis'=>'Addis Ababa', 'bole'=>'Addis Ababa Bole International Airport'],
    ],
];
