<?php

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;

class TestResource extends Model
{
    protected $table = 'test_resources';

    protected $guarded = ['id'];
}
