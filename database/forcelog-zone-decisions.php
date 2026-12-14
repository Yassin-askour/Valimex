<?php

// Keys are normalized source labels. Values are the catalog identity to keep.
return [
    'aliases' => [
        2 => ['jebha' => 'El Jebeha'],
        3 => ['guelmima' => 'Gulmima'],
        5 => ['bentayeb' => 'Bentayab', 'tiztoutin' => 'Teztoutin'],
        11 => ['sidi allal tazi' => 'Allal Tazi'],
        15 => ['mhamid el ghezlane' => 'Mhamid Lghezlane'],
        17 => ['ait meloul ait melol' => 'Ait Meloul', 'awrir awerir' => 'Awrir', 'azrou agadir' => 'Arzou Agadir'],
        21 => ['ajdir region hociema' => 'Ajdir'],
        29 => ['ajdir region taza' => 'Ajdir (Taza)'],
        31 => ['chemmaia' => 'Chemaia'],
        34 => [
            'tite mellil' => 'Tit Mellil', 'casablanca ville' => 'Casablanca',
            'casablanca errahma' => 'Errahma', 'casablanca sidi bernoussi' => 'Sidi Bernoussi',
        ],
        35 => [
            'sbaa aiyoun' => 'Sabaa Aiyoun', 'mhaya' => 'Tnine Mhaya',
            'oulmas' => 'Oualmas', 'oualmes' => 'Oualmas',
        ],
        37 => ['molay abdellah' => 'Moulay Abdellah'],
        40 => ['aitishak' => 'Ait Ishak', 'dar ould zidouh' => 'Dar Oulad Zidoune'],
        64 => ['mechraa belksiri' => 'Mechra Bel Ksiri'],
        67 => ['ain atig ain attiq' => 'Ain Atig'],
        71 => ['taroudant' => 'Taroudannt'],
        75 => ['biougra biogra' => 'Biougra'],
    ],
    'tariffs' => [
        278 => 'El cap',
        320 => 'Ait Karmas',
        334 => 'Alnifa',
        381 => 'Cafe Maure',
    ],
    // The matching location is itself distinct, or the unqualified tariff covers multiple candidates.
    'review' => [
        'Agdz' => 'Conflicting rows 31 and 223.',
        'Oulad berhili' => 'Rows 36 and 294 differ and do not distinguish the Agadir and Taroudant entries.',
        'Oulad berhil (Ouled Berhil)' => 'Rows 36 and 294 differ and do not distinguish the Agadir and Taroudant entries.',
        'Zoumi-Tanger' => 'Conflicting rows 35 and 311.',
        'Casablanca - Marina' => 'Row 253 says only Marina. Marina Smir is another supplied locality.',
        'Marina Smir' => 'Row 253 says only Marina. Casablanca - Marina is another supplied locality.',
        'Merzoka-Taza' => 'Row 274 is unqualified. Confirm the locality before using its tariff.',
        'Hicham Azghar' => 'Rows 280 and 376 say Azghar without a qualifier.',
        'Tala youssef' => 'Rows 282 and 374 say Talla and Tala without a qualifier.',
        'Houara - Tanger' => 'Row 313 says Houara and does not distinguish the three qualified zone entries.',
        'Houara - Taroudant' => 'Row 313 says Houara and does not distinguish the three qualified zone entries.',
        'Houara - (Agadir)' => 'Row 313 says Houara and does not distinguish the three qualified zone entries.',
        'Houara' => 'Row 313 says Houara and does not distinguish the three qualified zone entries.',
    ],
    'unconfirmed_aliases' => [
        'Naima' => 'Confirm whether the unqualified Naima member and the Naima Région tariff cover the same area.',
        'Marija' => 'Confirm whether the Mrija tariff refers to this Taza member.',
        'BYF' => 'The source separately lists BYF and Bouyafer. Confirm whether the abbreviation denotes the same stop.',
        'KBM' => 'The source separately lists KBM and Karia Ba Mohammed. Confirm whether the abbreviation denotes the same stop.',
    ],
    'references' => [
        'Marrakech' => 'MRK', 'Meknès' => 'MKS', 'Tnine Mhaya' => 'MHY', 'Ain Taoujdate' => 'ATJ',
        'Sabaa Aiyoun' => 'SBY', 'Boufakrane' => 'BFK', 'El Hajeb' => 'HJB', 'Bouderbala' => 'BRL',
        'Agourai' => 'AGR', 'Boujdour' => 'BJD',
    ],
];
