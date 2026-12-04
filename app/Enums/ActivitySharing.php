<?php

namespace App\Enums;

/**
 * Developer 1: whether a person's activity (a confirmed pickup, a recycling
 * run, a new product) appears in the Community feed. Nothing is shown
 * without consent: the default asks each time.
 */
enum ActivitySharing: string
{
    case Ask = 'ask';
    case Automatic = 'automatic';
    case Never = 'never';

    public const DEFAULT = self::Ask;

    public function label(): string
    {
        return match ($this) {
            self::Ask => 'Ask me each time',
            self::Automatic => 'Post my activity automatically',
            self::Never => 'Never show my activity',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Ask => 'New pickups, recycling runs and products wait for you to tap Share or Keep private on the Community page.',
            self::Automatic => 'They appear in the Community feed straight away. You can still take any of them back.',
            self::Never => 'Nothing you do is shown in the feed, including things you shared before. Your own posts and stories still show.',
        };
    }

    /** @return list<array{value:string,label:string,description:string}> */
    public static function options(): array
    {
        return array_map(fn (self $sharing) => ['value' => $sharing->value, 'label' => $sharing->label(), 'description' => $sharing->description()], self::cases());
    }
}
