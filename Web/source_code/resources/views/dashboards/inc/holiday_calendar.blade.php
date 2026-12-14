<x-form.tyne-datepicker-inline name="dob" title="{{ _trans('common.Holiday Calendar') }}" class="border p-10 radius-8 fix-min-weight-buttons"
    data-date-format="dd-mm-yyyy" value="" :highlighted-dates="$holidays ?? []" :weekend-dates="$weekends ?? []" />
