@if (hasPermission('leave_request_create') ||
        hasPermission('note_create') ||
        hasPermission('support_ticket_create') ||
        hasPermission('official_document_request_create') ||
        hasPermission('notice_create') ||
        hasPermission('manual_attendance_create') ||
        (isModuleActive('EmployeePerformance') && hasPermission('award_create')) ||
        hasPermission('user_create'))
    {{-- Create Buttons --}}
    <div class="header-control-item">
        <div class="item-content">
            <button class="bg-transparent position-relative p-0" type="button" id="quick-create" data-bs-toggle="dropdown"
                aria-expanded="false">
                <x-common.icons name="plus3" class="text-subtitle" size="22" stroke-width="1.5" />
            </button>

            <div class="create-menu dropdown-menu dropdown-menu-end max-w-230 topbar-dropdown-menu mt-10 top-20"
                aria-labelledby="quick-create">

                <h4
                    class="text-16 text-title mb-18 fw-semibold border-0 border-bottom pb-10 border-style-dashed pl-20 pr-20">
                    {{ _trans('common.Create') }}
                </h4>

                <ul class="max-height-300 overflow-auto hide-scrollbar">
                    {{-- Apply leave --}}
                    @if (hasPermission('leave_request_create'))
                        <li class="d-flex align-items-center gap-10">
                            <x-common.icons name="plus" class="text-title" size="18" stroke-width="1.5" />
                            <a class="text-decoration-none text-title"
                                href="{{ route('leave.request.create') }}">{{ _trans('common.Apply Leave') }}</a>
                        </li>
                    @endif


                    {{-- Create sticky-notes --}}
                    @if (hasPermission('note_create'))
                        <li class="d-flex align-items-center gap-10">
                            <x-common.icons name="plus" class="text-title" size="18" stroke-width="1.5" />
                            <a class="text-decoration-none text-title"
                                href="{{ route('sticky-note.index') }}">{{ _trans('common.Sticky Note Create') }}</a>
                        </li>
                    @endif

                    {{-- Support Ticket --}}
                    @if (hasPermission('support_ticket_create'))
                        <li class="d-flex align-items-center gap-10">
                            <x-common.icons name="plus" class="text-title" size="18" stroke-width="1.5" />
                            <a class="text-decoration-none text-title"
                                href="{{ route('supportTicket.index') }}">{{ _trans('common.Support Ticket') }}</a>
                        </li>
                    @endif

                    {{-- Create Notice --}}
                    @if (hasPermission('notice_create'))
                        <li class="d-flex align-items-center gap-10">
                            <x-common.icons name="plus" class="text-title" size="18" stroke-width="1.5" />
                            <a class="text-decoration-none text-title"
                                href="{{ route('notice.index') }}">{{ _trans('common.Notice Create') }}</a>
                        </li>
                    @endif
                    {{-- Manual Break --}}
                    @if (hasPermission('manual_attendance_create'))
                        <li class="d-flex align-items-center gap-10">
                            <i class="las la-plus"></i>
                            <a class="text-decoration-none text-title"
                                href="{{ route('attendance.manual.create') }}">{{ _trans('common.Manual Break') }}</a>
                        </li>
                    @endif

                    {{-- award --}}
                    @if (isModuleActive('EmployeePerformance') && hasPermission('award_create'))
                        <li class="d-flex align-items-center gap-10 ">
                            <i class="las la-plus"></i>
                            <a class="text-decoration-none text-title"
                                href="{{ route('award.create') }}">{{ _trans('common.Award Create') }}</a>
                        </li>
                    @endif

                    {{-- Employee --}}
                    @if (hasPermission('user_create'))
                        <li class="d-flex align-items-center gap-10">
                            <i class="las la-plus"></i>
                            <a class="text-decoration-none text-title"
                                href="{{ route('user.form') }}">{{ _trans('common.Employee Create') }}</a>
                        </li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
@endif
