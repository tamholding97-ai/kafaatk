    <div class="row">
        <div class="col-lg-12">
            <div class="ot-card mb-3">
                <div class="d-flex align-items-center justify-content-between gap-20 mb-24">
                    <h3 class="card-title d-flex align-items-center gap-10 mb-0">
                        <span>{{ _trans('common.Employee Review') }}</span>
                    </h3>
                </div>

                <div class="ot-card box-shadow-primary border-left-success radius-4 p-30">
                    <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    {{ $salaryGenerate->uuid }}
                                </h6>
                                <p class="paragraph mb-0 text-subtitle ">
                                    {{ _trans('common.Generated ID') }}</p>
                            </div>
                        </div>
                        <span class="line-style"></span>

                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    {{ ucfirst($salaryGenerate->status) }}
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    {{ _trans('common.Status') }}</p>
                            </div>
                        </div>
                        <span class="line-style"></span>

                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    {{ ucfirst($salaryGenerate->payslip_type) }}
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    {{ _trans('common.Payslip Type') }}</p>
                            </div>
                        </div>
                        <span class="line-style"></span>

                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    {{ @$salaryGenerate->department->title }}
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    {{ _trans('common.Department') }}
                                </p>
                            </div>
                        </div>
                        <span class="line-style"></span>

                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    {{ formatDate($salaryGenerate->start_date) }} -
                                    {{ formatDate($salaryGenerate->end_date) }}
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    {{ _trans('common.Period') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
