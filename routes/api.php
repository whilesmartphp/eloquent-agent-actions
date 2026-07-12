<?php

use Illuminate\Support\Facades\Route;
use Whilesmart\AgentActions\Http\Controllers\AgentActionController;

Route::get('agent-actions', [AgentActionController::class, 'index']);
Route::post('agent-actions', [AgentActionController::class, 'store']);
Route::get('agent-actions/{action}', [AgentActionController::class, 'show']);
Route::post('agent-actions/{action}/confirm', [AgentActionController::class, 'confirm']);
Route::post('agent-actions/{action}/reject', [AgentActionController::class, 'reject']);
