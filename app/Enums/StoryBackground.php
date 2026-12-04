<?php

namespace App\Enums;

/**
 * Developer 1: the card colours a person can choose for a text story, like
 * WhatsApp Status. Neutral and muted tones come first; brand green is one
 * optional choice, never the default. Each colour says whether light or
 * dark text reads best on it, so the viewer always has strong contrast.
 */
enum StoryBackground: string
{
    case Charcoal = 'charcoal';
    case Slate = 'slate';
    case Sand = 'sand';
    case Sage = 'sage';
    case Forest = 'forest';
    case Terracotta = 'terracotta';
    case Plum = 'plum';
    case Ocean = 'ocean';
    case Dusk = 'dusk';
    case Blush = 'blush';
    case Reloop = 'reloop';

    public const DEFAULT = self::Charcoal;

    public function label(): string
    {
        return match ($this) {
            self::Charcoal => 'Charcoal',
            self::Slate => 'Slate',
            self::Sand => 'Sand',
            self::Sage => 'Sage',
            self::Forest => 'Forest',
            self::Terracotta => 'Terracotta',
            self::Plum => 'Plum',
            self::Ocean => 'Ocean',
            self::Dusk => 'Dusk (gradient)',
            self::Blush => 'Blush (gradient)',
            self::Reloop => 'Reloop green',
        };
    }

    /** CSS background value for the whole story card. */
    public function css(): string
    {
        return match ($this) {
            self::Charcoal => '#181B1E',
            self::Slate => '#3B4754',
            self::Sand => '#EFE6D8',
            self::Sage => '#DCE6DC',
            self::Forest => '#1F3A2C',
            self::Terracotta => '#A9503A',
            self::Plum => '#563A5C',
            self::Ocean => '#1D4A6E',
            self::Dusk => 'linear-gradient(160deg, #23303D 0%, #4A3F5C 100%)',
            self::Blush => 'linear-gradient(160deg, #F4E3D7 0%, #E6DDEB 100%)',
            self::Reloop => '#15803D',
        };
    }

    /** "light" text on dark or rich colours, "dark" text on light or pastel ones. */
    public function ink(): string
    {
        return in_array($this, [self::Sand, self::Sage, self::Blush], true) ? 'dark' : 'light';
    }

    /** @return list<array{value:string,label:string,background:string,ink:string}> */
    public static function options(): array
    {
        return array_map(fn (self $background) => $background->present(), self::cases());
    }

    /** @return array{value:string,label:string,background:string,ink:string} */
    public function present(): array
    {
        return ['value' => $this->value, 'label' => $this->label(), 'background' => $this->css(), 'ink' => $this->ink()];
    }
}
