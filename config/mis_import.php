<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chunk size
    |--------------------------------------------------------------------------
    | จำนวนแถวที่ดึงจาก PROMIS ต่อรอบ (chunk) เพื่อหลีกเลี่ยง memory ล้น
    */
    'chunk_size' => 100,

    /*
    |--------------------------------------------------------------------------
    | Asset code column
    |--------------------------------------------------------------------------
    | ฟิลด์หลักที่ใช้เป็น asset_code; ถ้าว่างจะ fallback ไป assetid
    */
    'asset_code_column' => 'assetcode',
    'asset_code_fallback' => 'assetid',

    /*
    |--------------------------------------------------------------------------
    | Split defaults — ค่าเริ่มต้นสำหรับฟอร์มแยกเคส / หน้าจอ
    |--------------------------------------------------------------------------
    */
    'split_defaults' => [
        'mode' => 'pair',

        // materialgroupid ที่นับเป็น "เคส" (CPU/computer unit)
        'case_materialgroupids' => [],

        // materialgroupid ที่นับเป็น "หน้าจอ" (monitor/display)
        'monitor_materialgroupids' => [],

        // คำค้นใน assetname / spec / materialname (case-insensitive)
        'case_keywords' => ['computer', 'cpu', 'เครื่อง', 'คอมพิวเตอร์', 'desktop'],
        'monitor_keywords' => ['monitor', 'จอ', 'display', 'screen'],

        // suffix รหัสเมื่อโหมด pair และ assetcode ซ้ำกัน
        'pair_asset_code_suffix' => [
            'case' => '-C',
            'monitor' => '-M',
        ],

        // แถวที่ไม่ตรงกฎในโหมด rules: skip | case | monitor
        'unmatched_policy' => 'skip',
    ],

];
