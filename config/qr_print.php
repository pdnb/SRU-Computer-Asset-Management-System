<?php

return [
    'label_presets' => [
        '66x92' => [
            'label' => '66 × 92 mm (มาตรฐาน)',
            'width' => 66.0,
            'height' => 92.0,
        ],
        '70x50' => [
            'label' => '70 × 50 mm',
            'width' => 70.0,
            'height' => 50.0,
        ],
        '90x55' => [
            'label' => '90 × 55 mm',
            'width' => 90.0,
            'height' => 55.0,
        ],
        '100x70' => [
            'label' => '100 × 70 mm',
            'width' => 100.0,
            'height' => 70.0,
        ],
    ],

    'sheet_orientations' => [
        'landscape' => 'แนวนอน',
        'portrait' => 'แนวตั้ง',
    ],

    'sheet_papers' => [
        'a4' => 'A4',
    ],

    'builder_scale' => 3.5,

    'field_palettes' => [
        'asset' => [
            'asset_code' => 'รหัสครุภัณฑ์',
            'type' => 'ประเภท',
            'brand' => 'ยี่ห้อ',
            'model' => 'รุ่น',
            'url' => 'URL',
        ],
        'desk' => [
            'desk_label' => 'ชื่อโต๊ะ',
            'room_code' => 'รหัสห้อง',
            'room_name' => 'ชื่อห้อง',
            'building_code' => 'รหัสอาคาร',
            'room_line' => 'ห้อง (บรรทัดเดียว)',
            'url' => 'URL',
        ],
    ],

    'sample_placeholders' => [
        'asset' => [
            'asset_code' => 'SAMPLE-001',
            'type' => 'เคสคอมพิวเตอร์',
            'brand' => 'Dell',
            'model' => 'OptiPlex 3060',
            'url' => 'https://example.test/a/sample',
        ],
        'desk' => [
            'desk_label' => 'โต๊ะ 5',
            'room_code' => 'COM-1',
            'room_name' => 'ห้องปฏิบัติการ 1',
            'building_code' => 'DIP',
            'room_line' => 'DIP / COM-1 — ห้องปฏิบัติการ 1',
            'url' => 'https://example.test/d/sample',
        ],
    ],
];
