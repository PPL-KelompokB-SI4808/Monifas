<?php

namespace App\Enums;

enum EvidenceMediaType: string
{
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';

    /**
     * Get the human-readable label for the media type in Indonesian.
     */
    public function label(): string
    {
        return match ($this) {
            self::Image => 'Gambar',
            self::Video => 'Video',
            self::Audio => 'Audio',
        };
    }

    /**
     * Determine the media type enum from a MIME type string.
     */
    public static function fromMimeType(string $mimeType): ?self
    {
        $normalized = strtolower(trim($mimeType));

        if (str_starts_with($normalized, 'image/')) {
            return self::Image;
        }

        if (str_starts_with($normalized, 'video/')) {
            return self::Video;
        }

        if (str_starts_with($normalized, 'audio/')) {
            return self::Audio;
        }

        return null;
    }

    /**
     * Get all enum values as an array.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
