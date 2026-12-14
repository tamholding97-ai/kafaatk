<form method="POST" action="{{ route('user.store.official_setup') }}" class="" enctype="multipart/form-data"
    autocomplete="off">
    @csrf

    {{-- Hidden input --}}
    <input type="hidden" name="user_id" value="{{ @$user->id }}">
    <input type="hidden" name="profile_percentage" class="profile_percentage">

    <div class="tab h-calc-100 {{ request('step') !== 'official-setup' ? 'd-none' : '' }}" id="officialSetup">
        <div class="row">
            <div class="col-lg-12">
                <h3 class="card-title d-flex align-items-center gap-10 mb-40 pb-10 border-bottom">
                    <span>{{ _trans('common.Official Setup') }}</span>
                </h3>
            </div>
        </div>
        <div class="row g-y-16">
            <x-form.select column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="Manager" name="manager_id"
                required="true">
                <option value="">{{ _trans('common.Choose One') }}</option>
                @foreach ($managers ?? [] as $manager)
                    <option value="{{ $manager->id }}"
                        {{ old('manager_id', @$user->manager_id) == $manager->id ? 'selected' : '' }}>
                        {{ $manager->name }} [{{ @$manager->designation->title }}]
                    </option>
                @endforeach
            </x-form.select>

            @php
                $selectedWeekends = old('weekends', $user->attendanceConfig->weekends ?? ($defaultWeekends ?? []));
            @endphp

            <x-form.select column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="Weekend" name="weekends[]"
                required="true" multiple="true" class="select2">

                @foreach ($weekends ?? [] as $weekend)
                    <option value="{{ $weekend }}"
                        {{ in_array($weekend, $selectedWeekends ?? []) ? 'selected' : '' }}>
                        {{ ucfirst($weekend) }}
                    </option>
                @endforeach

            </x-form.select>

            <x-form.select column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="Time Zone" name="time_zone"
                required="true">
                <option value="">{{ _trans('common.Choose One') }}</option>
                @foreach ($timezones ?? [] as $timezone)
                    <option value="{{ $timezone }}"
                        {{ old('time_zone', @$user->attendanceConfig->time_zone) == $timezone ? 'selected' : '' }}>
                        {{ $timezone }}
                    </option>
                @endforeach
            </x-form.select>

            @if (isModuleActive('LiveTracking'))
                <x-form.select column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" name="is_live_tracking"
                    label="Is live tracking" class="select2">
                    <option value="0"
                        {{ old('is_live_tracking', @$user->attendanceConfig->is_live_tracking) == 0 ? 'selected' : '' }}>
                        {{ _trans('common.No') }}
                    </option>
                    <option value="1"
                        {{ old('is_live_tracking', @$user->attendanceConfig->is_live_tracking) == 1 ? 'selected' : '' }}>
                        {{ _trans('common.Yes') }}
                    </option>
                </x-form.select>
            @endif

            @if (isModuleActive('IpBasedAttendance'))
                <x-form.select name="is_free_ip" label="Is Free IP" id="is_free_ip"
                    column="col-xxl-6 col-xl-6 col-lg-12 col-md-12">
                    <option value="1"
                        {{ old('is_free_ip', @$user->attendanceConfig->is_free_ip) == 1 ? 'selected' : '' }}>
                        {{ _trans('common.Yes') }}
                    </option>
                    <option value="0"
                        {{ old('is_free_ip', @$user->attendanceConfig->is_free_ip) == 0 ? 'selected' : '' }}>
                        {{ _trans('common.No') }}
                    </option>
                </x-form.select>


                <div class="col-xxl-6 col-xl-6 col-lg-12 col-md-12 d-none" id="ip_address_div">
                    <label class="form-label">
                        {{ _trans('common.IP Addresses') }} <span class="text-danger">*</span>
                    </label>
                    @php
                        if (@$user->ipBind->ip_addresses) {
                            $ipAddresses = implode(', ', @$user->ipBind->ip_addresses);
                        } else {
                            $ipAddresses = '';
                        }
                    @endphp

                    <input type="text" name="ip_addresses" class="form-control ot-form-control ot-input ignore"
                        value="{{ old('ip_addresses', $ipAddresses) }}" placeholder="127.0.0.1, 127.0.0.2">

                    @if ($errors->has('ip_addresses'))
                        <div class="error text-danger">{{ $errors->first('ip_addresses') }}</div>
                    @endif
                </div>
            @endif

            {{-- @if (isModuleActive('AreaBasedAttendance'))
                <div class="col-xxl-6 col-xl-6 col-lg-12 col-md-12 align-items-start">
                    <x-form.select name="is_free_location" label="Is Free Location" id="is_free_location"
                        column="col-xxl-12 col-xl-12 col-lg-12 col-md-12">
                        <option value="1"
                            {{ old('is_free_location', @$user->attendanceConfig->is_free_location) == 1 ? 'selected' : '' }}>
                            {{ _trans('common.Yes') }}
                        </option>
                        <option value="0"
                            {{ old('is_free_location', @$user->attendanceConfig->is_free_location) == 0 ? 'selected' : '' }}>
                            {{ _trans('common.No') }}
                        </option>
                    </x-form.select>

                    <div class="mt-3" id="location_div">
                        <div class="location_heading mb-10 d-flex align-items-center justify-content-between gap-4">
                            <h5>{{ _trans('common.Allow Location') }}</h5>
                            <button type="button" class="btn-primary-fill" data-bs-toggle="modal"
                                href="#addLocationModel">
                                {{ _trans('common.Add Location') }}
                            </button>
                        </div>
                        <div class="location_list">
                            <div class=" ">
                                <div class="table-responsive min-height-300">
                                    <table class="table table-bordered" id="table">
                                        <thead class="thead">
                                            <tr>
                                                <th>{{ _trans('common.ID') }}</th>
                                                <th>{{ _trans('common.Location') }}</th>
                                                <th class="w-90">{{ _trans('common.Action') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="tbody">
                                            @foreach (@$user->locationBinds ?? [] as $key => $locationBind)
                                                <div id="location-entry-{{ $key }}" class="old_location">
                                                    <input type="hidden"
                                                        name="locations[{{ $key }}][distance]"
                                                        value="{{ $locationBind->distance }}">
                                                    <input type="hidden"
                                                        name="locations[{{ $key }}][latitude]"
                                                        value="{{ $locationBind->latitude }}">
                                                    <input type="hidden"
                                                        name="locations[{{ $key }}][longitude]"
                                                        value="{{ $locationBind->longitude }}">
                                                    <input type="hidden"
                                                        name="locations[{{ $key }}][address]"
                                                        value="{{ $locationBind->address }}">
                                                </div>

                                                <tr>
                                                    <td>{{ ++$key }}</td>
                                                    <td id="location-{{ $locationBind->id }}">
                                                        {{ $locationBind->address }}</td>
                                                    <td>
                                                        <a href="javascript:void(0)"
                                                            onclick="__globalDelete(`{{ route('location.destroy_from_user', $locationBind->id) }}`)">
                                                            <x-common.tyne-badge variant="destructive"
                                                                class="rounded-circle" size="icon">
                                                                <x-common.icons name="trash" class=""
                                                                    size="14" stroke-width="1.5" />
                                                            </x-common.tyne-badge>
                                                        </a>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif --}}
        </div>

        <input type="hidden" name="next_step" value="personal-info">
        <div id="modal-hidden-fields">
        </div>

        <div class="d-flex gap-20 justify-content-end flex-wrap pt-20 mt-20">
            <a href="{{ route('user.form', ['step' => 'employee-setup', 'process_id' => request('process_id')]) }}"
                class="btn-primary-outline">
                {{ _trans('common.Previous') }}
            </a>
            <button type="submit" class="btn-primary-fill">{{ _trans('common.Next Step') }}</button>
        </div>
    </div>
</form>
