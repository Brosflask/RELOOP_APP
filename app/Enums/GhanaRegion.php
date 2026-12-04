<?php

namespace App\Enums;

/** Developer 1. Ghana's 16 administrative regions, for profiles and pickup areas. */
enum GhanaRegion: string
{
    case Ahafo = 'ahafo';
    case Ashanti = 'ashanti';
    case Bono = 'bono';
    case BonoEast = 'bono_east';
    case Central = 'central';
    case Eastern = 'eastern';
    case GreaterAccra = 'greater_accra';
    case NorthEast = 'north_east';
    case Northern = 'northern';
    case Oti = 'oti';
    case Savannah = 'savannah';
    case UpperEast = 'upper_east';
    case UpperWest = 'upper_west';
    case Volta = 'volta';
    case Western = 'western';
    case WesternNorth = 'western_north';

    public function label(): string
    {
        return match ($this) {
            self::BonoEast => 'Bono East',
            self::GreaterAccra => 'Greater Accra',
            self::NorthEast => 'North East',
            self::UpperEast => 'Upper East',
            self::UpperWest => 'Upper West',
            self::WesternNorth => 'Western North',
            default => ucfirst($this->value),
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $region) => ['value' => $region->value, 'label' => $region->label()], self::cases());
    }
}
