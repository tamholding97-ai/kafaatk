@extends('layouts.app')
@section('title', @$title)
@section('content')

    <div class="row">
        <div class="{{ @$weekend->id ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container :title="@$title">
                <x-table :bulkAction="false" :exportOption="false" buttonType="modal" modalId="weekendForm">
                    <table class="table table-bordered" id="table">
                        <thead class="thead">
                        <tr>
                            <th class="w-90">{{ _trans('common.SL') }}</th>
                            <th>{{ _trans('common.Name') }}</th>
                            <th>{{ _trans('common.Weekend') }}</th>
                            <th class="w-90">{{ _trans('common.Action') }}</th>
                        </tr>
                        </thead>
                        <tbody class="tbody">
                        @forelse ($collection ?? [] as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td class="text-capitalize">{{ @$row->name }}</td>
                                <td>
                                    <x-common.badge :status="$row->is_weekend == 1 ? 'Yes' : 'No'"
                                                    :data="['yes' => 'success', 'no' => 'info']"/>
                                </td>
                                <td class="text-center">
                                    <x-table.action>
                                        @if (hasPermission('weekend_update'))
                                            <a href="{{ route('weekendSetup.index', ['id' => $row->id]) }}"
                                               class="dropdown-item">
                                                <x-common.icons name="edit" class="text-title" size="16"
                                                                stroke-width="1.5"/>
                                                {{ _trans('common.Edit') }}
                                            </a>
                                        @endif

                                    </x-table.action>
                                </td>
                            </tr>
                        @empty
                            <x-table.empty :colspan="5"/>
                        @endforelse
                        </tbody>
                    </table>
                </x-table>
            </x-container>
        </div>
        @if (@$weekend->id)
            <x-inner-form-layout :title="@$formTitle" modalId="weekendForm" permission="weekend_update">
                <form action="{{ route('weekendSetup.update', @$weekend->id) }}" method="POST"
                      class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-92">
                    @csrf
                    <div class="row g-y-20 mb-30">
                        <x-form.input column="col-md-12" name="name" label="Day" value="{{ @$weekend->name }}"
                                      readonly :required="false" :readonly="true"></x-form.input>

                        <x-form.select column="col-md-12" name="is_weekend" label="Weekend" :required="true">
                            <option value="1" @selected(@$weekend->is_weekend == true)>Yes</option>
                            <option value="0" @selected(@$weekend->is_weekend == false)>No</option>
                        </x-form.select>
                    </div>
                    {{-- Form Buttons --}}
                    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
                        <div class="mx-4">
                            <x-form.button/>
                        </div>
                    </div>
                </form>
            </x-inner-form-layout>
        @endif
    </div>
@endsection
