<?php

declare(strict_types=1);

namespace App\Support;

final class SemverCompare
{
    /**
     * Compare dotted semver segments (e.g. 1.2.10 vs 1.2.3).
     *
     * @return int negative when $left < $right, 0 when equal, positive when $left > $right
     */
    public static function compare(string $left, string $right): int
    {
        $leftParts = self::parts($left);
        $rightParts = self::parts($right);
        $length = max(count($leftParts), count($rightParts));

        for ($i = 0; $i < $length; $i++) {
            $leftPart = $leftParts[$i] ?? 0;
            $rightPart = $rightParts[$i] ?? 0;

            if ($leftPart < $rightPart) {
                return -1;
            }

            if ($leftPart > $rightPart) {
                return 1;
            }
        }

        return 0;
    }

    /**
     * @return list<int>
     */
    private static function parts(string $version): array
    {
        $trimmed = trim($version);
        if ($trimmed === '') {
            return [0];
        }

        $segments = explode('.', $trimmed);
        $parts = [];

        foreach ($segments as $segment) {
            $numeric = preg_replace('/[^0-9].*$/', '', $segment) ?? '';
            $parts[] = $numeric === '' ? 0 : (int) $numeric;
        }

        return $parts === [] ? [0] : $parts;
    }
}
