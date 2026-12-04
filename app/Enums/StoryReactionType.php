<?php

namespace App\Enums;

/** Developer 1: the quick reactions under a story. One per person per story. */
enum StoryReactionType: string
{
    case Recycle = 'recycle';
    case Love = 'love';
    case Clap = 'clap';
    case Fire = 'fire';

    public function emoji(): string
    {
        return match ($this) {
            self::Recycle => '♻️',
            self::Love => '💚',
            self::Clap => '👏',
            self::Fire => '🔥',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Recycle => 'Recycle',
            self::Love => 'Love it',
            self::Clap => 'Well done',
            self::Fire => 'Amazing',
        };
    }

    /** @return list<array{value:string,emoji:string,label:string}> */
    public static function options(): array
    {
        return array_map(fn (self $reaction) => ['value' => $reaction->value, 'emoji' => $reaction->emoji(), 'label' => $reaction->label()], self::cases());
    }
}
