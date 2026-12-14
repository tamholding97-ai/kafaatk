<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Authorization callbacks for every broadcast channel.
|
| This file previously contained only the commented-out framework example -
| zero active callbacks - while NotificationEvent broadcast on a PUBLIC
| `Channel('user.'.$receiver_id)`. Public channels are not authorized at all,
| so anyone could open a browser console and run
|
|     Echo.channel('user.42').listen('.notification.created', console.log)
|
| to stream another user's notification titles, bodies and payloads live. With
| a single Pusher app shared across tenants and user ids restarting at 1 in
| every tenant database, `user.42` also collides across companies - so the same
| subscription leaked ACROSS tenants (docs/tenancy-audit.md §15).
|
| Two rules here:
|   1. Every channel is private and has an authorization callback.
|   2. Every channel name is tenant-scoped, because the Pusher app is shared.
|      Without the tenant segment, acme's user 42 and globex's user 42 are the
|      same channel.
|
*/

/**
 * Per-user notifications: tenant.{tenant}.user.{userId}
 *
 * Authorizes only when the tenant segment matches the CURRENTLY RESOLVED
 * tenant. The broadcasting auth endpoint runs under the `tenant` middleware
 * group (see bootstrap/app.php), so tenant() is the host-derived tenant - a
 * user cannot authorize a channel belonging to a tenant they are not on.
 */
Broadcast::channel('tenant.{tenant}.user.{userId}', function ($user, string $tenant, string $userId) {
    return tenant('id') === $tenant && (int) $user->id === (int) $userId;
});

/**
 * Per-department notifications: tenant.{tenant}.department.{departmentId}
 */
Broadcast::channel('tenant.{tenant}.department.{departmentId}', function ($user, string $tenant, string $departmentId) {
    return tenant('id') === $tenant && (int) $user->department_id === (int) $departmentId;
});

/**
 * Tenant-wide activity feed: tenant.{tenant}.activities
 *
 * Was a fleet-global public channel named `activities`, so every check-in in
 * any company was broadcast to every other company's dashboard.
 */
Broadcast::channel('tenant.{tenant}.activities', function ($user, string $tenant) {
    return tenant('id') === $tenant;
});
