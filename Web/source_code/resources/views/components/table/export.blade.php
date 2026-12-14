<div class="align-self-center">
    <div class="d-flex justify-content-center justify-content-xl-end align-content-center">
        <div class="dropdown dropdown-export">
            <button type="button" class="btn-primary-outline" data-bs-toggle="dropdown" aria-expanded="false">
                <x-common.icons name="external_link" class="" size="16" stroke-width="2" />
                <span class="d-none d-md-inline">{{ _trans('common.Export') }}</span>
            </button>

            <ul class="dropdown-menu dropdown-menu-end p-16">
                <h4 class="text-16 text-title mb-18 fw-semibold border-0 border-bottom pb-10 border-style-dashed">
                    Select Type</h4>
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-10" href="#"
                        onclick="selectElementContents(document.getElementById('table'))">

                        <x-common.icons name="Copy" class="text-title" size="18" stroke-width="1.5" />
                        {{ _trans('common.Copy') }}

                    </a>
                </li>
                <li>
                    <a class="dropdown-item exportJSON d-flex align-items-center gap-10" href="#">
                        <x-common.icons name="json_file" class="text-title" size="18" stroke-width="1.5" />
                        {{ _trans('common.Json File') }}
                    </a>
                </li>
                <li>
                    <a class="dropdown-item btnExcelExport d-flex align-items-center gap-10" href="#"
                        aria-current="true">
                        <x-common.icons name="export6" class="text-title" size="18" stroke-width="1.5" />
                        {{ _trans('common.Excel File') }}
                    </a>
                </li>
                <li>
                    <a class="dropdown-item exportCSV d-flex align-items-center gap-10" href="#">
                        <x-common.icons name="notes3" class="text-title" size="18" stroke-width="1.5" />
                        {{ _trans('common.Csv File') }}
                    </a>
                </li>
                <li>
                    <a class="dropdown-item exportPDF d-flex align-items-center gap-10" href="#">
                        <x-common.icons name="notes2" class="text-title" size="18" stroke-width="1.5" />
                        {{ _trans('common.Pdf File') }}
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>

@push('script')
    <script src="{{ asset('assets/js/export/excel.js') }}"></script>
    <script src="{{ asset('assets/js/export/pdf.js') }}"></script>
    <script src="{{ asset('assets/js/export/jspdf.js') }}"></script>
    <script src="{{ asset('assets/js/export/exportMethod.js') }}"></script>
    <script src="{{ asset('assets/js/export/__export.js') }}"></script>
@endpush
