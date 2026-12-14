<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\SuperAdmin;
use App\Models\Central\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The operator console's window onto the audit trail.
 *
 * READ ONLY, and that is the whole point. audit_logs is the tamper-evidence
 * record of what platform operators did to customer accounts - impersonations,
 * suspensions, plan changes, refunds. A trail that the people it describes can
 * edit, delete or bulk-purge from a web UI is not evidence of anything, so this
 * controller exposes index() and show() and nothing else. There is deliberately
 * no store/update/destroy, no "clear older than", and no export-and-truncate.
 * Retention, if it is ever needed, belongs in a scheduled command that is itself
 * reviewable, not behind a button next to the rows it would erase.
 *
 * For the same reason nothing here writes an audit entry: reading the log is not
 * a state change, and self-referential noise would only dilute the trail.
 *
 * Central connection only - AuditLog extends CentralModel, which pins it. This
 * screen renders operator activity, never tenant business data; the `before` and
 * `after` blobs hold whatever the recording call site chose to keep, which by
 * convention is central billing/account state.
 *
 * Times are UTC throughout, matching how they are stored and how config/app.php
 * runs the app. No per-operator timezone conversion: an audit timestamp is
 * usually being compared against a server log or a gateway record, and silently
 * shifting it to the reader's locale is how two people end up describing the
 * same incident with different clocks.
 */
class AuditLogController extends Controller
{
    private const PER_PAGE = 25;

    /**
     * Action suffixes that mean something went wrong or something was taken
     * away. Matched as suffixes rather than exact names so that both
     * `subscription.suspended` and `subscription.payment_failed` are caught
     * without this list having to track every action string in the codebase.
     */
    private const TONE_BAD = ['suspended', 'failed', 'deleted'];

    /** Action suffixes that mean money arrived or access was restored. */
    private const TONE_OK = ['payment_succeeded', 'reactivated', 'created'];

    public function index(Request $request): View
    {
        // Filter vocabularies are read from the log itself, so the dropdowns
        // only ever offer values that actually occur, and - because they also
        // back the validation rules below - an unrecognised filter value is a
        // validation error rather than a query.
        $actions = $this->actions();
        $tenantIds = $this->tenantIds();
        $operators = $this->operators();

        $filters = $request->validate([
            'action' => ['nullable', 'string', Rule::in($actions)],
            'tenant_id' => ['nullable', 'string', Rule::in($tenantIds)],

            // Rule::in over the ids we just fetched, not Rule::exists. `exists`
            // resolves against the DEFAULT connection, which under
            // database-per-tenant is whatever tenant is currently initialised -
            // it would look for super_admins in a customer's database.
            'super_admin_id' => ['nullable', 'integer', Rule::in($operators->keys()->all())],

            // date_format rather than plain `date`: the values are concatenated
            // into a day-boundary timestamp below, so the shape has to be exact.
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $logs = $this->filtered($filters)
            // withTrashed on the relation, not just on the picker above: a
            // belongsTo inherits the related model's global scopes, so a
            // soft-deleted operator would otherwise resolve to null and their
            // entries would render as if nobody had performed them.
            ->with(['superAdmin' => fn ($q) => $q->withTrashed()])
            // Ordered by id, not created_at: the column is second-resolution, so
            // several entries written inside one request would otherwise come
            // back in an arbitrary order and a cause/effect pair could read
            // backwards. Insertion order is the true order here.
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('central.admin.audit.index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => $actions,
            'operators' => $operators,
            'tenantIds' => $tenantIds,
            'tenantNames' => Tenant::whereIn('id', $tenantIds)->pluck('name', 'id'),
            'total' => AuditLog::count(),
            'last24h' => AuditLog::where('created_at', '>=', now()->subDay())->count(),
            'tone' => $this->tone(...),
        ]);
    }

    public function show(string $id): View
    {
        $log = AuditLog::with(['superAdmin' => fn ($q) => $q->withTrashed()])->findOrFail($id);

        return view('central.admin.audit.show', [
            'log' => $log,
            'before' => $this->pretty($log->before),
            'after' => $this->pretty($log->after),
            'changed' => $this->changedKeys($log->before, $log->after),

            // May be null: tenants are never hard-deleted, but an entry can
            // reference a workspace whose signup failed before the row landed.
            'tenant' => $log->tenant_id ? Tenant::find($log->tenant_id) : null,
            'tone' => $this->tone(...),
        ]);
    }

    /**
     * Apply the request filters. Every value is bound; nothing is interpolated.
     *
     * The date range is inclusive on both ends and expressed as a plain range
     * comparison against the raw column rather than whereDate(), so the
     * (tenant_id, action, created_at) index stays usable - whereDate() wraps the
     * column in a function and forces a scan.
     */
    private function filtered(array $filters): Builder
    {
        return AuditLog::query()
            ->when($filters['action'] ?? null, fn (Builder $q, $v) => $q->where('action', $v))
            ->when($filters['tenant_id'] ?? null, fn (Builder $q, $v) => $q->where('tenant_id', $v))
            ->when($filters['super_admin_id'] ?? null, fn (Builder $q, $v) => $q->where('super_admin_id', $v))
            ->when($filters['from'] ?? null, fn (Builder $q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($filters['to'] ?? null, fn (Builder $q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'));
    }

    /** Distinct action strings present in the log, for the filter dropdown. */
    private function actions(): array
    {
        return AuditLog::query()->select('action')->distinct()
            ->orderBy('action')->pluck('action')->all();
    }

    /** Distinct workspaces that appear in the log. */
    private function tenantIds(): array
    {
        return AuditLog::query()->whereNotNull('tenant_id')
            ->select('tenant_id')->distinct()
            ->orderBy('tenant_id')->pluck('tenant_id')->all();
    }

    /**
     * Operators, including removed ones.
     *
     * withTrashed() is required, not defensive: SuperAdmin soft-deletes, and a
     * departed operator's entries stay in the log forever. Filtering them out of
     * the picker would make exactly the history most worth reviewing - what the
     * person who was let go did before they left - unreachable.
     */
    private function operators(): Collection
    {
        // deleted_at is selected only so trashed() can answer in the view; the
        // picker labels removed accounts rather than hiding them.
        return SuperAdmin::withTrashed()->orderBy('name')
            ->get(['id', 'name', 'email', 'deleted_at'])->keyBy('id');
    }

    /**
     * Tag colour for an action, chosen by what the action implies.
     *
     * Failures are tested before impersonation on purpose: `impersonate.failed`
     * is a failure first and an impersonation second, and reading it as a mere
     * warning would understate a rejected attempt to enter a customer account.
     */
    private function tone(string $action): string
    {
        foreach (self::TONE_BAD as $suffix) {
            if (str_ends_with($action, $suffix)) {
                return 'bad';
            }
        }

        foreach (self::TONE_OK as $suffix) {
            if (str_ends_with($action, $suffix)) {
                return 'ok';
            }
        }

        // Entering a customer's workspace is never routine, even when it
        // succeeded and even when it was justified.
        if (str_starts_with($action, 'impersonate.')) {
            return 'warn';
        }

        return '';
    }

    /** Readable JSON for the before/after panes, or null when nothing was recorded. */
    private function pretty(?array $payload): ?string
    {
        if (empty($payload)) {
            return null;
        }

        return json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        ) ?: null;
    }

    /**
     * Keys whose value differs between the two snapshots.
     *
     * Compared with != rather than !==, so nested arrays match on value
     * regardless of key order - json_decode order is not meaningful and would
     * otherwise report every key as changed.
     */
    private function changedKeys(?array $before, ?array $after): array
    {
        $keys = array_unique(array_merge(
            array_keys($before ?? []),
            array_keys($after ?? [])
        ));

        return array_values(array_filter(
            $keys,
            fn ($key) => ($before[$key] ?? null) != ($after[$key] ?? null)
        ));
    }
}
