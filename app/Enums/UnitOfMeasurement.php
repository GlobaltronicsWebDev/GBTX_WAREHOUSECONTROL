<?php

namespace App\Enums;

enum UnitOfMeasurement: string
{
    case PCS = 'PCS';
    case PC = 'PC';
    case EACH = 'EACH';
    case UNIT = 'UNIT';
    case BOX = 'BOX';
    case METER = 'METER';
    case CM = 'CM';
    case MILIMETER = 'MILIMETER';
    case INCH = 'INCH';
    case ROLL = 'ROLL';
    case ROLLS = 'ROLLS';
    case CASE = 'CASE';

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
