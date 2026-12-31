# Click Class Tutor — Backend

ระบบหลังบ้านและ API ของ [Click Class Tutor](https://clickclasstutor.com)  
Repo: `atp6576-cct-back`

- **Admin / Staff** — จัดการวิชา หลักสูตร ข้อสอบ หนังสือ ออเดอร์ การชำระเงิน คูปอง เนื้อหา และรายงาน
- **Student API** — ให้เว็บนักเรียน (Nuxt) สมัคร เข้าสู่ระบบ ซื้อ เรียน ทำข้อสอบ และจัดการโปรไฟล์

รายละเอียดเชิงลึกอยู่ที่โฟลเดอร์ [`docs/`](docs/)

## Stack

| Layer | Choice |
| --- | --- |
| PHP | 8.2+ |
| Framework | Laravel 12 |
| Database | MySQL 8+ |
| Admin UI | Blade + TailAdmin |
| CSS / JS | Tailwind CSS v4, Alpine.js, Vite |
| Auth API | Laravel Sanctum |
| Storage | Cloudflare R2 (รูป / วิดีโอ / เอกสาร) |
| PDF | mPDF (ใบเสร็จ, ใบปะหน้าพัสดุ) |
| Queue / Cache / Session | database driver |
| Timezone | `Asia/Bangkok` (`APP_TIMEZONE`) |

## ความต้องการของเครื่อง

- PHP 8.2+
- Composer
- Node.js 18+ และ npm
- MySQL 8+

```bash
php -v
composer -V
node -v
npm -v
```

## ติดตั้ง

```bash
composer install
npm install
cp .env.example .env   # Windows: copy .env.example .env
php artisan key:generate
```

ตั้งค่าฐานข้อมูลใน `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=click_class_tutor
DB_USERNAME=root
DB_PASSWORD=

APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Bangkok
```

จากนั้น:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
```

ค่าสำคัญอื่นๆ ใน `.env` (ดูตัวอย่างใน `.env.example`):

| กลุ่ม | คีย์หลัก |
| --- | --- |
| อีเมล | `MAIL_*`, `MAIL_SMTP_PEER_NAME` |
| R2 | `R2_*` |
| ชำระเงิน | Omise / KGP ตาม `docs/payments.md` |
| เว็บนักเรียน | `STUDENT_APP_URL` |

เอกสารอีเมลและ SMTP: [`docs/email.md`](docs/email.md)  
เอกสารสื่อและ CORS ของ R2: [`docs/media-storage.md`](docs/media-storage.md)

## รันเครื่องพัฒนา

แยกเทอร์มินัล:

```bash
php artisan serve
npm run dev
php artisan queue:work
```

หรือใช้สคริปต์รวม (ถ้ามีใน `composer.json`):

```bash
composer run dev
```

- หลังบ้าน: `http://localhost:8000`
- Student API: `http://localhost:8000/api/v1/...` — ดู [`docs/student-api.md`](docs/student-api.md)

## ขอบเขตระบบ

| รวมใน repo นี้ | นอกขอบเขตหลัก |
| --- | --- |
| Admin dashboard (Blade) | เว็บนักเรียน (Nuxt) |
| Staff operations | แอปมือถือ native |
| จัดการวิชา / หลักสูตร / ข้อสอบ / หนังสือ | Marketing site |
| ออเดอร์ หนังสือ / สมัครเรียน | |
| ชำระเงิน (โอน+สลิป, QR, บัตร, e-wallet) | |
| คูปอง / ใบเสร็จ / ใบปะหน้าพัสดุ | |
| แจ้งเตือนในแอป + อีเมล | |
| REST API สำหรับเว็บนักเรียน | |

บทบาทหลัก: **Admin**, **Staff**, **Student** (Instructor เป็นข้อมูลครูในระบบ ไม่ใช่ role เข้าหลังบ้าน)

## เอกสารใน `docs/`

| ไฟล์ | เนื้อหา |
| --- | --- |
| [project.md](docs/project.md) | ภาพรวมโปรเจกต์ |
| [database.md](docs/database.md) | Schema และ design decision |
| [student-api.md](docs/student-api.md) | API เว็บนักเรียน |
| [payments.md](docs/payments.md) | การชำระเงิน / gateway |
| [orders.md](docs/orders.md) | ออเดอร์ หนังสือ / สมัครเรียน / ใบปะหน้า |
| [media-storage.md](docs/media-storage.md) | R2, รูป, วิดีโอ |
| [video-worker.md](docs/video-worker.md) | ส่งวิดีโอผ่าน Cloudflare Worker |
| [email.md](docs/email.md) | ระบบอีเมล / Email Log |
| [receipts.md](docs/receipts.md) | ใบเสร็จ |
| [coupons.md](docs/coupons.md) | คูปอง |
| [curriculums.md](docs/curriculums.md) | หลักสูตร |
| [dashboard.md](docs/dashboard.md) | แดชบอร์ด |
| [activity-log.md](docs/activity-log.md) | Activity Log |
| [home-sections.md](docs/home-sections.md) | เลือกรายการที่แสดงในหน้าแรก |
| [finance.md](docs/finance.md) | การเงิน |
| [pricing.md](docs/pricing.md) | แพ็กเกจราคา |

เมื่อเปลี่ยนพฤติกรรม API ข้อมูล หรือไฟล์สื่อ ให้อัปเดตเอกสารที่เกี่ยวข้องในงานเดียวกัน

## คำสั่งที่ใช้บ่อย

```bash
php artisan migrate
php artisan queue:work
php artisan optimize:clear
php artisan route:list
php artisan mail:test you@example.com --audience=staff --type=notification --sync
php artisan test
./vendor/bin/pint
```

## โครงสร้างโฟลเดอร์หลัก

```text
atp6576-cct-back/
├── app/
│   ├── Enums/
│   ├── Http/Controllers/      # Admin + Api
│   ├── Models/
│   ├── Services/              # เช่น Mail
│   ├── Support/               # MediaStorage, checkout, payments, PDF
│   └── View/Components/
├── database/migrations/
├── docs/
├── resources/views/pages/     # หน้าหลังบ้าน
├── routes/web.php             # Admin
├── routes/api.php             # Student API
└── tests/
```

## แนวทางสำคัญ

1. **Enrollment เป็นแหล่งสิทธิ์เรียน** — ตรวจสถานะและวันหมดอายุที่ backend
2. **Payment ต้อง verify ที่ server** — อย่าเชื่อสถานะจาก frontend
3. **วิดีโอไม่ส่งลิงก์ R2 สาธารณะ** — สตรีมผ่าน API ที่ตรวจสิทธิ์
4. **คูปอง / ราคา / แพ็กเกจ** คำนวณและตรวจเงื่อนไขที่ server
5. **Timezone** ของแอปคือ `Asia/Bangkok`

## แก้ปัญหาเบื้องต้น

```bash
composer dump-autoload
php artisan optimize:clear
```

- ต่อ DB ไม่ได้ → ตรวจ `DB_*` ใน `.env` และว่า MySQL รันอยู่
- อัปโหลดวิดีโอล้มเหลวบน R2 → ตั้ง CORS ตาม `docs/media-storage.md`
- ส่งอีเมลไม่ได้ → ตรวจ `MAIL_SMTP_PEER_NAME` ให้ตรงใบรับรอง SMTP และดู `docs/email.md`
- หน้า assets ไม่ขึ้น → รัน `npm run dev` หรือ `npm run build`

## License

โปรเจกต์ภายในของ Click Class Tutor / ATP Group  
UI ฐานมาจาก TailAdmin Laravel — ดูเงื่อนไขของ TailAdmin ที่ [tailadmin.com/license](https://tailadmin.com/license)
