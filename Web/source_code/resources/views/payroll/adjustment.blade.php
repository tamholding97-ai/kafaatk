@extends('layouts.app')
@section('title', @$title)

@section('content')
    <x-container :title="$title" buttonTitle="Back"
        buttonRoute="{{ route('payrolls.detail', $payslip->salaryGenerate->id) }}">
        <div class="row g-4">
            {{-- Left Form - Addition --}}
            <div class="col-lg-6">
                <div class="card shadow-sm p-4 radius-8 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="text-title mb-0">{{ _trans('common.Addition') }}</h5>
                        <button type="button" class="btn btn-sm btn-success" id="adjustment-btn">
                            + {{ _trans('common.Add') }}
                        </button>
                    </div>

                    <form method="POST" action="{{ route('payrolls.payslip-addition', ['id' => $payslip->id]) }}">
                        @csrf
                        @method('PUT')

                        <div id="addition-wrapper">
                            @forelse ($payslip->allowance_summary ?? [] as $item)
                                <div class="row g-3 addition-row mb-3 align-items-end">
                                    <input type="hidden" name="adjust_types[]" value="{{ $item['is_fixed_amount'] ? 1 : 0 }}">

                                    <x-form.input type="text" column="col-lg-5" name="titles[]" label="Title"
                                        :value="$item['name'] ?? ''" :required="true" placeholder="Title" />

                                    <x-form.input type="number" column="col-lg-5" name="amounts[]" label="Amount"
                                        :value="$item['amount'] ?? 0" :required="true" placeholder="Amount" step="0.01" />

                                    <div class="col-lg-2">
                                        <button type="button" class="btn btn-danger remove-row">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="row g-3 addition-row mb-2">
                                    <input type="hidden" name="adjust_types[]" value="1">
                                    <x-form.input type="text" column="col-lg-5" name="titles[]" label="Title"
                                        :required="true" placeholder="Title" />

                                    <x-form.input type="number" column="col-lg-5" name="amounts[]" label="Amount"
                                        :required="true" placeholder="Amount" step="0.01" />

                                    <div class="col-lg-2"></div>
                                </div>
                            @endforelse
                        </div>

                        <div class="mt-3 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                {{ _trans('common.Addition') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Right Form - Deduction --}}
            <div class="col-lg-6">
                <div class="card shadow-sm p-4 radius-8 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="text-title mb-0">{{ _trans('common.Deduction') }}</h5>
                        <button type="button" class="btn btn-sm btn-success" id="deduction-btn">
                            + {{ _trans('common.Add') }}
                        </button>
                    </div>

                    <form method="POST" action="{{ route('payrolls.payslip-deduction', ['id' => $payslip->id]) }}">
                        @csrf
                        @method('PUT')

                        <div id="deduction-wrapper">
                            @forelse ($payslip->deduction_summary ?? [] as $item)
                                <div class="row g-3 deduction-row mb-3 align-items-end">
                                    <input type="hidden" name="adjust_types[]" value="{{ $item['is_fixed_amount'] ? 1 : 0 }}">

                                    <x-form.input type="text" column="col-lg-5" name="titles[]" label="Title"
                                        :required="true" :value="$item['name'] ?? ''" placeholder="Title" />

                                    <x-form.input type="number" column="col-lg-5" name="amounts[]" :value="$item['amount'] ?? 0"
                                        label="Amount" :required="true" placeholder="Amount" step="0.01" />

                                    <div class="col-lg-2">
                                        <button type="button" class="btn btn-danger remove-row mt-3">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="row g-3 deduction-row mb-2 align-items-center">
                                    <input type="hidden" name="adjust_types[]" value="1">

                                    <x-form.input type="text" column="col-lg-5" name="titles[]" label="Title"
                                        :required="true" placeholder="Title" />

                                    <x-form.input type="number" column="col-lg-5" name="amounts[]" label="Amount"
                                        :required="true" placeholder="Amount" step="0.01" />

                                    <div class="col-lg-2"></div>
                                </div>
                            @endforelse

                        </div>

                        <div class="mt-3 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">
                                {{ _trans('common.Deduction') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </x-container>
@endsection

@push('script')
    <script>
        $(document).ready(function() {
            // Add new addition row
            $(document).on('click', '#adjustment-btn', function() {
                $('#addition-wrapper').append(`
                    <div class="row g-3 addition-row mb-3 align-items-end">
                        <input type="hidden" name="adjust_types[]" value="1">

                        <div class="col-lg-5">
                            <label class="form-label">Title <span class="text-danger">*</span> </label>
                            <input type="text" name="titles[]" class="form-control" required>
                        </div>

                        <div class="col-lg-5">
                            <label class="form-label">Amount <span class="text-danger">*</span> </label>
                            <input type="number" name="amounts[]" class="form-control" step="0.01" required>
                        </div>

                        <div class="col-lg-2">
                            <button type="button" class="btn btn-danger remove-row mt-3">✕</button>
                        </div>
                    </div>
                `);
            });

            // Add new deduction row
            $(document).on('click', '#deduction-btn', function() {
                $('#deduction-wrapper').append(`
                    <div class="row g-3 deduction-row mb-3 align-items-end">
                        <input type="hidden" name="adjust_types[]" value="1">

                        <div class="col-lg-5">
                            <label class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="titles[]" class="form-control" required>
                        </div>

                        <div class="col-lg-5">
                            <label class="form-label">Amount <span class="text-danger">*</span></label>
                            <input type="number" name="amounts[]" class="form-control" step="0.01" required>
                        </div>

                        <div class="col-lg-2">
                            <button type="button" class="btn btn-danger remove-row mt-3">✕</button>
                        </div>
                    </div>
                `);
            });

            // Remove a row
            $(document).on('click', '.remove-row', function() {
                $(this).closest('.row').remove();
            });
        });
    </script>
@endpush
