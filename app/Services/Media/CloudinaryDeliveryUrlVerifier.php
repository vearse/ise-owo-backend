<?php

declare(strict_types=1);

namespace App\Services\Media;

use InvalidArgumentException;

final class CloudinaryDeliveryUrlVerifier
{
    /**
     * @param  list<string>  $allowedHosts
     *
     * @throws InvalidArgumentException
     */
    public function assertValid(
        ?string $secureUrl,
        string $publicId,
        string $expectedCloudName,
        string $resourceType,
        ?string $format,
        array $allowedHosts,
    ): void {
        if ($secureUrl === null || $secureUrl === '' || preg_match('#^https://#i', $secureUrl) !== 1) {
            throw new InvalidArgumentException('A valid HTTPS Cloudinary secure_url is required.');
        }

        $parts = parse_url($secureUrl);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'], $parts['path'])) {
            throw new InvalidArgumentException('Could not parse secure_url.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        if ($scheme !== 'https') {
            throw new InvalidArgumentException('secure_url must use HTTPS.');
        }

        $hostOk = false;
        foreach ($allowedHosts as $h) {
            if ($host === strtolower($h)) {
                $hostOk = true;
                break;
            }
        }

        if (! $hostOk) {
            throw new InvalidArgumentException('secure_url uses a disallowed host.');
        }

        $pathRaw = trim((string) $parts['path'], '/');

        /** @phpstan-ignore nullCoalesce.interval (strpos result) */
        $pathDecoded = rawurldecode($pathRaw);

        $segments = array_values(array_filter(explode('/', $pathDecoded), static fn (string $s) => $s !== ''));

        if (count($segments) < 4) {
            throw new InvalidArgumentException('Malformed Cloudinary delivery path.');
        }

        [$cloudSegment, $typeSegment, $uploadLiteral] = [$segments[0], $segments[1], $segments[2]];

        if ($cloudSegment !== $expectedCloudName) {
            throw new InvalidArgumentException('secure_url cloud name mismatch.');
        }

        if ($typeSegment !== $resourceType) {
            throw new InvalidArgumentException('secure_url resource type mismatch.');
        }

        if (strtolower($uploadLiteral) !== 'upload') {
            throw new InvalidArgumentException('Malformed Cloudinary delivery path (upload segment).');
        }

        $remainder = array_slice($segments, 3);
        if ($remainder === []) {
            throw new InvalidArgumentException('Malformed Cloudinary delivery path (empty resource).');
        }

        /** Cloudinary prefixes version folders with v<number> */
        if (preg_match('#^v\d+$#', $remainder[0] ?? '') === 1) {
            array_shift($remainder);
        }

        if ($remainder === []) {
            throw new InvalidArgumentException('Malformed Cloudinary delivery path.');
        }

        $lastSegment = array_pop($remainder);
        $joined = $remainder !== [] ? implode('/', $remainder).'/'.$lastSegment : $lastSegment;

        $stripExtFromLast = static function (string $path, ?string $fmt): string {
            if ($fmt === null || $fmt === '') {
                return $path;
            }
            $suffix = '.'.$fmt;
            if ($path !== '' && str_ends_with(strtolower($path), strtolower($suffix))) {
                return substr($path, 0, -strlen($suffix));
            }

            return $path;
        };

        /** Last segment carries file extension representing format */
        $extractedPublicId = $joined;
        $extractedPublicId = $stripExtFromLast($extractedPublicId, $format);

        if ($extractedPublicId !== $publicId) {
            throw new InvalidArgumentException('public_id does not match secure_url.');
        }
    }
}
