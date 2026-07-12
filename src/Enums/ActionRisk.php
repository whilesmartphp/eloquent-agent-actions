<?php

namespace Whilesmart\AgentActions\Enums;

enum ActionRisk: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public static function values(): array
    {
        return array_map(fn (self $r) => $r->value, self::cases());
    }
}
