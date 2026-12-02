<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->attributes->get('tenant_id');

        return Ticket::where('tenant_id', $tenantId)
            ->with(['creator:id,name', 'assignee:id,name'])
            ->latest()
            ->paginate(20);
    }

    public function show(Request $request, int $id)
    {
        return $this->tenantTicket($request, $id)
            ->load(['creator:id,name', 'assignee:id,name']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
        ]);

        $user = $request->attributes->get('auth_user');

        $ticket = Ticket::create([
            'tenant_id' => $user->tenant_id,
            'created_by' => $user->id,
            'subject' => $validated['subject'],
            'description' => $validated['description'] ?? null,
            'status' => 'open',
        ]);

        return response()->json($ticket, 201);
    }

    public function close(Request $request, int $id)
    {
        $ticket = $this->tenantTicket($request, $id);
        $ticket->update(['status' => 'closed']);

        return response()->json($ticket->fresh());
    }

    public function reassign(Request $request, int $id)
    {
        $tenantId = $request->attributes->get('tenant_id');

        $validated = $request->validate([
            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('tenant_id', $tenantId)
                    ->where('status', 'active'),
            ],
        ]);

        $ticket = $this->tenantTicket($request, $id);
        $ticket->update(['assigned_to' => $validated['assigned_to']]);

        return response()->json($ticket->fresh());
    }

    private function tenantTicket(Request $request, int $id): Ticket
    {
        $ticket = Ticket::where('tenant_id', $request->attributes->get('tenant_id'))
            ->find($id);

        abort_unless($ticket, 404, 'Ticket not found.');

        return $ticket;
    }
}
