<?php

namespace App\Enums;

enum AttachmentKind: string
{
    case Image = 'image';
    case Pdf = 'pdf';
    case Other = 'other';

    public static function fromFilename(string $filename): self
    {
        return match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg', 'png', 'gif', 'webp' => self::Image,
            'pdf' => self::Pdf,
            default => self::Other,
        };
    }
}