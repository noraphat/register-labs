"""ของกลางที่ทุกเทสต์ใช้ร่วมกัน — pytest อ่านไฟล์นี้ให้เอง ไม่ต้อง import"""
import os
import pytest

# เว็บที่เราทดสอบคือแอปใน repo นี้เอง ที่ยืนขึ้นด้วย docker compose
# หน้าแรกจะพาไปโฟลเดอร์เวอร์ชันที่อยู่ใน app/ ให้เอง URL นี้จึงไม่ต้องแก้
LOCAL_APP = "http://localhost:8080/"


@pytest.fixture(scope="session")
def base_url():
    """ทับ fixture ชื่อเดียวกันของ pytest-playwright"""
    # TODO (6) ชั่วโมงที่ 9 ขั้นที่ 8: ทำให้ URL มาจากข้างนอกได้
    #          เพื่อให้ CI ส่งค่า BASE_URL เข้ามาได้ โดยไม่ต้องแก้โค้ดเทสต์แม้บรรทัดเดียว
    return os.getenv("BASE_URL", LOCAL_APP)
