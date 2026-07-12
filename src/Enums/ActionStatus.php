<?php

namespace Whilesmart\AgentActions\Enums;

enum ActionStatus: string
{
    case Proposed = 'proposed';
    case Confirmed = 'confirmed';
    case Executed = 'executed';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Failed = 'failed';

    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
