<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\User;
use App\Services\SetupStatus;
use App\Support\Username;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function csrfCookie(Request $request): JsonResponse
    {
        $request->session()->token();

        return response()->json(['status' => 'ok']);
    }

    public function login(Request $request, RateLimiter $limiter): JsonResponse
    {
        // "email" stays a temporary alias for older clients; the field is one
        // identifier that holds either a username or an email address (D-079).
        if (! $request->filled('login') && $request->filled('email')) {
            $request->merge(['login' => $request->input('email')]);
        }

        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $identifier = Username::normalize($credentials['login']);
        $key = $identifier.'|'.$request->ip();
        $ipKey = 'login-ip|'.$request->ip();

        if ($limiter->tooManyAttempts($key, 5) || $limiter->tooManyAttempts($ipKey, 20)) {
            $seconds = max($limiter->availableIn($key), $limiter->availableIn($ipKey));

            return response()->json([
                'message' => 'Too many sign-in attempts. Try again in '.$seconds.' seconds.',
            ], 429);
        }

        // The same generic failure covers an unknown account and a wrong password.
        if (! Auth::guard('web')->attempt([
            str_contains($identifier, '@') ? 'email' : 'username' => $identifier,
            'password' => $credentials['password'],
            'is_active' => true,
        ])) {
            $limiter->hit($key, 60);
            $limiter->hit($ipKey, 60);

            return response()->json(['message' => 'The username, email or password is incorrect.'], 422);
        }

        // Until first-time setup is complete only the system administrator may
        // sign in; everyone else is told plainly and gets no session (A3).
        $user = Auth::guard('web')->user();
        if (! $user?->is_system_admin && ! app(SetupStatus::class)->isComplete()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(['message' => 'System is not ready yet. Please contact IT.'], 403);
        }

        $limiter->clear($key);
        $request->session()->regenerate();

        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['status' => 'ok']);
    }

    public function updateAccount(Request $request): JsonResponse
    {
        $user = $request->user();
        $request->merge(['username' => Username::normalize($request->input('username'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            // The default administrator may keep its reserved name.
            'username' => Username::rules($user->id, (bool) $user->is_default_admin),
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
        ]);

        $user->forceFill([
            'name' => trim($data['name']),
            'username' => $data['username'],
            'email' => mb_strtolower(trim($data['email'])),
        ])->save();

        app(\App\Services\AccountAuditLogger::class)->record(
            $user,
            $user,
            'account_updated',
            'Account holder changed name, username or email.',
        );

        return response()->json(['user' => $this->userPayload($user->fresh())]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            // The replacement may not be the temporary password just used.
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(12)],
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        app(\App\Services\AccountAuditLogger::class)->record(
            $user,
            $user,
            'account_password_changed',
            'Credential replaced by the account holder.',
        );

        return response()->json(['user' => $this->userPayload($user->fresh())]);
    }

    public function resetUserPassword(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()->is_system_admin, 403, 'System administrator access is required.');
        abort_if($request->user()->is($user), 422, 'Use the change-password form to change your own password.');

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(12)],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $user, $data): void {
            $user->forceFill([
                'password' => $data['password'],
                'must_change_password' => true,
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('account_security_events')->insert([
                'actor_user_id' => $request->user()->id,
                'actor_name' => $request->user()->name,
                'second_authorized_person' => null,
                'target_user_id' => $user->id,
                'target_name' => $user->name,
                'target_email' => $user->email,
                'event_type' => 'administrator_password_reset',
                'reason' => $data['reason'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return response()->json(['status' => 'ok']);
    }

    private function userPayload(User $user): array
    {
        $today = Institution::localDate();
        $assignments = $user->roleAssignments()
            ->with(['role.permissions', 'organizationalUnit'])
            ->whereHas('role', fn ($query) => $query->where('is_active', true))
            ->whereDate('valid_from', '<=', $today)
            ->where(fn ($query) => $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', $today))
            ->get();

        $permissions = $assignments->flatMap(fn ($assignment) => $assignment->role->permissions->pluck('code'))->unique()->values();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'institution_name' => Institution::query()->whereKey(1)->value('name'),
            'is_system_admin' => $user->is_system_admin,
            'is_default_admin' => $user->is_default_admin,
            'must_change_password' => $user->must_change_password,
            'roles' => $assignments->map(fn ($assignment) => [
                'name' => $assignment->role->name,
                'code' => $assignment->role->code,
                'work_scope' => $assignment->work_scope,
                'organizational_unit' => $assignment->organizationalUnit?->name,
            ])->values(),
            'permissions' => $permissions,
            'has_distributions' => \App\Models\DistributionRecipient::query()->where('user_id', $user->id)->exists(),
        ];
    }
}
