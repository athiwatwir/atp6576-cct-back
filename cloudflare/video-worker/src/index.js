/**
 * ส่งวิดีโอจาก R2 ให้เว็บนักเรียนโดยไม่ผ่าน Laravel
 * Laravel ตรวจสิทธิ์แล้วสร้างลิงก์ /v/{token} (App\Support\VideoWorkerUrl) Worker ถอดรหัส token เพื่อรู้ไฟล์และเวลาหมดอายุ
 * token เข้ารหัส AES-256-GCM: แก้ไขไม่ได้ และไม่เปิดเผย path ของไฟล์บน R2
 */
const TOKEN_CONTEXT = new TextEncoder().encode('cct-video-v1')
const IV_BYTES = 12

let cachedKey = null
let cachedSecret = null

export default {
  async fetch(request, env) {
    if (request.method !== 'GET' && request.method !== 'HEAD') {
      return deny(405, { Allow: 'GET, HEAD' })
    }

    const match = new URL(request.url).pathname.match(/^\/v\/([A-Za-z0-9_-]+)$/)
    if (!match) return deny(404)
    if (!isPlayerRequest(request, env)) return deny(403)

    if (!env.VIDEO_WORKER_SECRET || env.VIDEO_WORKER_SECRET.length < 32) {
      console.error('VIDEO_WORKER_SECRET is missing or too short')
      return deny(500)
    }

    const claims = await openToken(match[1], env.VIDEO_WORKER_SECRET)
    if (!claims || claims.e <= Date.now() / 1000) return deny(403)

    return serve(request, env, claims.k)
  },
}

async function serve(request, env, key) {
  const range = parseRange(request.headers.get('Range'), chunkBytes(env))
  if (!range) return unsatisfiable(env, key)

  let object
  try {
    object = await env.VIDEOS.get(key, { range })
  }
  catch (error) {
    // R2 โยน error เมื่อจุดเริ่มอยู่เกินท้ายไฟล์ เทียบกับขนาดจริงเพื่อแยกจาก error อื่น
    const head = await env.VIDEOS.head(key).catch(() => null)
    if (head && range.offset >= head.size) return rangeError(head.size)
    console.error('R2 get failed', error?.message)
    return deny(502)
  }
  if (!object) return deny(404)

  const start = range.suffix === undefined ? range.offset : Math.max(0, object.size - range.suffix)
  const wanted = range.suffix ?? range.length
  const length = Math.min(wanted, object.size - start)
  if (length <= 0) {
    await object.body?.cancel()
    return unsatisfiable(env, key)
  }

  const headers = {
    'Content-Type': object.httpMetadata?.contentType || 'video/mp4',
    'Content-Length': String(length),
    'Content-Range': `bytes ${start}-${start + length - 1}/${object.size}`,
    'Accept-Ranges': 'bytes',
    'Cache-Control': 'private, no-store, max-age=0',
    'Content-Disposition': 'inline',
    'X-Content-Type-Options': 'nosniff',
    'Cross-Origin-Resource-Policy': 'cross-origin',
  }

  if (request.method === 'HEAD') {
    await object.body.cancel()
    return new Response(null, { status: 206, headers })
  }

  return new Response(object.body, { status: 206, headers })
}

/** รับเฉพาะคำขอจากแท็ก <video> เบราว์เซอร์รุ่นเก่าที่ไม่ส่ง Sec-Fetch-Dest ต้องมาจากเว็บนักเรียน */
function isPlayerRequest(request, env) {
  const dest = (request.headers.get('Sec-Fetch-Dest') || '').toLowerCase()
  if (dest) return dest === 'video' || dest === 'audio'

  const referer = request.headers.get('Referer') || ''
  return (env.ALLOWED_ORIGINS || '')
    .split(',')
    .map(origin => origin.trim().replace(/\/+$/, ''))
    .some(origin => origin && referer.startsWith(`${origin}/`))
}

/** ตัดช่วงให้ไม่เกิน limit คืน null เมื่อไม่มี Range หรือรูปแบบไม่ถูกต้อง */
function parseRange(header, limit) {
  const match = (header || '').trim().match(/^bytes=(\d*)-(\d*)$/)
  if (!match || (!match[1] && !match[2])) return null

  if (!match[1]) {
    const suffix = Math.min(Number(match[2]), limit)
    return suffix > 0 ? { suffix } : null
  }

  const offset = Number(match[1])
  const end = match[2] ? Number(match[2]) : Infinity
  if (!Number.isSafeInteger(offset) || end < offset) return null
  return { offset, length: Math.min(end - offset + 1, limit) }
}

function chunkBytes(env) {
  return Math.max(1, Number(env.CHUNK_MB) || 8) * 1024 * 1024
}

async function unsatisfiable(env, key) {
  const head = await env.VIDEOS.head(key)
  if (!head) return deny(404)
  return rangeError(head.size)
}

function rangeError(size) {
  return deny(416, { 'Content-Range': `bytes */${size}`, 'Accept-Ranges': 'bytes' })
}

function deny(status, headers = {}) {
  return new Response(null, { status, headers: { 'Cache-Control': 'no-store', ...headers } })
}

async function openToken(token, secret) {
  try {
    const bytes = Uint8Array.from(atob(token.replace(/-/g, '+').replace(/_/g, '/')), char => char.charCodeAt(0))
    const plain = await crypto.subtle.decrypt(
      { name: 'AES-GCM', iv: bytes.subarray(0, IV_BYTES), additionalData: TOKEN_CONTEXT },
      await tokenKey(secret),
      bytes.subarray(IV_BYTES),
    )
    const claims = JSON.parse(new TextDecoder().decode(plain))
    return typeof claims.k === 'string' && claims.k && typeof claims.e === 'number' ? claims : null
  }
  catch {
    return null
  }
}

async function tokenKey(secret) {
  if (cachedKey && cachedSecret === secret) return cachedKey
  const hash = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(secret))
  cachedKey = await crypto.subtle.importKey('raw', hash, 'AES-GCM', false, ['decrypt'])
  cachedSecret = secret
  return cachedKey
}
