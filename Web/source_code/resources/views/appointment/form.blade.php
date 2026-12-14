<div class="row g-y-16">
    <div class="col-xl-12 col-lg-12 col-md-12">
        <div class="ot-card h-calc">

            <div class="border radius-8 p-4">
                <div class="row g-y-20">
                    <x-form.select name="appointment_with" label="Appointment With" :value="old('appointment_with', @$appointment->appointment_with)" :required="true"
                        column="col-lg-12">
                        <option value="" disabled>{{ _trans('common.Choose One') }}</option>
                        @php
                            $appointmentWithValue = old('appointment_with', @$appointment->appointment_with);
                        @endphp
                        @foreach (@$users as $user)
                            <option value="{{ $user->id }}"
                                {{ (string) $appointmentWithValue === (string) $user->id ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <div class="col-md-6">
                        <div class="check-box">
                            <div class="form-check">
                                <input class="form-check-input role-child rounded-pill" id="attendy" type="checkbox"
                                    name="add_attendee" value="1"
                                    {{ old('add_attendee', @$appointment->add_attendee) ? 'checked' : '' }}>
                                <label class="form-check-label cursor-pointer text-title fw-medium"
                                    for="attendy">{{ _trans('common.Add Attendee') }}</label>
                            </div>
                        </div>
                    </div>

                    <x-form.editor name="description" label="Description" :value="old('description', @$appointment->description)" />
                </div>
            </div>
        </div>
    </div>

    {{-- Individual Employee Selection Section --}}
    <div class="d-none" id="attendWrapper">
        <div class="ot-card mb-3">
            <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                <x-common.icons name="settings" class="text-success" size="20" stroke-width="1.5" />
                <span>{{ _trans('common.Attendee Member') }}</span>
            </h3>
            <div class="border radius-8 p-4">
                <div class="mb-3">
                    <label
                        class="form-label text-title text-14 fw-semibold mb-14 d-block">{{ _trans('common.Select Individual Employees') }}</label>
                    <select class="form-select select2" name="attendee_member_ids[]"
                        data-placeholder="Choose employees from any department" multiple id="attendee-employee-select">
                        <option value="" disabled></option>
                        @if (isset($users))
                            @foreach ($users as $user)
                                @php
                                    $selectedAttendees = collect(
                                        old(
                                            'attendee_member_ids',
                                            isset($appointment) && $appointment->attendee_member_ids
                                                ? json_decode($appointment->attendee_member_ids, true)
                                                : [],
                                        ),
                                    );
                                @endphp
                                <option value="{{ $user->id }}"
                                    {{ $selectedAttendees->contains($user->id) ? 'selected' : '' }}>
                                    {{ $user->name }} -
                                    {{ $user->designation->title ?? 'Employee' }}</option>
                            @endforeach
                        @endif
                    </select>
                    @error('attendee_member_ids')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
                <div class="table-responsive min-height-300 max-height-500 overflow-y-auto hide-scrolls">
                    <table class="table table-bordered" id="attendee-employees-table">
                        <thead class="thead">
                            <tr>
                                <th>
                                    <div class="d-flex align-items-center gap-16">
                                        {{ _trans('common.Employee List') }}
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="tbody" id="attendee-employees-tbody">
                            <tr>
                                <td colspan="1" class="text-center text-muted">
                                    {{ _trans('common.Select employees to see them here') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
