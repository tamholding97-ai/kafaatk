<?php

namespace App\Enums;

final class AttendanceStatus
{
    const ON_TIME = 'on_time';

    const EARLY = 'early';

    const LATE = 'late';

    const ABSENT = 'absent';

    const LEFT_TIMELY = 'left_timely';

    const LEFT_EARLY = 'left_early';

    const LEFT_LATER = 'left_later';
}
