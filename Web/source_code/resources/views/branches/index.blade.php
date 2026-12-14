@extends('layouts.app')
@section('title', @$title)
@section('content')
    <div class="row">
        <div class="{{ hasPermission('branch_create') ? 'col-xxl-9 col-xl-8 col-lg-12' : 'col-xxl-12' }}">
            <x-container :title="@$title" buttonType="modal" modalId="branchForm" permission="branch_create">
                <div class="row g-y-16 g-x-24 mb-3">
                    @forelse ($collection as $branch)
                        <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6 col-sm-6">
                            <div
                                class="ot-card border off-shadow credential-card radius-8 p-24 d-flex flex-column justify-content-between position-relative h-calc">
                                <div class="top-info">

                                    <div class="d-flex align-items-start justify-content-between gap-10 mb-16">
                                        <h3 class="text-16 fw-semibold mb-0">
                                            {{ $branch->name }}
                                        </h3>
                                        <div class="d-flex align-items-center gap-8">
                                            @if ($branch->is_main)
                                                <x-common.badge status="Main" :data="['main' => 'warning']"
                                                                class="fw-semibold"/>
                                            @endif
                                            <x-common.badge :status="@$branch->status" class="fw-semibold"/>
                                        </div>
                                    </div>

                                    <div class="card-details d-flex flex-column gap-10 mb-3">
                                        @if ($branch->email)
                                            <div class="d-flex align-items-center gap-10">
                                                <x-common.icons name="chat6" class="text-subtitle" size="18"
                                                                stroke-width="1.5"/>
                                                <p class="text-14 mb-0 fw-normal line-height-1">{{ $branch->email }}</p>
                                            </div>
                                        @endif
                                        @if ($branch->phone)
                                            <div class="d-flex align-items-center gap-10">
                                                <x-common.icons name="call" class="text-subtitle" size="18"
                                                                stroke-width="1.5"/>
                                                <p class="text-14 mb-0 fw-normal line-height-1">{{ $branch->phone }}</p>
                                            </div>
                                        @endif
                                        @if ($branch->address)
                                            <div class="d-flex align-items-center gap-10">
                                                <x-common.icons name="location" class="text-subtitle" size="18"
                                                                stroke-width="1.5"/>
                                                <p class="text-14 mb-0 fw-normal line-height-1">{{ $branch->address }}</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div
                                    class="note-widget-footer border-top pt-10 d-flex align-items-center justify-content-between flex-wrap gap-10">
                                    <div class="avatar-group">
                                        @forelse ($branch->users as $key => $user)
                                            <img src="{{ $user->avatar }}" alt="{{ $user->name }}"
                                                 title="{{ $user->name }}" class="avatar">
                                        @empty
                                            <x-common.icons name="user_minus" class="text-subtitle" size="20"
                                                            stroke-width="1.5"/>
                                        @endforelse

                                        @if ($branch->users_count > 3)
                                            <div class="more-count text-title">+{{ $branch->users_count - 3 }}</div>
                                        @endif
                                    </div>
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        @if (hasPermission('branch_update'))
                                            <a href="{{ route('branches.index', ['id' => $branch->id]) }}">
                                                <x-common.tyne-badge variant="primary" class="rounded-circle "
                                                                     size="icon">
                                                    <x-common.icons name="edit" class="" size="14"
                                                                    stroke-width="1.5"/>
                                                </x-common.tyne-badge>
                                            </a>

                                            @if (hasPermission('branch_delete'))
                                                <a href="javascript:void(0)"
                                                   onclick="__globalDelete(`{{ route('branches.destroy', $branch->id) }}`)"
                                                   class="">
                                                    <x-common.tyne-badge variant="destructive" class="rounded-circle "
                                                                         size="icon">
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
                    @empty
                        <div class="col-lg-12">
                            <div class="no-data-found-wrapper d-flex justify-content-center align-items-center h-60vh">
                                <div class="text-center m-auto">
                                    <img src="{{ asset('assets/images/empty.png') }}" alt="trustedhrm"
                                         class="mb-primary empty-table">
                                </div>
                            </div>
                        </div>
                    @endforelse
                </div>
                <x-table.pagination :data="$collection"/>
            </x-container>
        </div>

        <x-inner-form-layout :title="@$formTitle" modalId="branchForm" permission="branch_create">
            @include('branches.form', [
                'route' => @$data ? route('branches.update', @$data->id) : route('branches.store'),
                'type' => @$data ? 'PUT' : 'POST',
                'data' => @$data,
            ])
        </x-inner-form-layout>
    </div>
@endsection
