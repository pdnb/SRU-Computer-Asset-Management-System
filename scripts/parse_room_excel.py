#!/usr/bin/env python3
"""Parse room layout sheets from the Dipangkorn Excel workbook into PHP station arrays."""

from __future__ import annotations

import json
import re
from pathlib import Path

import openpyxl

ROOT = Path(__file__).resolve().parents[1]
XLSX = ROOT / "storage/app/private/ข้อมูลคอมห้องเรียนอาคารทีปังกร_2-2568.xlsx"
OUT_DIR = ROOT / "database/data/rooms"

ROOMS = {
    "COM1": {"code": "COM1", "name": "คอมพิวเตอร์ 1", "sheet": "COM1"},
    "COM2": {"code": "COM2", "name": "คอมพิวเตอร์ 2", "sheet": "COM2"},
    "COM3": {"code": "COM3", "name": "คอมพิวเตอร์ 3", "sheet": "COM3"},
    "COM4": {"code": "COM4", "name": "คอมพิวเตอร์ 4", "sheet": "COM4"},
    "COM5": {"code": "COM5", "name": "คอมพิวเตอร์ 5", "sheet": "COM5"},
    "COM6": {"code": "COM6", "name": "คอมพิวเตอร์ 6", "sheet": "COM6"},
    "COM7": {"code": "COM7", "name": "คอมพิวเตอร์ 7", "sheet": "COM7"},
    "COM8": {"code": "COM8", "name": "คอมพิวเตอร์ 8", "sheet": "COM8"},
    "COM9": {"code": "COM9", "name": "คอมพิวเตอร์ 9", "sheet": "COM9"},
    "COM10": {"code": "COM10", "name": "คอมพิวเตอร์ 10", "sheet": "COM10"},
    "COM11": {"code": "COM11", "name": "คอมพิวเตอร์ 11", "sheet": "Com11"},
    "LAB2": {"code": "LAB2", "name": "ห้องปฏิบัติการ 2", "sheet": "LAB2"},
    "MULTI": {"code": "MULTI", "name": "มัลติมีเดีย", "sheet_index": 12},
    "BANBURI": {"code": "BANBURI", "name": "บานบุรี", "sheet_index": 13},
}

SERIAL_RE = re.compile(r"\d{2}-\d{2}-\d{6}-\d{3}-\d{5}-\d{4}")
SERIAL_LOOSE_RE = re.compile(r"(\d{2}-\d{2}-\d{6}-\s*\d{3}-\d{5}-\d{4})")
NOTE_KEYWORDS = ("เสีย", "ย้าย", "ขาด", "จอใหม่", "จอเดิม", "เคสเดิม", "ไม่มี", "ครุภัณฑ์", "ห้องคอม", "ปี", "พ.ศ", "พ. ศ", "โต๊ะ", "แทน")
SKIP_TEXT_MARKERS = ("ไม่มีเลข", "ไม่มีครุภัณฑ์", "ไม่มี", "เครื่อง", "***")


def normalize_label(value) -> str:
    if value is None:
        return ""
    return re.sub(r"\s+", " ", str(value)).strip().lower().replace(".", "")


def is_monitor_label(label: str) -> bool:
    return label.startswith("monotor") or label.startswith("monitor")


def is_case_label(label: str) -> bool:
    return label.startswith("case")


def cell_text(value) -> str | None:
    if value is None:
        return None
    text = str(value).strip()
    return text or None


def normalize_serial(raw: str | None) -> str | None:
    if raw is None:
        return None
    text = str(raw).replace("\n", " ").strip()
    if not text:
        return None
    if any(m in text for m in SKIP_TEXT_MARKERS) and not SERIAL_RE.search(text.replace(" ", "")):
        return None
    match = SERIAL_RE.search(text.replace(" ", ""))
    if match:
        return match.group(0)
    match = SERIAL_LOOSE_RE.search(text)
    if match:
        return match.group(1).replace(" ", "")
    return None


def extract_notes(text: str | None) -> str | None:
    if not text:
        return None
    if normalize_serial(text):
        return None
    if any(k in text for k in NOTE_KEYWORDS):
        return text.strip()
    return None


def parse_brand_model(text: str | None) -> tuple[str | None, str | None, str | None, str | None]:
    if not text:
        return None, None, None, None

    monitor_part = None
    case_part = None

    if re.search(r"Case\s*[:：]", text, re.IGNORECASE):
        parts = re.split(r"Case\s*[:：]", text, maxsplit=1, flags=re.IGNORECASE)
        head = parts[0]
        case_part = parts[1] if len(parts) > 1 else None
        monitor_part = re.sub(r"^(Monotor|Monitor)\s*[:：]\s*", "", head, flags=re.IGNORECASE).strip()
    else:
        monitor_part = text.strip()

    def split_brand_note(part: str | None) -> tuple[str | None, str | None]:
        if not part:
            return None, None
        part = part.strip()
        if not part or part in ("**",):
            return None, None
        note = extract_notes(part)
        if note:
            return None, note
        brand = re.sub(r"\s*\([^)]*\)\s*", " ", part).strip()
        if re.match(r"^\d{2}-\d{2}-", brand.replace(" ", "")):
            return None, part
        if len(brand) <= 30 and not any(k in brand for k in ("เสีย", "ย้าย", "ขาด", "ไม่มี", "โต๊ะ")):
            return brand, None
        return None, part

    mb, mn = split_brand_note(monitor_part)
    cb, cn = split_brand_note(case_part)
    return mb, cb, mn, cn


def desk_positions(row: list) -> list[tuple[int, int]]:
    positions = []
    for col in range(1, min(len(row), 40)):
        val = row[col]
        if val is None:
            continue
        try:
            positions.append((col, int(float(val))))
        except (TypeError, ValueError):
            continue
    return positions


def row_has_desk_numbers(row: list, minimum: int = 2) -> bool:
    return len(desk_positions(row)) >= minimum


def row_has_any_desk_number(row: list) -> bool:
    return len(desk_positions(row)) >= 1


def parse_block(
    rows: list[list],
    desk_row_idx: int,
    monitor_row_idx: int,
    case_row_idx: int,
    model_row: list | None = None,
) -> list[dict]:
    desk_row = rows[desk_row_idx]
    monitor_row = rows[monitor_row_idx]
    case_row = rows[case_row_idx]
    stations: list[dict] = []

    positions = desk_positions(desk_row)
    for col, desk_num in positions:
        monitor_raw = monitor_row[col] if col < len(monitor_row) else None
        case_raw = case_row[col] if col < len(case_row) else None

        monitor_serial = normalize_serial(cell_text(monitor_raw))
        case_serial = normalize_serial(cell_text(case_raw))

        monitor_brand = case_brand = monitor_notes = case_notes = None
        if model_row and col < len(model_row):
            monitor_brand, case_brand, monitor_notes, case_notes = parse_brand_model(cell_text(model_row[col]))

        if not monitor_serial:
            monitor_notes = monitor_notes or extract_notes(cell_text(monitor_raw))
        if not case_serial:
            case_notes = case_notes or extract_notes(cell_text(case_raw))

        if monitor_serial is None and case_serial is None and monitor_notes is None and case_notes is None:
            continue

        sheet_status = "normal"
        if monitor_serial and case_serial and monitor_serial != case_serial:
            sheet_status = "mismatch"

        stations.append(
            {
                "desk": desk_num,
                "sheet_status": sheet_status,
                "monitor_brand": monitor_brand,
                "case_brand": case_brand,
                "monitor_serial": monitor_serial,
                "case_serial": case_serial,
                "monitor_notes": monitor_notes,
                "case_notes": case_notes,
            }
        )

    return stations


def parse_desk_only_block(rows: list[list], desk_row_idx: int) -> list[dict]:
    desk_row = rows[desk_row_idx]
    stations = []
    for col, desk_num in desk_positions(desk_row):
        stations.append(
            {
                "desk": desk_num,
                "sheet_status": "normal",
                "monitor_brand": None,
                "case_brand": None,
                "monitor_serial": None,
                "case_serial": None,
                "monitor_notes": None,
                "case_notes": None,
            }
        )
    return stations


def find_model_row(rows: list[list], start: int, end: int) -> list | None:
    for r in range(start, end):
        label = normalize_label(rows[r][0] if rows[r] else None)
        if label == "model":
            return rows[r]
        first = cell_text(rows[r][1] if len(rows[r]) > 1 else None)
        if first and re.search(r"(Monotor|Monitor)", first, re.I) and re.search(r"Case", first, re.I):
            return rows[r]
    return None


def parse_instructor_desk(rows: list[list]) -> dict | None:
    for r, row in enumerate(rows[:30]):
        for col, val in enumerate(row):
            try:
                if int(float(val)) != 0:
                    continue
            except (TypeError, ValueError):
                continue

            monitor_serial = case_serial = None
            monitor_brand = case_brand = None
            monitor_notes = case_notes = None

            for rr in range(r, min(len(rows), r + 6)):
                for cc in range(max(0, col - 1), min(len(rows[rr]), col + 4)):
                    text = cell_text(rows[rr][cc])
                    if not text:
                        continue

                    mb, cb, mn, cn = parse_brand_model(text)
                    monitor_brand = monitor_brand or mb
                    case_brand = case_brand or cb
                    monitor_notes = monitor_notes or mn
                    case_notes = case_notes or cn

                    label = normalize_label(rows[rr][0] if rows[rr] else None)
                    serial = normalize_serial(text)
                    if serial:
                        if is_case_label(label):
                            case_serial = case_serial or serial
                        elif is_monitor_label(label):
                            monitor_serial = monitor_serial or serial
                        elif "case:" in text.lower() and case_serial is None:
                            case_serial = serial
                        elif monitor_serial is None:
                            monitor_serial = serial
                        if case_serial is None and monitor_serial == serial:
                            case_serial = serial

            if monitor_serial or case_serial or monitor_notes or case_notes:
                ms, cs = monitor_serial, case_serial
                status = "normal"
                if ms and cs and ms != cs:
                    status = "mismatch"
                return {
                    "desk": 0,
                    "sheet_status": status,
                    "monitor_brand": monitor_brand,
                    "case_brand": case_brand,
                    "monitor_serial": ms,
                    "case_serial": cs,
                    "monitor_notes": monitor_notes,
                    "case_notes": case_notes,
                }
    return None


def parse_sheet(rows: list[list]) -> list[dict]:
    stations: dict[int, dict] = {}

    instructor = parse_instructor_desk(rows)
    if instructor:
        stations[0] = instructor

    r = 0
    while r < len(rows):
        row = rows[r]
        label = normalize_label(row[0] if row else None)

        if is_monitor_label(label):
            case_row_idx = r + 1
            if case_row_idx >= len(rows) or not is_case_label(normalize_label(rows[case_row_idx][0] if rows[case_row_idx] else None)):
                r += 1
                continue

            desk_row_idx = None
            model_row = None
            for back in range(1, 5):
                idx = r - back
                if idx < 0:
                    break
                if row_has_desk_numbers(rows[idx]):
                    desk_row_idx = idx
                    model_row = find_model_row(rows, max(0, idx - 2), idx)
                    break

            if desk_row_idx is not None:
                for item in parse_block(rows, desk_row_idx, r, case_row_idx, model_row):
                    stations.setdefault(item["desk"], item)
                r = case_row_idx + 1
                continue

        if row_has_any_desk_number(row):
            # desk-only layout (LAB2) — ignore legend rows with a single total count
            nums = [n for _, n in desk_positions(row)]
            if len(nums) == 1 and nums[0] > 40:
                r += 1
                continue
            # desk-only layout (LAB2)
            has_asset_rows = False
            for fwd in range(1, 5):
                if r + fwd >= len(rows):
                    break
                fwd_label = normalize_label(rows[r + fwd][0] if rows[r + fwd] else None)
                if is_monitor_label(fwd_label):
                    has_asset_rows = True
                    break
            if not has_asset_rows:
                for item in parse_desk_only_block(rows, r):
                    stations.setdefault(item["desk"], item)

        r += 1

    return [stations[k] for k in sorted(stations)]


def detect_model(rows: list[list]) -> str | None:
    for row in rows[:6]:
        for val in row:
            text = cell_text(val)
            if text and re.search(r"optiplex|prodesk|pro desk|hp ", text, re.I):
                return text.strip()
    return None


def php_value(value) -> str:
    if value is None:
        return "null"
    if isinstance(value, bool):
        return "true" if value else "false"
    if isinstance(value, int):
        return str(value)
    escaped = str(value).replace("\\", "\\\\").replace("'", "\\'")
    return f"'{escaped}'"


def write_php(path: Path, room_code: str, room_name: str, model: str | None, stations: list[dict]) -> None:
    student_count = max((s["desk"] for s in stations if s["desk"] > 0), default=0)
    lines = [
        "<?php",
        "",
        "/**",
        f" * ข้อมูลแผนผังห้อง {room_code} — {room_name}",
        " * สร้างจาก Excel: ข้อมูลคอมห้องเรียนอาคารทีปังกร_2-2568.xlsx",
        " */",
        "return [",
        "    'room' => [",
        f"        'code' => {php_value(room_code)},",
        f"        'name' => {php_value(room_name)},",
        f"        'model' => {php_value(model)},",
        f"        'student_desk_count' => {student_count},",
        "    ],",
        "    'stations' => [",
    ]

    for s in stations:
        lines.extend(
            [
                "        [",
                f"            'desk' => {s['desk']},",
                f"            'sheet_status' => {php_value(s['sheet_status'])},",
                f"            'monitor_brand' => {php_value(s['monitor_brand'])},",
                f"            'case_brand' => {php_value(s['case_brand'])},",
                f"            'monitor_serial' => {php_value(s['monitor_serial'])},",
                f"            'case_serial' => {php_value(s['case_serial'])},",
                f"            'monitor_notes' => {php_value(s['monitor_notes'])},",
                f"            'case_notes' => {php_value(s['case_notes'])},",
                "        ],",
            ]
        )

    lines.extend(["    ],", "];", ""])
    path.write_text("\n".join(lines), encoding="utf-8")


def load_sheet(wb, meta: dict):
    if "sheet" in meta:
        return wb[meta["sheet"]]
    return wb.worksheets[meta["sheet_index"]]


def main() -> None:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    wb = openpyxl.load_workbook(XLSX, read_only=True, data_only=True)
    summary = {}

    for key, meta in ROOMS.items():
        ws = load_sheet(wb, meta)
        rows = [list(r) for r in ws.iter_rows(values_only=True)]
        stations = parse_sheet(rows)
        model = detect_model(rows)
        filename = f"{meta['code'].lower()}_stations.php"
        write_php(OUT_DIR / filename, meta["code"], meta["name"], model, stations)
        summary[key] = {
            "desks": len(stations),
            "max_desk": max((s["desk"] for s in stations if s["desk"] > 0), default=0),
            "file": filename,
        }

    (OUT_DIR / "_summary.json").write_text(json.dumps(summary, ensure_ascii=False, indent=2), encoding="utf-8")
    print(json.dumps(summary, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()
