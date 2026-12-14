<form action="{{ $route }}" class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar hide-scrollbar"
    method="POST">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif
    <div class="row g-y-20 mb-30">
        <x-form.input type="text" column="col-lg-12" name="name" label="{{ _trans('common.Branch Name') }}"
            :value="old('name', @$data->name ?? '')" :required="true" placeholder="{{ _trans('common.Enter Branch Name') }}" />
        <x-form.input type="email" column="col-lg-12" name="email" label="{{ _trans('common.Email') }}"
            :value="old('email', @$data->email ?? '')" placeholder="{{ _trans('common.Enter Email Address') }}" />
        <x-form.input type="text" column="col-lg-12" name="phone" label="{{ _trans('common.Phone') }}"
            :value="old('phone', @$data->phone ?? '')" placeholder="{{ _trans('common.Enter Phone Number') }}" />
        <x-form.textarea type="text" column="col-lg-12" name="address" label="{{ _trans('common.Address') }}"
            :rows="3" :value="old('address', @$data->address ?? '')" placeholder="{{ _trans('common.Enter Branch Address') }}" />
        <x-form.select column="col-lg-12" label="{{ _trans('common.Status') }}" name="status" :required="true">
            <option value="active" @selected(old('status', @$data->status ?? 'active') == 'active')>{{ _trans('common.Active') }}</option>
            <option value="inactive" @selected(old('status', @$data->status ?? 'active') == 'inactive')>{{ _trans('common.Inactive') }}</option>
        </x-form.select>

        @if (@$data->is_main == 0)
            <x-form.select column="col-lg-12" label="{{ _trans('common.Is Main Branch') }}" name="is_main"
                :required="true">
                <option value="1" @selected(old('is_main', @$data->is_main ?? 0) == 1)>{{ _trans('common.Yes') }}</option>
                <option value="0" @selected(old('is_main', @$data->is_main ?? 0) == 0)>{{ _trans('common.No') }}</option>
            </x-form.select>
        @endif
    </div>

    {{-- Form Buttons --}}
    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
        <div class="mx-4 d-flex justify-content-end gap-2">
            <x-form.button></x-form.button>
        </div>
    </div>
</form>
