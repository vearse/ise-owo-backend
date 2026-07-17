<?php

declare(strict_types=1);

namespace App\Support\Identity;

final class NinGenderExtractor
{
    /**
     * @param  array<string, mixed>  $entity
     */
    public static function fromEntity(array $entity): ?string
    {
        foreach (['gender', 'sex', 'Gender', 'Sex'] as $key) {
            $value = $entity[$key] ?? null;
            if (! is_string($value)) {
                continue;
            }

            $normalized = self::normalize($value);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $response
     */
    public static function fromProviderResponse(?array $response): ?string
    {
        if ($response === null || $response === []) {
            return null;
        }

        foreach ([$response, $response['data'] ?? null, $response['entity'] ?? null, $response['nin_data'] ?? null] as $entity) {
            if (! is_array($entity)) {
                continue;
            }

            $gender = self::fromEntity($entity);
            if ($gender !== null) {
                return $gender;
            }
        }

        return null;
    }

    public static function normalize(string $value): ?string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        $lower = strtolower($trimmed);

        return match ($lower) {
            'm', 'male', 'man' => 'Male',
            'f', 'female', 'woman' => 'Female',
            default => ucfirst($lower),
        };
    }
}
