// อ่านค่าอ้างอิง (id, qr_token) จากฐานข้อมูลจำลอง
import { execFileSync } from 'node:child_process';
const MYSQL = process.env.MYSQL_BIN || 'D:/laragon/bin/mysql/mysql-8.4.13-winx64/bin/mysql.exe';

export function sql(query) {
  return execFileSync(MYSQL, ['-uroot', '-h127.0.0.1', '--default-character-set=utf8mb4', '-N', '-B', 'sru_asset_tracking_manual', '-e', query], { encoding: 'utf8' })
    .split(/\r?\n/).filter(Boolean).map((l) => l.split('\t'));
}

export function desk(roomCode, number) {
  const [r] = sql(`select d.id, d.qr_token, r.id, d.case_asset_id, d.monitor_asset_id, c.qr_token, m.qr_token from desks d join rooms r on r.id=d.room_id left join assets c on c.id=d.case_asset_id left join assets m on m.id=d.monitor_asset_id where r.code='${roomCode}' and d.desk_number=${number} and d.deleted_at is null`);
  return { id: r[0], token: r[1], roomId: r[2], caseId: r[3], monitorId: r[4], caseToken: r[5], monitorToken: r[6] };
}

/** ให้เครื่องตัวอย่างที่ออนไลน์ยังคง "ออนไลน์" ขณะจับภาพ */
export function touchAgents() {
  sql('update agent_devices set last_seen_at=now(), last_heartbeat_at=now() where id<=6');
}
