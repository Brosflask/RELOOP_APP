<?php

namespace App\Enums;

/** Developer 1. The document a person uploads to get verified. */
enum IdDocumentType: string
{
    case GhanaCard = 'ghana_card';
    case BusinessRegistration = 'business_registration';
    case EpaPermit = 'epa_permit';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::GhanaCard => 'Ghana Card',
            self::BusinessRegistration => 'Business registration certificate',
            self::EpaPermit => 'EPA permit',
            self::Other => 'Other official ID',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $type) => ['value' => $type->value, 'label' => $type->label()], self::cases());
    }
}
