<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Middleware\AuthenticateTenantToken;
use App\Http\Middleware\RequirePermission;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware([AuthenticateTenantToken::class])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/tickets', [TicketController::class, 'index'])
        ->middleware(RequirePermission::class . ':ticket.read');
    Route::get('/tickets/{id}', [TicketController::class, 'show'])
        ->middleware(RequirePermission::class . ':ticket.read');
    Route::post('/tickets', [TicketController::class, 'store'])
        ->middleware(RequirePermission::class . ':ticket.create');
    Route::patch('/tickets/{id}', [TicketController::class, 'update'])
        ->middleware(RequirePermission::class . ':ticket.update');
    Route::post('/tickets/{id}/close', [TicketController::class, 'close'])
        ->middleware(RequirePermission::class . ':ticket.close');
    Route::post('/tickets/{id}/reassign', [TicketController::class, 'reassign'])
        ->middleware(RequirePermission::class . ':ticket.reassign');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware(RequirePermission::class . ':audit.read');
});
