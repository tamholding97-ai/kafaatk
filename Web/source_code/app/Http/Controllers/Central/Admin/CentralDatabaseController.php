<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Read-only browser over the CENTRAL database, for platform operators.
 *
 * Purpose: one place to see every row the platform itself holds - tenants,
 * domains, plans, subscriptions, invoices, payments, webhook events, audit logs,
 * operators, queue and failed jobs - without shelling into MySQL.
 *
 * Three properties hold this together, and all three matter:
 *
 * 1. CENTRAL ONLY. Every query is issued on the `central` connection by name.
 *    This screen can never be pointed at a tenant database, so it cannot become
 *    a back door into customer payroll or attendance records. Operators who need
 *    tenant data use the audited impersonation flow instead, which leaves a
 *    trail in audit_logs.
 *
 * 2. READ ONLY. Only SELECT is issued. There is no filter expression, no ORDER
 *    BY passthrough and no raw SQL input of any kind, so there is nothing for a
 *    caller to inject into.
 *
 * 3. NO IDENTIFIER INTERPOLATION FROM USER INPUT. Table and column names cannot
 *    be bound as query parameters, so the requested table is resolved by exact
 *    match against the live table list read from information_schema. A name that
 *    is not already known is a 404, never a query.
 *
 * Secrets are masked on the way out - see SENSITIVE. The central database holds
 * operator password hashes and gateway payloads, and a browsable dump of those
 * on an admin page is exactly the kind of quiet credential leak this product
 * cannot afford.
 */
class CentralDatabaseController extends Controller
{
    private const PER_PAGE = 50;

    /** Value shown in place of anything credential-shaped. */
    private const MASK = '••••••••';

    /**
     * Column names whose values are never rendered.
     *
     * Matched case-insensitively as a substring, so `password`,
     * `password_hash`, `remember_token`, `api_secret` are all covered.
     */
    private const SENSITIVE = [
        'password', 'secret', 'token', 'api_key', 'apikey',
        'private_key', 'signature', 'credential',
    ];

    /** Longest value rendered inline before truncation. */
    private const MAX_CELL = 220;

    public function index(): View
    {
        $tables = collect($this->tables())
            ->map(fn (string $t) => [
                'name' => $t,
                'rows' => DB::connection('central')->table($t)->count(),
                'columns' => count($this->columns($t)),
            ])
            ->sortBy('name')
            ->values()
            ->all();

        return view('central.admin.database', [
            'tables' => $tables,
            'database' => DB::connection('central')->getDatabaseName(),
            'totalRows' => array_sum(array_column($tables, 'rows')),
        ]);
    }

    public function table(Request $request, string $table): View
    {
        // Exact match against the live table list. Anything not already known to
        // the central schema never reaches a query.
        abort_unless(in_array($table, $this->tables(), true), 404);

        $columns = $this->columns($table);
        $page = max(1, (int) $request->integer('page', 1));
        $total = DB::connection('central')->table($table)->count();

        $query = DB::connection('central')->table($table);

        // Newest-first when there is an obvious ordering column, so the useful
        // rows are on page 1. Chosen from the real column list, never from input.
        foreach (['created_at', 'id'] as $candidate) {
            if (in_array($candidate, $columns, true)) {
                $query->orderByDesc($candidate);
                break;
            }
        }

        $rows = $query
            ->forPage($page, self::PER_PAGE)
            ->get()
            ->map(fn ($row) => $this->present((array) $row))
            ->all();

        return view('central.admin.database-table', [
            'table' => $table,
            'columns' => $columns,
            'rows' => $rows,
            'page' => $page,
            'perPage' => self::PER_PAGE,
            'total' => $total,
            'lastPage' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }

    /**
     * Table names in the central database.
     *
     * Read from information_schema with the database name BOUND, rather than
     * via getSchemaBuilder()->getTables(). That is not a style preference: the
     * schema builder resolves the table list against whatever database the
     * underlying session is on, and after any tenancy()->run() block it
     * returned TENANT tables while the connection still reported
     * `kafaat_central`. The effect was that `users` - a table that exists in
     * every tenant database and in no central one - passed the whitelist below,
     * and the subsequent query blew up against central.
     *
     * Deriving both the list and the queries from the same explicitly named
     * database makes that class of mismatch impossible: if a name appears here
     * it is genuinely a central table.
     */
    private function tables(): array
    {
        $connection = DB::connection('central');

        $rows = $connection->select(
            'select table_name as name
               from information_schema.tables
              where table_schema = ?
                and table_type = ?
              order by table_name',
            [$connection->getDatabaseName(), 'BASE TABLE']
        );

        return array_values(array_filter(array_map(
            fn ($row) => ((array) $row)['name'] ?? null,
            $rows
        )));
    }

    /** Column names for a central table, in declaration order. */
    private function columns(string $table): array
    {
        $connection = DB::connection('central');

        $rows = $connection->select(
            'select column_name as name
               from information_schema.columns
              where table_schema = ?
                and table_name = ?
              order by ordinal_position',
            [$connection->getDatabaseName(), $table]
        );

        return array_values(array_filter(array_map(
            fn ($row) => ((array) $row)['name'] ?? null,
            $rows
        )));
    }

    /** Mask credential columns and truncate anything unreadably long. */
    private function present(array $row): array
    {
        foreach ($row as $column => $value) {
            if ($value !== null && $this->isSensitive($column)) {
                $row[$column] = self::MASK;

                continue;
            }

            if (is_string($value) && mb_strlen($value) > self::MAX_CELL) {
                $row[$column] = mb_substr($value, 0, self::MAX_CELL).'…';
            }
        }

        return $row;
    }

    private function isSensitive(string $column): bool
    {
        $column = strtolower($column);

        foreach (self::SENSITIVE as $needle) {
            if (str_contains($column, $needle)) {
                return true;
            }
        }

        return false;
    }
}
