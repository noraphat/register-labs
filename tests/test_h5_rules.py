"""ชั่วโมงที่ 5 · ตารางกฎ 14 แถว -> เทสต์ 14 ตัว ด้วยโค้ดชุดเดียว

รัน:  pytest tests/test_h5_rules.py
รันเคสเดียว:  pytest -k TC04
"""

import pytest
from playwright.sync_api import Page, expect

from data.baseline import case_data
from data.cases import CASES

pytestmark = pytest.mark.ui

# ป้ายบนหน้าเว็บ -> ชื่อช่องในโค้ด  (ชั่วโมงที่ 6 จะย้ายไปอยู่ใน Page Object)
LABELS = {
    "student_id": "รหัสนักศึกษา",
    "first_name": "ชื่อ",
    "last_name": "นามสกุล",
    "email": "Email",
    "phone": "เบอร์โทร",
    "password": "รหัสผ่าน",
    "password_confirm": "ยืนยันรหัสผ่าน",
}


def fill_whole_form(page: Page, profile: dict) -> None:
    for field, label in LABELS.items():
        page.get_by_label(label, exact=True).fill(profile[field])
    if profile["photo"]:
        page.get_by_label("รูปภาพ", exact=True).set_input_files(profile["photo"])


@pytest.mark.parametrize("case", CASES, ids=[c.code for c in CASES])
def test_rule_per_field(page: Page, case):
    """ทุกเคสผิดช่องเดียว -> ต้องเห็น error ใต้ช่องนั้นตรงตัวอักษร"""
    # Arrange: เริ่มใบสมัครใหม่ทุกเคส (auth_id ใหม่) เทสต์จึงไม่พึ่งกัน
    page.goto("index.php")
    page.get_by_role("button", name="ถัดไป").click()
    page.get_by_role("checkbox").check()
    page.get_by_role("button", name="ยอมรับ").click()

    # Act
    fill_whole_form(page, case_data(**case.changes))
    page.get_by_role("button", name="ถัดไป").click()

    # Assert
    expect(page.get_by_test_id(f"error-{case.field}")).to_have_text(case.message)
    expect(page.get_by_role("heading", name="กรอกข้อมูลส่วนตัว")).to_be_visible()
