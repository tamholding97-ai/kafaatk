<form method="POST" action="{{ route('user.store.salary_configuration') }}" class="" enctype="multipart/form-data"
    autocomplete="off" id="salaryConfigurationForm">
    @csrf

    {{-- Hidden input --}}
    <input type="hidden" name="user_id" value="{{ @$user->id }}">
    <input type="hidden" name="profile_percentage" class="profile_percentage">

    <div class="tab h-calc-100 {{ request('step') !== 'salary-configuration' ? 'd-none' : '' }}"
        id="salaryConfiguration">
        <div class="row">
            <div class="col-lg-12">
                <h3 class="card-title d-flex align-items-center gap-10 mb-40 pb-10 border-bottom">
                    <span>{{ _trans('common.Salary Configuration') }}</span>
                </h3>
            </div>
        </div>

        <div class="row g-y-16 mb-16">
            @if (in_array(@$user->status, ['probition', 'probation', 'permanent']))
                <!-- Next Reminder Date -->
                <x-form.tyne-datepicker name="next_reminder_date"
                    label="{{ @$user->status == 'probition' ? _trans('common.Probation Period Till') : _trans('common.Next Salary Cycle') }}"
                    type="date" :required="true" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"
                    value="{{ @$user->salaryConfig->next_reminder_date }}" />
            @endif

            @if (@$user->status == 'contract')
                <!-- Contract Start Date -->
                <x-form.tyne-datepicker name="contract_start_date" label="Contract Start Date" type="date"
                    :required="false" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"
                    value="{{ @$user->salaryConfig->contract_start_date }}" />

                <!-- Contract End Date -->
                <x-form.tyne-datepicker name="contract_end_date" label="Contract End Date" type="date"
                    column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"
                    value="{{ @$user->salaryConfig->contract_end_date }}" />
            @endif

            <!-- Payslip Type -->
            <x-form.select name="payslip_type" label="Payslip Type" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"
                :required="true">
                <option value="monthly"
                    {{ old('payslip_type', @$user->salaryConfig->payslip_type) == 'monthly' ? 'selected' : '' }}>
                    {{ _trans('common.Monthly') }}
                </option>
                <option value="weekly"
                    {{ old('payslip_type', @$user->salaryConfig->payslip_type) == 'weekly' ? 'selected' : '' }}>
                    {{ _trans('common.Weekly') }}
                </option>
                <option value="daily"
                    {{ old('payslip_type', @$user->salaryConfig->payslip_type) == 'daily' ? 'selected' : '' }}>Daily
                </option>
                <option value="hourly"
                    {{ old('payslip_type', @$user->salaryConfig->payslip_type) == 'hourly' ? 'selected' : '' }}>
                    {{ _trans('common.Hourly') }}
                </option>
            </x-form.select>

            <!-- Basic Salary -->
            <x-form.input id="basic_salary" name="basic_salary" label="Basic Salary" type="number" :required="true"
                step="0.01" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"
                value="{{ @$user->salaryConfig->basic_salary }}"></x-form.input>

            <!-- Gross Salary -->
            <x-form.input id="gross_salary" name="gross_salary" label="Gross Salary" type="number" step="0.01"
                column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" :required="true"
                value="{{ @$user->salaryConfig->gross_salary }}"></x-form.input>

            <!-- Tax -->
            <x-form.input name="min_tax_amount" label="Minimum Tax Amount" type="number" step="0.01"
                column="col-xxl-6 col-xl-6 col-lg-12 col-md-12" :required="true"
                value="{{ @$user->salaryConfig->min_tax_amount }}"></x-form.input>

            <!-- Payment Method -->
            <x-form.select name="payment_method" label="Payment Method" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"
                :required="true">
                <option value="bank"
                    {{ old('payment_method', @$user->salaryConfig->payment_method) == 'bank' ? 'selected' : '' }}>
                    {{ _trans('common.Bank Transfer') }}
                </option>
                <option value="cash"
                    {{ old('payment_method', @$user->salaryConfig->payment_method) == 'cash' ? 'selected' : '' }}>
                    {{ _trans('common.Cash') }}
                </option>
                <option value="cheque"
                    {{ old('payment_method', @$user->salaryConfig->payment_method) == 'cheque' ? 'selected' : '' }}>
                    {{ _trans('common.Cheque') }}
                </option>
            </x-form.select>

            <!-- Bank Name -->
            <x-form.input name="bank_name" label="Bank Name" column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"
                value="{{ old('bank_name', @$user->salaryConfig->bank_name) }}"></x-form.input>

            <!-- Bank Account -->
            <x-form.input name="bank_account" label="Bank Account Number"
                column="col-xxl-6 col-xl-6 col-lg-12 col-md-12"
                value="{{ old('bank_account', @$user->salaryConfig->bank_account) }}"></x-form.input>
        </div>

        @if (isModuleActive('Payroll'))
            <x-dynamic-component :component="'payroll::salary-configuration'" :user="@$user" />
        @endif

        <div id="modal-hidden-fields"></div>

        <div class="d-flex gap-20 justify-content-end flex-wrap pt-20 mt-20">
            <a href="{{ route('user.form', ['step' => 'personal-document', 'process_id' => request('process_id')]) }}"
                class="btn-primary-outline">
                {{ _trans('common.Previous') }}
            </a>
            <button type="submit" class="btn-primary-fill"
                value="final">{{ _trans('common.Save and back to list') }}</button>
        </div>
    </div>
</form>

{{-- JS for allowance and deduction --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {
        let totalAllowance = 0;

        /* ---------------- Helper Functions ---------------- */
        function getNumber(id) {
            return parseFloat(document.getElementById(id)?.value) || 0;
        }

        function format(amount) {
            return amount.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        /* ---------------- Item Calculation ---------------- */
        function calculateItem(input, type) {
            const id = input.dataset[`${type}Id`];
            const isFixed = input.dataset.isFixed === '1';
            const value = parseFloat(input.value) || 0;
            const basicSalary = getNumber('basic_salary');

            const amount = isFixed ? value : (basicSalary * value) / 100;

            const output = document.getElementById(`${type}_total_${id}`);
            if (output) {
                output.innerText = `(${format(amount)})`;
            }

            return amount;
        }

        /* ---------------- Total Calculation ---------------- */
        function calculateTotal(type) {
            let sum = 0;

            document.querySelectorAll(`.${type}-checkbox:checked`).forEach(cb => {
                const id = cb.dataset[`${type}Id`];
                const input = document.querySelector(`.${type}-input[data-${type}-id="${id}"]`);

                if (input && !input.disabled) {
                    sum += calculateItem(input, type);
                }
            });

            if (type === 'allowance') {
                totalAllowance = sum;
            }

            const totalBox = document.getElementById(`total_${type}_amount`);
            if (totalBox) {
                totalBox.innerText = format(sum);
            }

            showMismatch();
        }

        /* ---------------- Toggle Input ---------------- */
        function toggleInput(checkbox, type) {
            const id = checkbox.dataset[`${type}Id`];
            const input = document.querySelector(`.${type}-input[data-${type}-id="${id}"]`);

            if (!input) return;

            input.disabled = !checkbox.checked;

            if (!checkbox.checked) {
                input.value = '';
                const output = document.getElementById(`${type}_total_${id}`);
                if (output) output.innerText = '(0.00)';
            }
        }

        /* ---------------- Mismatch Calculation ---------------- */
        function showMismatch() {
            const basicSalary = getNumber('basic_salary');
            const grossSalary = getNumber('gross_salary');

            const mismatch = grossSalary - (basicSalary + totalAllowance);

            document.getElementById('show_basic_salary').innerText = format(basicSalary);
            document.getElementById('total_allowance_amount').innerText = format(totalAllowance);
            document.getElementById('show_mismatched_amount').innerText = format(mismatch);

            return mismatch;
        }

        /* ---------------- Event Bindings ---------------- */
        ['allowance', 'deduction'].forEach(type => {
            document.querySelectorAll(`.${type}-input`).forEach(input => {
                input.addEventListener('input', () => calculateTotal(type));
            });

            document.querySelectorAll(`.${type}-checkbox`).forEach(cb => {
                toggleInput(cb, type);
                cb.addEventListener('change', () => toggleInput(cb, type));
            });
        });

        ['basic_salary', 'gross_salary'].forEach(id => {
            document.getElementById(id)?.addEventListener('input', () => {
                calculateTotal('allowance');
                calculateTotal('deduction');
            });
        });

        /* ---------------- Submit Validation ---------------- */
        document.getElementById('salaryConfigurationForm').addEventListener('submit', function(e) {
            const mismatch = showMismatch();

            if (Math.abs(mismatch) > 0.01) {
                e.preventDefault();
                alert('⚠️ Mismatch amount must be 0.00 before submitting.');
            }
        });

        /* ---------------- Initial Load ---------------- */
        calculateTotal('allowance');
        calculateTotal('deduction');
    });
</script>

{{-- JS for tax rebate --}}
<script>
    document.addEventListener('DOMContentLoaded', function() {

        function toggleRebateInput(checkbox) {
            const id = checkbox.dataset.rebateId;
            const input = document.querySelector(`.rebate-input[data-rebate-id="${id}"]`);

            if (input) {
                if (checkbox.checked) {
                    input.disabled = false;
                    input.required = true;
                } else {
                    input.disabled = true;
                    input.required = false;
                    input.value = '';
                }
            }
        }

        // Initialize all rebate checkboxes on page load
        document.querySelectorAll('.rebate-checkbox').forEach(checkbox => {
            toggleRebateInput(checkbox);

            checkbox.addEventListener('change', function() {
                toggleRebateInput(checkbox);
            });
        });
    });
</script>
