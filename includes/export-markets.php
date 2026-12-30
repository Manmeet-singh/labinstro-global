<?php
declare(strict_types=1);

// Suggested handover points for enquiries. Availability and charges require a quotation.
return [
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
