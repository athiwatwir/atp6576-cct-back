# ส่งวิดีโอผ่าน Cloudflare Worker

ปกติวิดีโอวิ่ง `R2 → Laravel → ผู้เรียน` ทุกไบต์ เมื่อเปิดใช้ Worker จะเป็น

```text
1. เว็บนักเรียน → Laravel API     ตรวจสิทธิ์ แล้วคืน video_url เป็นลิงก์ Worker
2. ตัวเล่น      → Worker → R2     ตรวจ token แล้วส่งวิดีโอ ไม่ผ่าน Laravel
```

โค้ด Worker อยู่ที่ `cloudflare/video-worker` ลิงก์สร้างที่ `App\Support\VideoWorkerUrl` ใช้กับวิดีโอบทเรียนและวิดีโอแนะนำ เว็บนักเรียน (Nuxt) ไม่ต้องแก้

## ติดตั้ง

ต้องมีบัญชี Cloudflare ที่ถือทั้ง bucket R2 และโดเมน (สิทธิ์แก้ Workers, R2 และ DNS)

1. แก้ `cloudflare/video-worker/wrangler.jsonc`
   - `bucket_name` ให้ตรงกับ `R2_BUCKET` ของ production
   - `routes[0].pattern` เป็นโดเมนย่อยที่จะใช้ (ค่าเริ่มต้น `video.clickclasstutor.com` ต้องยังไม่มี DNS record เดิม)
   - `ALLOWED_ORIGINS` เป็นที่อยู่เว็บนักเรียน
2. สร้างรหัสลับ 1 ค่า ใช้ค่าเดียวกันทั้ง Worker และ Laravel และห้าม commit

   ```bash
   php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```

3. Deploy Worker

   ```bash
   cd cloudflare/video-worker
   npm ci
   npm test
   npx wrangler login
   npx wrangler deploy
   npx wrangler secret put VIDEO_WORKER_SECRET
   ```

4. เช็คว่า Worker ทำงาน: เปิด `https://video.clickclasstutor.com/v/test` ในเบราว์เซอร์ ต้องได้ `403`
5. ตั้งใน `.env` ของ Laravel แล้วรัน `php artisan optimize:clear` (ถ้า production ใช้ config cache ให้รัน `php artisan optimize` ต่อ)

   ```env
   VIDEO_WORKER_URL=https://video.clickclasstutor.com
   VIDEO_WORKER_SECRET=ค่าจากข้อ 2
   ```

6. เปิดคลิปในเว็บนักเรียน ลองข้ามเวลา แล้วดูแท็บ Network ว่าวิดีโอโหลดจากโดเมน Worker และได้ `206`

**ปิดใช้:** ลบค่า `VIDEO_WORKER_URL` แล้วล้าง config cache ลิงก์ใหม่จะกลับไปผ่าน Laravel ทันที

## ความปลอดภัย

| เรื่อง | การทำงาน |
|---|---|
| token | AES-256-GCM มี path ไฟล์กับเวลาหมดอายุ แก้ไขไม่ได้ และผู้ใช้อ่าน path ไม่ได้ |
| อายุลิงก์ | 4 ชั่วโมง เท่าเดิม |
| เปิดในแท็บหรือดาวน์โหลดตรง | ปฏิเสธด้วย `Sec-Fetch-Dest` เหมือนเดิม |
| ขนาดต่อคำขอ | ไม่เกิน `CHUNK_MB` (8 MB) |

- **ต่างจากเดิม:** สิทธิ์ตรวจตอนสร้างลิงก์ครั้งเดียว ถ้าสิทธิ์หมดอายุหรือถูกยกเลิก ลิงก์ที่ออกไปแล้วยังดูได้จนหมดอายุ
- ถ้ารหัสลับหลุด ให้สร้างค่าใหม่แล้วตั้งทั้งสองฝั่ง ลิงก์เดิมทั้งหมดจะใช้ไม่ได้ทันที
- **ต้องปิดการเข้าถึงวิดีโอผ่าน `R2_URL`** ไม่อย่างนั้นคนที่รู้ path โหลดตรงจาก CDN ได้โดยไม่ผ่านการตรวจสิทธิ์ใดๆ สร้าง WAF custom rule (Block) บนโดเมนของ `R2_URL` สำหรับ path `/courses/*/chapters/*/videos/*`, `/courses/*/preview/*`, `/curriculums/*/preview/*`, `/exams/*/preview/*` และ `/videos/*` Worker อ่านผ่าน binding จึงไม่ถูกบล็อก

## ค่าใช้จ่าย

คิดตามจำนวนคำขอ ไม่คิดแบนด์วิดท์ หนึ่งคำขอได้วิดีโอไม่เกิน 8 MB (ราคา ณ ธ.ค. 2026 ตรวจล่าสุดที่ [Workers](https://developers.cloudflare.com/workers/platform/pricing/) และ [R2](https://developers.cloudflare.com/r2/pricing/))

- Workers Free: 100,000 คำขอต่อวัน เกินแล้ววิดีโอจะเล่นไม่ได้จนถึงวันถัดไป
- Workers Paid: เริ่ม $5 ต่อเดือน รวม 10 ล้านคำขอ เกินคิด $0.30 ต่อล้าน
- R2: อ่าน (Class B) ฟรี 10 ล้านครั้งต่อเดือน เกินคิด $0.36 ต่อล้าน
