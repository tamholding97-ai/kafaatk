@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="ot-card mb-20">
        <div class="card-title d-flex align-items-center justify-content-between gap-10 mb-0 flex-wrap">
            <a href="{{ route('appointment.index') }}" class="line-height-1 d-flex align-items-center gap-10">
                <span class="action-icon rounded-circle" variant="secondary" size="icon">
                    <x-common.icons name="arrow-left" class="text-white" size="18" stroke-width="1.5" />
                </span>
                <div class="card-title d-flex align-items-center gap-10 mb-0">
                    {{ _trans('common.Appointment Details') }}
                </div>
            </a>
            <div class="d-flex align-items-center gap-8 flex-wrap justify-content-center justify-content-md-end">
                @if ($appointment->status == 'pending')
                    <a href="{{ route('appointment.edit', $appointment->id) }}"
                        class="btn-primary-outline d-flex align-items-center gap-8">
                        <x-common.icons name="edit" size="16" stroke-width="1.5" />
                        <span>{{ _trans('common.Edit') }}</span>
                    </a>
                @endif

                @if ($appointment->status == 'pending')
                    <form action="{{ route('appointment.status', $appointment->id) }}" method="post" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="approved">
                        <button type="submit" class="btn-primary-outline d-flex align-items-center gap-8">
                            <svg width="14" height="10" viewBox="0 0 14 10" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path d="M1 5L4.99529 9L13 1" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" stroke-width="1.5" />
                            </svg>
                            <span>{{ _trans('common.Approved') }}</span>
                        </button>
                    </form>

                    <form action="{{ route('appointment.status', $appointment->id) }}" method="post" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="completed">
                        <button type="submit" class="btn-primary-outline d-flex align-items-center gap-8">
                            <svg width="14" height="10" viewBox="0 0 14 10" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path d="M1 5L4.99529 9L13 1" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" stroke-width="1.5" />
                            </svg>
                            <span>{{ _trans('common.Completed') }}</span>
                        </button>
                    </form>

                    <form action="{{ route('appointment.status', $appointment->id) }}" method="post" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="rejected">
                        <button type="submit" class="btn-cancel-soft d-flex align-items-center gap-8">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16"
                                fill="none">
                                <path d="M12 4.00009L4 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M4 4.00009L12 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span>{{ _trans('common.Rejected') }}</span>
                        </button>
                    </form>

                    <form action="{{ route('appointment.status', $appointment->id) }}" method="post" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="btn-cancel-soft d-flex align-items-center gap-8">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16"
                                fill="none">
                                <path d="M12 4.00009L4 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M4 4.00009L12 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span>{{ _trans('common.Cancel') }}</span>
                        </button>
                    </form>
                @endif
                @if ($appointment->status == 'approved')
                    <form action="{{ route('appointment.status', $appointment->id) }}" method="post" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="completed">
                        <button type="submit" class="btn-primary-outline d-flex align-items-center gap-8">
                            <svg width="14" height="10" viewBox="0 0 14 10" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path d="M1 5L4.99529 9L13 1" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" stroke-width="1.5" />
                            </svg>
                            <span>{{ _trans('common.Completed') }}</span>
                        </button>
                    </form>

                    <form action="{{ route('appointment.status', $appointment->id) }}" method="post" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="rejected">
                        <button type="submit" class="btn-cancel-soft d-flex align-items-center gap-8">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16"
                                fill="none">
                                <path d="M12 4.00009L4 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M4 4.00009L12 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span>{{ _trans('common.Rejected') }}</span>
                        </button>
                    </form>

                    <form action="{{ route('appointment.status', $appointment->id) }}" method="post" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="btn-cancel-soft d-flex align-items-center gap-8">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16"
                                fill="none">
                                <path d="M12 4.00009L4 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M4 4.00009L12 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span>{{ _trans('common.Cancel') }}</span>
                        </button>
                    </form>
                @elseif ($appointment->status == 'cancelled')
                    <form action="{{ route('appointment.status', $appointment->id) }}" method="post" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="rejected">
                        <button type="submit" class="btn-cancel-soft d-flex align-items-center gap-8">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16"
                                fill="none">
                                <path d="M12 4.00009L4 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M4 4.00009L12 12.0001" stroke="currentColor" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span>{{ _trans('common.Rejected') }}</span>
                        </button>
                    </form>
                @endif
                <button data-bs-toggle="offcanvas" data-bs-target="#canvas_name" type="submit"
                    class="btn-primary-fill d-flex align-items-center gap-8">
                    <x-common.icons name="plus" size="16" stroke-width="1.5" />
                    <span>Create Note</span>
                </button>

            </div>
        </div>
    </div>

    <div class="mb-20 ot-card">
        <div class="row g-4">
            <div class="col-lg-6 col-md-12 col-sm-12">
                <h4 class="text-20 fw-semibold text-title d-block mb-20">{{ $appointment->title }}</h4>
                <div class="border radius-8 p-4">
                    <div class="row g-3 mt-0">
                        <div class="col-lg-6 col-md-6 col-sm-12">
                            <div class="widget-card d-flex align-items-start gap-14">
                                <div class="icon">
                                    <x-common.icons name="calendar" class="text-subtitle" size="24"
                                        stroke-width="1.5" />
                                </div>
                                <div class="content">
                                    <h4 class="text-14 fw-normal text-subtitle text-capitalize lh-1 mb-6">
                                        {{ _trans('common.Date') }}</h4>
                                    <span
                                        class="text-14 fw-semibold text-title lh-1">{{ $appointment->date ? formatDate($appointment->date) : '-' }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-6 col-sm-12">
                            <div class="widget-card d-flex align-items-start gap-14">
                                <div class="icon">
                                    <x-common.icons name="time" class="text-subtitle" size="24"
                                        stroke-width="1.5" />
                                </div>
                                <div class="content">
                                    <h4 class="text-14 fw-normal text-subtitle text-capitalize lh-1 mb-6">
                                        {{ _trans('common.Start Time') }}</h4>
                                    <span
                                        class="text-14 fw-semibold text-title lh-1">{{ $appointment->start_time ? date('h:i A', strtotime($appointment->start_time)) : '-' }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="widget-card">
                                <h4 class="text-14 fw-semibold text-capitalize lh-1 mb-10">
                                    {{ _trans('common.Location / Link') }}</h4>
                                <span class="text-14 fw-normal text-subtitle lh-1">{{ $appointment->location }}</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="widget-card">
                                <h4 class="text-14 fw-semibold text-capitalize lh-1 mb-10">
                                    {{ _trans('common.Status') }}</h4>

                                <x-common.badge :status="$appointment->status" class="text-success" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 col-md-12 col-sm-12">
                <div class="description-wrapper">
                    <h4 class="text-20 fw-semibold text-title d-block mb-20">{{ _trans('common.Description') }}</h4>
                    <div class="border radius-8 p-4 w-full h-full">
                        <p class="text-14 fw-normal text-subtitle mb-0">{!! $appointment->description !!}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ot-card mb-20">
        <div class="row g-4">
            <div class="col-md-6">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    <x-common.icons name="users" class="text-success" size="20" stroke-width="1.5" />
                    <span>{{ _trans('common.Participants') }}</span>
                </h3>
                <div class="border radius-8 p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-10">
                                <div class="avatar avatar-md rounded-circle overflow-hidden flex-shrink-0">
                                    <img src="{{ getFilePath($appointment->appointmentWith->image) }}" alt="user"
                                        class="img-fluid">
                                </div>
                                <div>
                                    <div class="text-14 fw-semibold text-title">{{ _trans('common.Appointment With') }}:
                                        {{ $appointment->appointmentWith->name }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="text-14 fw-semibold text-title mb-8">{{ _trans('common.Attendees') }}</div>
                            @if ($attendees->count())
                                <div class="d-flex flex-wrap gap-10">
                                    @foreach ($attendees as $att)
                                        <div class="d-flex align-items-center gap-8 border radius-8 px-10 py-6">
                                            <div class="avatar avatar-sm rounded-circle overflow-hidden flex-shrink-0">
                                                <img src="{{ getFilePath($att->image) }}" alt="attendee"
                                                    class="img-fluid">
                                            </div>
                                            <span class="text-14 fw-normal text-title">{{ $att->name }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-14 text-muted">{{ _trans('common.No attendees added') }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    <x-common.icons name="notes3" class="text-success" size="20" stroke-width="1.5" />
                    <span>{{ _trans('common.Note Lists') }}</span>
                </h3>
                <div class="border radius-8 p-4">
                    <div class="row g-3">
                        @forelse ($notes as $note)
                            <div class="col-12">
                                <div class="border radius-8 p-12 d-flex gap-12 align-items-start justify-content-between">
                                    <div class="d-flex gap-10 align-items-start">
                                        <div class="avatar avatar-md rounded-circle overflow-hidden flex-shrink-0">
                                            <img src="{{ getFilePath($note->user->image) }}" alt="user"
                                                class="img-fluid">
                                        </div>
                                        <div>
                                            <div class="d-flex align-items-center gap-8 mb-6">
                                                <span
                                                    class="text-14 fw-semibold text-title">{{ $note->user->name }}</span>
                                                <span class="text-12 text-subtitle">•
                                                    {{ optional($note->created_at)->diffForHumans() }}</span>
                                            </div>
                                            <div class="text-14 fw-normal text-title">
                                                {!! $note->description !!}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="dropdown">
                                        <a href="javascript:void(0)"
                                            onclick="__globalDelete(`{{ route('appointment.notes.destroy', ['appointment' => $appointment->id, 'note' => $note->id]) }}`)"
                                            class="dropdown-item">
                                            <x-common.icons name="trash" class="text-title" size="16"
                                                stroke-width="1.5" />
                                            {{ _trans('common.Delete') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="text-14 text-muted">{{ _trans('common.No notes yet') }}</div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('appointment.update', $appointment->id) }}" method="post" class="ot-card mb-20">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <div class="col-lg-12">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    <x-common.icons name="settings" class="text-success" size="20" stroke-width="1.5" />
                    <span>{{ _trans('common.Schedule Meeting') }}</span>
                </h3>
                <div class="border radius-8 p-4">
                    <div class="row g-3">
                        <x-form.tyne-datepicker type="date" column="col-md-6" name="date" label="Date"
                            placeholder="Select Date" :value="old('date', $appointment->date)" :required="true" />

                        <x-form.input type="time" column="col-md-6" label="Start Time" name="start_time"
                            :value="old('start_time', $appointment->start_time)" :required="true"></x-form.input>
                    </div>
                    <div class="row">
                        <div class="ot-card col-lg-12">
                            <div class="row">
                                {{-- Physical Meeting --}}
                                <div class="col-lg-6">
                                    <div class="check-box mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input role-child rounded-pill" type="checkbox"
                                                name="enable_physical" value="1" id="enable_physical"
                                                {{ old('enable_physical') ? 'checked' : '' }}>
                                            <label class="form-check-label cursor-pointer text-title fw-medium text-18"
                                                for="enable_physical">
                                                <i class="bi bi-check2-square text-info"></i>
                                                Physical
                                            </label>
                                        </div>
                                    </div>
                                    <div class="border radius-8 p-4 physical-section visibility-style"
                                        id="physical-section">
                                        {{-- Radio Options --}}
                                        <div class="d-flex flex-column gap-6">
                                            <div class="radio-wrap">
                                                <input type="radio" id="in_office" name="meeting_location_type"
                                                    value="in_office"
                                                    {{ old('meeting_location_type', 'in_office') === 'in_office' ? 'checked' : '' }}>
                                                <label for="in_office" class="text-title text-14 fw-medium">In
                                                    Office</label>
                                            </div>
                                            {{-- Floor and Room Number --}}
                                            <div class="row g-y-20 mb-3">
                                                <x-form.input column="col-lg-6" label="Floor" name="floor"
                                                    placeholder="7th" value="{{ old('floor', '7th') }}" />
                                                @error('floor')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                                <x-form.input column="col-lg-6" label="Room Number" name="room_number"
                                                    placeholder="101" value="{{ old('room_number', '101') }}" />
                                                @error('room_number')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            {{--  out site office --}}
                                            <div class="radio-wrap">
                                                <input type="radio" id="out_site" name="meeting_location_type"
                                                    value="out_site"
                                                    {{ old('meeting_location_type') === 'out_site' ? 'checked' : '' }}>
                                                <label for="out_site" class="text-title text-14 fw-medium">Out Site
                                                    Office</label>
                                            </div>
                                            <div class="Outside-Office">
                                                {{-- Address --}}
                                                <div class="row g-y-20 mb-3">
                                                    <div class="col-lg-6">
                                                        <x-form.input column="col-lg-12" label="Address" name="address"
                                                            placeholder="Dhaka, Bangladesh"
                                                            value="{{ old('address', 'Dhaka, Bangladesh') }}" />
                                                        @error('address')
                                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                    <div class="col-lg-6">
                                                        <x-form.input column="col-lg-12" label="Google Map"
                                                            name="google_map" placeholder="Name"
                                                            value="{{ old('google_map') }}" />
                                                        @error('google_map')
                                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                    <div class="col-xl-12">
                                                        <div class="map-preview">
                                                            <div style="width: 100%"><iframe width="100%"
                                                                    height="200" frameborder="0" scrolling="no"
                                                                    marginheight="0" marginwidth="0"
                                                                    src="https://maps.google.com/maps?width=100%25&amp;height=200&amp;hl=en&amp;q=dhaka+(Software)&amp;t=p&amp;z=11&amp;ie=UTF8&amp;iwloc=B&amp;output=embed"><a
                                                                        href="https://www.mapsdirections.info/fr/calculer-la-population-sur-une-carte">Calculateur
                                                                        de carte de population</a></iframe></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                                {{-- Virtual Meeting --}}
                                <div class="col-lg-6">
                                    {{-- new check box replace this --}}
                                    <div class="check-box mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input role-child rounded-pill" type="checkbox"
                                                name="enable_virtual" value="1" id="enable_virtual"
                                                {{ old('enable_virtual') ? 'checked' : '' }}>
                                            <label class="form-check-label cursor-pointer text-title fw-medium text-18"
                                                for="enable_virtual">
                                                <i class="bi bi-check2-square text-info"></i>
                                                Virtual
                                            </label>
                                        </div>
                                    </div>


                                    <div class="border radius-8 p-4 virtual-section visibility-style"
                                        id="virtual-section">
                                        {{-- Select Meeting Way --}}
                                        <div class="mb-3">
                                            <label class="form-label text-16 fw-semibold mb-16">Select Meeting Way</label>
                                            <div class="d-flex gap-2 flex-wrap">
                                                <label for="zoom-meeting"
                                                    class="meeting-option border radius-4 p-16 flex-fill gap-14 d-flex align-items-center position-relative cursor-pointer"
                                                    data-option="zoom">
                                                    <div class="icon wh-32px flex-shrink-0">
                                                        <img class="img-fluid"
                                                            src="{{ asset('assets/images/meeting/zoom-meet.png') }}"
                                                            alt="Zoom Meeting" class="img-fluid">
                                                    </div>
                                                    <span class="text-14 fw-semibold text-title text-nowrap">Zoom
                                                        Meeting</span>
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                type="radio" name="meeting_platform" value="zoom"
                                                                id="zoom-meeting"
                                                                {{ old('meeting_platform') === 'zoom' ? 'checked' : '' }}>
                                                        </div>
                                                    </div>
                                                </label>
                                                <label for="google-meeting"
                                                    class="meeting-option border radius-4 p-16 flex-fill gap-14 d-flex align-items-center position-relative cursor-pointer"
                                                    data-option="google">
                                                    <div class="icon wh-32px flex-shrink-0">
                                                        <img class="img-fluid"
                                                            src="{{ asset('assets/images/meeting/google-meet.png') }}"
                                                            alt="Google Meet" class="img-fluid">
                                                    </div>
                                                    <span class="text-14 fw-semibold text-title text-nowrap">Google
                                                        Meet</span>
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                type="radio" name="meeting_platform" value="google"
                                                                id="google-meeting"
                                                                {{ old('meeting_platform') === 'google' ? 'checked' : '' }}>
                                                        </div>
                                                    </div>
                                                </label>
                                                <label for="external-meeting"
                                                    class="meeting-option border radius-4 p-16 flex-fill gap-14 d-flex align-items-center position-relative cursor-pointer"
                                                    data-option="external">
                                                    <div class="icon wh-32px flex-shrink-0">
                                                        <img class="img-fluid"
                                                            src="{{ asset('assets/images/meeting/link-icon.png') }}"
                                                            alt="External Meeting" class="img-fluid">
                                                    </div>
                                                    <span class="text-14 fw-semibold text-title text-nowrap">External
                                                        Meeting Link</span>
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                type="radio" name="meeting_platform" value="external"
                                                                id="external-meeting"
                                                                {{ old('meeting_platform') === 'external' ? 'checked' : '' }}>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>

                                        {{-- Meeting Link Input --}}
                                        <div class="col-lg-12 mb-3">
                                            <x-form.input column="col-lg-12" label="Meeting Link" name="link"
                                                placeholder="Select a meeting platform above"
                                                value="{{ old('link') }}" />
                                            @error('link')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn-primary-fill d-flex align-items-center gap-8">
                            {{ _trans('common.Save Changes') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Canvas --}}
    <div class="offcanvas offcanvas-end offcanvas_select2" tabindex="-1" id="canvas_name"
        aria-labelledby="offcanvasRightLabel">
        <div class="offcanvas-header">
            <h5 id="offcanvasRightLabel" class="mb-0">{{ _trans('common.Create Note') }}</h5>
            <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
                aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <form id="createAppointmentNoteForm" action="{{ route('appointment.notes.store', $appointment->id) }}"
                method="post" class="h-calc-50 d-flex flex-column justify-content-between">
                @csrf
                <div class="row g-y-20">
                    <x-form.editor name="description" label="Description" />
                    <x-form.button button-name="Create"></x-form.button>
                </div>
            </form>
        </div>
    </div>
@endsection
