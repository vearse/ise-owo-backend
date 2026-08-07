<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ShowcaseVideoStatus;
use App\Enums\UserType;
use App\Enums\VideoMediaStatus;
use App\Models\AppSetting;
use App\Models\ArtisanProfile;
use App\Models\ArtisanService;
use App\Models\ShowcaseVideo;
use App\Models\User;
use App\Models\VideoMedia;
use Database\Seeders\Concerns\GuardsAgainstProductionDemoSeed;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo showcase clips for local / QA using public sample video URLs.
 *
 * Run after DemoUsersSeeder:
 *   php artisan db:seed --class=DemoShowcaseSeeder
 *
 * Artisan Kemi Starter gets at least 2 active clips; other approved artisans get 0–2 at random.
 * Does not seed artisan_favourites.
 */
class DemoShowcaseSeeder extends Seeder
{
    use GuardsAgainstProductionDemoSeed;

    private const KEMI_EMAIL = 'artisan.kemi@demo.test';

    /**
     * @var list<array{slug: string, playback_url: string, thumbnail_url: string, duration_seconds: int, caption: string}>
     */
    private const SAMPLE_VIDEOS = [
        [
            'slug' => 'w3schools-bbb',
            'playback_url' => 'https://www.w3schools.com/html/mov_bbb.mp4',
            'thumbnail_url' => 'https://picsum.photos/seed/showcase-w3s-bbb/640/360',
            'duration_seconds' => 10,
            'caption' => 'Finished a full room repaint — watch the transformation.',
        ],
        [
            'slug' => 'mdn-flower',
            'playback_url' => 'https://interactive-examples.mdn.mozilla.net/media/cc0-videos/flower.mp4',
            'thumbnail_url' => 'https://picsum.photos/seed/showcase-mdn-flower/640/360',
            'duration_seconds' => 5,
            'caption' => 'Before and after: wiring upgrade in Surulere.',
        ],
        [
            'slug' => 'mux-hls',
            'playback_url' => 'https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8',
            'thumbnail_url' => 'https://picsum.photos/seed/showcase-mux-hls/640/360',
            'duration_seconds' => 30,
            'caption' => 'Quick clip from today\'s plumbing fix.',
        ],
        [
            'slug' => 'samplelib-5s',
            'playback_url' => 'https://download.samplelib.com/mp4/sample-5s.mp4',
            'thumbnail_url' => 'https://picsum.photos/seed/showcase-samplelib/640/360',
            'duration_seconds' => 5,
            'caption' => 'Custom tailoring session — measuring and fitting.',
        ],
        [
            'slug' => 'filesamples-mp4',
            'playback_url' => 'https://filesamples.com/samples/video/mp4/sample_640x360.mp4',
            'thumbnail_url' => 'https://picsum.photos/seed/showcase-filesamples/640/360',
            'duration_seconds' => 13,
            'caption' => 'Deep clean for a move-out job in Ikeja.',
        ],
        [
            'slug' => 'sample-videos-bbb',
            'playback_url' => 'https://sample-videos.com/video321/mp4/720/big_buck_bunny_720p_1mb.mp4',
            'thumbnail_url' => 'https://picsum.photos/seed/showcase-bbb-720/640/360',
            'duration_seconds' => 5,
            'caption' => 'AC servicing — filter swap and gas top-up.',
        ],
    ];

    public function run(): void
    {
        if ($this->abortIfProductionDemoSeedDisabled()) {
            return;
        }

        AppSetting::putInt(AppSetting::KEY_SHOWCASE_MAX_ACTIVE, 2);

        $this->clearExistingDemoShowcases();

        $profiles = ArtisanProfile::query()
            ->with(['user', 'services', 'baseLga'])
            ->where('profile_status', 'approved')
            ->whereHas('user', fn ($q) => $q
                ->where('user_type', UserType::Artisan)
                ->where('email', 'like', '%@demo.test'))
            ->get();

        if ($profiles->isEmpty()) {
            $this->command?->warn('No approved demo artisans found — run DemoUsersSeeder first.');

            return;
        }

        $kemiProfile = $profiles->first(
            fn (ArtisanProfile $p) => $p->user?->email === self::KEMI_EMAIL,
        );

        $seeded = 0;
        $seededArtisans = [];

        foreach ($profiles as $profile) {
            $user = $profile->user;
            if ($user === null) {
                continue;
            }

            $this->ensureUsername($user);

            $service = $profile->services->first(fn ($s) => $s->status === 'active')
                ?? $profile->services->first();
            if ($service === null) {
                continue;
            }

            $isKemi = $kemiProfile !== null && $profile->id === $kemiProfile->id;
            $clipCount = $isKemi ? 2 : random_int(0, 2);

            if ($clipCount === 0) {
                continue;
            }

            $videoPool = collect(self::SAMPLE_VIDEOS)->shuffle()->take($clipCount)->values();

            foreach ($videoPool as $index => $sample) {
                $this->seedShowcaseClip($profile, $user, $service, $sample, $index);
                $seeded++;
            }

            $seededArtisans[] = sprintf(
                '%s (%s) — %d clip(s), username: %s',
                $user->name,
                $user->email,
                $clipCount,
                $user->username ?? '—',
            );
        }

        $this->command?->info("Seeded {$seeded} demo showcase clip(s).");
        if ($seededArtisans !== []) {
            $this->command?->info('Artisans with showcase videos:');
            foreach ($seededArtisans as $line) {
                $this->command?->info('  • '.$line);
            }
        } else {
            $this->command?->warn('No showcase clips were assigned (random 0 for all non-Kemi artisans).');
        }
    }

    private function clearExistingDemoShowcases(): void
    {
        $demoUserIds = User::query()
            ->where('user_type', UserType::Artisan)
            ->where('email', 'like', '%@demo.test')
            ->pluck('id');

        if ($demoUserIds->isEmpty()) {
            return;
        }

        $showcaseIds = ShowcaseVideo::query()
            ->whereHas('artisanProfile', fn ($q) => $q->whereIn('user_id', $demoUserIds))
            ->pluck('id');

        $mediaIds = ShowcaseVideo::query()
            ->whereIn('id', $showcaseIds)
            ->pluck('video_media_id')
            ->filter()
            ->values();

        ShowcaseVideo::query()->whereIn('id', $showcaseIds)->forceDelete();
        VideoMedia::query()->whereIn('id', $mediaIds)->delete();
    }

    private function ensureUsername(User $user): void
    {
        if ($user->username !== null && trim((string) $user->username) !== '') {
            return;
        }

        $base = Str::slug(Str::before((string) $user->email, '@'), '-');
        $candidate = $base !== '' ? $base : 'demo-artisan-'.$user->id;
        $suffix = 0;

        while (User::query()->where('username', $candidate)->where('id', '!=', $user->id)->exists()) {
            $suffix++;
            $candidate = $base.'-'.$suffix;
        }

        $user->forceFill(['username' => $candidate])->save();
    }

    /**
     * @param  array{slug: string, playback_url: string, thumbnail_url: string, duration_seconds: int, caption: string}  $sample
     */
    private function seedShowcaseClip(
        ArtisanProfile $profile,
        User $user,
        ArtisanService $service,
        array $sample,
        int $index,
    ): void {
        $remoteId = 'demo-'.$sample['slug'].'-'.$user->id.'-'.$index;

        $media = VideoMedia::query()->create([
            'uploaded_by' => $user->id,
            'context' => 'artisan_showcase_video',
            'driver' => 'bunny',
            'remote_id' => $remoteId,
            'status' => VideoMediaStatus::Ready,
            'bytes' => 12_000_000,
            'duration_seconds' => min(60, $sample['duration_seconds']),
            'playback_url' => $sample['playback_url'],
            'thumbnail_url' => $sample['thumbnail_url'],
        ]);

        $showcase = ShowcaseVideo::query()->create([
            'artisan_profile_id' => $profile->id,
            'video_media_id' => $media->id,
            'artisan_service_id' => $service->id,
            'caption' => $sample['caption'],
            'location_label' => $profile->baseLga?->name ?? 'Lagos',
            'is_before_after' => ($index % 2) === 1,
            'status' => ShowcaseVideoStatus::Active,
            'visibility' => 'public',
            'published_at' => now()->subHours(max(1, 24 - ($index * 3))),
            'expires_at' => now()->addHours(24 - ($index * 2)),
            'originally_showcase' => true,
            'views_count' => random_int(5, 120),
            'unique_viewers_count' => random_int(3, 80),
            'likes_count' => random_int(0, 25),
            'fires_count' => random_int(0, 15),
        ]);

        $media->forceFill([
            'subject_type' => ShowcaseVideo::class,
            'subject_id' => $showcase->id,
        ])->save();
    }
}
