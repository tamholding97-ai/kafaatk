<form method="POST" action="{{ route('user.store.personal_document') }}" class="" enctype="multipart/form-data"
    autocomplete="off">
    @csrf

    {{-- Hidden input --}}
    <input type="hidden" name="user_id" value="{{ @$user->id }}">
    <input type="hidden" name="profile_percentage" class="profile_percentage">

    <div class="tab h-calc-100 {{ request('step') !== 'personal-document' ? 'd-none' : '' }}" id="personalDocument">
        <div class="row">
            <div class="col-lg-12">
                <h3 class="card-title d-flex align-items-center gap-10 mb-40 pb-10 border-bottom">
                    <span>{{ _trans('common.Personal Document') }}</span>
                </h3>
            </div>
        </div>
        <div class="row g-y-20">
            <!-- Passport -->
            <x-form.input column="col-xxl-4 col-xl-4 col-lg-12 col-md-12" label="Passport Number" name="passport_number"
                value="{{ @$user->personalDocument->passport_number }}"></x-form.input>
            <x-form.file column="col-xxl-4 col-xl-4 col-lg-12 col-md-12" label="Passport File" name="passport_file"
                id="15" value="{{ @$user->personalDocument->passport_file }}"></x-form.file>

            <x-form.tyne-datepicker type="date" column="col-xxl-4 col-xl-4 col-lg-12 col-md-12"
                label="Passport Expiry Date" name="passport_expire_date"
                value="{{ @$user->personalDocument->passport_expire_date }}" />

            <!-- Labour Identification -->
            <x-form.input column="col-xxl-4 col-xl-4 col-lg-12 col-md-12" label="Labour Identification Number"
                name="labour_identification_number"
                value="{{ @$user->personalDocument->labour_identification_number }}"></x-form.input>
            <x-form.file column="col-xxl-4 col-xl-4 col-lg-12 col-md-12" label="Labour Identification File"
                name="labour_identification_file" id="16"
                value="{{ @$user->personalDocument->labour_identification_file }}"></x-form.file>

            <x-form.tyne-datepicker type="date" column="col-xxl-4 col-xl-4 col-lg-12 col-md-12"
                label="Labour Identification Expiry Date" name="labour_identification_expire_date"
                value="{{ @$user->personalDocument->labour_identification_expire_date }}" />

            <!-- Social Security -->
            <x-form.input column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="Social Security Number"
                name="social_security_number"
                value="{{ @$user->personalDocument->social_security_number }}"></x-form.input>
            <x-form.file column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="Social Security File"
                name="social_security_file" id="17"
                value="{{ @$user->personalDocument->social_security_file }}"></x-form.file>

            <!-- NID Card -->
            <x-form.input column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="NID Card Number" name="nid_card_number"
                value="{{ @$user->personalDocument->nid_card_number }}"></x-form.input>
            <x-form.file column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="NID Card File" name="nid_card_file"
                id="18" value="{{ @$user->personalDocument->nid_card_file }}"></x-form.file>

            <!-- TIN -->
            <x-form.input column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="TIN Number" name="tin_number"
                value="{{ @$user->personalDocument->tin_number }}"></x-form.input>
            <x-form.file column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" label="TIN File" name="tin_file" id="19"
                value="{{ @$user->personalDocument->tin_file }}"></x-form.file>
        </div>

        <input type="hidden" name="next_step" value="salary-configuration">
        <div id="modal-hidden-fields"></div>

        <div class="d-flex gap-20 justify-content-end flex-wrap pt-20 mt-20">
            <a href="{{ route('user.form', ['step' => 'personal-info', 'process_id' => request('process_id')]) }}"
                class="btn-primary-outline">
                {{ _trans('common.Previous') }}
            </a>
            <button type="submit" class="btn-primary-fill">{{ _trans('common.Next Step') }}</button>
        </div>
    </div>
</form>
