import assert from 'node:assert/strict'
import { createCipheriv, createHash, randomBytes } from 'node:crypto'
import { readFile } from 'node:fs/promises'
import { after, before, test } from 'node:test'
import { convertV4MiniflareOptions, Miniflare } from 'miniflare'

const SECRET = 'test-secret-test-secret-test-secret'
// สร้างจาก App\\Support\\VideoWorkerUrl ฝั่ง PHP (key videos/clip.mp4 หมดอายุปี 2100) เพื่อยืนยันว่าสองฝั่งใช้รูปแบบเดียวกัน
const PHP_TOKEN = 'O0umaPkWkityHACz9jn0YqjRTG_ebZSHxs3cIVA1kzZ4P2yAVTohyW-dqGq6OhPgDaPOO5ZxP23M19YwGQpmfIaluA'
const MB = 1024 * 1024
const data = randomBytes(3 * MB)
let mf

before(async () => {
  mf = new Miniflare(convertV4MiniflareOptions({
    modules: true,
    script: await readFile(new URL('../src/index.js', import.meta.url), 'utf8'),
    compatibilityDate: '2026-01-01',
    r2Buckets: ['VIDEOS'],
    bindings: { VIDEO_WORKER_SECRET: SECRET, ALLOWED_ORIGINS: 'https://site.test', CHUNK_MB: '1' },
  }))
  const bucket = await mf.getR2Bucket('VIDEOS')
  await bucket.put('videos/clip.mp4', data, { httpMetadata: { contentType: 'video/mp4' } })
})
after(() => mf.dispose())

function token(claims, secret = SECRET) {
  const iv = randomBytes(12)
  const cipher = createCipheriv('aes-256-gcm', createHash('sha256').update(secret).digest(), iv)
  cipher.setAAD(Buffer.from('cct-video-v1'))
  const body = Buffer.concat([cipher.update(JSON.stringify(claims)), cipher.final()])
  return Buffer.concat([iv, body, cipher.getAuthTag()]).toString('base64url')
}
const later = () => Math.floor(Date.now() / 1000) + 60
const play = (range, { t = PHP_TOKEN, method = 'GET', headers = { 'Sec-Fetch-Dest': 'video' } } = {}) =>
  mf.dispatchFetch(`https://video.test/v/${t}`, { method, headers: { ...headers, ...(range ? { Range: range } : {}) } })

for (const [range, start, end] of [
  ['bytes=0-', 0, MB - 1],
  ['bytes=100-199', 100, 199],
  [`bytes=${3 * MB - 10}-`, 3 * MB - 10, 3 * MB - 1],
  ['bytes=-500', 3 * MB - 500, 3 * MB - 1],
  [`bytes=-${2 * MB}`, 2 * MB, 3 * MB - 1],
]) {
  test(`serves ${range}`, async () => {
    const response = await play(range)
    assert.equal(response.status, 206)
    assert.equal(response.headers.get('Content-Range'), `bytes ${start}-${end}/${3 * MB}`)
    assert.equal(response.headers.get('Content-Length'), String(end - start + 1))
    assert.ok(Buffer.from(await response.arrayBuffer()).equals(data.subarray(start, end + 1)))
  })
}

for (const range of [null, 'bytes=9-3', 'bytes=-0', 'bytes=a-b', `bytes=${3 * MB}-`, 'bytes=99999999-']) {
  test(`answers 416 for ${range}`, async () => {
    const response = await play(range)
    assert.equal(response.status, 416)
    assert.equal(response.headers.get('Content-Range'), `bytes */${3 * MB}`)
  })
}

test('rejects expired, forged and tampered tokens', async () => {
  const flipped = (PHP_TOKEN[30] === 'A' ? 'B' : 'A')
  for (const t of [
    token({ k: 'videos/clip.mp4', e: later() - 120 }),
    token({ k: 'videos/clip.mp4', e: later() }, 'another-secret-another-secret-xx'),
    PHP_TOKEN.slice(0, 30) + flipped + PHP_TOKEN.slice(31),
    'abc',
  ]) assert.equal((await play('bytes=0-', { t })).status, 403)
})

test('accepts only video players', async () => {
  const status = async headers => (await play('bytes=0-9', { headers })).status
  assert.equal(await status({ 'Sec-Fetch-Dest': 'document' }), 403)
  assert.equal(await status({}), 403)
  assert.equal(await status({ Referer: 'https://site.test.evil.com/' }), 403)
  assert.equal(await status({ Referer: 'https://site.test/learn/1' }), 206)
})

test('handles missing files, other methods and HEAD', async () => {
  assert.equal((await play('bytes=0-', { t: token({ k: 'videos/none.mp4', e: later() }) })).status, 404)
  assert.equal((await play(null, { method: 'POST' })).status, 405)
  const head = await play('bytes=0-9', { method: 'HEAD' })
  assert.equal(head.status, 206)
  assert.equal(head.headers.get('Content-Range'), `bytes 0-9/${3 * MB}`)
})
