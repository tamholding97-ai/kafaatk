@extends('layouts.app')
@section('title', @$title)
@section('content')

    {{-- Card Summary --}}
    @include('leave.request.leave-count-section')
    {{-- / --}}

    <div class="ot-card">
        <div id="systemUserWarning" class="alert alert-warning mt-2 p-2 text-sm">
            ⚠️ {{ _trans('common.Your Manager : ') }}{{ auth()->user()?->manager?->name ?? 'Not Assigned' }}
        </div>

        <form method="POST" action="{{ route('leave.request.store') }}" class="" enctype="multipart/form-data"
            autocomplete="off">
            @csrf
            <input type="text" hidden value="{{ auth()->id() }}" name="user_id">
            <div class="">
                <div class="row g-y-16">

                    <x-form.select column="col-xxl-3 col-xl-6 col-md-6 col-sm-12" label="{{ _trans('common.Leave Type') }}"
                        name="leave_assign_id" :required="true" id="leave_assign_id">
                        @foreach ($leaveTypes as $leave)
                            <option value="{{ $leave['leave_assign_id'] }}" @selected(old('leave_assign_id') == $leave['leave_assign_id'])>
                                {{ $leave['type'] }} - {{ $leave['remaining_days'] . ' days remain' }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.select column="col-xxl-3 col-xl-6 col-md-6 col-sm-12" label="{{ _trans('common.Substitute') }}"
                        name="substitute_id" :required="false" id="substitute_id">
                        <option value="">{{ _trans('common.Select') }}</option>
                        @foreach ($assign as $user)
                            <option value="{{ $user->id }}" @selected(old('substitute_id') == $user->id)>
                                {{ $user->name }} - {{ $user->designation?->title }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.tyne-datepicker type="date" column="col-xxl-3 col-xl-6 col-md-6 col-sm-12" id="leave_from"
                        name="leave_from" label="{{ _trans('common.Form Date') }}" :value="old('leave_from')" :required="false" />

                    <x-form.tyne-datepicker type="date" column="col-xxl-3 col-xl-6 col-md-6 col-sm-12" id="leave_to"
                        name="leave_to" label="{{ _trans('common.To Date') }}" :value="old('leave_to')" :required="false" />

                    <x-form.file name="file" label="Attachment" id="3" value=""
                        column="col-md-12 col-sm-12"></x-form.file>
                    <x-form.editor name="reason" label="{{ _trans('common.Reason') }}" :value="old('reason')" :required="true"
                        column="col-md-12 col-sm-1" />
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <x-form.button></x-form.button>
            </div>
        </form>
    </div>
@endsection
