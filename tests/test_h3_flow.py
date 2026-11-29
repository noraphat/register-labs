"""ชั่วโมงที่ 3 · เทสต์แรกที่ตัดสินผลเอง

รัน:  pytest tests/test_h3_flow.py
"""

import re

import pytest
from playwright.sync_api import Page, expect

pytestmark = pytest.mark.ui


def test_tc01_start_shows_terms(page: Page):
    # Arrange — เปิดหน้าแรกของเวอร์ชันที่กำลังทดสอบ
    page.goto("index.php")   # ไม่ใช้ "/" เพราะ "/" คือรากของโดเมน

    # Act — กดปุ่มเดียวที่มีบนหน้าแรก
    page.get_by_role("button", name="ถัดไป").click()

    # Assert — ต้องมาถึงหน้าข้อตกลง และได้ Auth ID 32 ตัว
    expect(page.get_by_role("heading", name="ข้อตกลงและเงื่อนไข")).to_be_visible()
    expect(page.get_by_test_id("auth-id")).to_have_text(re.compile(r"^[0-9a-f]{32}$"))


def test_tc03_auth_id_unchanged_on_profile_page(page: Page):
    page.goto("index.php")
    page.get_by_role("button", name="ถัดไป").click()
    auth_id_on_terms = page.get_by_test_id("auth-id").inner_text()

    page.get_by_role("checkbox").check()
    page.get_by_role("button", name="ยอมรับ").click()

    expect(page.get_by_role("heading", name="กรอกข้อมูลส่วนตัว")).to_be_visible()
    expect(page.get_by_test_id("auth-id")).to_have_text(auth_id_on_terms)
