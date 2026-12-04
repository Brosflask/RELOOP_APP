<?php

namespace App\Enums;

/** Developer 1: lettering for text stories (the "T" button cycles through them). */
enum StoryFont: string
{
    case Clean = 'clean';
    case Serif = 'serif';
    case Typewriter = 'typewriter';

    public function label(): string
    {
        return match ($this) {
            self::Clean => 'Clean',
            self::Serif => 'Serif',
            self::Typewriter => 'Typewriter',
        };
    }

    /** @return list<array{value:string,label:string}> */
    public static function options(): array
    {
        return array_map(fn (self $font) => ['value' => $font->value, 'label' => $font->label()], self::cases());
    }
}
