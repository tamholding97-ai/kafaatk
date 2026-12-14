<div class="row">
    <div class="col-lg-12">
        <x-container :title="_trans('common.Payslips')">
            <x-table :bulkAction="false" :exportOption="false" :filterClearRoute="route('user.profile', ['id' => request('id'), 'slug' => 'payslip'])">
                <x-slot name="filters">

                    <input type="hidden" name="id" value="{{ request('id') }}">
                    <input type="hidden" name="slug" value="payslip">

                    <div class="form-group">
                        <x-form.select :plain="true" name="status">
                            <option value="">{{ _trans('common.Select Status') }}</option>
                            <option value="reviewed" {{ request()->status == 'reviewed' ? 'selected' : '' }}>
                                {{ _trans('common.Reviewed') }}
                            </option>
                            <option value="approved" {{ request()->status == 'approved' ? 'selected' : '' }}>
                                {{ _trans('common.Approved') }}
                            </option>
                            <option value="archived" {{ request()->status == 'archived' ? 'selected' : '' }}>
                                {{ _trans('common.Archived') }}
                            </option>
                        </x-form.select>
                    </div>
                </x-slot>
                <table class="table table-bordered">
                    <thead class="thead">
                        <tr>
                            <th class="w-90">{{ _trans('common.SL') }}</th>
                            <th>{{ _trans('common.Employee ID') }}</th>
                            <th>{{ _trans('common.Employee Name') }}</th>
                            <th>{{ _trans('common.Type') }}</th>
                            <th>{{ _trans('common.Allowances') }}</th>
                            <th>{{ _trans('common.Deductions') }}</th>
                            <th>{{ _trans('common.Net Salary') }}</th>
                            <th>{{ _trans('common.Status') }}</th>
                            <th class="w-90">{{ _trans('common.Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="tbody">
                        @forelse ($collection ?? [] as $row)
                            <tr>
                                <td>{{ $collection->firstItem() + $loop->index }}</td>
                                <td>{{ @$row->user->employee_id }}</td>
                                <td>{{ @$row->user->name }}</td>
                                <td>{{ ucfirst($row->type) }}</td>
                                <td>{{ $row->total_allowance ?? 0 }}</td>
                                <td>{{ $row->total_deduction ?? 0 }}</td>
                                <td>{{ $row->net_salary ?? 0 }}</td>
                                <td>
                                    <x-common.tyne-badge :status="$row->status" class="fw-semibold radius-20 text-12"
                                        :data="[
                                            'reviewed' => 'primary',
                                            'approved' => 'success',
                                            'archived' => 'info',
                                        ]" />
                                </td>

                                <td class="text-center">
                                    <a href="{{ route('user.payslip', $row->id) }}" class="btn-primary-outline"
                                        target="_blank">
                                        <x-common.icons name="print" class="text-subtitle" size="16"
                                            stroke-width="1.5" />
                                        {{ _trans('common.Print') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <x-table.empty :colspan="8" />
                        @endforelse
                    </tbody>
                </table>
            </x-table>

            {{-- Pagination --}}
            <x-table.pagination :data="$collection"></x-table.pagination>
        </x-container>
    </div>
</div>
