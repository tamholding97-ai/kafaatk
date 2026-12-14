<form action="{{ route('salary-review.process') }}" method="POST" id="salaryReviewForm"
    class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar">
    @csrf
    <input type="hidden" name="user_id" id="modal_user_id">
    <input type="hidden" name="current_status" id="modal_current_status">

    <!-- Probation Status Options -->
    <div id="probation_options" style="display: none;">
        <div class="row g-y-20 mb-30">

            <x-form.select column="col-lg-12" label="Action" name="salary_review_probation_action"
                id="salary_review_probation_action" :required="true">
                <option value="">{{ _trans('common.Select Action') }}</option>
                <option value="permanent">{{ _trans('common.Make Permanent') }}</option>
                <option value="extend">{{ _trans('common.Extend Probation Date') }}</option>
                <option value="terminated">{{ _trans('common.Terminate') }}</option>
            </x-form.select>

            <div id="probation_extend_date_field" style="display: none;">
                <x-form.tyne-datepicker type="date" column="col-lg-12" name="probation_next_reminder_date"
                    label="New Reminder Date" id="probation_next_reminder_date" :required="false" />
            </div>


            <div class="col-12">
                <div id="termination_fields" class="row g-y-20 d-none">
                    <!-- Termination Fields -->
                    <x-form.select column="col-12" label="Termination Type" name="termination_type"
                        id="termination_type" :required="false">
                        <option value="">{{ _trans('common.Select Type') }}</option>
                        <option value="layoff">{{ _trans('common.Layoff') }}</option>
                        <option value="retirement">{{ _trans('common.Retirement') }}</option>
                        <option value="insubordination">{{ _trans('common.Insubordination') }}</option>
                        <option value="lack_of_skills">{{ _trans('common.Lack of Skills') }}</option>
                        <option value="other">{{ _trans('common.Other') }}</option>
                    </x-form.select>

                    <x-form.tyne-datepicker type="date" column="col-12" name="termination_notice_date"
                        label="Notice Date" id="termination_notice_date" :required="false" />

                    <x-form.tyne-datepicker type="date" column="col-12" name="termination_date"
                        label="Termination Date" id="termination_date" :required="false" />

                    <x-form.textarea label="Reason" name="termination_reason" id="termination_reason" :required="false"
                        :value="''"></x-form.textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Permanent Status Options - Only Extend Date -->
    <div id="permanent_options" style="display: none;">
        <div class="row g-y-20 mb-30">
            <input type="hidden" name="salary_review_permanent_action" value="extend_cycle">
            <x-form.tyne-datepicker type="date" column="col-lg-12" name="permanent_next_date"
                label="Next Review Date" id="permanent_next_date" :required="true" />
        </div>
    </div>

    <!-- Contract Status Options - Renew Contract -->
    <div id="contract_options" style="display: none;">
        <div class="row g-y-20 mb-30">
            <input type="hidden" name="salary_review_contract_action" value="renew_contract">
            <x-form.tyne-datepicker type="date" column="col-lg-12" name="contract_end_date"
                label="New Contract End Date" id="contract_end_date" :required="true" />
        </div>
    </div>

    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
