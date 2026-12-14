@extends('layouts.app')
@section('title', @$data['title'])
@section('content')
    <x-container :title="$data['title']">
        {{-- Buttons Nav --}}
        <ul class="nav 0 border-bottom pb-2 mb-40">
            @foreach ($data['settings'] as $key => $item)
                <li class="nav-item">
                    <a class="nav-link settings-nav link-secondary {{ (request()->group == null ? $loop->first : request()->group == $key) ? 'active' : '' }}"
                        id="footer-tab" data-bs-toggle="tab" data-bs-target="#{{ Str::slug($key) }}"
                        href="javascript:void(0);">{{ $key }}</a>
                </li>
            @endforeach
        </ul>

        {{-- Form --}}
        <form action="{{ route('manage.settings.update') }}" method="post" class="mb-0" enctype="multipart/form-data">
            <div class="tab-content" id="tabContent">
                @csrf
                
                @foreach ($data['settings'] as $key => $item)
                    <div id="{{ Str::slug($key) }}"
                        class="tab-pane fade {{ (request()->group == null ? $loop->first : request()->group == $key) ? 'active show' : '' }}">
                        <div class="content py-primary">
                            <div class="row g-y-20">
                                @foreach ($item as $settingKey => $value)
                                    <x-form.dynamic-input :value="$value" type="base" :options="$value->key == 'currency' ? $data['currencies'] : null" />
                                    <input type="hidden" name='{{ $value->key . '[group]' }}'
                                        value="{{ $value->group ?? '' }}">
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="d-flex justify-content-end mt-5">
                <button class="btn-primary-fill mr-2">
                    {{ _trans('common.Update') }}
                </button>
            </div>
        </form>
    </x-container>
@endsection
