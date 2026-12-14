<?php

namespace Modules\ApiVersion1\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\NotificationCategories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Which notification categories an employee wants pushed to their phone.
 *
 * Tenant-scoped by the route group, so the rows land in that workspace's own
 * database - the same reason device tokens do.
 *
 * Stored as an OPT-OUT: a row exists only for a category that has been switched
 * OFF. That way a new employee gets everything without any rows, and a category
 * added later does not arrive silently muted for existing staff.
 */
class NotificationPreferenceController extends Controller
{
    /**
     * Every category and whether it is on for this employee.
     *
     * Returns the full list rather than only the muted ones, so the app can
     * render its switches without duplicating the category vocabulary.
     */
    public function index()
    {
        try {
            $muted = DB::table('notification_preferences')
                ->where('user_id', Auth::id())
                ->pluck('category')
                ->all();

            $categories = [];

            foreach (NotificationCategories::names() as $name) {
                $categories[$name] = ! in_array($name, $muted, true);
            }

            return successResponse('Notification preferences', $categories);
        } catch (Throwable $e) {
            return catchHandler($e);
        }
    }

    /**
     * Turn a category on or off.
     */
    public function update(Request $request)
    {
        try {
            $data = $request->validate([
                'category' => ['required', 'string', 'in:'.implode(',', NotificationCategories::names())],
                'enabled' => ['required', 'boolean'],
            ]);

            if ($data['enabled']) {
                // Enabled is the absence of a row, not a row saying true.
                DB::table('notification_preferences')
                    ->where('user_id', Auth::id())
                    ->where('category', $data['category'])
                    ->delete();
            } else {
                DB::table('notification_preferences')->updateOrInsert(
                    ['user_id' => Auth::id(), 'category' => $data['category']],
                    ['updated_at' => now(), 'created_at' => now()]
                );
            }

            return successResponse('Notification preference saved.');
        } catch (Throwable $e) {
            return catchHandler($e);
        }
    }
}
