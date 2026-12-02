<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        // TODO: Query your audit_logs table using this trusted tenant ID.
        // Never return audit records without a tenant_id filter.
        return response()->json([
            'message' => 'Connect this endpoint to a tenant-scoped audit log store.',
            'tenant_id' => $request->attributes->get('tenant_id'),
            'data' => [],
        ]);
    }
}
