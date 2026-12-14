<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Client timestamp tolerances
    |--------------------------------------------------------------------------
    |
    | A check-in/out from the mobile or web client may carry `utc_date` +
    | `utc_time`, which LogAttendance::syncAttendance() writes to the
    | attendance row verbatim. That is only legitimate for a punch the server
    | could not witness at the time - i.e. one queued while the device was
    | offline - and it is the employee's own device that supplies it.
    |
    | Without a bound, an employee changes their device clock and clocks in at
    | any time they choose. On web this needs no tampering at all: NTP is
    | impossible in a browser (no UDP) and the Android uptime MethodChannel
    | does not exist, so TrustedTimeService falls back to the wall clock and
    | the app posts it in good faith.
    |
    | Outside these bounds the claimed time is discarded and the server clock
    | is used instead - the one value a client cannot influence.
    |
    */

    /*
     * How far in the PAST a claimed punch time may be.
     *
     * This is the age of the oldest punch the offline queue can still be
     * holding, so it must exceed the longest plausible offline stretch. The
     * client keeps up to 100 records and syncs on reconnect, so 24h is
     * generous for the normal case; raise it if you have staff working
     * genuinely disconnected for longer.
     */
    'max_client_backdate_minutes' => (int) env('ATTENDANCE_MAX_CLIENT_BACKDATE_MINUTES', 1440),

    /*
     * How far in the FUTURE a claimed punch time may be.
     *
     * Deliberately much tighter than the backdate window: a punch that has
     * already happened cannot be in the future, so anything beyond ordinary
     * clock skew between the device and the server is either a wrong clock or
     * a forgery. This is not symmetric with the backdate bound and should not
     * be made symmetric.
     */
    'max_client_future_minutes' => (int) env('ATTENDANCE_MAX_CLIENT_FUTURE_MINUTES', 5),

];
