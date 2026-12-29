<?php

namespace App\Modules\Audit\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Auth\Services\RbacService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function __construct(private readonly RbacService $rbac)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $canDomain = $user->hasPermission('view_domain_audit');
        $canSystem = $user->hasPermission('view_system_audit');
        abort_unless($canDomain || $canSystem, 403);

        $query = AuditLog::with('actor')->latest('id');
        $assignment = $this->rbac->activeAssignment($user);

        if ($canSystem && ! $canDomain) {
            $query->where(function ($q) {
                $q->where('action', 'like', 'auth.%')
                    ->orWhere('action', 'like', 'user.%')
                    ->orWhere('action', 'like', 'settings.%');
            });
        } elseif ($assignment && $assignment->scope_level !== 'national' && $assignment->municipality_id) {
            $query->where('scope_municipality_id', $assignment->municipality_id);
        }

        return view('audit.index', [
            'logs' => $query->paginate(25),
        ]);
    }
}
