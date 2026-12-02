<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        return AuditLog::query()
            ->where('tenant_id', $request->attributes->get('tenant_id'))
            ->with(['actor:id,name', 'ticket:id,subject'])
            ->orderByDesc('id')
            ->paginate(20);
    }
}
