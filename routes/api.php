<?php

use Illuminate\Support\Facades\Route;
use Whilesmart\AgentActions\Http\Controllers\AgentActionBatchController;
use Whilesmart\AgentActions\Http\Controllers\AgentActionController;

Route::get('agent-actions', [AgentActionController::class, 'index']);
Route::post('agent-actions', [AgentActionController::class, 'store']);

// Batch routes are declared before the {action} routes so the literal "batches"
// segment is not swallowed by the {action} binding.
Route::get('agent-actions/batches/{batch}', [AgentActionBatchController::class, 'show']);
Route::post('agent-actions/batches/{batch}/confirm', [AgentActionBatchController::class, 'confirm']);
Route::post('agent-actions/batches/{batch}/reject', [AgentActionBatchController::class, 'reject']);

Route::get('agent-actions/{action}', [AgentActionController::class, 'show']);
Route::post('agent-actions/{action}/confirm', [AgentActionController::class, 'confirm']);
Route::post('agent-actions/{action}/reject', [AgentActionController::class, 'reject']);
