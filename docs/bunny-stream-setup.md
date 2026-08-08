# Bunny Stream setup (Ise Owo video CDN)

Use one Stream **video library** per environment (e.g. `ise-owo-dev`, `ise-owo-prod`).

## 1. Create the library

1. Log in to [bunny.net](https://bunny.net) → **Stream** → **Add video library**
2. Name the library for the environment
3. Open the library → **API** tab
4. Copy **Library ID** and **API key** (library-scoped Stream key, not the account API key)

## 2. CDN hostname

On the library **Overview** or **Player** settings, note the pull zone hostname (e.g. `vz-xxxxx.b-cdn.net`). Set `BUNNY_STREAM_CDN_HOSTNAME` to this value.

## 3. Encoding

Recommended for mobile Showcase (60s clips):

- Enable **HLS** playback
- Enable **MP4 fallback** if available
- Default quality **720p** (1080p optional for future)

## 4. Webhook

Register in the library **Webhooks** section:

```
POST https://{your-api-host}/api/v1/webhooks/bunny/stream?secret={BUNNY_STREAM_WEBHOOK_SECRET}
```

Bunny does not send custom headers, so put the shared secret in the query string. You may also send header `X-IseOwo-Bunny-Webhook-Secret` if your proxy adds it.

Set `BUNNY_STREAM_WEBHOOK_SECRET` to a long random string in Laravel `.env`.

## 5. Laravel env

```env
VIDEO_CDN_DRIVER=bunny
BUNNY_STREAM_LIBRARY_ID=
BUNNY_STREAM_API_KEY=
BUNNY_STREAM_CDN_HOSTNAME=
BUNNY_STREAM_WEBHOOK_SECRET=
BUNNY_STREAM_TUS_EXPIRES_SECONDS=3600
```

If **CDN Token Authentication** is enabled on the Stream pull zone (direct HLS/MP4/thumbnail URLs return **403**), copy the **URL Token Authentication Key** from the linked Pull Zone → Security and set:

```env
BUNNY_STREAM_CDN_TOKEN_KEY=your-pull-zone-token-key
BUNNY_STREAM_CDN_TOKEN_TTL_SECONDS=86400
```

Alternatively, disable CDN token auth for public showcase playback. The embed player (`player.mediadelivery.net`) uses separate auth and may work while direct CDN URLs do not.

Optional collection for showcase uploads: `BUNNY_STREAM_COLLECTION_SHOWCASE=`

## 6. Admin max upload size

Default **100 MB** — adjustable in **Admin → Platform settings → Video uploads** (`video_upload_max_bytes`).

## 7. Verify end-to-end

1. Mobile or API client: `GET /api/v1/uploads/video/config?context=artisan_showcase_video`
2. Upload via TUS to Bunny using returned presigned headers
3. `POST /api/v1/uploads/video/confirm` with `remote_id` and `bytes`
4. Wait for webhook → `video_media.status` becomes `ready` with `playback_url`

If webhooks are delayed, the scheduler runs `video:sync-processing` every minute to poll Bunny. You can also run manually:

```bash
php artisan video:sync-processing
```

**Playback URLs:** Native app playback uses HLS (`https://{cdn_host}/{video_id}/playlist.m3u8`) or MP4 fallback. The embed player URL format is `https://player.mediadelivery.net/play/{library_id}/{video_id}` (web only).

### Test server checklist

On **test.iseowoapp.com** (or your staging host):

1. Set all `BUNNY_STREAM_*` env vars and run `php artisan config:clear`
2. Register webhook: `POST https://test.iseowoapp.com/api/v1/webhooks/bunny/stream`
3. Set `BUNNY_STREAM_WEBHOOK_SECRET` on the server (same value as Bunny dashboard if supported)
4. Mobile staging build: `EXPO_PUBLIC_API_URL=https://test.iseowoapp.com/api/v1` and `EXPO_PUBLIC_MARKETING_SITE_URL=https://test.iseowoapp.com` (for share links / universal links)
5. Run migrations + optional `DemoShowcaseSeeder` on non-production only
