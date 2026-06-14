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
    | Stock location options (PROMIS.STOCKLOCATION)
    |--------------------------------------------------------------------------
    */
    'stocklocation_cache_key' => 'mis.stocklocation.options',
    'stocklocation_cache_ttl' => 3600,

    /*
    |--------------------------------------------------------------------------
    | Field mapping — PROMIS.ASSET → Asset model
    |--------------------------------------------------------------------------
    |
    | column + fallback: ลอง column ก่อน ถ้าว่างใช้ fallback
    | template: แทน {column_name} จากแถว PROMIS; segment ว่างจะถูกตัดออก
    |
    | Verified PROMIS.ASSET columns (2026-06): assetid, assetcode, assetcodeold1,
    | assetname, spec, slcode, receivedate, assetstatus, remark, location_t
    | หมายเหตุ: materialname/materialgroupid บนตาราง asset ว่างทุกแถว — ไม่ใช้
    | ไม่มี serialno — serial_number ปล่อยว่าง
    */
    'field_mapping' => [
        'asset_code' => [
            'column' => 'assetcode',
            'fallback' => 'assetcodeold1',
        ],
        'brand' => [
            'column' => 'spec',
            'fallback' => null,
        ],
        'model' => [
            'column' => null,
            'fallback' => null,
        ],
        'serial_number' => [
            'column' => null,
            'fallback' => null,
        ],
        'registered_at' => [
            'column' => 'receivedate',
            'fallback' => null,
        ],
        'notes' => [
            'template' => 'ชื่อ: {assetname} | หมายเหตุ: {remark}',
        ],
    ],

    'field_mapping_date_fields' => [
        'registered_at',
    ],

    /*
    |--------------------------------------------------------------------------
    | PROMIS assetstatus (NUMBER) — ค่าที่พบบ่อยจาก verify Oracle
    |--------------------------------------------------------------------------
    */
    'assetstatus_options' => [
        '10' => '10 : ปกติ',
        '11' => '11 : ชำรุด',
        '12' => '12 : เสื่อมคุณภาพ',
        '13' => '13 : ไม่จำเป็นต้องใช้',
        '14' => '14 : สูญไป',
        '21' => '21 : สูญหาย',
        '22' => '22 : จำหน่าย',
        '23' => '23 : มอบโอน',
        '24' => '24 : แปรสภาพ',
        '25' => '25 : ทำลาย',
        '26' => '26 : เป็นสูญ',
        '27' => '27 : จำหน่ายเพื่อปรับทะเบียนคุมฯ',
    ],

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

        // คำค้นใน assetname / spec (case-insensitive)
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
