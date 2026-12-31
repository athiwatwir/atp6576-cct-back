# Student API สำหรับ Nuxt

API นี้ให้เว็บนักเรียน (Nuxt) ใช้สมัครสมาชิก เข้าสู่ระบบ ดูวิชา หลักสูตร หนังสือ แบนเนอร์ บทความ และรีวิวที่เปิดแสดง เลือกแพ็กเกจราคาตามระยะเวลาเรียน สร้างออเดอร์ ชำระเงินด้วย QR พร้อมเพย์หรือบัตร ส่งสลิปโอนเงิน และจัดการโปรไฟล์

ฐาน URL คือ `{APP_URL}/api/v1` เช่น `http://127.0.0.1:8000/api/v1`

คำเรียกในระบบ: "วิชา" คือ course (`item_type` `course`, ฟิลด์ `course_*`) "ชนิดวิชา" คือ subject และ "ระดับชั้น" คือ category ชื่อฟิลด์และค่าใน JSON ยังเป็นภาษาอังกฤษเหมือนเดิม ข้อความ error ภาษาไทยใช้คำว่า "วิชา" เช่น `ไม่พบวิชานี้`

`category` ในวิชาและหลักสูตรมาจากหน้า "ระดับชั้น" ในหลังบ้าน แอดมินแก้ `name` และ `slug` ได้ ควรใช้ `slug` เป็นค่าคงที่ในเว็บ (เช่น ตัวกรองหรือ URL) แทน `name` และใช้ `sort_order` (เลขน้อยมาก่อน) เรียงกลุ่มระดับชั้นตามที่แอดมินตั้ง ระดับชั้นที่ถูกปิดใช้งานยังส่งมากับวิชาเดิมที่ผูกไว้ API ยังไม่มี endpoint รายการระดับชั้นแยก

ข้อสอบที่ขายแยกอยู่ในรายการ `GET /catalog` ด้วย `item_type` เป็น `exam` หน้ารายการสินค้าและหน้ารายละเอียดไม่ส่งคำถาม คำถามส่งเมื่อนักเรียนที่มีสิทธิ์เริ่มทำข้อสอบผ่าน [ทำข้อสอบ](#ทำข้อสอบ) เท่านั้น ใช้ได้ทั้งข้อสอบขายแยกและข้อสอบในวิชา จำนวนรายการที่กำลังใช้งานบนเมนูแอดมินไม่รวมใน API นี้

ทุกคำขอต้องส่งคีย์ของเว็บนักเรียนใน header `X-Api-Key` ค่าเดียวกับ `STOREFRONT_API_KEY` ใน `.env` ของ Laravel ถ้าไม่ส่งหรือค่าไม่ตรง ระบบตอบ 401

การยืนยันตัวตนของนักเรียนใช้ Bearer token จาก Laravel Sanctum ส่ง header เพิ่มเมื่อเรียก endpoint ที่ต้องล็อกอิน

```http
Accept: application/json
X-Api-Key: {STOREFRONT_API_KEY}
Authorization: Bearer {token}
```

Endpoint ที่เปิดสาธารณะไม่ต้องส่ง token ถ้าส่ง token ที่ยังใช้ได้ รายการสินค้าจะมีฟิลด์ `purchased` บอกว่านักเรียนคนนี้มีสิทธิ์แล้วหรือไม่ คำขอสาธารณะยังต้องส่ง `X-Api-Key` และถูกจำกัด 60 ครั้งต่อนาทีต่อ IP สมัครสมาชิก เข้าสู่ระบบ ส่งลิงก์ยืนยันซ้ำ และสั่งซื้อแบบไม่สมัครสมาชิกถูกจำกัด 10 ครั้งต่อนาที แยกนับแต่ละ endpoint

## ตั้งค่า Nuxt

`nuxt.config.ts`

```ts
export default defineNuxtConfig({
  runtimeConfig: {
    public: {
      apiBase: 'http://127.0.0.1:8000/api/v1',
      apiKey: '',
    },
  },
})
```

`composables/useApi.ts`

```ts
export function useApi() {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>('student_token', { sameSite: 'lax' })

  const api = $fetch.create({
    baseURL: config.public.apiBase,
    onRequest({ options }) {
      const headers = new Headers(options.headers)
      headers.set('Accept', 'application/json')
      headers.set('X-Api-Key', config.public.apiKey)
      if (token.value) headers.set('Authorization', `Bearer ${token.value}`)
      options.headers = headers
    },
  })

  return { api, token }
}
```

ตั้งค่าคีย์ฝั่ง Nuxt ด้วย `NUXT_PUBLIC_API_KEY` ให้ตรงกับ `STOREFRONT_API_KEY` คีย์นี้กันคำขอที่ไม่ได้มาจากเว็บนักเรียน เบราว์เซอร์ต้องส่งเอง จึงอ่านได้จากหน้าเว็บ

`FRONTEND_URL` ใน `.env` ของ Laravel คือ origin ของ Nuxt ที่อนุญาตให้เรียก API ได้ ใส่ได้หลายค่าคั่นด้วยจุลภาค เช่น `http://localhost:3000,https://clickclasstutor.com` ถ้าต้องการเปิดทุก origin ระหว่างพัฒนา ให้ตั้งเป็น `*`

## รูปแบบข้อผิดพลาด

| สถานะ | ความหมาย |
|------|----------|
| 401 | ไม่ได้ส่ง `X-Api-Key` หรือคีย์ไม่ตรง หรือยังไม่เข้าสู่ระบบ หรือ token หมดอายุจากการออกจากระบบ |
| 403 | บัญชีไม่ใช่นักเรียน หรือถูกปิดใช้งาน |
| 404 | ไม่พบรายการ |
| 422 | ข้อมูลไม่ผ่านเงื่อนไข ดู `errors` |
| 429 | เรียก API ถี่เกิน 60 ครั้งต่อนาที หรือสมัครสมาชิก เข้าสู่ระบบ ส่งลิงก์ยืนยันซ้ำ สั่งซื้อแบบไม่สมัครสมาชิก หรือส่งสลิปแบบไม่สมัครสมาชิกถี่เกิน 10 ครั้งต่อนาที (แต่ละ endpoint นับแยกกัน ไม่รวมกับการเปิดหน้าอื่น) |

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["อีเมลนี้ถูกใช้แล้ว"]
  }
}
```

จำนวนเงินเป็นตัวเลขหน่วยบาท ไม่มีสัญลักษณ์สกุลเงิน

## สมัครสมาชิกและเข้าสู่ระบบ

### POST `/auth/register`

ไม่ต้องใช้ token ต้องส่ง `X-Api-Key` สร้างบัญชีบทบาทนักเรียนแล้วเข้าสู่ระบบได้ทันที แม้ยังไม่กดลิงก์ยืนยันอีเมล

ระบบส่งอีเมลหัวข้อ `ยืนยันอีเมล` ปุ่มในอีเมลเปิดหน้าเว็บนักเรียน ไม่ใช่ API

```text
{STUDENT_APP_URL}/verify-email?id=12&hash={sha1 ของอีเมล}&expires={unix timestamp}&signature={HMAC-SHA256}
```

ลิงก์หมดอายุใน 60 นาที `signature` ลงด้วย `APP_KEY` ของ Laravel แก้ค่าใดในลิงก์ไม่ได้ หน้า `/verify-email` ของ Nuxt อ่าน query ทั้งสี่ค่าแล้วเรียก `POST /auth/email/verify` (ดูด้านล่าง) จากนั้นแสดงผลในหน้าเดียวกัน

`STUDENT_APP_URL` คือที่อยู่เว็บ Nuxt (เช่น `https://clickclasstutor.com`) ใช้กับทุกลิงก์ที่ส่งให้นักเรียน: ปุ่มเข้าสู่ระบบในอีเมล (`{STUDENT_APP_URL}/login`), `login_url` ของ guest API, ลิงก์ยืนยันอีเมล และหน้าที่ gateway พากลับหลังชำระ (`App\Support\StudentApp`) **ต้องตั้งบน production** ถ้าไม่ตั้ง ระบบใช้ origin ใน `FRONTEND_URL` ที่ไม่ใช่ `*` (บน production ข้าม `localhost`) ถ้าไม่มีเลยใช้ `APP_URL` และบันทึก error ใน log

อีเมลยืนยันส่งทันที ไม่รอคิว

```json
{
  "name": "ใหม่ ใจดี",
  "email": "new@example.com",
  "phone": "0812345678",
  "school_name": "โรงเรียนตัวอย่าง",
  "school_province": "เชียงใหม่",
  "address_line1": "99/1 หมู่ 2",
  "subdistrict": "ศรีภูมิ",
  "district": "เมืองเชียงใหม่",
  "province": "เชียงใหม่",
  "postal_code": "50200",
  "password": "password123",
  "password_confirmation": "password123"
}
```

ต้องส่ง `email` หรือ `phone` อย่างน้อยหนึ่งอย่าง ไม่ส่งทั้งคู่ตอบ `422` ที่ทั้งสองฟิลด์ ข้อความ `กรอกอีเมลหรือเบอร์โทรอย่างน้อยหนึ่งอย่าง` ถ้าไม่มีอีเมล ระบบไม่ส่งอีเมลยืนยัน และนักเรียนเข้าสู่ระบบด้วยเบอร์โทร `school_name`, `school_province` และที่อยู่ไม่บังคับ รหัสไปรษณีย์ถ้าส่งต้องเป็นตัวเลข 5 หลัก รหัสผ่านอย่างน้อย 8 ตัว

`school_province` คือจังหวัดที่เรียน (แยกจาก `province` ของที่อยู่) ต้องเป็นชื่อจังหวัดภาษาไทยเต็มตามรายการ 77 จังหวัด เช่น `กรุงเทพมหานคร`, `พระนครศรีอยุธยา` (ไม่ใช่ `กรุงเทพฯ`) ไม่ตรงตอบ `422` ข้อความ `กรุณาเลือกจังหวัดจากรายการ` หน้าเว็บควรให้เลือกจาก dropdown

`phone` ใช้เข้าสู่ระบบแทนอีเมลได้ จึงต้องเป็นเบอร์โทร (ตัวเลข 9–15 หลัก มีขีด เว้นวรรค วงเล็บ หรือ `+` ได้) และห้ามซ้ำกับนักเรียนคนอื่น ไม่ผ่านตอบ `422` ที่ `phone` ข้อความ `รูปแบบเบอร์โทรไม่ถูกต้อง` หรือ `เบอร์โทรนี้ถูกใช้กับบัญชีอื่นแล้ว` ระบบเก็บเป็นตัวเลขล้วน เบอร์ที่ขึ้นต้น `+66` หรือ `66` เก็บเป็น `0` นำหน้า เช่น ส่ง `+66 81-234-5678` จะได้ `"phone": "0812345678"` กลับมา

ตอบกลับ `201` ยังไม่มี token

```json
{
  "message": "สมัครสมาชิกแล้ว เข้าสู่ระบบได้ทันที",
  "email": "new@example.com",
  "phone": "0812345678"
}
```

สมัครด้วยเบอร์โทรอย่างเดียวจะได้ `"email": null`

### POST `/auth/email/resend`

ส่งลิงก์ยืนยันอีกครั้ง ไม่ต้องใช้ token ต้องส่ง `X-Api-Key` ถูกจำกัด 10 ครั้งต่อนาที

```json
{ "email": "new@example.com" }
```

ตอบกลับ `200` ข้อความเดียวกันไม่ว่าจะมีบัญชีนี้หรือยืนยันไปแล้ว

```json
{ "message": "ถ้าอีเมลนี้ยังไม่ยืนยัน ระบบได้ส่งลิงก์ยืนยันให้แล้ว" }
```

ระบบส่งอีเมลใหม่เฉพาะบัญชีนักเรียนที่ยังไม่ยืนยันและยังเปิดใช้งาน

### POST `/auth/email/verify`

เรียกจากหน้า `/verify-email` ของ Nuxt ไม่ต้องใช้ token ต้องส่ง `X-Api-Key` ถูกจำกัด 10 ครั้งต่อนาที ส่งค่าจาก query ของลิงก์ในอีเมล

```json
{ "id": 12, "hash": "3192ba24...", "expires": 1793000358, "signature": "0d9f1d71..." }
```

ตอบกลับ `200`

```json
{ "message": "ยืนยันอีเมลเรียบร้อยแล้ว", "status": "verified", "email": "new@example.com" }
```

`status` เป็น `already_verified` (ข้อความ `อีเมลนี้ยืนยันไว้แล้ว`) เมื่อกดลิงก์ซ้ำ ลิงก์หมดอายุ ลายเซ็นไม่ตรง หรือบัญชีไม่ใช่นักเรียน ตอบ `422`

```json
{ "message": "ลิงก์ยืนยันหมดอายุหรือไม่ถูกต้อง กรุณาขอลิงก์ใหม่", "status": "invalid" }
```

ถ้าผู้ใช้ล็อกอินอยู่ ให้เรียก `GET /profile` ใหม่หลังยืนยัน เพื่อให้ `email_verified` เป็น `true`

### GET `/auth/email/verify/{id}/{hash}` (ลิงก์รูปแบบเดิม)

ใช้กับอีเมลที่ส่งออกไปก่อนเปลี่ยนเป็นลิงก์หน้าเว็บเท่านั้น ระบบไม่สร้างลิงก์แบบนี้แล้ว เปิดจากลิงก์ในอีเมล ไม่ต้องส่ง `X-Api-Key` ต้องมี query `expires` และ `signature` ยืนยันแล้วเปลี่ยนเส้นทางไปที่ `{STUDENT_APP_URL}/verify-email?status=success` หรือ `?status=invalid`

### POST `/auth/login`

เข้าสู่ระบบด้วยอีเมลหรือเบอร์โทรที่ผูกกับบัญชี ส่งใน `login`

```json
{ "login": "new@example.com", "password": "password123" }
```

```json
{ "login": "081-234-5678", "password": "password123" }
```

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| login | ใช่ (หรือส่ง `email`) | มี `@` ถือเป็นอีเมล นอกนั้นถือเป็นเบอร์โทร พิมพ์ขีด เว้นวรรค หรือ `+66` ได้ (`+66812345678`, `081-234-5678` และ `0812345678` คือเบอร์เดียวกัน) |
| email | ไม่ | รูปแบบเดิม ยังใช้ได้ ถ้าส่งทั้งสองฟิลด์ใช้ `login` |
| password | ใช่ | |

ไม่ส่งทั้ง `login` และ `email` ตอบ `422` ข้อความ `กรุณากรอกอีเมลหรือเบอร์โทร` อีเมลหรือเบอร์ไม่พบ หรือรหัสผ่านผิด ตอบ `401` ข้อความ `อีเมล เบอร์โทร หรือรหัสผ่านไม่ถูกต้อง` เข้าด้วยเบอร์โทรได้เฉพาะบัญชีที่มี `phone` ในโปรไฟล์ หน้าเข้าสู่ระบบควรมีช่องเดียว เช่น "อีเมลหรือเบอร์โทร" ไม่ต้องใช้ `type="email"`

ตอบกลับ `200` แม้ `email_verified` จะเป็น `false`

```json
{
  "token": "1|plain-text-token",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "ใหม่ ใจดี",
    "email": "new@example.com",
    "phone": "0812345678",
    "school_name": "โรงเรียนตัวอย่าง",
    "school_province": "เชียงใหม่",
    "address": {
      "address_line1": "99/1 หมู่ 2",
      "subdistrict": "ศรีภูมิ",
      "district": "เมืองเชียงใหม่",
      "province": "เชียงใหม่",
      "postal_code": "50200"
    },
    "avatar_url": null,
    "status": "active",
    "status_label": "เปิดใช้งาน",
    "email_verified": true,
    "learning": { "courses": [], "curriculums": [] }
  }
}
```

เก็บ `token` ไว้ใน cookie แล้วใช้กับคำขอถัดไป token อยู่ได้จนกว่าจะออกจากระบบ และออกจากระบบได้ทีละอุปกรณ์

บัญชีแอดมินหรือสตาฟใช้เส้นทางนี้ไม่ได้ นักเรียนที่แอดมินสร้างให้ถูกนับว่ายืนยันอีเมลแล้ว นักเรียนที่สมัครเองยังเข้าสู่ระบบได้ก่อนกดลิงก์ และ `email_verified` เป็น `false` จนกว่าจะยืนยัน

### POST `/auth/password/forgot`

ขอลิงก์ตั้งรหัสผ่านใหม่ (หน้า "ลืมรหัสผ่าน") ไม่ต้องล็อกอิน จำกัด 5 ครั้งต่อนาที

```json
{ "login": "new@example.com" }
```

`login` เป็นอีเมลหรือเบอร์โทร กติกาเดียวกับ `POST /auth/login` ระบบส่งลิงก์ไปที่อีเมลของบัญชีนักเรียนที่เปิดใช้งาน (เบอร์เดียวที่ผูกหลายบัญชีจะส่งให้ทุกบัญชีที่มีอีเมล) บัญชีที่ไม่มีอีเมลรับลิงก์ไม่ได้ ต้องติดต่อแอดมิน ขอซ้ำภายใน 60 วินาทีจะไม่ส่งใหม่

ตอบ `200` ข้อความเดียวกันเสมอ ไม่บอกว่ามีบัญชีหรือไม่ ไม่ส่ง `login` ตอบ `422`

```json
{ "message": "ถ้ามีบัญชีที่ตรงกับข้อมูลนี้ เราได้ส่งลิงก์ตั้งรหัสผ่านใหม่ไปที่อีเมลของบัญชีแล้ว ลิงก์ใช้ได้ 60 นาที" }
```

ลิงก์ในอีเมลชี้ไปที่เว็บนักเรียน `{STUDENT_APP_URL}/reset-password?token=...&email=...` ใช้ได้ 60 นาที และใช้ได้ครั้งเดียว

### POST `/auth/password/reset`

ตั้งรหัสผ่านใหม่จากลิงก์ในอีเมล ไม่ต้องล็อกอิน จำกัด 10 ครั้งต่อนาที

```json
{
  "token": "จาก query ของลิงก์",
  "email": "new@example.com",
  "password": "new-password",
  "password_confirmation": "new-password"
}
```

```json
{ "message": "ตั้งรหัสผ่านใหม่แล้ว เข้าสู่ระบบด้วยรหัสผ่านใหม่ได้เลย", "email": "new@example.com" }
```

รหัสผ่านอย่างน้อย 8 ตัวและต้องตรงกับ `password_confirmation` สำเร็จแล้วระบบออกจากระบบทุกอุปกรณ์ (ลบ token เดิมทั้งหมด) และเก็บสำเนารหัสผ่านใหม่ให้แอดมินดูได้เหมือน `PUT /profile/password` token ผิด หมดอายุ ใช้แล้ว หรือบัญชีถูกปิด ตอบ `422` ที่ `token` ข้อความ `ลิงก์ตั้งรหัสผ่านไม่ถูกต้องหรือหมดอายุแล้ว กรุณาขอลิงก์ใหม่`

### POST `/auth/logout`

ต้องใช้ token ลบ token ปัจจุบัน

```json
{ "message": "ออกจากระบบแล้ว" }
```

## โปรไฟล์

### GET `/profile`

```json
{
  "data": {
    "id": 1,
    "name": "ใหม่ ใจดี",
    "nickname": "น้องใหม่",
    "email": "new@example.com",
    "phone": "0812345678",
    "school_name": "โรงเรียนตัวอย่าง",
    "school_province": "เชียงใหม่",
    "address": {
      "address_line1": "99/1 หมู่ 2",
      "subdistrict": "ศรีภูมิ",
      "district": "เมืองเชียงใหม่",
      "province": "เชียงใหม่",
      "postal_code": "50200"
    },
    "avatar_url": null,
    "status": "active",
    "status_label": "เปิดใช้งาน",
    "email_verified": true,
    "learning": {
      "courses": [
        {
          "id": 3,
          "name": "วิชาฟิสิกส์",
          "slug": "physics",
          "thumbnail_url": null,
          "expires_at": "2026-11-16T10:00:00+07:00",
          "progress": {
            "percent": 37.5,
            "completed_items": 3,
            "total_items": 8,
            "completed_at": null,
            "last_activity_at": "2026-11-11T19:20:00+00:00"
          }
        }
      ],
      "curriculums": [],
      "exams": []
    }
  }
}
```

`learning` คือสิ่งที่ชำระเงินแล้วและยังไม่หมดอายุ ใช้แสดงเมนูวิชาของฉันได้ `expires_at` คือวันหมดสิทธิ์ตามแพ็กเกจที่ซื้อ `null` = เรียนได้ไม่จำกัดเวลา

`learning.courses[].progress` คือความคืบหน้าของวิชา (จาก `learning_progress`) นับคลิปที่ดูจบ (ถึง 90%) เทียบกับคลิปทั้งหมดของวิชา อัปเดตทุกครั้งที่บันทึก `PUT .../progress` เป็น `null` เมื่อยังไม่เคยดูคลิปของวิชานั้น `completed_at` มีค่าเมื่อดูครบทุกคลิป `last_activity_at` คือเวลาที่ดูล่าสุด หลักสูตรและข้อสอบไม่มี `progress`

### POST `/profile`

อัปเดตชื่อ ชื่อเล่น อีเมล เบอร์โทร จังหวัดที่เรียน ที่อยู่ และรูปโปรไฟล์ ใช้ `POST` เพราะอัปโหลดไฟล์ได้ ส่ง `multipart/form-data`

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| name | ใช่ | สูงสุด 150 ตัวอักษร |
| nickname | ไม่ | ชื่อเล่น สูงสุด 50 ตัวอักษร ส่งค่าว่างเพื่อลบ ถ้าไม่ส่งฟิลด์นี้ ค่าเดิมไม่เปลี่ยน ใช้แสดงในห้องเรียนและแทนชื่อย่อในอันดับคะแนนข้อสอบ |
| email | อย่างใดอย่างหนึ่งกับ `phone` | ห้ามซ้ำ ส่งค่าว่างเพื่อลบได้เมื่อมี `phone` |
| phone | อย่างใดอย่างหนึ่งกับ `email` | ใช้เข้าสู่ระบบได้ ต้องเป็นเบอร์โทร 9–15 หลัก และห้ามซ้ำกับนักเรียนคนอื่น กติกาเดียวกับ `POST /auth/register` ส่งค่าว่างเพื่อลบได้เมื่อมี `email` |
| school_name | ไม่ | ชื่อโรงเรียน สูงสุด 255 ตัวอักษร |
| school_province | ไม่ | จังหวัดที่เรียน ชื่อจังหวัดเต็มตามรายการ 77 จังหวัด กติกาเดียวกับ `POST /auth/register` ส่งค่าว่างเพื่อลบ |
| address_line1 | ไม่ | บ้านเลขที่ หมู่ ซอย ถนน |
| subdistrict | ไม่ | ตำบล/แขวง |
| district | ไม่ | อำเภอ/เขต |
| province | ไม่ | จังหวัด |
| postal_code | ไม่ | ตัวเลข 5 หลัก |
| avatar | ไม่ | jpg, jpeg, png, webp ไม่เกิน 4 MB |

```ts
const form = new FormData()
form.set('name', 'ใหม่ ใจดี')
form.set('email', 'new@example.com')
form.set('phone', '0812345678')
form.set('school_name', 'โรงเรียนตัวอย่าง')
form.set('school_province', 'เชียงใหม่')
form.set('address_line1', '99/1 หมู่ 2')
form.set('subdistrict', 'ศรีภูมิ')
form.set('district', 'เมืองเชียงใหม่')
form.set('province', 'เชียงใหม่')
form.set('postal_code', '50200')
if (file) form.set('avatar', file)
await api('/profile', { method: 'POST', body: form })
```

ถ้าไม่อัปโหลดรูป สามารถส่ง JSON ไปที่ `PUT /profile` ด้วยฟิลด์ `name`, `email`, `phone`, `school_name`, `school_province` และที่อยู่ได้ ฟิลด์ที่ไม่ส่งมาค่าเดิมไม่เปลี่ยน ส่ง `email` และ `phone` เป็นค่าว่างพร้อมกันตอบ `422` ข้อความ `กรอกอีเมลหรือเบอร์โทรอย่างน้อยหนึ่งอย่าง`

`email` ใน `GET /profile` และ `user` ของ `POST /auth/login` เป็น `null` ได้ เมื่อนักเรียนสมัครหรือแอดมินสร้างบัญชีด้วยเบอร์โทรอย่างเดียว

### PUT `/profile/password`

```json
{
  "current_password": "password123",
  "password": "new-password",
  "password_confirmation": "new-password"
}
```

```json
{ "message": "เปลี่ยนรหัสผ่านแล้ว" }
```

### POST `/profile/password/reveal`

ดูรหัสผ่านปัจจุบันของตัวเอง (ปุ่ม "ดูรหัสผ่าน" และ "Copy" ในหน้าห้องเรียน) ต้องล็อกอิน ไม่มี body จำกัด 10 ครั้งต่อนาที response ส่ง `Cache-Control: no-store`

```json
{
  "data": {
    "password": "Abc12345",
    "updated_at": "2026-11-10T03:10:31+00:00"
  }
}
```

ค่ามาจากสำเนาเข้ารหัสใน `users.issued_password` `password` เป็น `null` เมื่อยังไม่มีสำเนา เช่น บัญชีเดิมที่ยังไม่เคยเข้าสู่ระบบด้วยรหัสผ่านหลังเปิดระบบนี้ หรือ `APP_KEY` เปลี่ยน ให้แนะนำลูกค้าเข้าสู่ระบบด้วยรหัสผ่านอีกครั้งหรือเปลี่ยนรหัสผ่าน หน้าเว็บควรเรียกเมื่อกดดูเท่านั้น ไม่เก็บค่าไว้ใน state หรือ storage และซ่อนเองหลังแสดงสักพัก

## สินค้าที่เปิดขาย

วิชา หลักสูตร และข้อสอบขายแยกอยู่ในเส้นเดียวกัน `GET /catalog` แต่ละรายการใช้ `item_type` เป็น `course`, `curriculum` หรือ `exam` หนังสือยังแยกที่ `/books`

รายการทั้งหมดแบ่งหน้า ค่าเริ่มต้น 12 รายการต่อหน้า สูงสุด 50

พารามิเตอร์ของ `GET /catalog`

| พารามิเตอร์ | ความหมาย |
|------------|----------|
| `search` | ค้นจากชื่อ |
| `type` | กรองได้ `course`, `curriculum`, `exam` หรือหลายค่าคั่นด้วยจุลภาค ไม่ส่งคือทั้งสามประเภท |
| `featured` | `1` เฉพาะวิชาและหลักสูตรที่แนะนำ ข้อสอบไม่มีสถานะแนะนำ จึงไม่ถูกส่งเมื่อเปิดตัวกรองนี้ |
| `home` | `1` เฉพาะรายการที่แสดงในหน้าแรก ไม่เกิน 6 รายการต่อประเภท เรียงตามที่แอดมินจัดไว้ในหน้า "จัดหน้าแรก" ดู [home-sections.md](home-sections.md) |
| `page` | หน้าที่ต้องการ |
| `per_page` | จำนวนต่อหน้า |

เรียงตามลำดับระดับชั้นที่แอดมินลากจัดไว้ในหน้า "ระดับชั้น" (`category.sort_order`) ก่อน รายการที่ไม่มีระดับชั้นและข้อสอบขายแยกอยู่ท้ายสุด ภายในระดับชั้นเดียวกันเรียงวิชาก่อน แล้วหลักสูตร และข้อสอบ จากนั้นเรียงตามลำดับของรายการเอง วิชาใช้ลำดับที่แอดมินลากจัดไว้ในหน้ารายการวิชา (`courses.sort_order`) หลักสูตรและข้อสอบใช้ `sort_order` แล้วตามชื่อ (หลักสูตรและข้อสอบยังไม่มีหน้าลากเรียง) ลำดับนี้ใช้ข้ามหน้า จึงต่อรายการจากหน้าถัดไปเพื่อจัดกลุ่มตามระดับชั้นได้ วิชาแนะนำไม่ถูกดันขึ้นก่อน ถ้าต้องการเฉพาะวิชาแนะนำให้ส่ง `featured=1` ซึ่งได้ลำดับเดียวกัน

หนังสือใช้ได้แค่ `search`, `page`, `per_page`

การตอบกลับของรายการ

```json
{
  "data": [],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "last_page": 1, "per_page": 12, "total": 1 }
}
```

รายละเอียดห่อด้วย `{ "data": { ... } }`

วิชาที่สถานะไม่ใช่ `published` หลักสูตรที่ยังไม่เผยแพร่ ข้อสอบที่ไม่ได้เปิดขายแยก และหนังสือที่ไม่ได้เปิดขาย จะไม่ปรากฏใน API นี้ ข้อสอบในวิชาและแบบฝึกหัดไม่ถูกส่งในรายการนี้

วิชาสถานะ TFH (`tfh`) ขายผ่านหลังบ้านเท่านั้น ไม่อยู่ใน `GET /catalog` สั่งซื้อและต่ออายุผ่าน API ไม่ได้ (`422`) และคำสั่งซื้อที่มีวิชานี้ไม่อยู่ใน `GET /orders` ยกเว้นนักเรียนที่มีสิทธิ์เรียนอยู่ จะเห็นวิชานี้ใน `learning.courses` ของ `GET /profile` และเข้าเรียนได้ตามปกติ (`GET /courses/{slug}`, สตรีมวิดีโอ, บันทึกความคืบหน้า, ให้คะแนน, ข้อสอบของวิชา) ผลรายละเอียดของวิชา tfh มี `price_plans` เป็นอาร์เรย์ว่าง คนอื่นได้ `404`
- หน้ารายละเอียดและการเรียนวิดีโอตอบ `404` หรือ `403`
- คิดยอดหรือสั่งซื้อวิชานี้ตอบ `422`
- ไม่อยู่ใน `learning.courses` ของ `GET /profile` แม้นักเรียนมีสิทธิ์เรียน
- ออเดอร์ที่มีวิชานี้ไม่อยู่ใน `GET /orders` ส่วน `/orders/{order}` และ `/guest/orders/{token}` รวมถึงใบเสร็จและการชำระเงินของออเดอร์นั้นตอบ `404`

รายการที่เลือกรับ `course`, `curriculum`, `exam`, `book`

### แพ็กเกจราคา (`price_plans`)

วิชา หลักสูตร และข้อสอบขายแยกมีได้หลายราคาตามระยะเวลาเรียน ทุกรายการในรายการสินค้าและหน้ารายละเอียดมี `price_plans` เรียงตามที่แอดมินจัด ส่งเฉพาะแพ็กเกจที่เปิดขาย

```json
"price_plans": [
  { "id": 11, "name": "30 วัน", "duration_days": 30, "price": 3000, "sale_price": null, "effective_price": 3000 },
  { "id": 12, "name": "แพ็กคุ้ม", "duration_days": 60, "price": 5000, "sale_price": 4500, "effective_price": 4500 },
  { "id": 13, "name": "ไม่จำกัดเวลา", "duration_days": null, "price": 9000, "sale_price": null, "effective_price": 9000 }
]
```

| ฟิลด์ | ความหมาย |
|------|----------|
| `id` | ส่งเป็น `plan_id` ตอน `POST /checkout/quote` และ `POST /orders` |
| `name` | ชื่อที่แสดง ถ้าแอดมินไม่ตั้งชื่อ ระบบส่ง "30 วัน" หรือ "ไม่จำกัดเวลา" |
| `duration_days` | จำนวนวันที่เรียนได้หลังชำระ `null` = ไม่จำกัดเวลา |
| `effective_price` | ราคาที่ต้องจ่ายของแพ็กเกจนั้น |

`price`, `sale_price`, `effective_price` ระดับรายการคือราคาของแพ็กเกจที่ถูกที่สุด ใช้แสดง "เริ่มต้น ฿..." ในการ์ด ถ้า `price_plans` มีมากกว่าหนึ่งรายการ ให้ผู้ซื้อเลือกแพ็กเกจก่อนเพิ่มในรายการที่เลือก

เมื่อส่ง token มาด้วย `purchased` เป็นจริงเฉพาะสิทธิ์ที่ยังไม่หมดอายุ และ `access_expires_at` คือวันหมดสิทธิ์ (`null` เมื่อยังไม่ซื้อ หรือซื้อแบบไม่จำกัดเวลา ดูคู่กับ `purchased`) ซื้อซ้ำขณะสิทธิ์ยังเหลือจะต่ออายุจากวันหมดอายุเดิม

### GET `/catalog`

```json
{
  "data": [
    {
      "item_type": "course",
      "id": 3,
      "code": "C001",
      "slug": "physics",
      "name": "วิชาฟิสิกส์",
      "short_description": "สรุปเนื้อหา",
      "thumbnail_url": "https://...",
      "has_preview_video": true,
      "price": 1500,
      "sale_price": 990,
      "effective_price": 990,
      "price_plans": [
        { "id": 11, "name": "30 วัน", "duration_days": 30, "price": 1500, "sale_price": 990, "effective_price": 990 },
        { "id": 12, "name": "90 วัน", "duration_days": 90, "price": 2500, "sale_price": null, "effective_price": 2500 }
      ],
      "is_featured": true,
      "purchased": false,
      "access_expires_at": null,
      "category": { "id": 1, "name": "มัธยม", "slug": "secondary", "sort_order": 2 },
      "subject": { "id": 2, "name": "ฟิสิกส์", "slug": "physics" },
      "instructor": { "id": 1, "name": "ครูเอ", "slug": "teacher-a" },
      "chapter_count": 8,
      "course_count": null,
      "duration_minutes": null,
      "is_trial_available": false
    },
    {
      "item_type": "curriculum",
      "id": 4,
      "code": null,
      "slug": "physics-pack",
      "name": "แพ็กเกจฟิสิกส์",
      "short_description": null,
      "thumbnail_url": null,
      "has_preview_video": false,
      "price": 2500,
      "sale_price": null,
      "effective_price": 2500,
      "price_plans": [
        { "id": 21, "name": "ไม่จำกัดเวลา", "duration_days": null, "price": 2500, "sale_price": null, "effective_price": 2500 }
      ],
      "is_featured": false,
      "purchased": false,
      "access_expires_at": null,
      "category": null,
      "subject": null,
      "instructor": null,
      "chapter_count": null,
      "course_count": 2,
      "duration_minutes": null,
      "is_trial_available": null
    },
    {
      "item_type": "exam",
      "id": 9,
      "code": "E001",
      "slug": "physics-exam",
      "name": "ข้อสอบฟิสิกส์",
      "short_description": null,
      "thumbnail_url": null,
      "has_preview_video": true,
      "price": 490,
      "sale_price": null,
      "effective_price": 490,
      "price_plans": [
        { "id": 31, "name": "30 วัน", "duration_days": 30, "price": 490, "sale_price": null, "effective_price": 490 }
      ],
      "is_featured": false,
      "purchased": false,
      "access_expires_at": null,
      "category": null,
      "subject": null,
      "instructor": null,
      "chapter_count": null,
      "course_count": null,
      "duration_minutes": 90,
      "is_trial_available": null
    }
  ]
}
```

`type` ที่ไม่ใช่สามค่านี้ตอบ `422`

### GET `/courses/{slug}`

```json
{
  "item_type": "course",
  "id": 3,
  "code": "C001",
  "slug": "physics",
  "name": "วิชาฟิสิกส์",
  "short_description": "สรุปเนื้อหา",
  "description": "มีเฉพาะหน้ารายละเอียด",
  "thumbnail_url": "https://...",
  "has_preview_video": true,
  "preview_video": {
    "id": 88,
    "title": "วิดีโอแนะนำ · วิชาฟิสิกส์",
    "duration_seconds": 95,
    "video_url": "https://api.example.com/api/v1/stream/preview-videos/88?type=course&e=3&expires=1792986704&u=0&signature=..."
  },
  "price": 1500,
  "sale_price": 990,
  "effective_price": 990,
  "price_plans": [
    { "id": 11, "name": "30 วัน", "duration_days": 30, "price": 1500, "sale_price": 990, "effective_price": 990 },
    { "id": 12, "name": "90 วัน", "duration_days": 90, "price": 2500, "sale_price": null, "effective_price": 2500 }
  ],
  "is_featured": true,
  "is_trial_available": false,
  "chapter_count": 8,
  "purchased": true,
  "access_expires_at": "2026-11-16T10:00:00+07:00",
  "category": { "id": 1, "name": "มัธยม", "slug": "secondary", "sort_order": 2 },
  "subject": { "id": 2, "name": "ฟิสิกส์", "slug": "physics" },
  "instructor": { "id": 1, "name": "ครูเอ", "slug": "teacher-a" },
  "chapters": [
    {
      "id": 1,
      "title": "บทที่ 1",
      "description": "แนะนำเนื้อหา",
      "videos": [
        {
          "id": 4,
          "title": "คลิปทดลอง",
          "description": null,
          "duration_seconds": 180,
          "is_trial": true,
          "trial_seconds": 60,
          "watch_limit_seconds": 60,
          "video_url": "https://api.example.com/api/v1/stream/videos/4?c=3&expires=1792986704&u=12&signature=...",
          "progress": {
            "status": "in_progress",
            "position_seconds": 75,
            "progress_percent": 41.67,
            "last_watched_at": "2026-10-10T13:00:00+07:00"
          },
          "my_rating": { "rating": 5, "comment": "อธิบายเข้าใจง่าย", "updated_at": "2026-11-05T10:00:00+07:00" }
        }
      ],
      "documents": [
        {
          "id": 2,
          "title": "ใบงานบทที่ 1",
          "description": null,
          "file_name": "worksheet.pdf",
          "file_size": 120000,
          "is_trial": false,
          "file_url": null
        }
      ],
      "exams": []
    }
  ],
  "exams": [
    {
      "id": 9,
      "name": "ข้อสอบท้ายวิชา",
      "slug": "physics-quiz",
      "description": null,
      "description_image_url": null,
      "duration_minutes": 30,
      "question_count": 10,
      "chapter_id": null
    }
  ]
}
```

ราคาที่ต้องจ่ายคือ `effective_price` ของแพ็กเกจที่เลือกใน `price_plans` ถ้าแพ็กเกจมี `sale_price` มากกว่า 0 ระบบใช้ราคานั้น ไม่เช่นนั้นใช้ `price` ส่วน `effective_price` ระดับวิชาคือราคาเริ่มต้น

`chapters` และ `exams` มีเฉพาะหน้ารายละเอียด `video_url` ส่งเมื่อซื้อวิชาแล้วและสิทธิ์ยังไม่หมดอายุ หรือเมื่อ `is_trial_available` เป็นจริงและคลิปนั้นเปิดทดลองเรียน มิฉะนั้นเป็น `null`

`has_preview_video` มีในรายการและหน้ารายละเอียด บอกว่ามีวิดีโอแนะนำหรือไม่ (`courses.preview_video_id` / `curriculums.preview_video_id` / `assessments.preview_video_id`)  
`preview_video` มีเฉพาะหน้ารายละเอียด (`GET /courses/{slug}`, `GET /curriculums/{slug}`, `GET /exams/{slug}`) เป็น `null` เมื่อยังไม่มีไฟล์ ดูได้โดยไม่ต้องซื้อ/ล็อกอิน (`video_url` สตรีมผ่าน `GET /api/v1/stream/preview-videos/{video}` ที่ลงลายเซ็นแล้ว พร้อม `type` = `course` | `curriculum` | `exam` และ `e` = id ของเจ้าของ)

เวลาทดลองเรียนของคลิป

| ฟิลด์ | ความหมาย |
|------|----------|
| `trial_seconds` | จำนวนวินาทีที่ผู้ทดลองเรียนดูได้ตามที่แอดมินตั้ง (หลังบ้านกรอกเป็นนาที แต่ API ส่งเป็นวินาทีเสมอ) เป็น `null` เมื่อดูได้ทั้งคลิป เมื่อคลิปไม่ใช่คลิปทดลอง หรือเมื่อวิชาปิดทดลองเรียน (ตั้งไว้ไม่น้อยกว่าความยาวคลิปก็ถือว่าดูได้ทั้งคลิป) |
| `watch_limit_seconds` | เวลาที่ผู้ใช้คนนี้ดูได้จริง มีค่าเมื่อดูผ่านสิทธิ์ทดลองเรียน (ยังไม่ได้ซื้อ) และคลิปจำกัดเวลา เป็น `null` เมื่อดูได้ทั้งคลิป ซึ่งรวมผู้ที่ซื้อวิชาแล้ว |

เมื่อ `watch_limit_seconds` มีค่า หน้าเว็บต้องหยุดตัวเล่นที่เวลานั้น (เช่น ใน `timeupdate` ถ้า `currentTime >= watch_limit_seconds` ให้ `pause()` และตั้ง `currentTime` กลับ) และห้ามเลื่อนเกิน (ดัก `seeking`) แล้วแสดงปุ่มชวนซื้อวิชา ลิงก์สตรีมยังส่งไฟล์ทั้งคลิปได้ ระบบไม่ได้ตัดไฟล์ตามเวลา การจำกัดจึงทำที่ตัวเล่น ส่วน `PUT .../progress` ของผู้ทดลองเรียนบันทึกตำแหน่งได้ไม่เกิน `watch_limit_seconds` และไม่นับว่าดูจบ

เมื่อเปิดใช้ Cloudflare Worker (`docs/video-worker.md`) `video_url` เป็นลิงก์ `https://{โดเมน Worker}/v/{token}` ใช้งานเหมือนกันและมีอายุ 4 ชั่วโมงเท่ากัน แต่ตรวจสิทธิ์เฉพาะตอนเรียก API ถ้าไม่ได้เปิดใช้เป็นดังนี้

`video_url` เป็นลิงก์สตรีมผ่าน Laravel (`GET /api/v1/stream/videos/{video}`) ที่ลงลายเซ็นแล้ว ผูกกับวิชา (`c`) และผู้ใช้ที่เรียก API (`u`, เป็น 0 เมื่อไม่ได้ล็อกอินและดูคลิปทดลอง) ใช้ได้ 4 ชั่วโมงนับจากเวลาที่เรียก API ไม่ใช่ลิงก์ไฟล์บน R2 หรือ CDN อย่าเก็บไว้ใช้ภายหลัง

ใช้ได้เฉพาะเป็น `src` ของแท็ก `<video>` (ไม่ต้องใส่ `crossorigin`) ระบบตรวจทุกคำขอดังนี้

| ตรวจ | ไม่ผ่าน |
|------|---------|
| ลายเซ็นและเวลาหมดอายุ (แก้ `u`, `c` หรือ `expires` ไม่ได้) | `403` |
| ผู้ใช้ยังมีสิทธิ์ดู (ซื้อแล้วและไม่หมดอายุ หรือคลิปทดลองของวิชาที่เปิดทดลองเรียน) | `403` |
| header `Sec-Fetch-Dest` เป็น `video` (เบราว์เซอร์ใส่เองเมื่อโหลดจาก `<video>`) ถ้าเบราว์เซอร์ไม่ส่ง header นี้ ต้องมี `Referer` จาก `STUDENT_APP_URL` หรือ `FRONTEND_URL` | `403` เช่น เปิดลิงก์ในแท็บใหม่ (`document`) หรือดาวน์โหลดตรง |
| ต้องมี header `Range` | `416` |

ตอบ `206` ครั้งละไม่เกิน 8 MB (`Content-Range` บอกช่วงจริง) ตัวเล่นขอช่วงถัดไปเอง และส่ง `Cache-Control: private, no-store` ถ้าตัวเล่นแจ้ง error เพราะลิงก์หมดอายุหรือถูกปฏิเสธ ให้เรียก `GET /courses/{slug}` ใหม่แล้วเล่นต่อจากเวลาเดิม

ข้อจำกัด: ป้องกันการเปิดลิงก์จากแท็บ Network และการโหลดไฟล์ทั้งก้อนได้ แต่คนที่คัดลอก request พร้อม header ทั้งหมดไปใช้ในโปรแกรมอื่นยังดึงทีละช่วงได้จนกว่าลิงก์จะหมดอายุ และกันการอัดหน้าจอไม่ได้ ถ้าต้องการป้องกันจริงต้องใช้ HLS แบบเข้ารหัสหรือ DRM

แต่ละบทมี `documents` และ `exams` ข้อสอบที่ไม่ได้ผูกกับบทใดบทหนึ่งอยู่ที่ `exams` ระดับวิชา `exams` ทั้งสองระดับเรียงตามชื่อข้อสอบ `file_url` ของเอกสารส่งเมื่อซื้อวิชาแล้ว หรือเมื่อวิชาเปิดทดลองเรียนและเอกสารนั้นเป็นเอกสารทดลอง มิฉะนั้นเป็น `null` ลิงก์เป็น CDN ของ R2 เปิดในเบราว์เซอร์ได้ (PDF) และดาวน์โหลดได้ชื่อไฟล์เดิม (`file_name`) เอกสารที่อัปโหลดก่อนวันที่ 31 ต.ค. 2026 อาจได้ 404 จนกว่าจะย้ายไฟล์ขึ้น R2 (`docs/media-storage.md`)

`progress` ของแต่ละคลิปเป็นของผู้ใช้ที่ส่ง token ถ้ายังไม่ล็อกอินหรือยังไม่เคยกดดู `status` เป็น `unwatched` และ `position_seconds` เป็น 0

| status | ความหมาย |
|--------|----------|
| `unwatched` | ยังไม่ได้ดู |
| `in_progress` | ดูแล้ว แต่ยังไม่จบ ใช้ `position_seconds` เปิดต่อจากนาทีเดิม |
| `completed` | ผ่านแล้ว ดูจบหรือดูอย่างน้อย 90% |

### PUT `/courses/{slug}/videos/{video}/progress`

ต้องใช้ token เรียกระหว่างดูวิดีโอ เป็นระยะ ตอนกดหยุด และตอนคลิปจบ เพื่อให้กลับมาแล้วเล่นต่อจากจุดเดิมได้

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| position_seconds | ใช่ | วินาทีที่ดูถึง เป็นจำนวนเต็ม 0 ถึง 86400 |
| duration_seconds | ไม่ | ความยาวจริงจากตัวเล่น ถ้าไม่ส่ง ระบบใช้ความยาวที่บันทึกไว้กับคลิป |
| completed | ไม่ | ส่ง `true` เมื่อคลิปเล่นจบ ระบบนับว่าผ่านแล้วเมื่อค่านี้เป็นจริง หรือเมื่อดูถึง 90% ไม่มีผลกับผู้ทดลองเรียนที่คลิปจำกัดเวลา (ตำแหน่งถูกจำกัดที่ `watch_limit_seconds`) |

ตอบ `404` เมื่อไม่พบวิชาหรือคลิปไม่ได้อยู่ในวิชานั้น ตอบ `403` เมื่อยังไม่มีสิทธิ์ดูคลิปนั้น

```json
{
  "data": {
    "video_id": 4,
    "status": "in_progress",
    "position_seconds": 75,
    "progress_percent": 41.67,
    "last_watched_at": "2026-10-10T13:00:00+07:00"
  }
}
```

`my_rating` ของแต่ละคลิปใน `GET /courses/{slug}` คือคะแนนที่นักเรียนคนนี้เคยให้ไว้ เป็น `null` เมื่อยังไม่เคยให้หรือยังไม่ล็อกอิน

### PUT `/courses/{slug}/videos/{video}/rating`

ต้องใช้ token ให้ดาวและคำแนะนำกับวิดีโอที่เรียน นักเรียนหนึ่งคนมีหนึ่งรายการต่อวิดีโอ เรียกซ้ำเป็นการแก้ไข จำกัด 20 ครั้งต่อนาที เงื่อนไขสิทธิ์และ `404` / `403` เหมือน `PUT .../progress` เว็บนักเรียนแสดงฟอร์มนี้หลังดูคลิปจบ (`progress.status` เป็น `completed`) แต่ API ไม่บังคับ

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| rating | ใช่ | จำนวนเต็ม 1 ถึง 5 |
| comment | ไม่ | คำแนะนำ ไม่เกิน 1000 ตัวอักษร ส่งค่าว่างหรือ `null` เพื่อลบคำแนะนำ |

```json
{
  "message": "ขอบคุณสำหรับคำติชม",
  "data": {
    "video_id": 4,
    "rating": 5,
    "comment": "อธิบายเข้าใจง่าย",
    "updated_at": "2026-11-05T10:00:00+07:00"
  }
}
```

เก็บที่ตาราง `video_ratings` (`user_id`, `video_id`, `course_id`, `rating`, `comment`) แอดมินดูได้ที่เมนู "คำแนะนำ/ติชม" ดู `docs/video-ratings.md` API ยังไม่มี endpoint สรุปคะแนนเฉลี่ยหรือรายการคำติชมของคนอื่น

### GET `/curriculums/{slug}`

ฟิลด์ราคา `price_plans`, `purchased`, `access_expires_at` และรูปเหมือนวิชา และมี `item_type` เป็น `curriculum` ซื้อหลักสูตรแล้ว วิชาและข้อสอบในหลักสูตรได้สิทธิ์ตามระยะเวลาของแพ็กเกจหลักสูตร หน้ารายละเอียดมี `courses` เป็นชื่อวิชาที่เผยแพร่แล้วในหลักสูตรนั้น แพ็กเกจหลักสูตรไม่มีหนังสือ หนังสือซื้อแยกผ่าน `/books` มี `has_preview_video` ในรายการและหน้ารายละเอียด และ `preview_video` เฉพาะหน้ารายละเอียด (รูปแบบเดียวกับวิชา ดูได้โดยไม่ต้องซื้อ)

```json
"has_preview_video": false,
"preview_video": null,
"courses": [
  { "id": 3, "name": "วิชาฟิสิกส์", "slug": "physics", "thumbnail_url": null }
]
```

### GET `/exams/{slug}`

รายละเอียดข้อสอบขายแยก ไม่มีคำถาม มี `has_preview_video` ในรายการและหน้ารายละเอียด และ `preview_video` เฉพาะหน้ารายละเอียด (รูปแบบเดียวกับวิชา ดูได้โดยไม่ต้องซื้อ)

```json
{
  "item_type": "exam",
  "id": 9,
  "code": "E001",
  "slug": "physics-exam",
  "name": "ข้อสอบฟิสิกส์",
  "description": "แนวข้อสอบกลางภาค",
  "description_image_url": null,
  "thumbnail_url": null,
  "has_preview_video": true,
  "preview_video": {
    "id": 91,
    "title": "วิดีโอแนะนำข้อสอบ · ข้อสอบฟิสิกส์",
    "duration_seconds": 60,
    "video_url": "https://api.example.com/api/v1/stream/preview-videos/91?type=exam&e=9&expires=...&u=0&signature=..."
  },
  "price": 490,
  "sale_price": null,
  "effective_price": 490,
  "price_plans": [
    { "id": 31, "name": "30 วัน", "duration_days": 30, "price": 490, "sale_price": null, "effective_price": 490 }
  ],
  "duration_minutes": 90,
  "question_count": 40,
  "purchased": false,
  "access_expires_at": null
}
```

`duration_minutes` คือเวลาทำข้อสอบต่อครั้ง ส่วน `price_plans[].duration_days` คือจำนวนวันที่มีสิทธิ์ทำข้อสอบ

`description` เป็นข้อความธรรมดา (อาจเป็น `null`) รูปประกอบรายละเอียดอยู่ที่ `description_image_url` แยกต่างหาก (อาจเป็น `null`)

## ทำข้อสอบ

ใช้กับทั้งข้อสอบในวิชา (`exams` ของ `GET /courses/{slug}` และของแต่ละบท) และข้อสอบขายแยก ทุกเส้นต้องใช้ token และอ้างข้อสอบด้วย `slug`

สิทธิ์ทำข้อสอบ: มีสิทธิ์ของข้อสอบขายแยกนั้น หรือมีสิทธิ์เรียนวิชาที่ผูกข้อสอบนั้นไว้ สิทธิ์ต้องเปิดใช้งานและยังไม่หมดอายุ ไม่มีสิทธิ์ตอบ `403` ข้อความ `ยังไม่มีสิทธิ์ทำข้อสอบนี้` ข้อสอบที่เป็นแบบร่างหรือไม่มี slug นี้ตอบ `404`

คำถามที่ส่งคือคำถามที่เปิดใช้งานและมีตัวเลือกอย่างน้อย 2 ข้อ คำถามและตัวเลือกไม่มีเฉลย ระบบตรวจคะแนนที่ server ตอนส่งคำตอบ แล้วจึงส่งเฉลยกลับ

### GET `/learning/exams/{slug}`

ข้อมูลหน้าเริ่มสอบและประวัติการทำของนักเรียนคนนี้

```json
{
  "data": {
    "id": 9,
    "slug": "physics-quiz",
    "name": "ข้อสอบท้ายวิชา",
    "description": "ทบทวนบทที่ 1",
    "description_image_url": null,
    "type": "quiz",
    "duration_minutes": 30,
    "passing_score": 60,
    "max_attempts": 3,
    "question_count": 10,
    "thumbnail_url": null,
    "courses": [
      { "id": 3, "name": "วิชาฟิสิกส์", "slug": "physics" }
    ],
    "attempts_used": 1,
    "attempts_remaining": 2,
    "can_start": true,
    "active_attempt_id": null,
    "best_percentage": 70,
    "attempts": [
      {
        "id": 41,
        "attempt_number": 1,
        "status": "submitted",
        "started_at": "2026-10-30T14:30:00+07:00",
        "submitted_at": "2026-10-30T14:52:00+07:00",
        "score": 7,
        "max_score": 10,
        "percentage": 70,
        "passed": true
      }
    ]
  }
}
```

| ฟิลด์ | หมายเหตุ |
|------|----------|
| `type` | `quiz` แบบฝึกหัด หรือ `primary_exam` ข้อสอบหลัก |
| `description` | ข้อความรายละเอียดข้อสอบ อาจเป็น `null` |
| `description_image_url` | URL รูปประกอบรายละเอียด อาจเป็น `null` |
| `duration_minutes` | เวลาต่อครั้ง `null` คือไม่จับเวลา |
| `passing_score` | เกณฑ์ผ่านเป็นเปอร์เซ็นต์ `null` คือไม่กำหนด และ `passed` ของแต่ละครั้งเป็น `null` |
| `max_attempts`, `attempts_remaining` | `null` คือทำได้ไม่จำกัด |
| `courses` | วิชาที่ผูกข้อสอบนี้และนักเรียนมีสิทธิ์เรียน ใช้ทำลิงก์กลับไปหน้าเรียน ข้อสอบขายแยกอาจเป็นรายการว่าง |
| `can_start` | ทำได้อีกหรือยังมีครั้งที่ค้างอยู่ |
| `active_attempt_id` | ครั้งที่เริ่มแล้วแต่ยังไม่ส่ง กด "เริ่ม" อีกครั้งจะได้ครั้งเดิมกลับมา |
| `attempts` | ครั้งที่ส่งแล้วหรือหมดเวลาแล้ว เรียงล่าสุดก่อน |

ครั้งที่เปิดค้างไว้จนเลยเวลาเกิน 60 วินาที ระบบปิดเป็น `expired` (0 คะแนน) ก่อนตอบ เพื่อให้เริ่มครั้งใหม่ได้

### POST `/learning/exams/{slug}/attempts`

เริ่มทำข้อสอบ ไม่ต้องส่ง body ถ้ามีครั้งที่ยังไม่ส่งและยังไม่หมดเวลา ระบบส่งครั้งเดิมกลับ (`200`) ไม่เช่นนั้นสร้างครั้งใหม่ (`201`) จำกัด 20 ครั้งต่อนาที

```json
{
  "data": {
    "id": 42,
    "attempt_number": 2,
    "status": "in_progress",
    "started_at": "2026-10-30T15:00:00+07:00",
    "submitted_at": null,
    "score": 0,
    "max_score": 10,
    "percentage": 0,
    "passed": null,
    "deadline_at": "2026-10-30T15:30:00+07:00",
    "questions": [
      {
        "id": 101,
        "number": 1,
        "text": "ข้อใดคือหน่วยของแรง",
        "image_url": null,
        "points": 1,
        "choices": [
          { "id": 501, "text": "นิวตัน" },
          { "id": 502, "text": "จูล" }
        ]
      }
    ]
  }
}
```

`deadline_at` เป็น `null` เมื่อข้อสอบไม่จับเวลา ให้นับถอยหลังจากค่านี้ (ไม่ใช่จากเวลาที่กดเริ่มในเครื่อง) และส่งคำตอบเองเมื่อหมดเวลา

| กรณี | ตอบ |
|------|-----|
| ข้อสอบยังไม่มีคำถาม | `422` ที่ฟิลด์ `exam` ข้อความ `ข้อสอบนี้ยังไม่มีคำถาม` |
| ทำครบ `max_attempts` แล้ว | `422` ที่ฟิลด์ `exam` ข้อความ `ทำข้อสอบนี้ครบ 3 ครั้งแล้ว` |

### POST `/learning/exams/{slug}/attempts/{attempt}/submit`

ส่งคำตอบและตรวจคะแนน จำกัด 20 ครั้งต่อนาที ข้อที่ไม่ได้ตอบไม่ต้องส่ง หรือส่ง `choice_id` เป็น `null` นับเป็นผิด

```json
{
  "answers": [
    { "question_id": 101, "choice_id": 501 },
    { "question_id": 102, "choice_id": null }
  ]
}
```

ตอบผลพร้อมเฉลย

```json
{
  "data": {
    "id": 42,
    "attempt_number": 2,
    "status": "submitted",
    "started_at": "2026-10-30T15:00:00+07:00",
    "submitted_at": "2026-10-30T15:20:00+07:00",
    "score": 8,
    "max_score": 10,
    "percentage": 80,
    "passed": true,
    "passing_score": 60,
    "ranking": { "rank": 3, "total_students": 42 },
    "correct_count": 8,
    "question_count": 10,
    "review": [
      {
        "id": 101,
        "number": 1,
        "text": "ข้อใดคือหน่วยของแรง",
        "image_url": null,
        "points": 1,
        "explanation": "แรงมีหน่วยเป็นนิวตัน",
        "explanation_image_url": null,
        "selected_choice_id": 501,
        "correct_choice_id": 501,
        "is_correct": true,
        "points_awarded": 1,
        "choices": [
          { "id": 501, "text": "นิวตัน" },
          { "id": 502, "text": "จูล" }
        ]
      }
    ]
  }
}
```

`review[].explanation` เป็นข้อความคำอธิบายเฉลย อาจเป็น `null` รูปประกอบเฉลยอยู่ที่ `review[].explanation_image_url` (อาจเป็น `null`)

ส่งซ้ำหลังส่งแล้วได้ผลเดิม ไม่ตรวจใหม่ ส่งหลัง `deadline_at` ได้อีก 60 วินาทีเผื่อเน็ตช้า เกินกว่านั้นระบบปิดเป็น `expired` ไม่ได้คะแนน และตอบ `422` ข้อความ `หมดเวลาทำข้อสอบแล้ว ครั้งนี้ไม่ได้คะแนน` พร้อม `data` เป็นผลรูปแบบเดียวกัน `attempt` ที่ไม่ใช่ของนักเรียนคนนี้หรือไม่ใช่ของข้อสอบนี้ตอบ `404`

### GET `/learning/exams/{slug}/attempts/{attempt}`

ดูผลและเฉลยของครั้งที่ส่งแล้ว รูปแบบเดียวกับผลของ submit ครั้งที่ยังไม่ส่งตอบ `422` ที่ฟิลด์ `attempt`

`ranking` ในผลของ submit และเส้นนี้คืออันดับของครั้งนี้เทียบกับนักเรียนคนอื่นที่ทำข้อสอบเดียวกัน คิดจากเปอร์เซ็นต์ของครั้งนี้เทียบกับครั้งที่ดีที่สุดของนักเรียนคนอื่น นับเฉพาะครั้งที่ `status` เป็น `submitted` คะแนนเท่ากันได้อันดับเดียวกัน `total_students` รวมตัวนักเรียนเองแล้ว ครั้งที่หมดเวลา (`expired`) ได้ `ranking: null`

### GET `/learning/exams/{slug}/leaderboard`

อันดับคะแนน 50 อันดับแรกของข้อสอบนี้ เงื่อนไขสิทธิ์เดียวกับ `GET /learning/exams/{slug}` จำกัด 30 ครั้งต่อนาที

```json
{
  "data": {
    "total_students": 42,
    "top": [
      { "rank": 1, "name": "สมชาย ใ.", "school_name": "โรงเรียนบ้านหนองจ็อม", "score": 10, "max_score": 10, "percentage": 100, "submitted_at": "2026-11-05T09:10:00+07:00", "is_me": false },
      { "rank": 2, "name": "มานี ม.", "school_name": null, "score": 9, "max_score": 10, "percentage": 90, "submitted_at": "2026-11-05T09:30:00+07:00", "is_me": true }
    ],
    "me": { "rank": 2, "name": "มานี ม.", "school_name": null, "score": 9, "max_score": 10, "percentage": 90, "submitted_at": "2026-11-05T09:30:00+07:00", "is_me": true }
  }
}
```

| ฟิลด์ | หมายเหตุ |
|------|----------|
| `top` | นักเรียนแต่ละคนใช้ครั้งที่ได้เปอร์เซ็นต์สูงสุด เรียงคะแนนสูงไปต่ำ คะแนนเท่ากันเรียงตามเวลาที่ส่งก่อน และได้ `rank` เดียวกัน |
| `name` | เพื่อความเป็นส่วนตัว ใช้ชื่อเล่น (`nickname`) ถ้าตั้งไว้ ไม่เช่นนั้นแสดงชื่อต้นและอักษรแรกของนามสกุล เช่น `สมชาย ใ.` ไม่มีอีเมลหรือรหัสผู้ใช้ |
| `me` | แถวของนักเรียนที่เรียก ใช้แสดงอันดับของตัวเองเมื่ออยู่นอก 50 อันดับ เป็น `null` เมื่อยังไม่เคยส่งคำตอบ |
| `is_me` | แถวนี้เป็นของนักเรียนที่เรียก |

### GET `/books` และ GET `/books/{slug}`

```json
{
  "id": 5,
  "code": "B001",
  "slug": "math-book",
  "name": "หนังสือคณิต",
  "description": "มีเฉพาะหน้ารายละเอียด",
  "thumbnail_url": null,
  "images": ["https://.../gallery/a.webp"],
  "video_url": "https://.../video/5.mp4",
  "price": 350,
  "sale_price": null,
  "effective_price": 350,
  "stock": 4,
  "in_stock": true,
  "purchased": false
}
```

`description`, `images` และ `video_url` มีเฉพาะหน้ารายละเอียด `video_url` เป็น `null` เมื่อยังไม่มีวิดีโอ `images` เป็นรูปเพิ่มเติมนอกจากปก `stock` เป็น `null` แปลว่าไม่จำกัดจำนวน `purchased` ของหนังสือเป็นจริงเมื่อมีออเดอร์ที่ชำระแล้วซึ่งมีหนังสือเล่มนั้น

## แบนเนอร์ บทความ และรีวิว

รายการนี้เป็นสาธารณะ ไม่ต้องใช้ token แต่ต้องส่ง `X-Api-Key` แบนเนอร์ส่งเมื่อสถานะเผยแพร่และอยู่ในช่วงเวลาเริ่มถึงสิ้นสุด บทความและรีวิวส่งเมื่อสถานะเป็นเผยแพร่ ร่างและรายการที่ปิดใช้งานจะไม่ปรากฏ

### GET `/banners`

พารามิเตอร์ `placement` ไม่บังคับ

| ค่า | ตำแหน่งบนเว็บ |
|----|----------------|
| `home` | หน้าแรก |
| `courses` | หน้าวิชา |
| `books` | หน้าหนังสือ |

ไม่ส่ง `placement` จะได้แบนเนอร์ทุกตำแหน่งที่กำลังแสดง สูงสุด 30 รายการ เรียงตามลำดับที่แอดมินจัดไว้

```json
{
  "data": [
    {
      "id": 1,
      "title": "เปิดเทอมใหม่",
      "excerpt": "ลดราคาวิชาคณิต",
      "image_url": "https://...",
      "link_url": "https://clickclasstutor.com/courses/math",
      "placement": "home",
      "placement_label": "หน้าแรก"
    }
  ]
}
```

`link_url` เป็น `null` ได้ถ้าแบนเนอร์ไม่ต้องคลิกไปหน้าอื่น

### GET `/articles` และ GET `/articles/{slug}`

บทความไม่มีวันเริ่มหรือวันสิ้นสุด แสดงเมื่อสถานะเป็นเผยแพร่ รายการใช้ `search`, `page`, `per_page` เหมือนสินค้า เรียงจากรายการล่าสุด รายการไม่มีเนื้อหาเต็ม เพื่อให้โหลดหน้าแรกเร็ว

```json
{
  "id": 4,
  "slug": "exam-tips",
  "title": "เทคนิคทำข้อสอบ",
  "excerpt": "อ่านโจทย์ให้ครบก่อนลงมือ",
  "image_url": null,
  "seo": {
    "title": "เทคนิคทำข้อสอบ | Click Class Tutor",
    "description": "อ่านโจทย์ให้ครบก่อนลงมือ",
    "keywords": "ข้อสอบ, เทคนิค",
    "image_url": null
  }
}
```

ฟิลด์ `seo` มีทั้งในรายการและหน้ารายละเอียด สำหรับ `useSeoMeta` / Open Graph บน Nuxt ค่าที่ส่งเป็นค่าพร้อมใช้แล้ว ถ้าแอดมินไม่ใส่ SEO title จะใช้หัวข้อบทความ ถ้าไม่ใส่ SEO description จะใช้คำเกริ่น (อาจเป็น `null`) `image_url` ใน `seo` คือรูปปกบทความ

หน้ารายละเอียด `GET /articles/{slug}` เพิ่มฟิลด์ `content` เป็น HTML ที่ทำความสะอาดแล้ว แสดงด้วย `v-html` ได้ แท็กที่ใช้ได้คือหัวข้อ ย่อหน้า รายการ ลิงก์ รูป โค้ด และข้อความตัวหนาหรือเอียง และมี `related` สำหรับวิชา หลักสูตร และข้อสอบขายแยกที่แอดมินผูกไว้ (เลือกได้หลายรายการ) ส่งเฉพาะรายการที่เผยแพร่อยู่แล้ว ใช้ `slug` ไปเปิดหน้ารายละเอียดสินค้าได้ วิชาเรียงตามลำดับในหน้ารายการวิชา หลักสูตรเรียงตาม `sort_order` แล้วตามชื่อ ข้อสอบเรียงตามชื่อ

```json
{
  "id": 4,
  "slug": "exam-tips",
  "title": "เทคนิคทำข้อสอบ",
  "excerpt": "อ่านโจทย์ให้ครบก่อนลงมือ",
  "image_url": null,
  "seo": {
    "title": "เทคนิคทำข้อสอบ | Click Class Tutor",
    "description": "อ่านโจทย์ให้ครบก่อนลงมือ",
    "keywords": "ข้อสอบ, เทคนิค",
    "image_url": null
  },
  "content": "<p>...</p>",
  "related": {
    "courses": [
      {
        "id": 12,
        "slug": "math-m1",
        "name": "คณิต ม.1",
        "thumbnail_url": "https://..."
      }
    ],
    "curriculums": [],
    "exams": [
      {
        "id": 3,
        "slug": "mock-midterm",
        "name": "จำลองกลางภาค",
        "thumbnail_url": null
      }
    ]
  }
}
```

รายการบทความไม่มี `related` และไม่มี `content` แต่มี `seo`

### GET `/reviews`

รีวิวจากแอดมินสำหรับแสดงบนเว็บ เช่น หน้าแรก ส่งเฉพาะรายการสถานะเผยแพร่ สูงสุด 50 รายการ เรียงตามลำดับที่แอดมินจัดไว้ ร่างและปิดใช้งานจะไม่ปรากฏ

```json
{
  "data": [
    {
      "id": 1,
      "name": "คุณมิน",
      "content": "เรียนแล้วเข้าใจง่าย สอบติดตามเป้า",
      "image_url": "https://..."
    }
  ]
}
```

`image_url` เป็น `null` ได้ถ้ายังไม่มีหน้าปก `content` เป็นข้อความธรรมดา ไม่ใช่ HTML

### GET `/pages/{page}`

หน้าข้อความคงที่ที่แอดมินแก้ได้ที่เมนู **เนื้อหา → ข้อกำหนดและเงื่อนไข** (`/site-pages/terms` ในหลังบ้าน) ตอนนี้มี `page` เดียวคือ `terms` ไม่ต้องใช้ token

```json
{
  "data": {
    "key": "terms",
    "title": "ข้อกำหนดและเงื่อนไข",
    "content": "<h2>1. การสมัครสมาชิก</h2><p>...</p>",
    "updated_at": "2026-11-07T10:30:00+07:00"
  }
}
```

`content` เป็น HTML ที่ทำความสะอาดแล้วแบบเดียวกับบทความ แสดงด้วย `v-html` ได้ ใช้ `h2` / `h3` แบ่งหัวข้อ เว็บนักเรียนสร้างสารบัญจากหัวข้อเหล่านี้ `page` ที่ไม่มีในระบบ ยังไม่เคยบันทึก หรือแอดมินตั้งเป็นฉบับร่าง ตอบ `404`

เก็บในตาราง `contents` ด้วย `type = page` และ `placement = {page}` ไม่ปนกับบทความ

## สั่งซื้อและชำระเงิน

หน้าร้านชำระได้สามวิธี

| วิธี | ขั้นตอน |
|------|---------|
| QR พร้อมเพย์ (`thai_qr`) | ผ่าน KGP ดูหัวข้อ [ชำระเงินออนไลน์](#ชำระเงินออนไลน์-qr-พร้อมเพย์-และบัตร) |
| บัตรเครดิต / เดบิต (`credit_card`) | ผ่าน Omise ดูหัวข้อเดียวกัน |
| โอนเงิน (`bank_transfer`) | โอนแล้วอัปโหลดสลิปด้วย `POST /orders/{id}/payment` แอดมินตรวจในหน้าการเงิน |

เมื่อสถานะเป็นชำระแล้ว ระบบเปิดสิทธิ์เรียนให้เอง เลขบัญชีสำหรับโอนให้ตั้งในโปรเจกต์ Nuxt เพราะ API นี้ยังไม่เก็บข้อมูลบัญชีธนาคาร

ประเภทสินค้าในรายการที่เลือกคือ `course`, `curriculum`, `exam`, `book` วิชา หลักสูตร และข้อสอบจำนวนเป็น 1 เสมอ หนังสือส่ง `quantity` ได้ 1–99

วิชา หลักสูตร และข้อสอบส่ง `plan_id` จาก `price_plans` ได้ ถ้ารายการนั้นมีแพ็กเกจเปิดขายแพ็กเกจเดียว ไม่ส่งก็ได้ ระบบเลือกให้ ถ้ามีหลายแพ็กเกจต้องส่ง ไม่ส่งตอบ `422` ที่ฟิลด์ `items` ข้อความ `กรุณาเลือกแพ็กเกจราคาของ ...` `plan_id` ที่ปิดขายแล้วหรือไม่ใช่ของรายการนั้นตอบ `422` เช่นกัน หนังสือไม่มีแพ็กเกจ ถ้าส่งรายการเดียวกันซ้ำ ระบบใช้แถวแรก

ออเดอร์หนึ่งใบเป็นชนิดเดียว รายการที่เลือกที่ปนหนังสือกับวิชาหรือหลักสูตรตอบ `422` ที่ฟิลด์ `items` พร้อมข้อความ `แยกคำสั่งซื้อหนังสือกับสมัครเรียนคนละออเดอร์`

ถ้ารายการที่เลือกมีหนังสือ ต้องส่งที่อยู่จัดส่ง และออเดอร์ได้ `kind` เป็น `book` วิชาหรือหลักสูตรอย่างเดียวไม่ต้องส่งที่อยู่ ไม่ต้องจัดส่ง และได้ `kind` เป็น `enrollment`

### POST `/checkout/quote`

คำนวณยอดก่อนสร้างออเดอร์ ต้องล็อกอิน ใช้ตรวจคูปองและแสดงยอดในหน้าชำระเงิน

```json
{
  "items": [
    { "type": "course", "id": 3, "plan_id": 11 }
  ],
  "coupon_code": "SAVE10"
}
```

```json
{
  "data": {
    "items": [
      {
        "type": "course",
        "id": 3,
        "name": "วิชาฟิสิกส์ (30 วัน)",
        "quantity": 1,
        "unit_price": 990,
        "total_price": 990,
        "plan": { "id": 11, "name": "30 วัน", "duration_days": 30 }
      }
    ],
    "subtotal": 990,
    "discount": 99,
    "shipping": 0,
    "total": 891,
    "requires_shipping": false,
    "coupon": {
      "code": "SAVE10",
      "description": "ลด 10%",
      "gifts": [
        { "type": "exam", "id": 20, "name": "เก็งข้อสอบเตรียมเข้า ม.1" },
        { "type": "book", "id": 1, "name": "ภาษาอังกฤษในชีวิตประจำวัน" }
      ],
      "auto": false
    }
  }
}
```

**คูปองอัตโนมัติ:** ส่ง `"auto_coupon": true` โดยไม่ส่ง `coupon_code` ระบบจะหาคูปองที่เปิดใช้งาน ผ่านเงื่อนไขทั้งหมดกับรายการนี้ และเป็นแบบ "ต่ออายุเท่านั้น" (`purchase_type = renewal`) หรือโปรโมชันของแถม "เมื่อซื้อวิชา" (ออเดอร์มีวิชาที่กำหนด ส่วนลดอาจเป็น 0 แต่มี `coupon.gifts`) แล้วเลือกใบที่ลดมากที่สุด ถ้าเท่ากันเลือกใบที่มีของแถมมากกว่า ผลจะมี `coupon.auto` เป็น `true` ถ้าไม่มีคูปองที่ใช้ได้ `coupon` เป็น `null` และไม่ตอบ `422` เมื่อส่ง `coupon_code` มาด้วย ระบบใช้โค้ดที่ส่งมาและไม่หาอัตโนมัติ (`auto` เป็น `false`) ลูกค้าแบบ guest ที่ยังไม่มีบัญชีไม่มีคูปองต่ออายุ แต่ได้โปรโมชันของแถมได้ รายละเอียดดู `docs/coupons.md`

`POST /orders` และ `POST /guest/orders` ไม่หาคูปองให้เอง หน้าเว็บต้องส่ง `coupon.code` จากผลคิดยอดเป็น `coupon_code` ตอนสร้างออเดอร์ ถ้าลูกค้ากดไม่ใช้คูปองที่ระบบใส่ให้ ให้คิดยอดใหม่โดยไม่ส่ง `auto_coupon`

คูปองตรวจเงื่อนไขทั้งหมดตอนคิดยอดและตอนสร้างออเดอร์ ไม่ผ่านตอบ `422` ที่ `coupon_code` พร้อมข้อความภาษาไทยที่บอกเหตุผล แสดงให้ลูกค้าได้เลย

- สถานะ ช่วงเวลา และจำนวนครั้ง
- กลุ่มนักเรียน: ใหม่ = ยังไม่เคยชำระสำเร็จ, เก่า = เคยชำระสำเร็จ
- ประเภทการซื้อ: ต่ออายุเท่านั้น (เคยมีสิทธิ์รายการนั้น) หรือซื้อใหม่เท่านั้น ส่วนลดคิดเฉพาะรายการในตะกร้าที่ตรงประเภท `discount` จึงอาจน้อยกว่าเปอร์เซ็นต์ของยอดทั้งตะกร้า
- ต้องเคยซื้อวิชาหรือหนังสือที่กำหนด
- ต้องดูวิดีโอที่กำหนดถึงเวลาที่ตั้งไว้ หรือจนจบ
- รายการที่ใช้ได้ และยอดขั้นต่ำ

ลูกค้าแบบ guest ที่อีเมลยังไม่มีบัญชี ถือเป็นนักเรียนใหม่ที่ยังไม่เคยซื้อและยังไม่เคยดูวิดีโอ รายละเอียดดู `docs/coupons.md`

`coupon.gifts` คือของแถมที่ได้หลังชำระสำเร็จ เป็นอาร์เรย์ว่างเมื่อไม่มีของแถมหรือในตะกร้าไม่มีวิชาที่ทำให้ได้ของแถม คูปองแถมอย่างเดียวตอบ `discount` เป็น `0` และมี `gifts` เสมอ ถ้าตะกร้าไม่ได้รับของแถม คูปองแถมอย่างเดียวจะตอบ `422` ว่า "ออเดอร์นี้ยังไม่ได้รับของแถมจากคูปองนี้"

| `type` | ได้อะไร |
|------|------|
| `exam` | สิทธิ์ข้อสอบนั้น (ขึ้นใน `learning.exams` ของ `GET /profile`) |
| `book` | ออเดอร์หนังสือยอด 0 บาทแยกอีกใบ (ขึ้นใน `GET /orders`) แอดมินจัดส่งตามที่อยู่ในโปรไฟล์หรือที่อยู่ของออเดอร์หนังสือ |

เงื่อนไขคูปองตรวจตอนคิดยอดและตอนสร้างออเดอร์ ส่วนลดของออเดอร์ถูกล็อกไว้ตั้งแต่สร้าง เมื่อชำระเงินแล้วระบบไม่ตรวจคูปองซ้ำ ถ้าคูปองถูกปิด หมดอายุ หรือใช้ครบระหว่างรอชำระ ออเดอร์นั้นยังชำระได้ด้วยยอดเดิม จำนวนครั้งที่ใช้คูปองนับเฉพาะออเดอร์ที่ชำระแล้ว

รหัสคูปองที่ไม่ผ่านเงื่อนไขตอบ `422` `plan` ของรายการเป็น `null` สำหรับหนังสือ `plan.id` อาจเป็น `null` สำหรับรายการเก่าที่ยังไม่มีแพ็กเกจ `name` ของรายการต่อท้ายด้วยชื่อแพ็กเกจเมื่อเป็นแบบมีวันหมดอายุหรือรายการมีหลายแพ็กเกจ

### POST `/orders`

สร้างออเดอร์ สถานะชำระเริ่มที่ `pending` ถ้ายอดสุทธิเป็น 0 ระบบตัดเป็นชำระแล้วและเปิดสิทธิ์เรียนทันที หลังชำระ สิทธิ์เรียนมีอายุตาม `plan.duration_days` นับจากวันชำระ หรือต่อจากวันหมดอายุเดิมถ้าสิทธิ์ยังเหลือ

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| items | ใช่ | ดูกติกาด้านบน |
| school_name | ใช่ | ชื่อโรงเรียนของผู้เรียน ไม่เกิน 255 ตัวอักษร ระบบตัดช่องว่างหัวท้าย |
| province | ใช่ | จังหวัดที่เรียน ชื่อจังหวัดเต็มตามรายการ 77 จังหวัด (คนละฟิลด์กับ `shipping.province`) ระบบตัดคำนำหน้า `จังหวัด` / `จ.` และรับ `กทม.`, `กรุงเทพฯ`, `อยุธยา` แปลงเป็นชื่อเต็มให้ |
| coupon_code, notes | ไม่ | |
| shipping | เมื่อมีหนังสือ | ที่อยู่จัดส่ง |

ระบบบันทึก `school_name` และ `province` ลงโปรไฟล์ของนักเรียนที่สั่งซื้อ (ทับค่าเดิม) หลังสร้างออเดอร์สำเร็จ ค่าใหม่เห็นได้ที่ `school_name` และ `school_province` ของ `GET /profile` จังหวัดในที่อยู่ (`address.province`) ไม่ถูกแก้ ไม่ส่งหรือส่งค่าว่างตอบ `422` ที่ฟิลด์นั้น ข้อความ `กรุณากรอกชื่อโรงเรียน` และ `กรุณากรอกจังหวัดที่เรียน` ชื่อจังหวัดไม่อยู่ในรายการตอบ `กรุณาเลือกจังหวัดจากรายการ` `POST /checkout/quote` ไม่ต้องส่งสองฟิลด์นี้

สมัครเรียน

```json
{
  "items": [
    { "type": "course", "id": 3, "plan_id": 11 }
  ],
  "school_name": "โรงเรียนบ้านหนองจ็อม",
  "province": "เชียงใหม่",
  "coupon_code": "SAVE10",
  "notes": null
}
```

ขายหนังสือ ส่ง `shipping` เมื่อมีหนังสือ

```json
{
  "items": [
    { "type": "book", "id": 5, "quantity": 2 }
  ],
  "school_name": "โรงเรียนบ้านหนองจ็อม",
  "province": "เชียงใหม่",
  "notes": "ส่งช่วงเย็น",
  "shipping": {
    "name": "ใหม่ ใจดี",
    "phone": "0812345678",
    "address_line1": "99/1",
    "address_line2": null,
    "subdistrict": "ศรีภูมิ",
    "district": "เมือง",
    "province": "เชียงใหม่",
    "postal_code": "50000"
  }
}
```

ที่อยู่บังคับเมื่อมีหนังสือ: `name`, `phone`, `address_line1`, `district`, `province`, `postal_code`

ตอบกลับ `201` ตัวอย่างออเดอร์

```json
{
  "data": {
    "id": 10,
    "order_no": "C260929001",
    "kind": "enrollment",
    "subtotal": 990,
    "discount": 0,
    "shipping_amount": 0,
    "total": 990,
    "status": "pending",
    "status_label": "รอดำเนินการ",
    "payment_status": "pending",
    "payment_status_label": "รอชำระเงิน",
    "requires_shipping": false,
    "shipping": null,
    "payment": {
      "method": "bank_transfer",
      "method_label": "โอนเงิน",
      "status": "pending",
      "status_label": "รอชำระเงิน",
      "amount": 990,
      "fee_amount": 0,
      "paid_at": null,
      "slip_url": null,
      "provider": null,
      "reference": null,
      "expires_at": null,
      "failure_message": null
    },
    "items": [
      {
        "type": "course",
        "id": 3,
        "name": "วิชาฟิสิกส์ (30 วัน)",
        "slug": "physics",
        "thumbnail_url": "https://cdn.example.com/courses/physics.webp",
        "quantity": 1,
        "unit_price": 990,
        "total_price": 990,
        "plan": { "id": 11, "name": "30 วัน", "duration_days": 30 }
      }
    ],
    "coupon": {
      "code": "SAVE10",
      "description": "ลด 10%",
      "gifts": [
        { "type": "exam", "id": 20, "name": "เก็งข้อสอบเตรียมเข้า ม.1" }
      ]
    },
    "is_gift": false,
    "gift_for_order": null,
    "gift_orders": [],
    "receipt": null,
    "created_at": "2026-09-29T02:00:00+07:00",
    "paid_at": null
  }
}
```

`order_no` ขึ้นต้นด้วย `C` สำหรับออเดอร์สมัครเรียน และ `B` สำหรับออเดอร์หนังสือ ตามด้วยวันที่ `yyMMdd` และลำดับ 3 หลัก ออเดอร์ที่สร้างก่อน 12 พ.ย. 2026 ยังขึ้นต้นด้วย `O` ถ้าต้องแยกประเภทให้ใช้ `kind` อย่าดูจากตัวอักษรแรก

`coupon` เป็น `null` เมื่อออเดอร์ไม่ได้ใช้คูปอง ส่วน `coupon.gifts` คือของแถมของออเดอร์นี้ตามเงื่อนไขปัจจุบันของคูปอง (รูปแบบเดียวกับผลคิดยอด) ก่อนชำระคือของที่จะได้ หลังชำระคือของที่ให้ไปแล้ว ข้อสอบแถมขึ้นใน `learning.exams` ของ `GET /profile` ส่วนหนังสือแถมเป็นออเดอร์แยกใน `gift_orders` (`[{ "id": 52, "order_no": "B261110003" }]`) ซึ่งสร้างหลังชำระสำเร็จ

ออเดอร์หนังสือแถมเองมี `is_gift` เป็น `true` และ `gift_for_order` เป็น `{ "id", "order_no" }` ของออเดอร์ที่ใช้คูปอง ยอด 0 บาท `payment_status` เป็น `paid` ไม่มีการชำระเงินและไม่มีใบเสร็จ (`receipt` เป็น `null` เสมอ) หน้าเว็บควรแสดงเป็นของแถมแทนข้อความชำระเงิน ฟิลด์เหล่านี้มีใน `GET /orders`, `GET /orders/{id}` และออเดอร์ใน guest API

`items[].slug` และ `items[].thumbnail_url` มาจากวิชา หลักสูตร หนังสือ หรือข้อสอบปัจจุบันของรายการนั้น ใช้แสดงรูปหน้าปกและลิงก์ไปหน้ารายละเอียด (`/courses/{slug}`, `/curriculums/{slug}`, `/books/{slug}`, `/exams/{slug}`) เป็น `null` เมื่อสินค้าถูกลบไปแล้วหรือยังไม่มีรูป ส่วน `name` ยังเป็นชื่อตอนสั่งซื้อ ฟิลด์เดียวกันมีใน `GET /orders`, `GET /orders/{id}` และออเดอร์ใน guest API

`receipt` เป็น `null` จนกว่าออเดอร์จะชำระแล้ว (และเป็น `null` เสมอสำหรับออเดอร์หนังสือแถม) หลังชำระ:

```json
"receipt": {
  "receipt_no": "RC26100001",
  "issued_at": "2026-10-20T03:59:00+00:00",
  "total": 580,
  "download_url": "https://api.example.com/receipts/12/download?expires=...&signature=..."
}
```

`download_url` เป็นลิงก์ PDF ที่เปิดได้โดยไม่ต้องแนบ token ใช้ใน `<a href>` ได้เลย หมดอายุใน 60 นาที (เรียก `GET /orders/{id}` ใหม่เพื่อได้ลิงก์ใหม่) ต่อท้าย `&inline=1` เพื่อเปิดในเบราว์เซอร์แทนการดาวน์โหลด ดูหัวข้อ [ใบเสร็จรับเงิน](#ใบเสร็จรับเงิน)

`payment` คือรายการชำระล่าสุดของออเดอร์ `payment.amount` คือยอดที่ลูกค้าต้องจ่ายจริง รวมค่าธรรมเนียมตามวิธีชำระแล้ว `payment.fee_amount` คือค่าธรรมเนียมในยอดนั้น (0 เมื่อไม่เก็บ) ส่วน `total` ของออเดอร์ไม่รวมค่าธรรมเนียม หน้าโอนเงินควรให้ลูกค้าโอนตาม `payment.amount` `provider` เป็น `kgp`, `omise` หรือ `fake` (โหมดทดสอบ) เมื่อจ่ายผ่าน QR หรือบัตร และเป็น `null` สำหรับการโอนเงิน `reference` คือเลขอ้างอิงที่แสดงให้ลูกค้าได้ `expires_at` คือเวลาหมดอายุของ QR `failure_message` มีค่าเมื่อการชำระล่าสุดไม่สำเร็จ

สถานะชำระเงินที่ใช้บนหน้าร้าน

| ค่า | ความหมาย |
|----|----------|
| `pending` | รอชำระ (ยังไม่จ่าย หรือ QR ยังไม่ถูกสแกน) |
| `awaiting_verification` | ส่งสลิปแล้ว รอแอดมินตรวจ |
| `paid` | ชำระแล้ว เปิดสิทธิ์เรียนแล้ว |
| `failed` | แอดมินตรวจสลิปไม่ผ่าน ส่งสลิปใหม่ได้ |
| `refunded` | คืนเงินแล้ว ส่งสลิปใหม่ไม่ได้ ตั้งโดยแอดมิน หรืออัตโนมัติเมื่อ KGP ยืนยันการคืนเงินเต็มจำนวนของ QR พร้อมเพย์ |

ถ้า QR หมดอายุหรือบัตรไม่ผ่าน `payment.status` ของรายการล่าสุดจะเป็น `failed` แต่ `payment_status` ของออเดอร์ยังเป็น `pending` ให้ลูกค้าลองจ่ายใหม่ได้

### GET `/orders` และ GET `/orders/{id}`

รายการออเดอร์ของนักเรียนที่ล็อกอินเท่านั้น ใช้ `id` จากตอนสร้างออเดอร์ ไม่ใช่ `order_no`

แต่ละรายการมี `kind` เป็น `book` หรือ `enrollment` กรองได้ด้วย `GET /orders?kind=book` หรือ `GET /orders?kind=enrollment` ค่าอื่นตอบ `422`

### POST `/orders/{id}/payment`

ส่งสลิปแบบ `multipart/form-data`

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| slip | ใช่ | jpg, jpeg, png, webp, pdf ไม่เกิน 5 MB |
| note | ไม่ | ข้อความถึงแอดมิน |

```ts
const form = new FormData()
form.set('slip', file)
form.set('note', 'โอนจากกสิกร')
const order = await api(`/orders/${orderId}/payment`, { method: 'POST', body: form })
```

หลังส่งสำเร็จ `payment_status` เป็น `awaiting_verification` และ `payment.slip_url` เป็นที่อยู่ไฟล์สลิป ส่งซ้ำได้จนกว่าออเดอร์จะถูกตัดเป็นชำระแล้ว ถ้าแอดมินเปิดค่าธรรมเนียมโอนเงิน `payment.amount` จะรวมค่าธรรมเนียมแล้ว

## ใบเสร็จรับเงิน

ออเดอร์ที่ชำระแล้วมีใบเสร็จรับเงิน PDF 1 ใบ เลขที่รูปแบบ `RC{ปีเดือน}{ลำดับ}` ระบบแนบ PDF ไปกับอีเมล "ผลการสั่งซื้อ" ตอนชำระสำเร็จ และดาวน์โหลดซ้ำได้ตลอด รายละเอียดเนื้อหาดู `docs/receipts.md`

| Endpoint | สิทธิ์ | ผล |
|------|------|------|
| `GET /orders/{id}/receipt` | Bearer token ของเจ้าของออเดอร์ | PDF |
| `GET /guest/orders/{guest_token}/receipt` | `guest_token` ของออเดอร์ | PDF |
| `receipt.download_url` | ไม่ต้องใช้ token (ลิงก์ signed) | PDF |

ตอบ `Content-Type: application/pdf` และ `Content-Disposition: attachment; filename="receipt-RC26100001.pdf"` ใส่ `?inline=1` เพื่อให้เป็น `inline` ออเดอร์ที่ยังไม่ชำระตอบ `404` ออเดอร์ของคนอื่นตอบ `404` ทั้งสอง endpoint จำกัด 20 ครั้งต่อนาที

```ts
// ดาวน์โหลดด้วย token (กรณีไม่ใช้ download_url)
const blob = await api(`/orders/${orderId}/receipt`, { responseType: 'blob' })
const url = URL.createObjectURL(blob)
window.open(url)
```

## สั่งซื้อโดยไม่ต้องสมัครสมาชิก (guest)

ลูกค้าไม่ต้องสมัครหรือเข้าสู่ระบบ ส่งอีเมลมาพร้อมรายการที่เลือก ไม่ต้องส่ง token แต่ยังต้องส่ง `X-Api-Key` รายการที่เลือก แพ็กเกจราคา คูปอง และที่อยู่จัดส่งใช้กติกาเดียวกับ `POST /orders`

| อีเมล | ระบบทำอะไร |
|------|------|
| ยังไม่มีในระบบ | สร้างบัญชีนักเรียน (สถานะเปิดใช้งาน) แล้วสร้างออเดอร์ให้บัญชีนั้น **ยังไม่ส่งอีเมลและยังไม่มีรหัสผ่านที่ใช้ได้** ข้อมูลบัญชี (อีเมลและรหัสผ่าน) ส่งในอีเมล "ผลการสั่งซื้อ" หลังชำระเงินสำเร็จครั้งแรกเท่านั้น |
| เป็นบัญชีนักเรียนอยู่แล้ว | สร้างออเดอร์ให้บัญชีเดิม **ไม่เปลี่ยนรหัสผ่าน** ไม่ส่งอีเมลตอนสั่งซื้อ หลังชำระเงินได้อีเมล "ผลการสั่งซื้อ" ที่ให้เข้าสู่ระบบด้วยรหัสผ่านเดิม |
| เป็นบัญชีแอดมิน/พนักงาน | `422` ที่ `email` "อีเมลนี้ใช้สั่งซื้อไม่ได้ กรุณาใช้อีเมลอื่น" |
| บัญชีถูกปิดใช้งานหรือถูกลบ | `422` ที่ `email` "บัญชีของอีเมลนี้ถูกปิดใช้งาน กรุณาติดต่อแอดมิน" |

เมื่อชำระเงินสำเร็จ ลูกค้าได้อีเมล "ผลการสั่งซื้อ" พร้อมใบเสร็จรับเงิน PDF แนบ (ทั้งแบบ guest และแบบเข้าสู่ระบบ) ถ้าเป็นบัญชีที่ระบบสร้างตอนสั่งซื้อและยังไม่เคยได้รหัสผ่าน ระบบตั้งรหัสผ่านใหม่ (ตัวอักษรพิมพ์ใหญ่ 1 ตัวที่ไม่ใช่ O ตามด้วยตัวเลข 5 ตัว เช่น `K48217`) และใส่ข้อมูลบัญชีในอีเมลฉบับนี้ ออเดอร์ที่ยังไม่ชำระหรือชำระไม่สำเร็จจะไม่มีอีเมลข้อมูลบัญชี ถ้าส่งอีเมลไม่สำเร็จ รหัสผ่านไม่ถูกเปลี่ยนและบัญชียังรอส่ง (แอดมินรีเซ็ตรหัสผ่านให้ได้ในหน้าผู้ใช้งาน)

หลังบ้านเก็บสำเนาเข้ารหัสของรหัสผ่านนักเรียน (`users.issued_password`) เมื่อสมัครสมาชิก เปลี่ยนรหัสผ่าน (`PUT /profile/password`) และเข้าสู่ระบบสำเร็จ (`POST /auth/login`) เพื่อให้แอดมินเปิดดูได้ request และ response ของ API ข้างต้นไม่เปลี่ยน รหัสผ่านไม่อยู่ใน response ทั่วไป มีเฉพาะ `POST /profile/password/reveal` ที่นักเรียนดูรหัสผ่านของตัวเอง

หน้าสั่งซื้อสำเร็จใน Nuxt ควรแจ้งลูกค้าว่า "ข้อมูลบัญชีจะส่งไปที่อีเมลหลังชำระเงินสำเร็จ" ระหว่างรอชำระ ลูกค้ายังเข้าสู่ระบบไม่ได้ (บัญชีใหม่ยังไม่มีรหัสผ่าน)

ระบบไม่ส่ง token เข้าสู่ระบบกลับมาใน guest API เพราะใครก็พิมพ์อีเมลคนอื่นได้ ลูกค้าดูออเดอร์ จ่ายเงิน และส่งสลิปได้ด้วย `guest_token` ของออเดอร์นั้น ถ้าจะดูวิชาของฉันหรือเข้าเรียน ให้เข้าสู่ระบบด้วยรหัสผ่านที่ได้ทางอีเมลหลังชำระเงิน

ถ้ารายการที่เลือกหรือที่อยู่ไม่ผ่าน ระบบตอบ `422` และไม่สร้างบัญชี

### POST `/guest/checkout/quote`

คำนวณยอดก่อนสั่งซื้อ ไม่สร้างบัญชี ใช้ body เดียวกับ `POST /checkout/quote` ส่ง `email` ได้แต่ไม่บังคับ จึงแสดงสรุปยอดได้ทันทีก่อนลูกค้ากรอกอีเมล เมื่อส่ง `email` คูปองที่จำกัดต่อคนคิดจากบัญชีของอีเมลนั้นถ้ามี และอีเมลที่ใช้สั่งซื้อไม่ได้ (บัญชีแอดมินหรือถูกปิด) ตอบ `422` ที่ `email` ทันที ควรเรียกซ้ำเมื่อลูกค้ากรอกอีเมลเสร็จ ตอบกลับรูปแบบเดียวกับ `POST /checkout/quote` จำกัด 30 ครั้งต่อนาที

### POST `/guest/orders`

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| email | ใช่ | ระบบแปลงเป็นตัวพิมพ์เล็ก |
| name | ไม่ | ชื่อบัญชีใหม่ ไม่ส่งใช้ส่วนหน้า `@` ของอีเมล ไม่เปลี่ยนชื่อบัญชีเดิม |
| phone | ไม่ | เบอร์ของบัญชีใหม่ ถ้าซ้ำกับนักเรียนคนอื่นระบบไม่บันทึกเบอร์ลงบัญชีใหม่ แต่ยังสั่งซื้อได้ตามปกติ |
| school_name | ใช่ | ชื่อโรงเรียนของผู้เรียน บัญชีใหม่ได้ค่านี้ บัญชีเดิมได้เฉพาะเมื่อโปรไฟล์ยังว่าง |
| province | ใช่ | จังหวัดที่เรียน รูปแบบเดียวกับ `POST /orders` บันทึกลง `school_province` กติกาเดียวกับ `school_name` |
| items, coupon_code, notes, shipping | ตาม `POST /orders` | |

ใครก็พิมพ์อีเมลของบัญชีเดิมได้ ระบบจึงไม่ทับโรงเรียนหรือจังหวัดที่บัญชีเดิมกรอกไว้แล้ว `POST /guest/checkout/quote` ไม่ต้องส่งสองฟิลด์นี้

```json
{
  "email": "new.student@example.com",
  "name": "ใหม่ ใจดี",
  "phone": "0812345678",
  "school_name": "โรงเรียนบ้านหนองจ็อม",
  "province": "เชียงใหม่",
  "items": [{ "type": "course", "id": 3, "plan_id": 11 }]
}
```

ตอบกลับ `201` จำกัด 10 ครั้งต่อนาที

```json
{
  "data": {
    "order": { "id": 41, "order_no": "C261019002", "payment_status": "pending", "total": 990, "payment": { "...": "เหมือน GET /orders/{id}" }, "items": [] },
    "guest_token": "ua32DDOfWMx1ibhC7tLHCFMeJkWJFggvlM2uF3Rtt5AWoHaU",
    "account_created": true,
    "account_email_sent": false,
    "login_url": "https://clickclasstutor.com/login",
    "payment_url": "https://api.example.com/pay/Xy12...",
    "payment_url_expires_at": "2026-10-19T20:30:00+07:00"
  }
}
```

| ฟิลด์ | ความหมาย |
|------|----------|
| `guest_token` | รหัสลับ 48 ตัวของออเดอร์นี้ เก็บไว้ในเบราว์เซอร์ (เช่น localStorage) ใช้กับ `GET /guest/orders/{guest_token}` ชำระออนไลน์ (`/guest/orders/{guest_token}/payment/...` ดูหัวข้อชำระเงินออนไลน์) และส่งสลิป ห้ามแสดงในหน้าเว็บหรือใส่ใน log |
| `account_created` | `true` เมื่อสร้างบัญชีใหม่ `false` เมื่อใช้บัญชีเดิม |
| `account_email_sent` | เป็น `false` เสมอ เพราะไม่ส่งอีเมลตอนสั่งซื้อแล้ว (ข้อมูลบัญชีส่งหลังชำระเงิน) คงฟิลด์ไว้ให้โค้ดเดิมไม่พัง ไม่ควรใช้ |
| `payment_url` | ลิงก์หน้าชำระเงินของ Laravel `null` เมื่อออเดอร์ไม่มียอดต้องจ่าย (ยอด 0 ระบบตัดเป็นชำระแล้วทันที) เว็บนักเรียนไม่ใช้แล้ว ชำระในหน้าออเดอร์ของ Nuxt ผ่าน `/guest/orders/{guest_token}/payment/...` แทน |

หลังยืนยัน 3-D Secure ธนาคารพากลับไปที่ `{STUDENT_APP_URL}/orders/{order_id}?guest_token=...&payment_return=card` ถ้าตั้ง `PAYMENT_RETURN_URL` เองใส่ `{guest_token}` ในรูปแบบ URL ได้ หน้านั้นใน Nuxt ถ้าไม่ได้เข้าสู่ระบบให้ใช้ `guest_token` เรียก `GET /guest/orders/{guest_token}`

### GET `/guest/orders/{guest_token}`

ดูสถานะออเดอร์ ถ้ารอชำระผ่าน QR หรือบัตร ระบบเช็กกับ gateway ให้ด้วย ใช้ถามสถานะเป็นระยะได้

```json
{
  "data": {
    "order": { "id": 41, "order_no": "C261019002", "payment_status": "paid", "payment": {}, "items": [] },
    "payment_options": [
      { "method": "thai_qr", "label": "QR พร้อมเพย์", "type": "qr", "fee_label": null, "order_amount": 990, "fee_amount": 0, "total": 990 }
    ],
    "auto_login": true,
    "payment_url": null,
    "payment_url_expires_at": null
  }
}
```

`payment_url` ได้ลิงก์ใหม่เมื่อลิงก์เดิมหมดอายุ และเป็น `null` เมื่อชำระแล้ว `guest_token` ผิดตอบ `404` `auto_login` เป็นจริงเมื่อใช้ `POST /guest/orders/{guest_token}/login` ได้

### POST `/guest/orders/{guest_token}/login`

เข้าสู่ระบบจากหน้าออเดอร์โดยไม่ต้องกรอกรหัสผ่าน ไม่ต้องส่ง body จำกัด 10 ครั้งต่อนาที ใช้ได้เมื่อครบทุกข้อ

| เงื่อนไข | เหตุผล |
|------|------|
| ออเดอร์นี้เป็นคนสร้างบัญชี (`account_created: true` ตอนสั่งซื้อ) | บัญชีที่มีอยู่ก่อนต้องใช้รหัสผ่าน เพราะใครก็พิมพ์อีเมลของคนอื่นตอนสั่งซื้อได้ |
| ชำระเงินแล้ว และไม่เกิน 7 วันนับจาก `paid_at` | ไม่ให้ `guest_token` ที่ค้างในเบราว์เซอร์ใช้เข้าบัญชีได้ตลอดไป |
| บัญชียังเปิดใช้งาน และเป็นบัญชีนักเรียน | |

ตอบรูปแบบเดียวกับ `POST /auth/login` (`token`, `token_type`, `user`) เก็บ `token` แล้วใช้เหมือนเข้าสู่ระบบปกติ ไม่ผ่านเงื่อนไขตอบ `422` ที่ฟิลด์ `order` ข้อความ `เข้าสู่ระบบอัตโนมัติไม่ได้ กรุณาเข้าสู่ระบบด้วยอีเมลและรหัสผ่าน` ระบบบันทึก `last_login_at` และ log `storefront.guest_auto_login`

ออเดอร์ที่สร้างก่อนเพิ่มฟีเจอร์นี้ (ก่อนมีคอลัมน์ `orders.guest_account_created`) ใช้ไม่ได้ ต้องเข้าสู่ระบบด้วยรหัสผ่าน

### POST `/guest/orders/{guest_token}/payment`

ส่งสลิปโอนเงินแบบ `multipart/form-data` ฟิลด์เดียวกับ `POST /orders/{id}/payment` (`slip`, `note`) ตอบ `{ "data": { "order": { ... } } }` จำกัด 10 ครั้งต่อนาที

## ชำระเงินออนไลน์ (QR พร้อมเพย์ บัตร และ e-Wallet)

แอดมินเปิดหรือปิดแต่ละวิธีได้ที่หน้า "วิธี/ค่าธรรมเนียมการชำระเงิน" ให้แสดงเฉพาะวิธีใน `GET /payment-methods` (`available`) หรือ `GET .../payment/options` ไม่ควร hardcode รายการ วิธีที่ปิดอยู่เรียก endpoint ของวิธีนั้นจะได้ `422` ที่ฟิลด์ `method` ข้อความ `ยังไม่เปิดใช้วิธีชำระนี้` (ส่งสลิปตอนปิดการโอนเงินได้ `422` ที่ฟิลด์ `slip`)

ออเดอร์ที่ชำระแล้ว คืนเงินแล้ว ยกเลิก หรือยอดเป็น 0 ตอบ `422` ที่ฟิลด์ `order` รายละเอียดฝั่งระบบดู `docs/payments.md`

เว็บนักเรียนชำระเงินในหน้าออเดอร์ของ Nuxt เอง ไม่ redirect ไปหน้า Laravel หน้า QR ทำตามคู่มือ KGP (`docs/omise/attachments/KGP QR UXUI_Instruction_Guideline _v2_SA_20260713.pdf`) และบัตรสร้าง token ด้วย Omise.js ในเบราว์เซอร์ ทุก endpoint มีสองชุด path ต่างกัน แต่ body และ response เหมือนกัน

| ใช้กับ | path ฐาน | ต้องใช้ |
|------|------|------|
| นักเรียนที่ล็อกอิน | `/orders/{id}/payment` | token ของเจ้าของออเดอร์ |
| สั่งซื้อแบบไม่สมัครสมาชิก | `/guest/orders/{guest_token}/payment` | `guest_token` ไม่ต้องใช้ token |

| endpoint ต่อจาก path ฐาน | ใช้ทำอะไร |
|------|------|
| `POST .../thai-qr` | สร้าง QR พร้อมเพย์ |
| `POST .../card` | ตัดบัตรด้วย token จาก Omise.js |
| `POST .../wallet` | ชำระด้วย e-Wallet (TrueMoney, ShopeePay, Rabbit LINE Pay, WeChat Pay) |
| `GET .../status` | ถามสถานะรายการล่าสุด (เช็กกับ gateway ให้ด้วย) |
| `POST .../simulate` | จำลองผล เฉพาะโหมดทดสอบ (ดูด้านล่าง) |

ตอนนี้ QR อยู่ในโหมดจำลอง (`test_mode.thai_qr: true`) สแกนไม่ได้ ใช้ `POST .../simulate` แทนการสแกน ส่วนบัตรใช้ Omise test mode แล้ว (`test_mode.credit_card: false` แต่ `omise_public_key` ขึ้นต้น `pkey_test_`) ใช้บัตรทดสอบ `4242 4242 4242 4242` = สำเร็จ, `4111 1111 1114 0011` = ไม่ผ่าน ไม่มีเงินจริง

`POST /orders/{id}/payment-link` (หน้าชำระเงินของ Laravel `/pay/{token}`) ยังใช้ได้ สำหรับลิงก์ที่แอดมินส่งให้ลูกค้าเอง เว็บนักเรียนไม่ใช้แล้ว

### GET `/payment-methods`

ไม่ต้องใช้ token (ลูกค้าแบบไม่สมัครสมาชิกต้องใช้ `omise_public_key` ด้วย) ต้องส่ง `X-Api-Key`

```json
{
  "data": {
    "methods": ["thai_qr", "credit_card", "truemoney", "bank_transfer"],
    "available": [
      { "method": "thai_qr", "label": "QR พร้อมเพย์", "type": "qr", "provider": "kgp", "test_mode": true, "fee": null },
      { "method": "credit_card", "label": "บัตรเครดิต", "type": "card", "provider": "omise", "test_mode": true,
        "fee": { "method": "credit_card", "enabled": true, "label": "ค่าธรรมเนียมบัตรเครดิต (3.5% + 10.00 บาท)", "percent": 3.5, "fixed_amount": 10, "min_amount": null, "max_amount": null } },
      { "method": "truemoney", "label": "TrueMoney Wallet", "type": "wallet", "provider": "omise", "test_mode": true, "fee": null },
      { "method": "bank_transfer", "label": "โอนเงิน", "type": "transfer", "provider": "manual", "test_mode": false, "fee": null }
    ],
    "test_mode": {
      "thai_qr": true,
      "credit_card": false
    },
    "omise_public_key": "pkey_test_...",
    "merchant_name": "Click Class Tutor",
    "fees": [
      { "method": "thai_qr", "enabled": false, "label": null, "percent": 0, "fixed_amount": 0, "min_amount": null, "max_amount": null },
      { "method": "credit_card", "enabled": true, "label": "ค่าธรรมเนียมบัตรเครดิต (3.5% + 10.00 บาท)", "percent": 3.5, "fixed_amount": 10, "min_amount": null, "max_amount": null },
      { "method": "bank_transfer", "enabled": false, "label": null, "percent": 0, "fixed_amount": 0, "min_amount": null, "max_amount": null }
    ]
  }
}
```

`available` คือวิธีที่เปิดอยู่เรียงตามที่ควรแสดง (ลำดับ: QR พร้อมเพย์, บัตร, TrueMoney, ShopeePay, Rabbit LINE Pay, WeChat Pay, โอนเงิน) ใช้ `type` เลือกว่าจะแสดง UI แบบไหน

| `type` | `method` | ฝั่ง Nuxt ทำอะไร |
|------|------|------|
| `qr` | `thai_qr` | `POST .../payment/thai-qr` แล้วแสดง QR ตามคู่มือ KGP |
| `card` | `credit_card` | ฟอร์มบัตร + Omise.js แล้ว `POST .../payment/card` |
| `wallet` | `truemoney`, `shopeepay`, `rabbit_linepay`, `wechat_pay` | `POST .../payment/wallet` |
| `transfer` | `bank_transfer` | แสดงบัญชีธนาคาร แล้วส่งสลิป `POST /orders/{id}/payment` |

`test_mode` ของแต่ละรายการเป็นจริงเมื่อเป็นตัวจำลองหรือใช้คีย์ทดสอบของผู้ให้บริการ (ไม่มีเงินจริง) `fee` เป็น `null` เมื่อไม่เก็บค่าธรรมเนียม `methods` (รายการชื่อ) เหลือไว้ให้โค้ดเดิม ตอนนี้รวมโอนเงินและ e-Wallet ที่เปิดด้วย `test_mode` ระดับบน บอกว่าวิธีไหนเป็นตัวจำลองที่ไม่เรียก gateway `omise_public_key` ใช้กับ `Omise.setPublicKey()` เป็น `null` เมื่อบัตรเป็นตัวจำลอง `fees` คือกติกาค่าธรรมเนียมที่แอดมินตั้ง ใช้แสดงข้อความได้ ยอดจริงต่อออเดอร์ให้ใช้ `GET /orders/{id}/payment/options`

### GET `/orders/{id}/payment/options`

ยอดที่ต้องจ่ายของออเดอร์นี้แยกตามวิธีชำระ รวมค่าธรรมเนียมแล้ว ใช้แสดงก่อนให้ลูกค้าเลือกวิธี มีเฉพาะวิธีที่แอดมินเปิดอยู่ (โอนเงินก็ปิดได้) ลำดับเดียวกับ `available`

```json
{
  "data": [
    { "method": "thai_qr", "label": "QR พร้อมเพย์", "type": "qr", "fee_label": null, "order_amount": 290, "fee_amount": 0, "total": 290 },
    { "method": "credit_card", "label": "บัตรเครดิต", "type": "card", "fee_label": "ค่าธรรมเนียมบัตรเครดิต (3.5% + 10.00 บาท)", "order_amount": 290, "fee_amount": 20.15, "total": 310.15 },
    { "method": "truemoney", "label": "TrueMoney Wallet", "type": "wallet", "fee_label": null, "order_amount": 290, "fee_amount": 0, "total": 290 },
    { "method": "bank_transfer", "label": "โอนเงิน", "type": "transfer", "fee_label": null, "order_amount": 290, "fee_amount": 0, "total": 290 }
  ]
}
```

ค่าธรรมเนียมคิดตอนเริ่มชำระ ถ้าแอดมินเปลี่ยนค่าระหว่างนั้น ยอดใน QR หรือการตัดบัตรจะใช้ค่าล่าสุด ยึด `payment.amount` ที่ได้จาก endpoint สร้าง QR หรือตัดบัตรเป็นยอดจริง

### POST `/orders/{id}/payment-link`

ขอลิงก์หน้าชำระเงินของ Laravel ลิงก์เดิมที่ยังไม่หมดอายุจะถูกใช้ซ้ำ เว็บนักเรียนไม่ใช้แล้ว เหลือไว้สำหรับกรณีที่ต้องการส่งลิงก์ให้ลูกค้าจ่ายนอกเว็บ

```json
{
  "data": {
    "url": "https://api.example.com/pay/Xy12...",
    "expires_at": "2026-10-17T10:30:00+07:00"
  }
}
```

```ts
const { data } = await api(`/orders/${orderId}/payment-link`, { method: 'POST' })
window.location.href = data.url
```

เมื่อจ่ายเสร็จ หน้าชำระเงินมีปุ่มพากลับมาที่ `PAYMENT_RETURN_URL` ของ Laravel ค่าเริ่มต้นคือ `{STUDENT_APP_URL}/orders/{order_id}` หน้านั้นใน Nuxt ควรเรียก `GET /orders/{id}` ใหม่เพื่อดูสถานะล่าสุด

### POST `/orders/{id}/payment/thai-qr` และ POST `/guest/orders/{guest_token}/payment/thai-qr`

สร้าง QR พร้อมเพย์ ถ้ามี QR ที่ยังไม่หมดอายุและยอดเท่าเดิมจะได้ QR เดิมกลับมา

```json
{
  "data": {
    "order_id": 10,
    "order_no": "C261017001",
    "order_payment_status": "pending",
    "paid": false,
    "payment": {
      "id": 25,
      "method": "thai_qr",
      "method_label": "QR พร้อมเพย์",
      "provider": "kgp",
      "reference": "CCT0000000025",
      "status": "pending",
      "status_label": "รอชำระเงิน",
      "amount": 295,
      "order_amount": 290,
      "fee_amount": 5,
      "fee_label": "ค่าธรรมเนียม QR พร้อมเพย์ (5.00 บาท)",
      "currency": "THB",
      "expires_at": "2026-10-17T09:40:00+07:00",
      "paid_at": null,
      "failure_code": null,
      "failure_message": null,
      "qr_image": "data:image/png;base64,iVBORw0...",
      "merchant_name": "Click Class Tutor",
      "authorize_uri": null
    }
  }
}
```

แสดง `qr_image` ใน `<img :src>` ได้ทันที ในโหมดทดสอบเป็น SVG จำลอง ระหว่างรอ ให้เรียก `GET .../payment/status` ทุก 3–5 วินาที จนกว่า `paid` เป็นจริง หรือ `payment.status` ไม่ใช่ `pending` สร้าง QR ได้ 10 ครั้งต่อนาที

ส่วน QR บนหน้าเว็บต้องมีตามคู่มือ KGP: หัวสีน้ำเงิน `#00427A` ข้อความ THAI QR PAYMENT, โลโก้ PromptPay, "Powered by KGP", รูป QR, ชื่อร้าน (`merchant_name`), ยอดแบบ `799.00 THB`, นับถอยหลัง mm:ss และเวลาหมดอายุ, ปุ่มบันทึก QR, ขั้นตอนการชำระ และคำเตือนมิจฉาชีพภาษาไทยและอังกฤษ

### POST `/orders/{id}/payment/card` และ POST `/guest/orders/{guest_token}/payment/card`

ตัดบัตรด้วย token จาก Omise.js ห้ามส่งเลขบัตรมาที่ API นี้

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| token | ใช่ | `tokn_...` จาก `Omise.createToken('card', ...)` |

```ts
Omise.setPublicKey(methods.omise_public_key)
Omise.createToken('card', {
  name, number, expiration_month, expiration_year, security_code,
}, async (status, response) => {
  if (status !== 200) return showError(response.message)
  const { data } = await api(`/orders/${orderId}/payment/card`, {
    method: 'POST',
    body: { token: response.id },
  })
  if (data.payment.authorize_uri) window.location.href = data.payment.authorize_uri
  else if (data.paid) goToSuccess()
  else showError(data.payment.failure_message)
})
```

ตอบกลับรูปแบบเดียวกับ QR ผลมีสามแบบ

| ผล | ความหมาย |
|----|----------|
| `paid: true` | ตัดบัตรสำเร็จ |
| `payment.authorize_uri` มีค่า | ต้องยืนยัน 3-D Secure พาลูกค้าไปที่ลิงก์นี้ (หน้าธนาคาร) เมื่อเสร็จธนาคารพากลับมาที่หน้าออเดอร์ของ Nuxt ตรง `{STUDENT_APP_URL}/orders/{order_id}?payment_return=card` (ออเดอร์แบบไม่สมัครสมาชิกมี `guest_token` ด้วย) หน้านั้นเรียก `GET .../payment/status` เพื่อตรวจผลกับ Omise |
| `payment.status: failed` | ไม่ผ่าน แสดง `payment.failure_message` ให้ลองใหม่ |

เมื่อ `test_mode.credit_card` เป็นจริง API นี้รับเฉพาะ token จำลอง `tokn_fake_success`, `tokn_fake_fail`, `tokn_fake_3ds` ส่งค่าอื่นจะตอบ `failed` เมื่อเป็นเท็จ ต้องใช้ token จริงจาก Omise.js `failure_message` ของบัตรเป็นภาษาไทยสำหรับรหัสที่พบบ่อย เช่น `insufficient_fund` = "วงเงินในบัตรไม่พอ กรุณาใช้บัตรอื่น"

### POST `/orders/{id}/payment/wallet` และ POST `/guest/orders/{guest_token}/payment/wallet`

ชำระด้วย e-Wallet ผ่าน Omise จำกัด 10 ครั้งต่อนาที กดซ้ำจะสร้างรายการใหม่และยกเลิกรายการเดิมที่ยังไม่จ่าย

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| method | ใช่ | `truemoney`, `shopeepay`, `rabbit_linepay`, `wechat_pay` (ต้องเปิดอยู่) |
| platform | ไม่ | `desktop` (ค่าเริ่มต้น) หรือ `mobile` ส่ง `mobile` เมื่อเปิดจากมือถือ เพื่อเปิดแอปของผู้ให้บริการ |

| `method` | `desktop` | `mobile` |
|------|------|------|
| `truemoney` | QR ให้สแกนด้วยแอป TrueMoney (`qr_image`) | เปิดแอป TrueMoney (`authorize_uri`) |
| `shopeepay` | หน้าเว็บ ShopeePay (`authorize_uri`) | เปิดแอป Shopee (`authorize_uri`) |
| `rabbit_linepay` | หน้าเว็บ Rabbit LINE Pay (`authorize_uri`) | เหมือนกัน |
| `wechat_pay` | QR ให้สแกนด้วย WeChat (`qr_image`) | เปิดแอป WeChat (`authorize_uri`) |

ตอบกลับรูปแบบเดียวกับ QR `payment.type` เป็น `wallet`

```json
{
  "data": {
    "order_id": 10,
    "paid": false,
    "payment": {
      "id": 31,
      "method": "truemoney",
      "method_label": "TrueMoney Wallet",
      "provider": "omise",
      "type": "wallet",
      "status": "pending",
      "amount": 290,
      "expires_at": "2026-11-03T23:14:35+07:00",
      "qr_image": "data:image/png;base64,iVBORw0...",
      "authorize_uri": "https://pay.omise.co/payments/pay2_.../authorize"
    }
  }
}
```

```ts
const { data } = await api(`/orders/${orderId}/payment/wallet`, {
  method: 'POST',
  body: { method: 'truemoney', platform: isMobile ? 'mobile' : 'desktop' },
})
if (data.payment.qr_image) showQr(data.payment.qr_image)        // แล้วถาม status ทุก 3–5 วินาที
else if (data.payment.authorize_uri) window.location.href = data.payment.authorize_uri
```

- มี `qr_image`: แสดง QR พร้อมชื่อวิธีและยอด แล้วถาม `GET .../payment/status` เป็นระยะ จนกว่า `paid` เป็นจริงหรือ `payment.status` ไม่ใช่ `pending` (`expires_at` คือเวลาหมดอายุ)
- ไม่มี `qr_image`: พาไปที่ `authorize_uri` เมื่อลูกค้ายืนยันเสร็จ ผู้ให้บริการพากลับมาที่หน้าออเดอร์ของ Nuxt `{STUDENT_APP_URL}/orders/{order_id}?payment_return=wallet` (ออเดอร์แบบไม่สมัครสมาชิกมี `guest_token` ด้วย) หน้านั้นเรียก `GET .../payment/status`
- คีย์ทดสอบของ Omise: หน้า `authorize_uri` มีปุ่มจำลองสำเร็จหรือไม่สำเร็จ QR ทดสอบสแกนจ่ายจริงไม่ได้ ให้เปิด `authorize_uri` แทน
- ไม่สำเร็จ `payment.status` เป็น `failed` พร้อม `failure_message` ภาษาไทย ให้ลูกค้าลองใหม่หรือเลือกวิธีอื่น

### GET `/orders/{id}/payment/status` และ GET `/guest/orders/{guest_token}/payment/status`

ถามสถานะรายการชำระล่าสุดของออเดอร์ ถ้ายังรอชำระ ระบบจะเช็กกับ KGP หรือ Omise ให้ด้วย ตอบกลับรูปแบบเดียวกับข้างบน (`payment.type` เป็น `qr`, `card`, `wallet` หรือ `transfer`) `qr_image` และ `authorize_uri` เป็น `null` เมื่อรายการไม่ได้รออยู่แล้ว ถ้ายังไม่เคยเริ่มชำระ `payment` เป็นรายการโอนเงินที่สร้างตอนสั่งซื้อหรือ `null`

### POST `/orders/{id}/payment/simulate` และ POST `/guest/orders/{guest_token}/payment/simulate`

ใช้ได้เฉพาะเมื่อมีวิธีชำระที่อยู่ในโหมดทดสอบ (`test_mode`) จำลองผลของรายการล่าสุดที่ยังรอชำระและ `provider` เป็น `fake` โหมด live ตอบ `404` จำกัด 20 ครั้งต่อนาที

```json
{ "state": "paid" }
```

`state` เป็น `paid` หรือ `failed` ตอบกลับรูปแบบเดียวกับ `status` ถ้า `paid` ระบบเปิดสิทธิ์เรียนเหมือนชำระจริง

## ลำดับที่แนะนำใน Nuxt

1. เปิดร้านด้วย `GET /catalog` และ `GET /books` โดยยังไม่ล็อกอิน การ์ดที่ `price_plans` มีหลายรายการแสดงเป็น "เริ่มต้น ฿..."
2. ให้สมัครหรือเข้าสู่ระบบ แล้วเก็บ token หรือถ้าลูกค้าไม่อยากสมัคร ใช้ [สั่งซื้อโดยไม่ต้องสมัครสมาชิก](#สั่งซื้อโดยไม่ต้องสมัครสมาชิก-guest) (`POST /guest/orders` แล้วเปิดหน้าออเดอร์ของ Nuxt ที่ใช้ `guest_token`)
3. หน้ารายละเอียดให้เลือกแพ็กเกจจาก `price_plans` แล้วเก็บ `plan_id` ไว้กับรายการที่เลือก หน้ารายการที่เลือก (`/cart`) เรียก `POST /checkout/quote` (ยังไม่ล็อกอินใช้ `POST /guest/checkout/quote` โดยไม่ส่งอีเมล) ทุกครั้งที่รายการ แพ็กเกจ หรือคูปองเปลี่ยน ถ้าได้ `422` ที่ `coupon_code` ให้แสดงข้อความนั้น เอาโค้ดออก แล้วคิดยอดใหม่โดยไม่มีคูปอง ลูกค้าจะได้สั่งซื้อต่อได้
4. ถ้า `requires_shipping` เป็นจริง ให้แสดงฟอร์มที่อยู่
5. `POST /orders` แล้วให้เลือกวิธีชำระ
6. ชำระในหน้าออเดอร์ของ Nuxt: QR `POST .../payment/thai-qr` แล้วถาม `GET .../payment/status` ทุก 4 วินาที / บัตร สร้าง token ด้วย Omise.js แล้ว `POST .../payment/card` / โอนเงิน `POST /orders/{id}/payment` พร้อมสลิป
7. หน้าโปรไฟล์และประวัติใช้ `GET /profile` กับ `GET /orders`
8. ตอนดูวิดีโอในวิชา เรียก `PUT /courses/{slug}/videos/{video}/progress` เป็นระยะและตอนหยุด เพื่อเปิดต่อจาก `position_seconds` ได้ (ควรส่งถี่กว่า 5 นาทีระหว่างเล่น เพราะหลังบ้านใช้เวลาที่ส่งล่าสุดแสดงว่านักเรียนกำลังเรียนวิชาไหนอยู่) ถ้า `video_url` หมดอายุ (4 ชั่วโมง) หรือตัวเล่นแจ้ง error ให้เรียก `GET /courses/{slug}` ใหม่
9. ข้อสอบในวิชาและข้อสอบที่ซื้อแล้ว เปิดหน้าเริ่มสอบด้วย `GET /learning/exams/{slug}` กดเริ่ม `POST /learning/exams/{slug}/attempts` นับถอยหลังจาก `deadline_at` แล้วส่ง `POST .../attempts/{attempt}/submit` ผลและเฉลยย้อนหลังดูจาก `GET .../attempts/{attempt}`
