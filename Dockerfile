# แม่พิมพ์ของเว็บ register: php + apache ในก้อนเดียว
# ฐานข้อมูลอยู่คนละ container (ดู compose.yaml) เพราะ image ไม่ควรมีข้อมูลอยู่ข้างใน
FROM php:8.2-apache

# pdo_mysql = ส่วนที่ PHP ใช้คุยกับ MySQL · curl = ใช้ทำ healthcheck
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends curl; \
    rm -rf /var/lib/apt/lists/*; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql; \
    a2enmod headers rewrite

# .htaccess ของแอปจะถูกอ่านก็ต่อเมื่อเปิด AllowOverride ให้
RUN set -eux; \
    printf '<Directory /var/www/html>\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
        > /etc/apache2/conf-available/register-lab.conf; \
    a2enconf register-lab

COPY docker/php.ini /usr/local/etc/php/conf.d/register-lab.ini

# เข้า image แค่โฟลเดอร์ app/ — ชุดเทสต์ไม่ต้องอยู่ในเว็บ
COPY app/ /var/www/html/
# config.php ของ container อ่านค่าจาก environment ไม่ใช่จากไฟล์ที่มีค่าจริง
COPY docker/config.docker.php /var/www/html/config.php

RUN set -eux; \
    mkdir -p /var/www/html/uploads; \
    chown -R www-data:www-data /var/www/html/uploads

HEALTHCHECK --interval=5s --timeout=5s --start-period=20s --retries=12 \
    CMD curl -fsS http://localhost/index.php > /dev/null || exit 1
