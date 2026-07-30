<?php

namespace App\Enums;

enum Level: string
{
    case FRESHMAN = 'Freshman';
    case SOPHOMORE = 'Sophomore';
    case JUNIOR = 'Junior';
    case SENIOR = 'Senior';
    case PROFESSOR = 'Professor';

    public static function fromPoints(float $points): self
    {
        return match (true) {
            $points >= 4001 => self::PROFESSOR,
            $points >= 1501 => self::SENIOR,
            $points >= 501 => self::JUNIOR,
            $points >= 101 => self::SOPHOMORE,
            default => self::FRESHMAN,
        };
    }
}
