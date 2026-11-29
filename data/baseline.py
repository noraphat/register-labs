"""ข้อมูลตั้งต้นกลาง (BASELINE) ของทุกเคส  ·  ชั่วโมงที่ 2

กฎเหล็ก: แต่ละเคสให้ผิดเพียงเงื่อนไขเดียว ช่องอื่นใช้ค่าปกติเสมอ
"""

from pathlib import Path

FILES = Path(__file__).parent / "files"

BASELINE = {
    "student_id": "6604820001",   # <-- เปลี่ยนเป็นรหัสนักศึกษาของตัวเอง
    "first_name": "สมชาย",
    "last_name": "ใจดี",
    "email": "somchai@example.com",
    "phone": "0812345678",
    "password": "Lab12345",
    "password_confirm": "Lab12345",
    "photo": str(FILES / "sample.png"),
}


def case_data(**changes):
    """คืนข้อมูลชุดปกติ แล้ว 'ทับ' เฉพาะช่องที่ส่งมา"""
    return {**BASELINE, **changes}
