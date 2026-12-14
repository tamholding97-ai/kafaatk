<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\SuperAdmin;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Operator accounts for this console - the `super_admins` table in the CENTRAL
 * database.
 *
 * Central by construction: SuperAdmin extends CentralModel, which pins the
 * `central` connection, so nothing on this screen can reach a tenant database.
 * No employee, attendance or payroll data is read or rendered here.
 *
 * The substance of this module is the two lockout rules. They are the only
 * thing between a mistaken click and a platform nobody can administer:
 *
 *  1. NOBODY REMOVES THEMSELVES. An operator cannot delete or deactivate their
 *     own account. EnsureSuperAdmin re-reads `is_active` on every request and
 *     drops the session, so self-deactivation ends the session that issued it,
 *     mid-flight, with no undo available to the person who did it.
 *
 *  2. THE LAST ACTIVE OWNER IS UNTOUCHABLE. Deleting, deactivating or demoting
 *     the only remaining active owner leaves the console with no owner at all.
 *     There is no self-service recovery from that: it takes shell access on the
 *     VPS and `php artisan super-admin:create` to get back in.
 *
 * Both are enforced here, against the state the account would END UP in, not by
 * hiding buttons. The views disable the controls as well, but that is a
 * courtesy to the operator, not the control.
 *
 * Passwords are assigned in plaintext and hashed exactly once by the model's
 * `password => 'hashed'` cast (see App\Models\Central\SuperAdmin). Hashing here
 * as well would store a hash of a hash and nobody could ever sign in with it.
 * No password, and no password hash, is rendered or written to the audit log.
 */
class OperatorController extends Controller
{
    /** The `role` column is an enum; these are the only values it accepts. */
    private const ROLES = ['owner', 'admin', 'support', 'billing'];

    /** Silence beyond this is worth flagging on the list. */
    private const DORMANT_DAYS = 90;

    public function index(Request $request): View
    {
        $role = trim((string) $request->query('role', ''));
        $status = trim((string) $request->query('status', ''));
        $term = trim((string) $request->query('q', ''));

        $operators = SuperAdmin::query()
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when(in_array($role, self::ROLES, true), fn ($query) => $query->where('role', $role))
            ->when(in_array($status, ['active', 'disabled'], true),
                fn ($query) => $query->where('is_active', $status === 'active'))
            // Disabled accounts sink to the bottom: the list is read for "who
            // can sign in right now" far more often than for history.
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('central.admin.operators.index', [
            'operators' => $operators,
            'lastSeen' => $this->lastSeen($operators->pluck('id')),
            'roles' => self::ROLES,
            'currentId' => (int) Auth::guard('super_admin')->id(),

            // The view needs the same fact the guard rules use, so it can grey
            // out the controls that the controller would refuse anyway.
            'activeOwners' => $this->activeOwnerCount(),

            'counts' => [
                'total' => SuperAdmin::count(),
                'active' => SuperAdmin::where('is_active', true)->count(),
                'disabled' => SuperAdmin::where('is_active', false)->count(),
            ],

            'dormantDays' => self::DORMANT_DAYS,
            'dormantBefore' => now()->subDays(self::DORMANT_DAYS),
        ]);
    }

    public function create(): View
    {
        return view('central.admin.operators.form', [
            'operator' => null,
            'roles' => self::ROLES,
            'action' => route('central.admin.operators.store'),
            'isSelf' => false,
            'isLastActiveOwner' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique(SuperAdmin::class, 'email')],
            'role' => ['required', Rule::in(self::ROLES)],

            /*
             * Longer than the tenant signup minimum on purpose. This credential
             * can read every tenant's billing state and mint impersonation
             * links; it is the single most valuable password on the platform.
             */
            'password' => ['required', 'confirmed', Password::defaults()->min(12)],
            'is_active' => ['nullable', 'boolean'],
        ], [
            // The unique index covers soft-deleted rows too, so this is the
            // likely cause when the address looks unused.
            'email.unique' => 'That email already belongs to an operator. Deleted accounts keep their address, so it may be one of those.',
        ]);

        $operator = SuperAdmin::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // hashed once by the model cast
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::record('operator.created', [
            'target_type' => SuperAdmin::class,
            'target_id' => (string) $operator->id,
            'after' => $this->snapshot($operator),
            'description' => "Operator account created for {$operator->email}",
        ]);

        return redirect()->route('central.admin.operators.index')
            ->with('status', "Operator {$operator->email} created.");
    }

    public function edit(string $operatorId): View
    {
        $operator = SuperAdmin::findOrFail($operatorId);

        return view('central.admin.operators.form', [
            'operator' => $operator,
            'roles' => self::ROLES,
            'action' => route('central.admin.operators.update', $operator->id),
            'isSelf' => $this->isSelf($operator),
            'isLastActiveOwner' => $this->isLastActiveOwner($operator),
        ]);
    }

    public function update(Request $request, string $operatorId): RedirectResponse
    {
        /*
         * A password field the operator never touched posts an empty string,
         * not null, and `nullable` only exempts null. Without this, renaming an
         * account would fail on the length rule for a password nobody meant to
         * change.
         */
        if ((string) $request->input('password') === '') {
            $request->merge(['password' => null, 'password_confirmation' => null]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email:rfc', 'max:255',
                Rule::unique(SuperAdmin::class, 'email')->ignore($operatorId),
            ],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['nullable', 'confirmed', Password::defaults()->min(12)],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'email.unique' => 'That email already belongs to an operator. Deleted accounts keep their address, so it may be one of those.',
        ]);

        $active = $request->boolean('is_active');

        return $this->transactionally(function () use ($operatorId, $data, $active) {
            $operator = $this->lockOperator($operatorId);
            $before = $this->snapshot($operator);

            /*
             * Checked against what the account WOULD become. An edit is just as
             * capable of locking the console as the delete button: unticking
             * "active", or moving the last owner to `support`, both end with
             * nobody who can administer the platform.
             */
            if (! $active && $this->isSelf($operator)) {
                return back()->withInput()
                    ->with('error', 'You cannot deactivate your own account. Ask another operator to do it, so the console is never left without a way in.');
            }

            if ((! $active || $data['role'] !== 'owner') && $this->isLastActiveOwner($operator)) {
                return back()->withInput()
                    ->with('error', "{$operator->name} is the last active owner. Removing owner access would leave the platform with nobody able to administer it - promote another operator to owner first.");
            }

            $operator->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'is_active' => $active,
            ]);

            // Blank means "leave it alone". Assigned in plaintext; the cast
            // hashes it.
            if (filled($data['password'] ?? null)) {
                $operator->password = $data['password'];
            }

            $operator->save();

            AuditLog::record('operator.updated', [
                'target_type' => SuperAdmin::class,
                'target_id' => (string) $operator->id,
                'before' => $before,

                // Records THAT the password changed, never the value or its
                // hash: the audit log is readable by every operator, and a hash
                // sitting in it is an offline cracking target.
                'after' => $this->snapshot($operator) + ['password_changed' => filled($data['password'] ?? null)],
                'description' => "Operator {$operator->email} updated",
            ]);

            return redirect()->route('central.admin.operators.index')
                ->with('status', "Operator {$operator->email} updated.");
        });
    }

    /**
     * Flip an account between active and disabled.
     *
     * Deactivation is the reversible half of removal and is what should be
     * reached for when someone leaves: EnsureSuperAdmin drops their session on
     * the very next request, and the account can be turned back on.
     */
    public function toggle(string $operatorId): RedirectResponse
    {
        return $this->transactionally(function () use ($operatorId) {
            $operator = $this->lockOperator($operatorId);
            $activating = ! $operator->is_active;

            if (! $activating && ($refusal = $this->lockoutRefusal($operator, 'deactivate'))) {
                return back()->with('error', $refusal);
            }

            $before = $this->snapshot($operator);
            $operator->forceFill(['is_active' => $activating])->save();

            AuditLog::record($activating ? 'operator.activated' : 'operator.deactivated', [
                'target_type' => SuperAdmin::class,
                'target_id' => (string) $operator->id,
                'before' => $before,
                'after' => $this->snapshot($operator),
                'description' => ($activating ? 'Activated' : 'Deactivated')." operator {$operator->email}",
            ]);

            return back()->with('status', $activating
                ? "{$operator->email} can sign in again."
                : "{$operator->email} is disabled. Any open session ends on their next request.");
        });
    }

    public function destroy(string $operatorId): RedirectResponse
    {
        return $this->transactionally(function () use ($operatorId) {
            $operator = $this->lockOperator($operatorId);

            if ($refusal = $this->lockoutRefusal($operator, 'delete')) {
                return back()->with('error', $refusal);
            }

            $before = $this->snapshot($operator);

            /*
             * Soft delete, and deliberately so. `audit_logs.super_admin_id`
             * references this row with ON DELETE SET NULL, so erasing it would
             * quietly anonymise every action the operator ever took - the trail
             * would survive but would no longer name anyone. Keeping the row
             * also keeps the email reserved, which is why it cannot be handed
             * to a new account (see the message on the unique rule above).
             */
            $operator->delete();

            AuditLog::record('operator.deleted', [
                'target_type' => SuperAdmin::class,
                'target_id' => (string) $operator->id,
                'before' => $before,
                'description' => "Operator {$operator->email} deleted",
            ]);

            return redirect()->route('central.admin.operators.index')
                ->with('status', "Operator {$operator->email} deleted. Their audit history is kept and their email stays reserved.");
        });
    }

    // ------------------------------------------------------------------
    // Lockout safety
    // ------------------------------------------------------------------

    /**
     * Why this operator must not be taken out of service, or null when it is
     * safe to proceed. `$verb` is the plain-language action, e.g. "delete".
     */
    private function lockoutRefusal(SuperAdmin $operator, string $verb): ?string
    {
        if ($this->isSelf($operator)) {
            return "You cannot {$verb} your own account. Ask another operator to do it, so the console is never left without a way in.";
        }

        if ($this->isLastActiveOwner($operator)) {
            return "{$operator->name} is the last active owner. Removing owner access would leave the platform with nobody able to administer it - promote another operator to owner first.";
        }

        return null;
    }

    private function isSelf(SuperAdmin $operator): bool
    {
        return (int) $operator->getKey() === (int) Auth::guard('super_admin')->id();
    }

    /**
     * True when disabling, demoting or deleting this operator would leave zero
     * active owners.
     *
     * The row lock matters: without it, two operators disabling the last two
     * owners at the same moment would each see the other still active, both
     * would be waved through, and the console would end up with no owner at
     * all. Callers run inside transactionally() so the lock is actually held.
     */
    private function isLastActiveOwner(SuperAdmin $operator): bool
    {
        if ($operator->role !== 'owner' || ! $operator->is_active) {
            return false;
        }

        return SuperAdmin::where('role', 'owner')
            ->where('is_active', true)
            ->whereKeyNot($operator->getKey())
            ->lockForUpdate()
            ->doesntExist();
    }

    private function activeOwnerCount(): int
    {
        return SuperAdmin::where('role', 'owner')->where('is_active', true)->count();
    }

    // ------------------------------------------------------------------
    // Plumbing
    // ------------------------------------------------------------------

    /** Run a state change on the central connection, holding its row locks. */
    private function transactionally(Closure $work): RedirectResponse
    {
        return DB::connection('central')->transaction($work);
    }

    private function lockOperator(string $operatorId): SuperAdmin
    {
        return SuperAdmin::whereKey($operatorId)->lockForUpdate()->firstOrFail();
    }

    /** Audit payload for an operator. Never carries the password or its hash. */
    private function snapshot(SuperAdmin $operator): array
    {
        return [
            'name' => $operator->name,
            'email' => $operator->email,
            'role' => $operator->role,
            'is_active' => (bool) $operator->is_active,
        ];
    }

    /**
     * Most recent sign-in per operator, keyed by id.
     *
     * `super_admins.last_login_at` is the column meant to hold this, but the
     * sign-in path records an audit entry and does not stamp it, so on a live
     * database the column is null for everyone and a dormant account looks
     * exactly like a busy one. The audit log is append-only and is the more
     * trustworthy source regardless, so it is used as the fallback and this
     * screen tells the truth today rather than whenever the column starts
     * being written.
     *
     * @return array<string, Carbon>
     */
    private function lastSeen(Collection $ids): array
    {
        if ($ids->isEmpty()) {
            return [];
        }

        return AuditLog::query()
            ->where('target_type', SuperAdmin::class)
            ->where('action', 'operator.login')
            // target_id is a varchar; comparing it against integers makes MySQL
            // coerce the column and skip the index.
            ->whereIn('target_id', $ids->map(fn ($id) => (string) $id)->all())
            ->groupBy('target_id')
            ->selectRaw('target_id, max(created_at) as seen_at')
            ->pluck('seen_at', 'target_id')
            ->map(fn ($seenAt) => Carbon::parse($seenAt))
            ->all();
    }
}
