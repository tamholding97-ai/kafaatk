@extends('layouts.app')
@section('title', @$title)
@section('content')
    <x-container :title="@$title" buttonTitle="create" buttonRoute="{{ route('roles.create') }}"
                 permission="role_create">
        <div class="row g-y-16 mb-3">
            @foreach ($collection ?? [] as $row)
                <div class="col-xl-3">
                    <div class="ot-card border credential-card radius-8 p-24 d-flex flex-column h-calc">
                        <div class="d-flex align-items-center justify-content-between gap-10 mb-3">
                            <h3 class="text-16 fw-semibold overflow-hidden mb-0">Role : <span
                                    class="text-primary">{{ $row->name }}</span></h3>
                            <x-common.badge :status="@$row->status" class="fw-semibold"/>
                        </div>
                        <div class="note_body flex-grow-1 mb-3">
                            <p class="text-14  text-title lh-base mb-1"> {{ _trans('common.Total Permissions') }} :
                                <span class="action-icon radius-20 text-12 fw-bold px-2" variant="secendary"
                                      size="icon">
                                    {{ count(@$row->permissions->permissions) }}
                                </span>
                            </p>
                            <div class="text-14 text-subtile lh-base mb-4 d-flex align-items-center gap-10">
                                <div class="d-flex align-items-center gap-10">
                                    @if ($row->web_login)
                                        <div class="icon text-16 text-success">
                                            <i class="las la-check"></i>
                                        </div>
                                    @else
                                        <div class="icon text-16 text-danger">
                                            <i class="las la-times"></i>
                                        </div>
                                    @endif
                                    <label class="text-title fw-semibold">{{ _trans('common.Web Login') }}</label>
                                </div>
                            </div>
                            <div class="text-14  text-subtile lh-base mb-2 d-flex align-items-center gap-10">
                                <div class="d-flex align-items-center gap-10">
                                    @if ($row->web_login)
                                        <div class="icon text-16 text-success">
                                            <i class="las la-check"></i>
                                        </div>
                                    @else
                                        <div class="icon text-16 text-danger">
                                            <i class="las la-times"></i>
                                        </div>
                                    @endif
                                    <label class="text-title fw-semibold">{{ _trans('common.App Login') }}</label>
                                </div>
                            </div>
                        </div>
                        <div class="border-top mt-0 mb-16"></div>
                        <div class="note-widget-footer d-flex align-items-center flex-wrap gap-10">
                            <div class="flex-fill position-relative z-10">
                                <div class="avatar-group">
                                    @forelse ($row->users as $key => $user)
                                        <img src="{{ $user->avatar }}" alt="{{ $user->name }}" title="{{ $user->name }}"
                                             class="avatar">
                                    @empty
                                        <x-common.icons name="qr-code" class="text-subtitle" size="20"
                                                        stroke-width="1.5"/>
                                    @endforelse

                                    @if ($row->users_count > 3)
                                        <div class="more-count text-title">+{{ $row->users_count - 3 }}</div>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex align-items-center flex-wrap gap-2">
                                @if (hasPermission('role_update'))
                                    {{-- Edit Button --}}
                                    <a href="{{ route('roles.edit', $row->id) }}">
                                        <x-common.tyne-badge variant="primary"  class="rounded-circle" size="icon">
                                            <x-common.icons name="edit" class="" size="14"
                                                            stroke-width="1.5"/>
                                        </x-common.tyne-badge>
                                    </a>
                                    @if (hasPermission('role_delete'))
                                        {{-- Delete Button --}}
                                        <a href="javascript:void(0)"
                                           onclick="__globalDelete(`{{ route('roles.destroy', $row->id) }}`)"
                                           class="">
                                            <x-common.tyne-badge variant="destructive" class="rounded-circle" size="icon">
                                                <x-common.icons name="trash" class="" size="14"
                                                                stroke-width="1.5"/>
                                            </x-common.tyne-badge>
                                        </a>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="ot-pagination">
            {!! $collection->links() !!}
        </div>
    </x-container>
@endsection
