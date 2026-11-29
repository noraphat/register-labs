"""ชั่วโมงที่ 4 · locator + action: ชี้ของให้ถูก กรอกฟอร์ม ตรวจ error ใต้ช่อง

ชั่วโมงนี้ยังเขียน locator ด้วยมือทุกบรรทัดโดยตั้งใจ
เพื่อให้ชั่วโมงที่ 6 เห็นด้วยตัวเองว่า "ของกระจายอยู่หลายที่" เป็นปัญหาจริง

บันไดเลือก locator (ไต่จากบนลงล่าง ใช้ตัวบนสุดที่ทำได้)
  get_by_role -> get_by_label -> get_by_placeholder -> get_by_test_id -> get_by_text -> CSS

รัน:  pytest tests/test_h4_fields.py
"""

import pytest
from playwright.sync_api import Page, expect

from data.baseline import BASELINE, FILES

pytestmark = pytest.mark.ui


def go_to_profile_page(page: Page) -> None:
    page.goto("index.php")
    page.get_by_role("button", name="ถัดไป").click()
    page.get_by_role("checkbox").check()
    page.get_by_role("button", name="ยอมรับ").click()


def test_tc02_accept_without_checking_terms(page: Page):
    page.goto("index.php")
    page.get_by_role("button", name="ถัดไป").click()

    # ไม่ติ๊ก แล้วกดยอมรับเลย
    page.get_by_role("button", name="ยอมรับ").click()

    expect(page.get_by_test_id("error-accepted")).to_have_text(
        "กรุณายอมรับข้อตกลงและเงื่อนไขก่อนดำเนินการต่อ"
    )
    # ต้องอยู่หน้าเดิม ไม่ถูกพาไปหน้าถัดไป
    expect(page.get_by_role("heading", name="ข้อตกลงและเงื่อนไข")).to_be_visible()


def test_tc11_photo_preview_after_select(page: Page):
    go_to_profile_page(page)

    page.get_by_label("รูปภาพ", exact=True).set_input_files(str(FILES / "sample.jpg"))

    expect(page.get_by_test_id("photo-preview")).to_be_visible()
    expect(page.get_by_test_id("error-photo")).not_to_be_visible()


def test_tc04_student_id_not_10_digits(page: Page):
    go_to_profile_page(page)

    # exact=True จำเป็นที่ "รหัสผ่าน" เพราะมี "ยืนยันรหัสผ่าน" อยู่ด้วย
    page.get_by_label("รหัสนักศึกษา", exact=True).fill("660482000")
    page.get_by_label("ชื่อ", exact=True).fill(BASELINE["first_name"])
    page.get_by_label("นามสกุล", exact=True).fill(BASELINE["last_name"])
    page.get_by_label("Email", exact=True).fill(BASELINE["email"])
    page.get_by_label("เบอร์โทร", exact=True).fill(BASELINE["phone"])
    page.get_by_label("รหัสผ่าน", exact=True).fill(BASELINE["password"])
    page.get_by_label("ยืนยันรหัสผ่าน", exact=True).fill(BASELINE["password_confirm"])
    page.get_by_label("รูปภาพ", exact=True).set_input_files(BASELINE["photo"])

    page.get_by_role("button", name="ถัดไป").click()

    expect(page.get_by_test_id("error-student_id")).to_have_text(
        "รหัสนักศึกษาต้องเป็นตัวเลข 10 หลัก"
    )
    expect(page.get_by_role("heading", name="กรอกข้อมูลส่วนตัว")).to_be_visible()


def test_tc12_email_wrong_format(page: Page):
    go_to_profile_page(page)

    page.get_by_label("รหัสนักศึกษา", exact=True).fill(BASELINE["student_id"])
    page.get_by_label("ชื่อ", exact=True).fill(BASELINE["first_name"])
    page.get_by_label("นามสกุล", exact=True).fill(BASELINE["last_name"])
    page.get_by_label("Email", exact=True).fill("somchai.example.com")
    page.get_by_label("เบอร์โทร", exact=True).fill(BASELINE["phone"])
    page.get_by_label("รหัสผ่าน", exact=True).fill(BASELINE["password"])
    page.get_by_label("ยืนยันรหัสผ่าน", exact=True).fill(BASELINE["password_confirm"])
    page.get_by_label("รูปภาพ", exact=True).set_input_files(BASELINE["photo"])

    page.get_by_role("button", name="ถัดไป").click()

    expect(page.get_by_test_id("error-email")).to_have_text("รูปแบบอีเมลไม่ถูกต้อง")
