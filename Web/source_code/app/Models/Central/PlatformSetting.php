<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

/**
 * Operator-editable platform policy, held centrally.
 *
 * DELIBERATELY NOT CACHED.
 *
 * The obvious optimisation - Cache::remember() - is wrong here and was tried.
 * Cache keys are prefixed per tenant (App\Tenancy\PrefixCacheTenancyBootstrapper),
 * and this value is read from INSIDE tenant context by the access-enforcement
 * middleware but written from CENTRAL context by the console. The read and the
 * write therefore touch different keys: every workspace got its own private
 * copy of a platform-wide policy, and changing it in the console cleared a key
 * nobody was reading. Turning enforcement off had no effect at all.
 *
 * The cost of correctness is one indexed lookup on a table holding a handful of
 * rows, on a request that already queries the central connection for the
 * tenant's status. That is a fair trade for a switch whose whole purpose is to
 * take effect immediately.
 */
class PlatformSetting extends CentralModel
{
    /**
     * How access is withdrawn from a workspace whose subscription has lapsed.
     */
    public const KEY_ENFORCEMENT = 'billing.enforcement';

    /** Everything blocked - reads too, admin included, web and app. */
    public const ENFORCE_FULL = 'full';

    /** Writes blocked, reads and exports still work. */
    public const ENFORCE_WRITES = 'writes';

    /** Nothing enforced. A lapsed workspace keeps working. */
    public const ENFORCE_OFF = 'off';

    public const ENFORCEMENT_MODES = [
        self::ENFORCE_FULL,
        self::ENFORCE_WRITES,
        self::ENFORCE_OFF,
    ];

    /**
     * Whether the server REFUSES a check-in that carries no selfie, for an
     * employee whose attendance method requires one.
     *
     * Off by default, and that default is deliberate rather than timid.
     *
     * Until now the mobile API never told the app a selfie was needed, so every
     * installed build checks in without one. Switching enforcement on before
     * those devices have the updated app would lock real employees out of
     * clocking in - the feature would go from "not working" to "nobody can work",
     * which is a worse failure.
     *
     * The intended sequence is: ship the API flag, distribute the new app,
     * confirm selfies are arriving, then turn this on. Once on, a client that
     * simply omits the image is refused, which is the point - a selfie
     * requirement that can be skipped by not sending the field proves nothing
     * about who actually clocked in.
     *
     * The WEB check-in is unaffected either way: it has always shown the selfie
     * modal, and this only governs whether the absence of an image is refused.
     */
    public const KEY_REQUIRE_SELFIE = 'attendance.require_selfie';

    public static function requiresSelfie(): bool
    {
        return (bool) self::get(self::KEY_REQUIRE_SELFIE, false);
    }

    protected $fillable = ['key', 'value', 'updated_by'];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'updated_by');
    }

    /**
     * A setting's value, or the default.
     *
     * Never throws. This is read on the request path of every tenant page, and
     * a central database hiccup must not take every workspace down with it - it
     * falls back to the default, which for enforcement is the safe direction
     * (keep customers working) rather than locking the fleet out.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            return static::where('key', $key)->value('value') ?? $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public static function set(string $key, mixed $value, ?int $operatorId = null): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'updated_by' => $operatorId],
        );
    }

    /**
     * The active enforcement mode.
     *
     * Defaults to FULL when unset, matching the policy the platform was built
     * for. An unrecognised stored value also resolves to FULL rather than
     * silently disabling enforcement - a typo in a settings row must not hand
     * out free access to every lapsed workspace.
     */
    public static function enforcement(): string
    {
        $mode = self::get(self::KEY_ENFORCEMENT, self::ENFORCE_FULL);

        return in_array($mode, self::ENFORCEMENT_MODES, true) ? $mode : self::ENFORCE_FULL;
    }
}
