<?php

namespace App\Enums;

enum OrderSource: string
{
    case Jastip = 'jastip';
    case OnSpot = 'on_spot';

    public function label(): string
    {
        return match ($this) {
            self::Jastip => 'Jastip',
            self::OnSpot => 'On the Spot',
        };
    }
}
