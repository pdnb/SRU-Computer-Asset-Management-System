<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SRU Asset Agent
    |--------------------------------------------------------------------------
    |
    | ค่าสำหรับโปรแกรม agent ที่ติดตั้งบนเครื่องคอมพิวเตอร์ (Windows Service)
    | enrollment_key คือรหัสลับร่วมที่ใส่ไว้ใน installer ใช้ลงทะเบียนเครื่องครั้งแรก
    |
    */

    'enrollment_key' => env('AGENT_ENROLLMENT_KEY'),

    'offline_after_minutes' => (int) env('AGENT_OFFLINE_AFTER_MINUTES', 10),

    'metrics_retention_days' => (int) env('AGENT_METRICS_RETENTION_DAYS', 30),

    /** ช่วงเวลาที่ส่งกลับให้ agent ใช้ (วินาที) */
    'intervals' => [
        'heartbeat' => (int) env('AGENT_HEARTBEAT_SECONDS', 300),
        'specs' => (int) env('AGENT_SPECS_SECONDS', 86400),
        'software' => (int) env('AGENT_SOFTWARE_SECONDS', 86400),
        'commands' => (int) env('AGENT_COMMAND_POLL_SECONDS', 15),
    ],

    /**
     * เวลาเปิดให้บริการห้องแล็บ ใช้คำนวณอัตราการใช้งาน (utilization)
     * days = วันตาม ISO-8601 (1 = จันทร์ … 7 = อาทิตย์), start/end = ชั่วโมง (end ไม่รวม)
     */
    'opening_hours' => [
        'days' => array_map('intval', explode(',', env('AGENT_OPENING_DAYS', '1,2,3,4,5'))),
        'start' => (int) env('AGENT_OPENING_START', 8),
        'end' => (int) env('AGENT_OPENING_END', 20),
    ],

    /** คำสั่งที่ agent ไม่ได้ดึงไปภายในเวลานี้ (นาที) จะหมดอายุ เช่น เครื่องดับไปก่อน */
    'command_ttl_minutes' => (int) env('AGENT_COMMAND_TTL_MINUTES', 10),

];
