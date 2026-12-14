<form method="POST" action="{{ route('user.store.personal_info') }}" class="" enctype="multipart/form-data"
    autocomplete="off">
    @csrf
    {{-- Hidden input --}}
    <input type="hidden" name="user_id" value="{{ @$user->id }}">
    <input type="hidden" name="profile_percentage" class="profile_percentage">

    <div class="tab h-calc-100 {{ request('step') !== 'personal-info' ? 'd-none' : '' }} " id="personalInfo">
        <div class="row">
            <div class="col-lg-12">
                <h3 class="card-title d-flex align-items-center gap-10 mb-40 pb-10 border-bottom">
                    <span>{{ _trans('common.Personal Information') }}</span>
                </h3>
            </div>
        </div>
        <div class="row g-y-16">
            <x-form.file name="avatar" label="Profile Picture" id="3" value="{{ getFilePath(@$user->image) }}"
                column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"></x-form.file>

            <x-form.select name="gender" label="Gender" column="col-md-6" :required="true">
                <option value="">{{ _trans('common.Choose One') }}</option>
                <option value="male" {{ old('gender', @$user->gender) == 'male' ? 'selected' : '' }}>
                    {{ _trans('common.Male') }}</option>
                <option value="female" {{ old('gender', @$user->gender) == 'female' ? 'selected' : '' }}>
                    {{ _trans('common.Female') }}</option>
                <option value="other" {{ old('gender', @$user->gender) == 'other' ? 'selected' : '' }}>
                    {{ _trans('common.Other') }}</option>
            </x-form.select>

            <x-form.select name="country_id" label="Country" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"
                :required="true">
                <option value="">{{ _trans('common.Choose One') }}</option>
                @foreach ($countries ?? [] as $id => $name)
                    <option value="{{ $id }}"
                        {{ old('country_id', @$user->personalInfo->country_id) == $id ? 'selected' : '' }}>
                        {{ $name }}</option>
                @endforeach
            </x-form.select>

            <x-form.input name="address" label="Address" value="{{ @$user->personalInfo->address }}"
                column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"></x-form.input>

            <x-form.select name="religion" label="Religion" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12">
                <option value="">{{ _trans('common.Choose One') }}</option>
                <option value="Islam"
                    {{ old('religion', @$user->personalInfo->religion) == 'Islam' ? 'selected' : '' }}>
                    {{ _trans('common.Islam') }}</option>
                <option value="Hinduism"
                    {{ old('religion', @$user->personalInfo->religion) == 'Hinduism' ? 'selected' : '' }}>
                    {{ _trans('common.Hinduism') }}</option>
                <option value="Christianity"
                    {{ old('religion', @$user->personalInfo->religion) == 'Christianity' ? 'selected' : '' }}>
                    {{ _trans('common.Christianity') }}</option>
                <option value="Buddhism"
                    {{ old('religion', @$user->personalInfo->religion) == 'Buddhism' ? 'selected' : '' }}>
                    {{ _trans('common.Buddhism') }}</option>
                <option value="Others"
                    {{ old('religion', @$user->personalInfo->religion) == 'Others' ? 'selected' : '' }}>
                    {{ _trans('common.Others') }}</option>
            </x-form.select>

            <x-form.select name="marital_status" label="Marital Status" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12">
                <option value="">{{ _trans('common.Choose One') }}</option>
                <option value="Married"
                    {{ old('marital_status', @$user->personalInfo->marital_status) == 'Married' ? 'selected' : '' }}>
                    {{ _trans('common.Married') }}</option>
                <option value="Unmarried"
                    {{ old('marital_status', @$user->personalInfo->marital_status) == 'Unmarried' ? 'selected' : '' }}>
                    {{ _trans('common.Unmarried') }}</option>
            </x-form.select>

            <x-form.select name="blood_group" label="Blood Group" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12">
                <option value="">{{ _trans('common.Choose One') }}</option>
                @foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $group)
                    <option value="{{ $group }}"
                        {{ old('blood_group', @$user->personalInfo->blood_group) == $group ? 'selected' : '' }}>
                        {{ _trans("common.$group") }}
                    </option>
                @endforeach
            </x-form.select>

            <x-form.tyne-datepicker type="date" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="Date of Birth"
                name="birth_date" value="{{ @$user->personalInfo->birth_date }}" required />

            <x-form.input column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="Speak Language" name="speak_language"
                value="{{ @$user->personalInfo->speak_language }}"></x-form.input>
        </div>

        <input type="hidden" name="next_step" value="personal-document">

        <div class="d-flex gap-20 justify-content-end flex-wrap pt-20 mt-20">
            <a href="{{ route('user.form', ['step' => 'official-setup', 'process_id' => request('process_id')]) }}"
                class="btn-primary-outline">{{ _trans('common.Previous') }}</a>
            <button type="submit" class="btn-primary-fill">{{ _trans('common.Next Step') }}</button>
        </div>
    </div>
</form>
