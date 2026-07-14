<?php

namespace Tests\Support;

use Whilesmart\AgentActions\Models\AgentAction;

/**
 * Stands in for a host app's own action model, registered through
 * config('agent-actions.models.action').
 */
class CustomAgentAction extends AgentAction {}
