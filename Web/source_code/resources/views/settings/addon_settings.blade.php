@extends('layouts.app')
@section('title', @$data['title'])
@section('content')
    <x-container :title="$data['title']">
        {{-- Buttons Nav --}}
        <ul class="nav 0 border-bottom pb-2 mb-40">
            @foreach ($data['settings'] as $key => $item)
                @if (isModuleActive($key))
                    <li class="nav-item">
                        <a class="nav-link settings-nav link-secondary {{ (request()->module == null ? $loop->first : request()->module == $key) ? 'active' : '' }}"
                            id="footer-tab" data-bs-toggle="tab" data-bs-target="#{{ $key }}"
                            href="javascript:void(0);">{{ preg_replace('/(?<!^)([A-Z])/', ' $1', $key) }}</a>
                    </li>
                @endif
            @endforeach
        </ul>
        {{-- / --}}

        <form action="{{ route('manage.addonSettings.update') }}" method="post" class="mb-0" enctype="multipart/form-data">
            <div class="tab-content" id="tabContent">
                @csrf
                @forelse ($data['settings'] as $key => $item)
                    @if (isModuleActive($key))
                        <div id="{{ $key }}"
                            class="tab-pane fade {{ (request()->module == null ? $loop->first : request()->module == $key) ? 'active show' : '' }}">
                            <div class="content py-primary">
                                <div class="row g-y-20">
                                    @foreach ($item as $key => $value)
                                        <x-form.dynamic-input :value="$value" type="addon" />
                                        <input type="hidden" name='{{ $value->key . '[module]' }}'
                                            value="{{ $value->module ?? '' }}">
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                @empty
                    <x-table.empty colspan="" text="No addon settings found"></x-table.empty>
                @endforelse
            </div>
            @if ($data['settings']->count() > 0)
            <div class="d-flex justify-content-end mt-5">
                <button class="btn-primary-fill mr-2">
                    {{ _trans('common.Update') }}
                </button>
            </div>
            @endif
        </form>
    </x-container>
@endsection
