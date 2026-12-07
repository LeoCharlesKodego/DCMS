<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\AccountAuditLogger;
use App\Services\AdministratorAccountGuard;
use App\Services\UserHistoryInspector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserAdministrationController extends Controller
{
    /** Role codes whose grants are scoped to one organizational unit. */
    private const UNIT_SCOPED_ROLES = ['PROCESS_OWNER', 'DIVISION_HEAD'];

    public function __construct(
        private readonly AccountAuditLogger $audit,
        private readonly AdministratorAccountGuard $guard,
        private readonly UserHistoryInspector $history,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requireAdministrator($request);

        return response()->json([
            'users' => User::with(['roleAssignments.role', 'roleAssignments.organizationalUnit'])->orderBy('name')->get()
                ->map(fn (User $user) => $this->userPayload($user)),
            'roles' => Role::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'organizational_units' => OrganizationalUnit::where('is_active', true)->orderBy('name')->get(['id', 'name', 'unit_type']),
            'effective_date' => Institution::localDate(),
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $this->requireAdministrator($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'username' => ($data['username'] ?? null) ? mb_strtolower(trim($data['username'])) : null,
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
            'is_system_admin' => false,
            'is_default_admin' => false,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        $this->audit->record($request->user(), $user, 'user_created', 'Account created with a temporary password.');

        return response()->json(['user' => $this->userPayload($user->load('roleAssignments.role'))], 201);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $this->requireAdministrator($request);
        abort_if($request->user()->is($user), 422, 'Use your account settings to manage your own account.');
        $this->guard->assertCanDeactivate($user);
        abort_if($user->is_system_admin, 422, 'System administrator accounts cannot be changed here.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username,'.$user->id],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'is_active' => ['required', 'boolean'],
        ]);

        if (! $data['is_active']) {
            $this->guard->assertAnotherActiveAdministratorExists($user);
        }

        $user->update([
            'name' => trim($data['name']),
            'username' => ($data['username'] ?? null) ? mb_strtolower(trim($data['username'])) : null,
            'email' => mb_strtolower(trim($data['email'])),
            'is_active' => $data['is_active'],
        ]);

        $this->audit->record(
            $request->user(),
            $user,
            $data['is_active'] ? 'user_updated' : 'user_deactivated',
            $data['is_active'] ? 'Account details changed.' : 'Account deactivated; sign-in blocked.',
        );

        return response()->json(['user' => $this->userPayload($user->fresh()->load(['roleAssignments.role', 'roleAssignments.organizationalUnit']))]);
    }

    public function storeAssignment(Request $request, User $user): JsonResponse
    {
        $this->requireAdministrator($request);
        $this->guard->assertWorkflowRoleAllowed($user);

        $data = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'organizational_unit_id' => ['nullable', 'integer', 'exists:organizational_units,id'],
            'work_scope' => ['required', 'string', 'max:255'],
            'valid_from' => ['required', 'date_format:Y-m-d'],
            'valid_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
        ]);
        $role = Role::whereKey($data['role_id'])->where('is_active', true)->first();
        abort_unless($role, 422, 'Choose an active role.');
        if (isset($data['organizational_unit_id'])) {
            abort_unless(OrganizationalUnit::whereKey($data['organizational_unit_id'])->where('is_active', true)->exists(), 422, 'Choose an active organizational unit.');
        }
        if (in_array($role->code, self::UNIT_SCOPED_ROLES, true) && empty($data['organizational_unit_id'])) {
            throw ValidationException::withMessages([
                'organizational_unit_id' => 'This role is scoped to one organizational unit. Choose the unit it applies to.',
            ]);
        }

        $assignment = $user->roleAssignments()->create($data);

        $this->audit->record(
            $request->user(),
            $user,
            'role_assigned',
            'Role assignment recorded: '.strtoupper($role->code).'.',
        );

        return response()->json(['assignment' => $assignment->load('role')], 201);
    }

    public function endAssignment(Request $request, UserRoleAssignment $assignment): JsonResponse
    {
        $this->requireAdministrator($request);
        $data = $request->validate(['valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:valid_from']]);
        $assignment->update($data);

        $this->audit->record(
            $request->user(),
            $assignment->user,
            'role_assignment_ended',
            'Role assignment ended on '.$data['valid_until'].'.',
        );

        return response()->json(['assignment' => $assignment->fresh()->load('role')]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->requireAdministrator($request);
        $this->guard->assertCanDelete($user);
        abort_if($request->user()->is($user), 422, 'You cannot delete your own account.');
        abort_if($user->is_system_admin, 422, 'Administrator accounts cannot be deleted here.');
        abort_if(
            $this->history->hasHistory($user),
            422,
            'This account has document, workflow or audit history and can only be deactivated.',
        );

        DB::transaction(function () use ($request, $user): void {
            // Written before the row disappears; the foreign key nulls the id and
            // the stored name and email keep the entry readable.
            $this->audit->record($request->user(), $user, 'user_deleted', 'Account had no document, workflow or audit history.');
            $user->delete();
        });

        return response()->json(['status' => 'ok']);
    }

    private function requireAdministrator(Request $request): void
    {
        abort_unless($request->user()?->is_system_admin, 403, 'System administrator access is required.');
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'is_system_admin' => $user->is_system_admin,
            'is_default_admin' => $user->is_default_admin,
            'must_change_password' => $user->must_change_password,
            'has_history' => $this->history->hasHistory($user),
            'role_assignments' => $user->roleAssignments->map(fn (UserRoleAssignment $assignment) => [
                'id' => $assignment->id,
                'role_id' => $assignment->role_id,
                'role_code' => $assignment->role->code,
                'role_name' => $assignment->role->name,
                'organizational_unit_id' => $assignment->organizational_unit_id,
                'organizational_unit_name' => $assignment->organizationalUnit?->name,
                'work_scope' => $assignment->work_scope,
                'valid_from' => $assignment->valid_from?->format('Y-m-d'),
                'valid_until' => $assignment->valid_until?->format('Y-m-d'),
            ]),
        ];
    }
}
