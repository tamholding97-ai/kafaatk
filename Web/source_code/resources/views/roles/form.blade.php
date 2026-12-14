<div class="row g-y-16 mb-30 align-items-end">
    <x-form.input name="name" label="Name" required="true" value="{{ @$role->name }}"></x-form.input>

    <x-form.select name="status" label="Status" required="true">
        <option {{ @$role->status == 'active' ? 'selected' : '' }} value="active">{{ _trans('common.Active') }}</option>
        <option {{ @$role->status == 'inactive' ? 'selected' : '' }} value="inactive">{{ _trans('common.Inactive') }}
        </option>
    </x-form.select>

    <div class="col-md-2 mb-3">
        <div class="wrapper d-flex gap-10 align-items-center">
            <span>{{ _trans('common.Web Login') }}</span>
            <label class="switch">
                <input type="checkbox" {{ @$role->web_login ? 'checked' : '' }} data-name="" data-id="web_login"
                       name="web_login" value="1">
                <span class="slider round"></span>
            </label>
        </div>
    </div>

    <div class="col-md-2 mb-3">
        <div class="wrapper d-flex gap-10 align-items-center">
            <span>{{ _trans('common.App Login') }}</span>
            <label class="switch">
                <input type="checkbox" {{ @$role->app_login ? 'checked' : '' }} class="" data-name=""
                       data-id="app_login" name="app_login" value="1">
                <span class="slider round"></span>
            </label>
        </div>
    </div>
</div>

<div class="row g-xl-24">
    <div class="col-lg-2 col-md-4 mb-3">
        <div class="permission-tab nav flex-row flex-sm-column gap-1 align-items-start nav-pills" id="v-pills-tab"
             role="tablist" aria-orientation="vertical">
            @include('roles.includes.permissionTab')
        </div>
    </div>
    <div class="col-lg-10 col-md-8">
        <div class="permission-container d-flex flex-wrap flex-sm-nowrap align-items-start gap-3">
            <div class="permission-data tab-content w-100" id="v-pills-tabContent">
                @foreach ($permissions ?? [] as $attribute => $keywords)
                    @include('roles.includes.permissions', [
                        'attribute' => $attribute,
                        'keywords' => $keywords,
                        'isFirstItem' => $loop->first ? true : false,
                    ])
                @endforeach
            </div>
        </div>
    </div>
</div>
