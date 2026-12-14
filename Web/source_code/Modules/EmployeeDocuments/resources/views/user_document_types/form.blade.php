<div class="row g-y-20 mb-30">
    <x-form.input column="col-md-12" name="name" label="{{ _trans('common.Type Name') }}" :required="true"
        value="{{ @$data['documentType']->name }}"></x-form.input>

    <!-- Available Variables Helper -->
    <div class="col-md-12 mb-3">
        <div class="row g-3">
            <!-- Employee Information Column -->
            <div class="col-md-12 d-flex justify-content-center">
                <div class="variable-item mb-2 pb-2">
                    <code class="px-2 py-1 rounded text-primary bg-light">$date</code>
                    <code class="px-2 py-1 rounded text-info bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Today') }}</code>

                    <code class="px-2 py-1 rounded text-primary bg-light">$name</code>
                    <code class="px-2 py-1 rounded text-info bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Employee Name') }}</code>

                    <code class="px-2 py-1 rounded text-primary bg-light">$employee_id</code>
                    <code class="px-2 py-1 rounded text-success bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Employee ID') }}</code>

                    <code class="px-2 py-1 rounded text-primary bg-light">$passport_no</code>
                    <code class="px-2 py-1 rounded text-info bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Passport Number') }}</code>

                    <code class="px-2 py-1 rounded text-primary bg-light">$email</code>
                    <code class="px-2 py-1 rounded text-success bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Email Address') }}</code>

                    <code class="px-2 py-1 rounded text-primary bg-light">$phone</code>
                    <code class="px-2 py-1 rounded text-info bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Phone Number') }}</code>

                    <code class="px-2 py-1 rounded text-primary bg-light">$designation</code>
                    <code class="px-2 py-1 rounded text-success bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Designation') }}</code>

                    <code class="px-2 py-1 rounded text-primary bg-light">$department</code>
                    <code class="px-2 py-1 rounded text-success bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Department') }}</code>

                    <code class="px-2 py-1 rounded text-primary bg-light">$company_name</code>
                    <code class="px-2 py-1 rounded text-success bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Company Name') }}</code>

                    <code class="px-2 py-1 rounded text-primary bg-light">$joining_date</code>
                    <code class="px-2 py-1 rounded text-success bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Joining Date') }}</code>


                    <code class="px-2 py-1 rounded text-primary bg-light">$salary</code>
                    <code class="px-2 py-1 rounded text-success bg-light">=></code>
                    <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Monthly Salary') }}</code>
                </div>
            </div>
            <span
                class="text-muted">{{ _trans('common.Notes: You can use these variables in your request and response template.') }}</span>
        </div>
    </div>

    <x-form.editor name="request_template" id="request_template" label="{{ _trans('common.Request Template') }}"
        :value="@$data['documentType']->request_template" />

    <x-form.editor name="response_template" id="response_template" label="{{ _trans('common.Response Template') }}"
        :value="@$data['documentType']->response_template" />

    <x-form.select name="status" label="{{ _trans('common.Status') }}" column="col-md-12">
        <option value="active" {{ old('status', @$data['documentType']->status) == 'active' ? 'selected' : '' }}>
            {{ _trans('common.Active') }}
        </option>
        <option value="inactive" {{ old('status', @$data['documentType']->status) == 'inactive' ? 'selected' : '' }}>
            {{ _trans('common.Inactive') }}
        </option>
    </x-form.select>
</div>
