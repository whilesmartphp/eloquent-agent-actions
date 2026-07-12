<?php

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;
use Whilesmart\AgentActions\Traits\HasAgentActions;

class TestOwner extends Model
{
    use HasAgentActions;

    protected $table = 'test_owners';

    protected $guarded = ['id'];
}
