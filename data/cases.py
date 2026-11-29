"""ตารางกฎ -> ตารางเคส  ·  สอนในชั่วโมงที่ 5

ทุกแถวคือ 1 เทสต์ ที่ขั้นตอนเหมือนกันหมด ต่างกันแค่
  changes = ช่องที่ทำให้ผิด (ช่องอื่นเป็นค่าปกติจาก BASELINE)
  field   = ช่องที่ควรขึ้น error  (ใช้ประกอบ data-testid: error-<field>)
  message = ข้อความที่ผู้ใช้ต้องเห็น ตรงทุกตัวอักษร
  rule    = ชื่อกฎ ใช้เทียบกับตารางบั๊กของแต่ละเวอร์ชันในชั่วโมงที่ 6

ที่มาของข้อความ: ดึงจากกฎที่หน้าเว็บ v5 ใช้จริง (window.checkProfile) เมื่อ 2026-11-15
"""

from dataclasses import dataclass
from data.baseline import FILES


@dataclass(frozen=True)
class Case:
    code: str
    rule: str
    changes: dict
    field: str
    message: str


CASES = [
    Case("TC04", "sid_len",      {"student_id": "660482000"},        "student_id",       "รหัสนักศึกษาต้องเป็นตัวเลข 10 หลัก"),
    Case("TC05", "sid_len",      {"student_id": "66048200011"},      "student_id",       "รหัสนักศึกษาต้องเป็นตัวเลข 10 หลัก"),
    Case("TC06", "sid_digits",   {"student_id": "66048200a1"},       "student_id",       "รหัสนักศึกษาต้องเป็นตัวเลข 10 หลัก"),
    Case("TC07", "name_thai",    {"first_name": "Somchai"},          "first_name",       "กรอกได้เฉพาะภาษาไทย"),
    Case("TC08", "name_chars",   {"first_name": "สมชาย1"},            "first_name",       "กรอกได้เฉพาะภาษาไทย"),
    Case("TC09", "name_thai",    {"last_name": "Jaidee"},            "last_name",        "กรอกได้เฉพาะภาษาไทย"),
    Case("TC10", "image_type",   {"photo": str(FILES / "sample.pdf")}, "photo",          "รองรับเฉพาะไฟล์ .png .jpg .jpeg"),
    Case("TC21", "image_size",   {"photo": str(FILES / "big.jpg")},  "photo",            "ไฟล์ต้องมีขนาดไม่เกิน 2 MB"),
    Case("TC12", "email_format", {"email": "somchai.example.com"},   "email",            "รูปแบบอีเมลไม่ถูกต้อง"),
    Case("TC13", "phone_len",    {"phone": "08123456789"},           "phone",            "เบอร์โทรต้องเป็นตัวเลขไม่เกิน 10 หลัก"),
    Case("TC22", "phone_digits", {"phone": "08123456ab"},            "phone",            "เบอร์โทรต้องเป็นตัวเลขไม่เกิน 10 หลัก"),
    Case("TC14", "pwd_match",    {"password_confirm": "Lab99999"},   "password_confirm", "รหัสผ่านไม่ตรงกัน"),
    Case("TC23", "pwd_len",      {"password": "Lab1234", "password_confirm": "Lab1234"}, "password", "รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร"),
    Case("TC24", "required",     {"email": ""},                      "email",            "กรุณากรอกอีเมล"),
    Case("TC25", "name_chars",   {"last_name": "ใจดี9"}, "last_name",          "กรอกได้เฉพาะภาษาไทย"),

]
