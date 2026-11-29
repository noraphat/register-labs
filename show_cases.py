"""ไฟล์ทดลอง import ข้ามไฟล์  ·  ชั่วโมงที่ 2

รัน:  python show_cases.py        (ต้องยืนที่โฟลเดอร์ pos-tests เท่านั้น)
"""

from data.baseline import BASELINE, case_data
from data.cases import CASES

print("ค่าปกติมี", len(BASELINE), "ช่อง")
print("มีเคสทั้งหมด", len(CASES), "เคส")

for case in CASES:
    print(" ", case.code, "ผิดที่", case.changes)
