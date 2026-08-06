<?php

declare(strict_types=1);

namespace App\Services\VideoCdn;

use App\Models\User;
use App\Models\VideoMedia;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class VideoMediaDestroyService
{
    public function __construct(
        private VideoCdnManager $cdn,
    ) {}

    public function destroyForUser(User $user, VideoMedia $row): void
    {
        if ((int) $row->uploaded_by !== (int) $user->id) {
            throw new HttpException(403, 'You cannot delete this video.');
        }

        if ($row->driver === $this->cdn->driver()->driverName() && $row->remote_id !== '') {
            $this->cdn->driver()->destroy($row->remote_id);
        }

        $row->delete();
    }
}
