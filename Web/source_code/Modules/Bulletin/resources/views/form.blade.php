<div class="row mt-20">
    <div class="col-md-12">
        <div class="form-group mb-3">
            <label class="form-label">{{ _trans('common.Title') }} <span class="text-danger">*</span></label>
            <textarea name="title" rows="6" id="title" class="form-control" required
                placeholder="{{ _trans('common.Enter Title') }}">{{ old('title', @$data['bulletin']->title) }}</textarea>
            @if ($errors->has('title'))
                <div class="error">{{ $errors->first('title') }}</div>
            @endif
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label class="form-label">{{ _trans('common.Start At') }} <span class="text-danger">*</span></label>
            <x-form.tyne-datepicker type="date" column="" name="start_at"
                class="form-control ot-form-control ot-input"
                value="{{ old('start_at', formatDate(@$data['bulletin']->start_at, 'Y-m-d')) }}" />
            @if ($errors->has('start_at'))
                <div class="error">{{ $errors->first('start_at') }}</div>
            @endif
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label class="form-label">{{ _trans('common.End At') }} <span class="text-danger">*</span></label>
            <x-form.tyne-datepicker type="date" column="" name="end_at"
                class="form-control ot-form-control ot-input" value="{{ old('end_at', formatDate(@$data['bulletin']->end_at, 'Y-m-d')) }}" />
            @if ($errors->has('end_at'))
                <div class="error">{{ $errors->first('end_at') }}</div>
            @endif
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label class="form-label">{{ _trans('common.Target Type') }} <span class="text-danger">*</span></label>
            <select onchange="toggleTargetType(this)" name="target_type" id="target_type" class="form-control select2"
                required data-placeholder="{{ _trans('common.Select') }}">
                <option value=""></option>
                <option value="all"
                    {{ old('target_type', $data['bulletin']->target_type ?? '') == 'all' ? 'selected' : '' }}>
                    {{ _trans('common.All Employee') }}
                </option>
                <option value="department_wise"
                    {{ old('target_type', $data['bulletin']->target_type ?? '') == 'department_wise' ? 'selected' : '' }}>
                    {{ _trans('common.Department Wise') }}
                </option>
            </select>
            @if ($errors->has('target_type'))
                <div class="error">{{ $errors->first('target_type') }}</div>
            @endif
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-3">
            <label class="form-label">{{ _trans('common.Status') }} <span class="text-danger">*</span></label>
            <select name="status" id="status" class="form-control select2"
                data-placeholder="{{ _trans('common.Select') }}">
                <option value=""></option>
                <option value="active"
                    {{ old('status', $data['bulletin']->status ?? '') == 'active' ? 'selected' : '' }}>
                    {{ _trans('common.Active') }}
                </option>
                <option value="inactive"
                    {{ old('status', $data['bulletin']->status ?? '') == 'inactive' ? 'selected' : '' }}>
                    {{ _trans('common.Inactive') }}
                </option>
            </select>
            @if ($errors->has('status'))
                <div class="error">{{ $errors->first('status') }}</div>
            @endif
        </div>
    </div>

    <div id="departmentFields"
        class="col-md-4 {{ old('target_type', $data['bulletin']->target_type ?? '') == 'department_wise' ? '' : 'd-none' }}">
        <div class="form-group mb-3">
            <label class="form-label">{{ _trans('common.Select Department') }} <span
                    class="text-danger">*</span></label>
            <select name="department_id" id="department_id" class="form-control select2"
                data-placeholder="{{ _trans('common.Select') }}">
                <option value=""></option>
                @foreach ($data['departments'] as $department)
                    <option value="{{ $department->id }}"
                        {{ @$data['bulletin']->department_id == $department->id ? 'selected' : '' }}>
                        {{ $department->title }}
                    </option>
                @endforeach
            </select>
            @if ($errors->has('department_id'))
                <div class="error">{{ $errors->first('department_id') }}</div>
            @endif
        </div>
    </div>
</div>
