<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Audit\Services\AuditService;
use App\Modules\Auth\Models\Permission;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\UserAssignment;
use App\Modules\Auth\Models\UserPermissionOverride;
use App\Modules\Auth\Policies\AccessPolicy;
use App\Modules\Regions\Models\Municipality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly AccessPolicy $policy,
        private readonly AuditService $audit,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($this->policy->manageAccounts($user), 403);

        return view('users.index', [
            'users' => User::with('activeAssignment.role')->orderBy('name')->paginate(20),
            'roles' => Role::orderBy('code')->get(),
            'municipalities' => Municipality::where('is_active', true)->orderBy('name_source')->get(),
            'permissions' => Permission::orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($this->policy->manageAccounts($actor), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', Password::min(10)->letters()->numbers()],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'scope_level' => ['required', 'string', 'in:national,municipality,posto,suco,aldeia'],
            'municipality_id' => ['nullable', 'integer', 'exists:municipalities,id'],
        ]);

        DB::transaction(function () use ($data, $actor): void {
            $newUser = User::create([
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'status' => 'active',
                'locale' => 'tet',
            ]);

            UserAssignment::create([
                'user_id' => $newUser->id,
                'role_id' => (int) $data['role_id'],
                'scope_level' => $data['scope_level'],
                'municipality_id' => $data['municipality_id'] ?? null,
                'is_active' => true,
                'assigned_by' => $actor->id,
            ]);

            $this->audit->log('user.provisioned', $actor, 'success', 'user', $newUser->id);
        });

        return back()->with('status', 'Officer account provisioned.');
    }

    public function toggleStatus(Request $request, User $target): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($this->policy->manageAccounts($actor, $target), 403);

        $newStatus = $target->isActive() ? 'inactive' : 'active';
        $target->forceFill(['status' => $newStatus])->save();

        $this->audit->log('user.status_changed', $actor, 'success', 'user', $target->id, null, [
            'new_status' => $newStatus,
        ]);

        return back()->with('status', "User status set to {$newStatus}.");
    }

    public function grantPermission(Request $request, User $target): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($this->policy->manageAccounts($actor, $target), 403);

        $data = $request->validate([
            'permission_id' => ['required', 'integer', 'exists:permissions,id'],
            'granted' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        UserPermissionOverride::updateOrCreate(
            ['user_id' => $target->id, 'permission_id' => (int) $data['permission_id']],
            [
                'granted' => (bool) $data['granted'],
                'granted_by' => $actor->id,
                'reason' => $data['reason'],
            ]
        );

        $this->audit->log('user.permission_override', $actor, 'success', 'user', $target->id, null, [
            'permission_id' => (int) $data['permission_id'],
            'granted' => (bool) $data['granted'],
        ]);

        return back()->with('status', 'Permission override saved.');
    }
}
