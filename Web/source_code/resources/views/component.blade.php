@extends('layouts.app')
@section('title', @$title)

@section('content')

    {{-- Badge --}}
    <div class="ot-card mb-3">
        <h3 class="card-title d-flex align-items-center gap-10">
            Badge/Status
        </h3>
        {{-- / --}}
        <div class="row g-y-20 mb-30">
            <div class="col-lg-12">
                <div class="d-flex flex-wrap gap-3">
                    <x-common.tyne-badge :data="['custom' => 'primary']" :status="'Custom'" variant="primary"/>
                    <x-common.tyne-badge :data="['new' => 'success']" :status="'New'" variant="success"/>
                    <x-common.tyne-badge :data="['urgent' => 'destructive']" :status="'Urgent'" variant="destructive"/>
                    <x-common.tyne-badge :data="['info' => 'info']" :status="'Info'" variant="info"/>
                    <x-common.tyne-badge :data="['secondary' => 'secondary']" :status="'Secondary'"
                                         variant="secondary"/>
                    <x-common.tyne-badge :data="['warning' => 'warning']" :status="'Warning'" variant="warning"/>
                    <x-common.tyne-badge :data="['A' => 'A']" :status="'A'" variant="destructive" size="icon"/>
                    <div class="wrapper d-flex gap-10 align-items-center">
                        {{-- only Check box --}}
                        <div class="check-box">
                            <div class="form-check">
                                <input class="form-check-input" id="0" onclick="" checked type="checkbox" name="0"
                                       value="0">
                            </div>
                        </div>

                        {{-- Switch --}}
                        <label class="switch">
                            <input type="checkbox" class="" data-name="" data-id="" name="" value="">
                            <span class="slider round"></span>
                        </label>
                        {{-- Check box with Text --}}
                        <div class="check-box">
                            <div class="form-check">
                                <input class="form-check-input role-child rounded-pill" type="checkbox"
                                       name="permissions[]"
                                       value="edit-user" id="edit-user" checked>
                                <label class="form-check-label cursor-pointer text-title fw-medium" for="edit-user">
                                    <i class="bi bi-check2-square text-info"></i>
                                    Check with Text
                                </label>
                            </div>
                        </div>

                        {{-- Radio Buttons --}}
                        <div class="d-flex gap-3 align-items-center">
                            <div class="radio-wrap cursor-pointer">
                                <input type="radio" id="001" name="radio-group" checked="">
                                <label for="001" class="text-title text-14 fw-medium">Radio style</label>
                            </div>
                            <div class="radio-wrap cursor-pointer">
                                <input type="radio" id="00" name="radio-group">
                                <label for="00" class="text-title text-14 fw-medium">Radio style</label>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            {{-- Badge with Icon --}}
            <div class="col-lg-12">

                <x-common.tyne-badge variant="success" class="radius-6 fw-semibold">
                    <div class="icon text-16 text-success">
                        <i class="las la-check"></i>
                    </div>
                    <span class="text-capitalize">approved</span>
                </x-common.tyne-badge>

                <x-common.tyne-badge variant="success" class="radius-6 fw-semibold">
                    <x-common.icons name="arrow_up" class="" size="14" stroke-width="1.5"/>
                    <span class="text-capitalize">up</span>
                </x-common.tyne-badge>


                <x-common.tyne-badge variant="destructive" class="radius-6 fw-semibold">
                    <x-common.icons name="arrow_down" class="" size="16" stroke-width="1.5"/>
                    <span class="text-capitalize">Down</span>
                </x-common.tyne-badge>
                <x-common.tyne-badge variant="destructive" class="radius-6 fw-semibold">
                    <x-common.icons name="trash" class="" size="16" stroke-width="1.5"/>
                    <span class="text-capitalize">Delete</span>
                </x-common.tyne-badge>

                <x-common.tyne-badge variant="success" class="radius-6 fw-semibold">
                    <x-common.icons name="eye" class="" size="16" stroke-width="1.5"/>
                    <span class="text-capitalize">view</span>
                </x-common.tyne-badge>


                <x-common.tyne-badge variant="warning" class="radius-6 fw-semibold">
                    <x-common.icons name="warning" class="" size="16" stroke-width="1.5"/>
                    <span class="text-capitalize">pending</span>
                </x-common.tyne-badge>

                <x-common.tyne-badge variant="primary" class="radius-6 fw-semibold">
                    <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                    <span class="text-capitalize">10 Min</span>
                </x-common.tyne-badge>

                <x-common.tyne-badge variant="primary" class="radius-6 fw-semibold">
                    <x-common.icons name="edit" class="" size="16" stroke-width="1.5"/>
                    <span class="text-capitalize">edit</span>
                </x-common.tyne-badge>
                <x-common.tyne-badge variant="secondary" class="radius-6 fw-semibold">
                    <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                    <span class="text-capitalize">10 Min</span>
                </x-common.tyne-badge>

            </div>
            {{-- Round Badge --}}
            <div class="col-lg-12">
                <a href="#">
                    <x-common.tyne-badge variant="warning" size="icon" class="rounded-circle">
                        <x-common.icons name="warning" class="" size="14" stroke-width="1.5"/>
                    </x-common.tyne-badge>
                </a>
                <a href="#">
                    <x-common.tyne-badge variant="success" size="icon" class="rounded-circle">
                        <x-common.icons name="eye" class="" size="14" stroke-width="2"/>
                    </x-common.tyne-badge>
                </a>
                <a href="#">
                    <x-common.tyne-badge variant="primary" size="icon" class="rounded-circle">
                        <x-common.icons name="edit" class="text-primary" size="14" stroke-width="2"/>
                    </x-common.tyne-badge>
                </a>
                <a href="#">
                    <x-common.tyne-badge variant="destructive" size="icon" class="rounded-circle">
                        <x-common.icons name="trash" class="" size="14" stroke-width="2"/>
                    </x-common.tyne-badge>
                </a>
            </div>
            <div class="col-lg-12">
                <span class="active-status d-inline-block"> success</span>
                <span class="de-active-status d-inline-block"> destructive</span>
                <span class="warning-active-status d-inline-block">warning</span>

            </div>
        </div>
        <div class="row mb-3">
            {{-- Modal & canvas --}}
            <h3 class="card-title d-flex align-items-center gap-10">
                Modal & canvas
            </h3>
            <div class="row">
                <div class="col-lg-12">
                    <div class="d-flex flex-wrap gap-3">

                        {{-- Modal Button --}}
                        <button class="btn-primary-outline" type="button" data-bs-toggle="modal"
                                data-bs-target="#modal_name">
                            {{ _trans('common.Modal component') }}
                        </button>

                        {{-- Canvas Button --}}
                        <button class="btn-primary-outline" type="button" data-bs-toggle="offcanvas"
                                data-bs-target="#canvas_name" aria-controls="offcanvasRight">
                            {{ _trans('common.Canvas component') }}
                        </button>

                        {{-- Pro Buttons --}}
                        <div class="d-flex gap-2 align-items-center">

                            <span class="badge text-bg-warning ml-auto mr-30 text-uppercase">Pro</span>
                            <span class="badge bg-black-gradient text-uppercase opacity-8">pro</span>
                        </div>
                        {{-- Tooltip --}}
                        <a href="#" class="cursor-pointer custom-tooltip-trigger" data-title="Note"
                           data-description="Theme quick brown fox jumps over the lazy dog"
                           data-image="{{ asset('assets/images/note.png') }}">
                            <x-common.tyne-badge variant="primary" class="radius-6 fw-semibold">
                                <x-common.icons name="eye" class="" size="16" stroke-width="1.5"/>
                                <span class="text-capitalize">Open Tooltip</span>
                            </x-common.tyne-badge>
                        </a>
                    </div>
                </div>
            </div>
            {{-- / --}}


        </div>
    </div>

    {{-- icon --}}
    <div class="ot-card mb-3">
        <h3 class="card-title d-flex align-items-center gap-10">
            SVG icon
            <p class="text-muted text-12 tyne-badge mb-0" variant="destructive">
                just click on the icon and it will be copied to your clipboard.

            </p>
        </h3>
        {{-- / --}}
        <div class="row">
            <div class="col-lg-12">

                <div class="d-flex flex-wrap gap-3 mb-3">
                <span class="copyable-icon" data-name="grid">
                    <x-common.icons name="grid" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="shield">
                    <x-common.icons name="shield" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="home3">
                    <x-common.icons name="home3" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="bank">
                    <x-common.icons name="bank" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="settings">
                    <x-common.icons name="settings" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="lock">
                    <x-common.icons name="lock" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="notification">
                    <x-common.icons name="notification" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="notification6">
                    <x-common.icons name="notification6" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="bookmark">
                    <x-common.icons name="bookmark" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="search">
                    <x-common.icons name="search" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="search1">
                    <x-common.icons name="search1" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <span class="copyable-icon" data-name="sun">
                    <x-common.icons name="sun" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="call">
                    <x-common.icons name="call" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="location">
                    <x-common.icons name="location" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="location-slash">
                    <x-common.icons name="location-slash" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="eye">
                    <x-common.icons name="eye" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                <span class="copyable-icon" data-name="eye-slash">
                    <x-common.icons name="eye-slash" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                <span class="copyable-icon" data-name="eye-slash">
                    <x-common.icons name="eye-slash" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                </div>

                <hr>

                <div class="d-flex flex-wrap gap-3 mb-3">
                <span class="copyable-icon" data-name="edit">
                    <x-common.icons name="edit" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="cart3">
                    <x-common.icons name="cart3" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="trash">
                    <x-common.icons name="trash" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="users">
                    <x-common.icons name="users" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="user-profile">
                    <x-common.icons name="user-profile" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="profile-edit">
                    <x-common.icons name="profile-edit" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="profile-2user">
                    <x-common.icons name="profile-2user" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="shapes">
                    <x-common.icons name="shapes" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="gift">
                    <x-common.icons name="gift" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="help">
                    <x-common.icons name="help" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="location1">
                    <x-common.icons name="location1" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="location2">
                    <x-common.icons name="location2" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="location3">
                    <x-common.icons name="location3" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="location4">
                    <x-common.icons name="location4" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="location5">
                    <x-common.icons name="location5" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                </div>
                <hr>


                <div class="d-flex flex-wrap gap-3 mb-3">
                <span class="copyable-icon" data-name="chart">
                    <x-common.icons name="chart" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="chart-analytics">
                    <x-common.icons name="chart-analytics" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="cpu">
                    <x-common.icons name="cpu" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="external-link">
                    <x-common.icons name="external-link" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>


                    <!-- Basic Icons -->
                    <span class="copyable-icon" data-name="send">
                    <x-common.icons name="send" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="plus">
                    <x-common.icons name="plus" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="plus3">
                    <x-common.icons name="plus3" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="add-circle">
                    <x-common.icons name="add-circle" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="add">
                    <x-common.icons name="add" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="minus">
                    <x-common.icons name="minus" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="closed-round">
                    <x-common.icons name="closed-round" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="closed-square">
                    <x-common.icons name="closed-square" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <span class="copyable-icon" data-name="layered-interface">
                    <x-common.icons name="layered-interface" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <!-- Media Icons -->
                    <span class="copyable-icon" data-name="play_circle">
                    <x-common.icons name="play_circle" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="calendar_play">
                    <x-common.icons name="calendar_play" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="play">
                    <x-common.icons name="play" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                </span>
                    <span class="copyable-icon" data-name="print">
                    <x-common.icons name="print" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <!-- User & Interface Icons -->
                    <span class="copyable-icon" data-name="user_minus">
                    <x-common.icons name="user_minus" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <span class="copyable-icon" data-name="warning">
                    <x-common.icons name="warning" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <!-- Data & Analytics Icons -->
                    <span class="copyable-icon" data-name="chart">
                    <x-common.icons name="chart" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="server">
                    <x-common.icons name="server" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="wallet_check">
                    <x-common.icons name="wallet_check" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <!-- Filter Icons -->
                    <span class="copyable-icon" data-name="filter">
                    <x-common.icons name="filter" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="filter_search">
                    <x-common.icons name="filter_search" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="filter_edit">
                    <x-common.icons name="filter_edit" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <!-- Layout Icons -->
                    <span class="copyable-icon" data-name="layout_grid">
                    <x-common.icons name="layout_grid" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="list_layout">
                    <x-common.icons name="list_layout" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                </div>
                <hr>

                <div class="d-flex flex-wrap gap-3">

                <span class="copyable-icon" data-name="download">
                    <x-common.icons name="download" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="upload">
                    <x-common.icons name="upload" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="arrow-right">
                    <x-common.icons name="arrow-right" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="login">
                    <x-common.icons name="login" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="login2">
                    <x-common.icons name="login2" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="external_link">
                    <x-common.icons name="external_link" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="upload">
                    <x-common.icons name="upload" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="timer_circle">
                    <x-common.icons name="timer_circle" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="export">
                    <x-common.icons name="export" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <span class="copyable-icon" data-name="image_upload">
                    <x-common.icons name="image_upload" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="hamburger">
                    <x-common.icons name="hamburger" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="arrow-left">
                    <x-common.icons name="arrow-left" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="arrow_right">
                    <x-common.icons name="arrow_right" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="arrow_up">
                    <x-common.icons name="arrow_up" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="arrow_down">
                    <x-common.icons name="arrow_down" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="arrow-right">
                    <x-common.icons name="arrow-right" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="arrows-vertical">
                    <x-common.icons name="arrows-vertical" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>


                    <span class="copyable-icon" data-name="arrow_left">
                    <x-common.icons name="arrow_left" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="arrow_right_alt">
                    <x-common.icons name="arrow_right_alt" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="chevron_down">
                    <x-common.icons name="chevron_down" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="chevron_up">
                    <x-common.icons name="chevron_up" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="circle_arrow_left">
                    <x-common.icons name="circle_arrow_left" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="branch-round">
                    <x-common.icons name="branch-round" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="circle_arrow_right">
                    <x-common.icons name="circle_arrow_right" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="circle_chevron_left">
                    <x-common.icons name="circle_chevron_left" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="circle_chevron_right">
                    <x-common.icons name="circle_chevron_right" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="arrow_loop">
                    <x-common.icons name="arrow_loop" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="refresh_left">
                    <x-common.icons name="refresh_left" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="refresh_right">
                    <x-common.icons name="refresh_right" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="humberMenu">
                    <x-common.icons name="humberMenu" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                </div>

                <hr>
                <div class="d-flex flex-wrap gap-3 mb-3">

                <span class="copyable-icon" data-name="crown">
                    <x-common.icons name="crown" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="crown2">
                    <x-common.icons name="crown2" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="crown3">
                    <x-common.icons name="crown3" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="text">
                    <x-common.icons name="text" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="heart">
                    <x-common.icons name="heart" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="bookmark">
                    <x-common.icons name="bookmark" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="refresh">
                    <x-common.icons name="refresh" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="bag">
                    <x-common.icons name="bag" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="coffee">
                    <x-common.icons name="coffee" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <span class="copyable-icon" data-name="search">
                    <x-common.icons name="search" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="filter">
                    <x-common.icons name="filter" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="export">
                    <x-common.icons name="export" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="time">
                    <x-common.icons name="time" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="calendar">
                    <x-common.icons name="calendar" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="credit-card">
                    <x-common.icons name="credit-card" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="task-check">
                    <x-common.icons name="task-check" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <span class="copyable-icon" data-name="dollar-circle">
                    <x-common.icons name="dollar-circle" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="card">
                    <x-common.icons name="card" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="money-square">
                    <x-common.icons name="money-square" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="hierarchy">
                    <x-common.icons name="hierarchy" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="personalcard">
                    <x-common.icons name="personalcard" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <span class="copyable-icon" data-name="document-copy">
                    <x-common.icons name="document-copy" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="qr-code">
                    <x-common.icons name="qr-code" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                </div>

                <hr>
                <div class="d-flex flex-wrap gap-3 mb-3">


                <span class="copyable-icon" data-name="notes6">
                    <x-common.icons name="notes6" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="text-document">
                    <x-common.icons name="text-document" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="chat">
                    <x-common.icons name="chat" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="chat6">
                    <x-common.icons name="chat6" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>


                    <span class="copyable-icon" data-name="notes2">
                    <x-common.icons name="notes2" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                    <span class="copyable-icon" data-name="notes3">
                    <x-common.icons name="notes3" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="deviceMessage">
                    <x-common.icons name="deviceMessage" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="message1">
                    <x-common.icons name="message1" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="message2">
                    <x-common.icons name="message2" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="message">
                    <x-common.icons name="message" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="coffee">
                    <x-common.icons name="coffee" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                </div>

                <hr>
                <div class="d-flex flex-wrap gap-3 mb-3">


                <span class="copyable-icon" data-name="Copy">
                    <x-common.icons name="Copy" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="json_file">
                    <x-common.icons name="json_file" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="export6">
                    <x-common.icons name="export6" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="ShieldTick">
                    <x-common.icons name="ShieldTick" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="ShieldSlash">
                    <x-common.icons name="ShieldSlash" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="language">
                    <x-common.icons name="language" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>
                    <span class="copyable-icon" data-name="language1">
                    <x-common.icons name="language1" class="text-subtitle" size="20" stroke-width="1.5"/>
                </span>

                </div>
            </div>
        </div>
    </div>


    {{-- Date Time & Calendar --}}
    <div class="row">
        <div class="col-lg-3">
            <x-form.tyne-datepicker-inline column="" name="dob" data-title="Title is here" class="border radius-8"
                                           data-date-format="dd-mm-yyyy" value="{{ old('dob', '01-01-2025') }}"/>
        </div>
        <div class="col-lg-4">
            <div class="ot-card mb-3 position-relative z-100">
                <h3 class="card-title d-flex align-items-center gap-10">
                    Date Picker
                </h3>
                <div class="row g-y-20">
                    <x-form.tyne-datepicker
                        name="dob" column="" label="Date Month Year" placeholder="Select Date"
                        data-date-format="dd-mm-yyyy"
                    />
                    <x-form.tyne-datepicker
                        name="month" column="" label=" Month" placeholder="Select a Month"
                        data-pick-level="2" data-date-format="mm" value="{{ old('dob', now()->format('Y-m')) }}"
                    />
                    <x-form.tyne-datepicker
                        name="dob" column="" label=" Year" placeholder="Select a Month"
                        data-pick-level="3" data-date-format="yyyy"
                        value="{{ old('dob', '2025') }}"/>
                    <x-form.input
                        type="time" column="" label="Date of Birth" name="birth_date"
                        value="{{ @$user->birth_date }}" required
                    ></x-form.input>
                    <x-form.tyne-timepicker
                        name="time" column="" label="Time" placeholder="Select Time"
                        data-time-format="h:mm p" data-interval="15" data-min-time="00:00"
                        data-max-time="23:59"
                        data-default-time="now" data-start-time="00:00" data-dynamic="false"
                        data-dropdown="true"
                        data-scrollbar="true"
                    />
                </div>
            </div>
        </div>
    </div>

    {{-- /Form Components --}}
    <div class="ot-card mb-3">
        <h3 class="card-title d-flex align-items-center gap-10 mb-25">
            Form Components
        </h3>
        <div class="row g-y-20">
            <x-form.input column="col-lg-4" label="Input box" name="input_box" value="{{ @$user->input_box }}">
            </x-form.input>
            <x-form.input type="date" column="col-lg-4 col-md-6" label="Time Picker" name="birth_date"
                          value="{{ @$user->birth_date }}" required></x-form.input>

            {{-- File Uploader --}}
            <x-form.file name="file" label="Attachment" id="3" value="" column="col-md-4 mb-3"></x-form.file>

            {{-- Multiple Select --}}
            <x-form.select name="user_ids[]" label="Multiple Select" class="select2" column="col-lg-4 col-md-6"
                           multiple>
                <option value="1" selected> multiple select</option>
                <option value="2"> multiple select</option>
                <option value="3"> multiple select</option>
                <option value="4"> multiple select</option>
            </x-form.select>


            <div class="col-lg-4 col-md-6">
                <label class="form-label">{{ _trans('common.Gender') }}</label>
                <select name="gender"
                        class="form-select demo-select2-placeholder {{ $errors->has('gender') ? 'is-invalid' : '' }} select2"
                        data-placeholder="{{ _trans('common.Choose One') }}">
                    <option value="" selected></option>
                    <option value="Male" {{ old('gender', @$user->gender) == 'Male' ? 'selected' : '' }}>
                        {{ _trans('common.Male') }}
                    </option>
                    <option value="Female" {{ old('gender', @$user->gender) == 'Female' ? 'selected' : '' }}>
                        {{ _trans('common.Female') }}</option>
                    <option value="Unisex" {{ old('gender', @$user->gender) == 'Unisex' ? 'selected' : '' }}>
                        {{ _trans('common.Unisex') }}</option>
                </select>
                @if ($errors->has('gender'))
                    <span class="error text-danger">{{ $errors->first('gender') }}</span>
                @endif
            </div>

            {{-- <div class="col-md-6">
            <label class="form-label">{{ _trans('common.Country') }}</label>
            <select name="country_id" class="form-control select2" id="_country_id"
                data-placeholder="{{ _trans('common.Choose One') }}">
                <option value="" selected disabled></option>
                @foreach ($data['countries'] as $id => $name)
                <option value="{{ $id }}" {{ old('country_id', @$user->country_id) == $id ? 'selected' : ''
                    }}>{{ $name }}
                </option>
                @endforeach
            </select>
            @if ($errors->has('country'))
            <span class="error text-danger">{{ $errors->first('country') }}</span>
            @endif
        </div> --}}

            <div class="col-lg-4 col-md-6">
                <label class="form-label">{{ _trans('common.Address') }}</label>
                <input type="text" name="address" placeholder="{{ _trans('common.Address') }}"
                       class="form-control ot-form-control ot-input" value="{{ old('address', @$user->address) }}">
                @if ($errors->has('address'))
                    <span class="error text-danger">{{ $errors->first('address') }}</span>
                @endif
            </div>

            <div class="col-lg-4 col-md-6">
                <label class="form-label">{{ _trans('common.Religion') }}</label>
                <select name="religion" id="religion" class="form-select select2">
                    <option disabled selected>{{ _trans('common.Choose One') }}</option>
                    <option value="Islam" {{ old('religion', @$user->religion) == 'Islam' ? 'selected' : '' }}>
                        {{ _trans('common.Islam') }}</option>
                    <option value="Hinduism" {{ old('religion', @$user->religion) == 'Hinduism' ? 'selected' : '' }}>
                        {{ _trans('common.Hinduism') }}</option>
                    <option value="Christianity" {{ old('religion', @$user->religion) == 'Christianity' ? 'selected' : ''
                    }}>
                        {{ _trans('common.Christianity') }}</option>
                    <option value="Buddhism" {{ old('religion', @$user->religion) == 'Buddhism' ? 'selected' : '' }}>
                        {{ _trans('common.Buddhism') }}</option>
                    <option value="Others" {{ old('religion', @$user->religion) == 'Others' ? 'selected' : '' }}>
                        {{ _trans('common.Others') }}</option>
                </select>
                @if ($errors->has('religion'))
                    <span class="error text-danger">{{ $errors->first('religion') }}</span>
                @endif
            </div>

            <div class="col-lg-4 col-md-6">
                <label class="form-label">{{ _trans('common.Marital Status') }}</label>
                <select name="marital_status" id="marital_status" class="form-select select2">
                    <option disabled selected>{{ _trans('common.Choose One') }}</option>
                    <option value="Married" {{ old('marital_status', @$user->marital_status) == 'Married' ? 'selected' : ''
                    }}>
                        {{ _trans('common.Married') }}</option>
                    <option value="Unmarried" {{ old('marital_status', @$user->marital_status) == 'Unmarried' ? 'selected' :
                    '' }}>
                        {{ _trans('common.Unmarried') }}</option>
                </select>
                @if ($errors->has('marital_status'))
                    <span class="error text-danger">{{ $errors->first('marital_status') }}</span>
                @endif
            </div>

            <div class="col-lg-4 col-md-6">
                <label class="form-label">{{ _trans('common.Blood Group') }}</label>
                <select name="blood_group" class="form-select select2">
                    <option disabled selected>{{ _trans('common.Choose One') }}</option>
                    @foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $group)
                        <option
                            value="{{ $group }}" {{ old('blood_group', @$user->blood_group) == $group ? 'selected' : '' }}>
                            {{ _trans("common.$group") }}
                        </option>
                    @endforeach
                </select>
                @if ($errors->has('blood_group'))
                    <span class="error text-danger">{{ $errors->first('blood_group') }}</span>
                @endif
            </div>

            <div class="col-lg-12 col-md-12 form-group mb-3">
                <label for="66" class="form-label">Text Area
                    <span class="text-danger">*</span>
                </label>
                <textarea name="" id="66" class="form-control" placeholder="" rows="3">    </textarea>

            </div>

            {{-- Buttons --}}
            <div class="col-md-12 text-right mt-3 mb-3 mr-5">
                <div class="form-group d-flex justify-content-end gap-10">
                    <button type="submit" class="btn-primary-outline">Update Now</button>
                    <button type="submit" class="btn-cancel-soft">Rejected</button>
                    <button type="submit" class="btn-danger-fill">Rejected</button>
                    <button type="submit" class="btn-approve-soft">Approved</button>
                    <button type="submit" class="btn-regular-soft">Update Now</button>
                    <button type="submit" class="btn-primary-fill">Update Now</button>
                </div>
            </div>

        </div>
    </div>
    {{-- / --}}

    {{-- List Item --}}
    <div class="row mb-3">
        <div class="col-lg-12">
            <div class="ot-card">

                {{-- Single Item --}}
                <a href="#" class="list-item border-top d-block mt-6 pt-6 hover-buttons hover-bg">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-20 p-3">
                        <div class="d-flex gap-6 flex-column">
                            <div class="d-flex align-items-center gap-10 flex-wrap mb-8">
                                <h4 class="mb-0 text-14 fw-semibold">July 2025 Monthly Payroll</h4>
                                <x-common.tyne-badge :data="['Completed' => 'success']" :status="'Completed'"
                                                     variant="success" class="fw-semibold radius-20 text-12"/>
                                <x-common.tyne-badge :data="['monthly' => 'primary']" :status="'Monthly'"
                                                     variant="primary"
                                                     class="fw-semibold radius-20 text-12"/>
                            </div>
                            <div class="d-flex align-items-center gap-16">
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="wallet_check" class="text-subtitle" size="16"
                                                    stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle">UUID <span
                                            class="fw-semibold text-title">1234567890</span></span>
                                </div>
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="users" class="text-subtitle" size="16" stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle"><span class="fw-semibold text-title">1250</span>
                                    Employees</span>
                                </div>
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="calendar" class="text-subtitle" size="16" stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle">01 Jul 2025 - 31 Jul 2025</span>
                                </div>
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="help" class="text-subtitle" size="16" stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle">Call Center</span>
                                </div>
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="shapes" class="text-subtitle" size="16" stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle">No Force</span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-16">
                            <span class="text-14 fw-semibold">$54202</span>
                            <button class="btn-primary-outline">
                                <x-common.icons name="eye" class="" size="20" stroke-width="1.5"/>
                                view details
                            </button>
                        </div>
                    </div>
                </a>
                {{-- /Single Item --}}
                {{-- Single Item --}}
                <a href="#" class="list-item border-top d-block mt-6 pt-6 hover-buttons hover-bg">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-20 p-3">
                        <div class="d-flex gap-6 flex-column">
                            <div class="d-flex align-items-center gap-10 flex-wrap mb-8">
                                <h4 class="mb-0 text-14 fw-semibold">July 2025 Monthly Payroll</h4>
                                <x-common.tyne-badge :data="['Completed' => 'success']" :status="'Completed'"
                                                     variant="success" class="fw-semibold radius-20 text-12"/>
                                <x-common.tyne-badge :data="['monthly' => 'primary']" :status="'Monthly'"
                                                     variant="primary"
                                                     class="fw-semibold radius-20 text-12"/>
                            </div>
                            <div class="d-flex align-items-center gap-16">
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="wallet_check" class="text-subtitle" size="16"
                                                    stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle">UUID <span
                                            class="fw-semibold text-title">1234567890</span></span>
                                </div>
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="users" class="text-subtitle" size="16" stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle"><span class="fw-semibold text-title">1250</span>
                                    Employees</span>
                                </div>
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="calendar" class="text-subtitle" size="16" stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle">01 Jul 2025 - 31 Jul 2025</span>
                                </div>
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="help" class="text-subtitle" size="16" stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle">Call Center</span>
                                </div>
                                <div class="d-flex align-items-center gap-6">
                                    <x-common.icons name="shapes" class="text-subtitle" size="16" stroke-width="1.5"/>
                                    <span class="text-12 text-subtitle">No Force</span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-16">
                            <span class="text-14 fw-semibold">$54202</span>
                            <button class="btn-primary-outline">
                                <x-common.icons name="eye" class="" size="20" stroke-width="1.5"/>
                                view details
                            </button>
                        </div>
                    </div>
                </a>
                {{-- /Single Item --}}

            </div>
        </div>
    </div>


    <div class="row mb-3">
        <div class="col-lg-12">
            <div class="ot-card">
                <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
                    <div class="dashboard-heading-wrapper d-flex gap-10">
                        <img
                            src="https://onest-hrm.test/storage/uploads/2025/07/21/avatar/images/1753071818-687dc0cadd02d.webp"
                            alt="onest-hrm" class="w-80 h-80 rounded-circle object-fit-cover bg-primary">
                        <div class="dashboard-heading">
                            <h3 class="title fw-semi-semibold mb-0"> Welcome </h3>
                            <span class="user-title text-primary text-20 fw-light">Super Admin</span>
                            <p class="paragraph">Super admin</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                total employees</p>
                            <h6 class="title text-success text-20 fw-semibold mb-8"> 16</h6>
                            <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                100%
                                of total Employees
                            </p>
                        </div>
                    </div>

                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                today’s present
                            </p>
                            <h6 class="title text-primary text-20 fw-semibold mb-8">0</h6>
                            <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                0%
                                of total Employees
                            </p>
                        </div>
                    </div>

                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                today’s absentees
                            </p>
                            <h6 class="title text-danger text-20 fw-semibold mb-8">16</h6>
                            <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                100%
                                of total Employees
                            </p>
                        </div>
                    </div>

                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                Break
                            </p>
                            <h6 class="title text-warning text-20 fw-semibold mb-8">0</h6>
                            <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                0%
                                of total Employees
                            </p>
                        </div>
                    </div>

                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                on leave
                            </p>
                            <h6 class="title text-info text-20 fw-semibold mb-8">0</h6>
                            <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                0%
                                of total Employees
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="ot-card bg-primary-soft border mb-3">
        <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">

                    <h6 class="title text-20 text-primary fw-bold mb-6">30 Days</h6>
                    <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Working Days</p>
                </div>
            </div>
            <span class="line-style"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-20 text-success fw-bold mb-6">025 Hours</h6>
                    <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Working Hours</p>
                </div>
            </div>
            <span class="line-style"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-20 text-info fw-bold mb-6">1 Hours</h6>
                    <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Overtime</p>
                </div>
            </div>
            <span class="line-style"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-20 text-danger fw-bold mb-6">0 Min</h6>
                    <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Tardy</p>
                </div>
            </div>
            <span class="line-style"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-20 text-warning fw-bold mb-6">0 Days</h6>
                    <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Leave</p>
                </div>
            </div>
            <span class="line-style"></span>
            <div class="user-related-info-item d-flex align-items-center gap-10">
                <div class="contents">
                    <h6 class="title text-20 text-danger fw-bold mb-6">0 Hours</h6>
                    <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Late</p>
                </div>
            </div>

        </div>
    </div>

    <div class="col-lg-12">
        {{-- Time Log --}}
        <div class="ot-card mb-3">
            <div class="single-days-time-log border p-3 mb-24 rounded-3">
                <div class="d-flex align-items-start justify-content-between gap-10 mb-20">
                    <h5 class="card-title mb-0">Today Working</h5>
                    <span class="fw-semibold">Total working : <span class="text-success">06:31:00</span></span>
                </div>
                <div class="attendance-summary">
                    <div class="time-section check-in">
                        <strong>09:12 AM</strong>
                        <span>Check In</span>
                    </div>
                    <span class="line-style2"></span>

                    <div class="flex-fill">
                        <div class="timeline pl-0 flex w-full pt-0 bg-primary p-0">
                            <div class="block late" style="width: 22.64%;"
                                 title="Late: 12:00 AM - 09:12 AM Late arrival">
                                Late
                            </div>
                            <div class="block working" style="width: 110.72%;" title="Working: 09:12 AM - 11:00 AM ">
                                Working
                            </div>

                            <div class="block break" style="width: 10.66%;" title="Break: 03:38 PM - 04:05 PM ">
                                Break
                            </div>
                            <div class="block working" style="width: 80.16%;" title="Working: 04:05 PM - 05:09 PM ">
                                Working
                            </div>
                            <div class="block late" style="width: 19.42%;"
                                 title="Left Early: 05:09 PM - 11:59 PM Checked out before scheduled end">
                                Left Early
                            </div>
                        </div>

                        <div class="time-labels flex justify-between text-xs mt-2">
                            <span>12:00 AM</span>
                            <span>02:00 AM</span>
                            <span>05:00 AM</span>
                            <span>07:00 AM</span>
                            <span>10:00 AM</span>
                            <span>12:00 PM</span>
                            <span>02:00 PM</span>
                            <span>05:00 PM</span>
                            <span>07:00 PM</span>
                            <span>10:00 PM</span>
                            <span>11:59 PM</span>
                        </div>
                    </div>

                    <span class="line-style2"></span>
                    <div class="time-section check-out">
                        <strong>05:09 PM</strong>
                        <span>Check Out</span>
                    </div>
                    <span class="line-style2"></span>
                    <div class="time-section duration">
                        <strong></strong>
                        <span>Duration</span>
                    </div>
                </div>
            </div>
        </div>
        {{-- / --}}


        <div class="row mb-3">
            <div class="col-lg-12">
                <div class="ot-card">
                    <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
                        <div class="dashboard-heading-wrapper d-flex gap-10">
                            <img
                                src="https://onest-hrm.test/storage/uploads/2025/07/21/avatar/images/1753071818-687dc0cadd02d.webp"
                                alt="onest-hrm" class="w-80 h-80 rounded-circle object-fit-cover bg-primary">
                            <div class="dashboard-heading">
                                <h3 class="title fw-semi-semibold mb-0"> Welcome </h3>
                                <span class="user-title text-primary text-20 fw-light">Super Admin</span>
                                <p class="paragraph">Super admin</p>
                            </div>
                        </div>
                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                    total employees</p>
                                <h6 class="title text-success text-20 fw-semibold mb-8"> 16</h6>
                                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                    100%
                                    of total Employees
                                </p>
                            </div>
                        </div>

                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                    today’s present
                                </p>
                                <h6 class="title text-primary text-20 fw-semibold mb-8">0</h6>
                                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                    0%
                                    of total Employees
                                </p>
                            </div>
                        </div>

                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                    today’s absentees
                                </p>
                                <h6 class="title text-danger text-20 fw-semibold mb-8">16</h6>
                                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                    100%
                                    of total Employees
                                </p>
                            </div>
                        </div>

                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                    Break
                                </p>
                                <h6 class="title text-warning text-20 fw-semibold mb-8">0</h6>
                                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                    0%
                                    of total Employees
                                </p>
                            </div>
                        </div>

                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <p class="paragraph mb-10 text-title text-capitalize fw-semibold">
                                    on leave
                                </p>
                                <h6 class="title text-info text-20 fw-semibold mb-8">0</h6>
                                <p class="paragraph text-12 text-subtitle text-capitalize  mb-0 ">
                                    0%
                                    of total Employees
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ot-card bg-primary-soft border mb-3">

            <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">

                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">

                        <h6 class="title text-20 text-primary fw-bold mb-6">30 Days</h6>
                        <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Working Days</p>
                    </div>
                </div>
                <span class="line-style"></span>
                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <h6 class="title text-20 text-success fw-bold mb-6">025 Hours</h6>
                        <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Working Hours</p>
                    </div>
                </div>
                <span class="line-style"></span>
                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <h6 class="title text-20 text-info fw-bold mb-6">1 Hours</h6>
                        <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Overtime</p>
                    </div>
                </div>
                <span class="line-style"></span>
                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <h6 class="title text-20 text-danger fw-bold mb-6">0 Min</h6>
                        <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Tardy</p>
                    </div>
                </div>
                <span class="line-style"></span>
                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <h6 class="title text-20 text-warning fw-bold mb-6">0 Days</h6>
                        <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Leave</p>
                    </div>
                </div>
                <span class="line-style"></span>
                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <h6 class="title text-20 text-danger fw-bold mb-6">0 Hours</h6>
                        <p class="paragraph mb-0 text-title fw-medium text-capitalize">Total Late</p>
                    </div>
                </div>

            </div>
        </div>
    </div>
    {{-- / --}}

    {{-- Card --}}
    <div class="ot-card">
        <div class="col-lg-12">
            <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                <span>Today Time Log</span>
            </h3>
            <div class="ot-card box-shadow-primary mb-24 border-left-success radius-4 p-30">
                <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title text-16 fw-bold mb-8">
                                0h 0m</h6>
                            <p class="paragraph mb-0 text-subtitle">
                                Late In Time</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title text-16 fw-bold mb-8">
                                0h 0m
                            </h6>
                            <p class="paragraph mb-0 text-subtitle">
                                Early in time
                            </p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title text-16 fw-bold mb-8">
                                0h 0m
                            </h6>
                            <p class="paragraph mb-0 text-subtitle">
                                Break Time</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title text-16 fw-bold mb-8">
                                0h 0m
                            </h6>
                            <p class="paragraph mb-0 text-subtitle">
                                Total Working Time</p>
                        </div>
                    </div>

                    <a href="https://onest-hrm.test/admin/profile?slug=time-log"
                       class="btn-approve-soft border-0 dashboard-btn-soft-success fw-semibold">View profile</a>
                </div>
            </div>
        </div>


        <div class="col-lg-12">
            <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                <span>This Month</span>
            </h3>
            <div class="ot-card box-shadow-primary border-left-primary radius-4 p-30">
                <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20 mb-22">

                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    16 Days
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    Working</p>
                            </div>
                        </div>
                    </div>

                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title text-16 fw-bold mb-8">
                                89h 0m
                            </h6>
                            <p class="paragraph mb-0 text-subtitle">
                                Worked Time</p>
                        </div>
                    </div>

                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title text-16 fw-bold mb-8">
                                5h 17m
                            </h6>
                            <p class="paragraph mb-0 text-subtitle">
                                Over Time</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title text-16 fw-bold mb-8">
                                11h 27m
                            </h6>
                            <p class="paragraph mb-0 text-subtitle">
                                Break Time</p>
                        </div>
                    </div>

                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title text-16 fw-bold mb-8">0 - Days
                            </h6>
                            <p class="paragraph mb-0 text-subtitle">
                                Total Leaves</p>
                        </div>
                    </div>
                    <a href="https://onest-hrm.test/admin/profile?slug=monthly-report"
                       class="btn-regular-soft border-0 dashboard-btn-soft-primary fw-semibold">View report</a>
                </div>
                <div class="d-flex align-items-center gap-8">
                    <div class="icon icon-size-16 fw-semibold text-subtitle line-height-1">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none">
                            <path
                                d="M12 22.75C6.07 22.75 1.25 17.93 1.25 12S6.07 1.25 12 1.25 22.75 6.07 22.75 12 17.93 22.75 12 22.75Zm0-20C6.9 2.75 2.75 6.9 2.75 12S6.9 21.25 12 21.25s9.25-4.15 9.25-9.25S17.1 2.75 12 2.75Z"
                                fill="currentColor"></path>
                            <path
                                d="M12 13.75c-.41 0-.75-.34-.75-.75V8c0-.41.34-.75.75-.75s.75.34.75.75v5c0 .41-.34.75-.75.75ZM12 16.999c-.13 0-.26-.03-.38-.08s-.23-.12-.33-.21c-.09-.1-.16-.2-.21-.33a.995.995 0 0 1-.08-.38c0-.13.03-.26.08-.38s.12-.23.21-.33c.1-.09.21-.16.33-.21a1 1 0 0 1 .76 0c.12.05.23.12.33.21.09.1.16.21.21.33.05.12.08.25.08.38s-.03.26-.08.38c-.05.13-.12.23-.21.33-.1.09-.21.16-.33.21-.12.05-.25.08-.38.08Z"
                                fill="currentColor"></path>
                        </svg>
                    </div>
                    <p class="text-subtitle text-normal text-14 mb-0 line-height-1">
                        Monthly working report &amp; schedule summary
                    </p>
                </div>
            </div>
        </div>
    </div>
    {{-- / --}}


    {{-- Text Editor --}}
    <div class="ot-card mb-3">
        <div class="row">
            <div class="col-lg-12">
                <x-form.editor name="description" label="Text Editor" :value="@$award->description"/>
            </div>
        </div>
    </div>
    {{-- --}}

    <div class="row g-y-16 mb-16">
        <div class="col-lg-12">
            <div class="ot-card">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    <div class="icon icon-size-22 text-primary line-height-1">
                        <x-common.icons name="calendar" class="text-primary" size="20" stroke-width="1.5"/>
                    </div>
                    <span>Total Present Summary</span>
                </h3>
                <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">

                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-semibold mb-6">35</h6>
                            <p class="paragraph mb-0 text-title">Total Projects</p>
                        </div>
                    </div>
                    <span class="line-style"></span>


                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-semibold mb-6">12</h6>
                            <p class="paragraph mb-0 text-title">Total Tasks</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-semibold mb-6">00</h6>
                            <p class="paragraph mb-0 text-title">Total Travel Plan</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-semibold mb-6">03</h6>
                            <p class="paragraph mb-0 text-title">Total Appointment</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-semibold mb-6">09</h6>
                            <p class="paragraph mb-0 text-title">Total Meeting</p>
                        </div>
                    </div>
                    <span class="line-style"></span>
                    <div class="user-related-info-item d-flex align-items-center gap-10">
                        <div class="contents">
                            <h6 class="title fw-semibold mb-6">05</h6>
                            <p class="paragraph mb-0 text-title">Total Absent</p>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-8 mt-20">
                    <x-common.icons name="warning" class="text-subtitle" size="16" stroke-width="1.5"/>
                    <p class="text-subtitle text-capitalize text-14 mb-0 line-height-1">
                        Monthly working report summary
                    </p>
                </div>
            </div>
        </div>


        {{-- Professional info --}}
        <div class="ot-card professional-info mb-3  ">
            <h3 class="card-title">Professional info</h3>
            <div class="listing-wrapper column-count-3 ml-20 mr-20">

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M21.97 18.33c0 .36-.08.73-.25 1.09-.17.36-.39.7-.68 1.02-.49.54-1.03.93-1.64 1.18-.6.25-1.25.38-1.95.38-1.02 0-2.11-.24-3.26-.73s-2.3-1.15-3.44-1.98a28.75 28.75 0 0 1-3.28-2.8 28.414 28.414 0 0 1-2.79-3.27c-.82-1.14-1.48-2.28-1.96-3.41C2.24 8.67 2 7.58 2 6.54c0-.68.12-1.33.36-1.93.24-.61.62-1.17 1.15-1.67C4.15 2.31 4.85 2 5.59 2c.28 0 .56.06.81.18.26.12.49.3.67.56l2.32 3.27c.18.25.31.48.4.7.09.21.14.42.14.61 0 .24-.07.48-.21.71-.13.23-.32.47-.56.71l-.76.79c-.11.11-.16.24-.16.4 0 .08.01.15.03.23.03.08.06.14.08.2.18.33.49.76.93 1.28.45.52.93 1.05 1.45 1.58.54.53 1.06 1.02 1.59 1.47.52.44.95.74 1.29.92.05.02.11.05.18.08.08.03.16.04.25.04.17 0 .3-.06.41-.17l.76-.75c.25-.25.49-.44.72-.56.23-.14.46-.21.71-.21.19 0 .39.04.61.13.22.09.45.22.7.39l3.31 2.35c.26.18.44.39.55.64.1.25.16.5.16.78Z"
                            stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10"></path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Phone</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">+1234567890</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M8 2v3M16 2v3M3.5 9.09h17M21 8.5V17c0 3-1.5 5-5 5H8c-3.5 0-5-2-5-5V8.5c0-3 1.5-5 5-5h8c3.5 0 5 2 5 5Z"
                            stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                        <path
                            d="M15.695 13.7h.009M15.695 16.7h.009M11.995 13.7h.01M11.995 16.7h.01M8.294 13.7h.01M8.294 16.7h.01"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Joined</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">01-01-2020</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M6.88 18.15v-2.07M12 18.15v-4.14M17.12 18.15v-6.22M17.12 5.85l-.46.54a18.882 18.882 0 0 1-9.78 6.04"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round"></path>
                        <path d="M14.19 5.85h2.93v2.92" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                              stroke-linejoin="round"></path>
                        <path d="M9 22h6c5 0 7-2 7-7V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7Z" stroke="currentColor"
                              stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Employee Status</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">permanent</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10 M13 11l8.2-8.2M22 6.83V2h-4.83"
                              stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>

                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Designation</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">N/A</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path d="M2 2v17c0 1.66 1.34 3 3 3h17" stroke="currentColor" stroke-width="1.5"
                              stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>
                        <path d="m5 17 4.59-5.36c.76-.88 2.11-.94 2.93-.11l.95.95c.82.82 2.17.77 2.93-.11L21 7"
                              stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                              stroke-linejoin="round"></path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Reporting Manager</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">N/A</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path d="M9.5 3.2h5c3.8 0 7 3.1 7 7 0 3.8-3.1 7-7 7h-11" stroke="currentColor"
                              stroke-width="1.5"
                              stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"></path>
                        <path d="M3.2 6.8h10.6c2 0 3.7 1.7 3.7 3.7s-1.7 3.7-3.7 3.7H8M8.5 10.8h-3M6.5 20.8h-4"
                              stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                              stroke-linejoin="round"></path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Shift</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">Morning Shift (09:00 AM -
                        05:00 PM)</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M8.672 14.33c0 1.29.99 2.33 2.22 2.33h2.51c1.07 0 1.94-.91 1.94-2.03 0-1.22-.53-1.65-1.32-1.93l-4.03-1.4c-.79-.28-1.32-.71-1.32-1.93 0-1.12.87-2.03 1.94-2.03h2.51c1.23 0 2.22 1.04 2.22 2.33M12 6v12"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>

                        <path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10Z"
                              stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Payslip Type</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">monthly</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M6.7 18H4.15C2.72 18 2 17.28 2 15.85V4.15C2 2.72 2.72 2 4.15 2h4.3c1.43 0 2.15.72 2.15 2.15V6"
                            stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                        <path
                            d="M17.37 8.42v11.16c0 1.61-.8 2.42-2.41 2.42H9.12c-1.61 0-2.42-.81-2.42-2.42V8.42C6.7 6.81 7.51 6 9.12 6h5.84c1.61 0 2.41.81 2.41 2.42Z"
                            stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                        <path
                            d="M13.4 6V4.15c0-1.43.72-2.15 2.15-2.15h4.3C21.28 2 22 2.72 22 4.15v11.7c0 1.43-.72 2.15-2.15 2.15h-2.48M10 11h4M10 14h4M12 22v-3"
                            stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Department</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">Executive</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M21.08 8.58v6.84c0 1.12-.6 2.16-1.57 2.73l-5.94 3.43c-.97.56-2.17.56-3.15 0l-5.94-3.43a3.15 3.15 0 0 1-1.57-2.73V8.58c0-1.12.6-2.16 1.57-2.73l5.94-3.43c.97-.56 2.17-.56 3.15 0l5.94 3.43c.97.57 1.57 1.6 1.57 2.73Z"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>

                        <path
                            d="M12 11a2.33 2.33 0 1 0 0-4.66A2.33 2.33 0 0 0 12 11ZM16 16.66c0-1.8-1.79-3.26-4-3.26s-4 1.46-4 3.26"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Gender</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">female</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path d="M12 18.5a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13Z" stroke="currentColor"
                              stroke-width="1.5"
                              stroke-linecap="round" stroke-linejoin="round"></path>
                        <path
                            d="m19.14 19.14-.13-.13m0-14.02.13-.13-.13.13ZM4.86 19.14l.13-.13-.13.13ZM12 2.08V2v.08ZM12 22v-.08.08ZM2.08 12H2h.08ZM22 12h-.08.08ZM4.99 4.99l-.13-.13.13.13Z"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Blood Group</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">AB-</span>
                </span>
                </div>


                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12s4.48 10 10 10 M8 3h1a28.424 28.424 0 0 0 0 18H8M15 3c.97 2.92 1.46 5.96 1.46 9 M3 16v-1c2.92.97 5.96 1.46 9 1.46M3 9a28.424 28.424 0 0 1 18 0 m19.21 15.74-3.54 3.54c-.14.14-.27.4-.3.59l-.19 1.35c-.07.49.27.83.76.76l1.35-.19c.19-.03.46-.16.59-.3l3.54-3.54c.61-.61.9-1.32 0-2.22-.89-.89-1.6-.6-2.21.01Z M18.7 16.25c.3 1.08 1.14 1.92 2.22 2.22"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>

                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Country</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">Cayman Islands</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M2.07 4.6c.8-3.46 6.01-3.46 6.8 0 .47 2.03-.82 3.75-1.94 4.82-.82.78-2.11.77-2.93 0C2.89 8.35 1.6 6.63 2.07 4.6ZM15.07 16.6c.8-3.46 6.04-3.46 6.84 0 .47 2.03-.82 3.75-1.95 4.82-.82.78-2.12.77-2.94 0-1.13-1.07-2.42-2.79-1.95-4.82Z M12 5h2.68c1.85 0 2.71 2.29 1.32 3.51L8.01 15.5C6.62 16.71 7.48 19 9.32 19H12 M12 5h2.68c1.85 0 2.71 2.29 1.32 3.51L8.01 15.5C6.62 16.71 7.48 19 9.32 19H12"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>

                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Religion</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">None</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M22 15V9c0-5-2-7-7-7H9C4 2 2 4 2 9v6c0 5 2 7 7 7h6c5 0 7-2 7-7ZM2.52 7.11h18.96M8.52 2.11v4.86M15.48 2.11v4.41"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>

                        <path
                            d="M9.75 14.45v-1.2c0-1.54 1.09-2.17 2.42-1.4l1.04.6 1.04.6c1.33.77 1.33 2.03 0 2.8l-1.04.6-1.04.6c-1.33.77-2.42.14-2.42-1.4v-1.2 0Z"
                            stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Marital Status</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">Married</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M8 2v3M16 2v3M3.5 9.09h17M21 8.5V17c0 3-1.5 5-5 5H8c-3.5 0-5-2-5-5V8.5c0-3 1.5-5 5-5h8c3.5 0 5 2 5 5Z"
                            stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                            stroke-linejoin="round"></path>
                        <path
                            d="M15.695 13.7h.009M15.695 16.7h.009M11.995 13.7h.01M11.995 16.7h.01M8.294 13.7h.01M8.294 16.7h.01"
                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Date of Birth</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">N/A</span>
                </span>
                </div>

                <div class="d-flex align-items-start gap-15 mb-8">
                    <svg class="type-icon text-subtitle flex-shrink-0 mt-1" xmlns="http://www.w3.org/2000/svg"
                         width="20"
                         height="20" viewBox="0 0 24 24" fill="none">
                        <path d="M12 13.43a3.12 3.12 0 1 0 0-6.24 3.12 3.12 0 0 0 0 6.24Z" stroke="currentColor"
                              stroke-width="1.5"></path>
                        <path
                            d="M3.62 8.49c1.97-8.66 14.8-8.65 16.76.01 1.15 5.08-2.01 9.38-4.78 12.04a5.193 5.193 0 0 1-7.21 0c-2.76-2.66-5.92-6.97-4.77-12.05Z"
                            stroke="currentColor" stroke-width="1.5"></path>
                    </svg>
                    <span class="on-half-expanded fw-medium">
                    <span class="text-subtitle fw-regular line-height-1">Address</span><br>
                    <span class="text-capitalize text-14 fw-semibold line-height-1">183 Gaston Villages Apt. 142
                        South Rhiannonview, CA 90734</span>
                </span>
                </div>

            </div>
        </div>
        {{-- / --}}


        {{-- Today Activity --}}
        <div class="row mb-3">
            <div class="col-lg-4">
                <div class="ot-card h-calc">
                    <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                        <span>working Schedule</span>
                    </h3>
                    <div class="working-schedule-wrapper">
                        <div class="working-schedule-days d-flex gap-10 mb-30">

                            <div
                                class="working-schedule-day active d-flex flex-column align-items-center justify-content-center flex-fill">
                                <span class="day-name">Mo</span>
                                <span class="day-date">19</span>
                            </div>
                            <div
                                class="working-schedule-day active d-flex flex-column align-items-center justify-content-center flex-fill">
                                <span class="day-name">Tu</span>
                                <span class="day-date">20</span>
                            </div>
                            <div
                                class="working-schedule-day active d-flex flex-column align-items-center justify-content-center flex-fill">
                                <span class="day-name">We</span>
                                <span class="day-date">21</span>
                            </div>
                            <div
                                class="working-schedule-day active d-flex flex-column align-items-center justify-content-center flex-fill">
                                <span class="day-name">Th</span>
                                <span class="day-date">22</span>
                            </div>
                            <div
                                class="working-schedule-day active d-flex flex-column align-items-center justify-content-center flex-fill">
                                <span class="day-name">Fr</span>
                                <span class="day-date">23</span>
                            </div>
                            <div
                                class="working-schedule-day  d-flex flex-column align-items-center justify-content-center flex-fill">
                                <span class="day-name">Sa</span>
                                <span class="day-date">24</span>
                            </div>
                            <div
                                class="working-schedule-day  d-flex flex-column align-items-center justify-content-center flex-fill">
                                <span class="day-name">Su</span>
                                <span class="day-date">25</span>
                            </div>
                        </div>


                        <div class="working-schedule-list d-flex flex-column gap-4 overflow-y-auto hide-scroll ">

                            <div class="working-schedule-item d-flex align-items-center ">
                                <div class="vertical-bar" variant="danger"></div>
                                <div class="working-schedule-item-content flex-fill">
                                    <h4 class="schedule-title text-16 fw-semibold text-title mb-0 line-clamp-1">
                                        12:30 PM - 01:30 PM
                                    </h4>
                                    <p
                                        class="schedule-description text-14 fw-normal mb-1 mt-1 whitespace-nowrap line-clamp-1">
                                        HRM Dashboard UI UX Design
                                    </p>
                                    <p class="lead-text text-14 fw-normal mb-0 text-subtitle ">Lead by
                                        <strong class="text-subtitle">Mr.ABC</strong>
                                    </p>
                                </div>
                                <div class="working-schedule-item-actions">
                                    <a href="#" class="text-14 fw-semibold text-title text-capitalize hover-primary ">
                                        View
                                    </a>
                                </div>
                            </div>


                            <div class="working-schedule-item d-flex align-items-center ">
                                <div class="vertical-bar" variant="primary"></div>
                                <div class="working-schedule-item-content flex-fill">
                                    <h4 class="schedule-title text-16 fw-semibold text-title mb-0 line-clamp-1">
                                        12:30 PM - 01:30 PM
                                    </h4>
                                    <p
                                        class="schedule-description text-14 fw-normal mb-1 mt-1 whitespace-nowrap line-clamp-1">
                                        HRM Dashboard UI UX Design
                                    </p>
                                    <p class="lead-text text-14 fw-normal mb-0 text-subtitle ">Lead by
                                        <strong class="text-subtitle">Mr.ABC</strong>
                                    </p>
                                </div>
                                <div class="working-schedule-item-actions">
                                    <a href="#" class="text-14 fw-semibold text-title text-capitalize hover-primary ">
                                        View
                                    </a>
                                </div>
                            </div>


                            <div class="working-schedule-item d-flex align-items-center ">
                                <div class="vertical-bar" variant="warning"></div>
                                <div class="working-schedule-item-content flex-fill">
                                    <h4 class="schedule-title text-16 fw-semibold text-title mb-0 line-clamp-1">
                                        12:30 PM - 01:30 PM
                                    </h4>
                                    <p
                                        class="schedule-description text-14 fw-normal mb-1 mt-1 whitespace-nowrap line-clamp-1">
                                        HRM Dashboard UI UX Design
                                    </p>
                                    <p class="lead-text text-14 fw-normal mb-0 text-subtitle ">Lead by
                                        <strong class="text-subtitle">Mr.ABC</strong>
                                    </p>
                                </div>
                                <div class="working-schedule-item-actions">
                                    <a href="#" class="text-14 fw-semibold text-title text-capitalize hover-primary ">
                                        View
                                    </a>
                                </div>
                            </div>


                            <div class="working-schedule-item d-flex align-items-center ">
                                <div class="vertical-bar" variant="danger"></div>
                                <div class="working-schedule-item-content flex-fill">
                                    <h4 class="schedule-title text-16 fw-semibold text-title mb-0 line-clamp-1">
                                        12:30 PM - 01:30 PM
                                    </h4>
                                    <p
                                        class="schedule-description text-14 fw-normal mb-1 mt-1 whitespace-nowrap line-clamp-1">
                                        HRM Dashboard UI UX Design
                                    </p>
                                    <p class="lead-text text-14 fw-normal mb-0 text-subtitle ">Lead by
                                        <strong class="text-subtitle">Mr.ABC</strong>
                                    </p>
                                </div>
                                <div class="working-schedule-item-actions">
                                    <a href="#" class="text-14 fw-semibold text-title text-capitalize hover-primary ">
                                        View
                                    </a>
                                </div>
                            </div>


                            <div class="working-schedule-item d-flex align-items-center ">
                                <div class="vertical-bar" variant="primary"></div>
                                <div class="working-schedule-item-content flex-fill">
                                    <h4 class="schedule-title text-16 fw-semibold text-title mb-0 line-clamp-1">
                                        12:30 PM - 01:30 PM
                                    </h4>
                                    <p
                                        class="schedule-description text-14 fw-normal mb-1 mt-1 whitespace-nowrap line-clamp-1">
                                        HRM Dashboard UI UX Design
                                    </p>
                                    <p class="lead-text text-14 fw-normal mb-0 text-subtitle ">Lead by
                                        <strong class="text-subtitle">Mr.ABC</strong>
                                    </p>
                                </div>
                                <div class="working-schedule-item-actions">
                                    <a href="#" class="text-14 fw-semibold text-title text-capitalize hover-primary ">
                                        View
                                    </a>
                                </div>
                            </div>


                            <div class="working-schedule-item d-flex align-items-center ">
                                <div class="vertical-bar" variant="warning"></div>
                                <div class="working-schedule-item-content flex-fill">
                                    <h4 class="schedule-title text-16 fw-semibold text-title mb-0 line-clamp-1">
                                        12:30 PM - 01:30 PM
                                    </h4>
                                    <p
                                        class="schedule-description text-14 fw-normal mb-1 mt-1 whitespace-nowrap line-clamp-1">
                                        HRM Dashboard UI UX Design
                                    </p>
                                    <p class="lead-text text-14 fw-normal mb-0 text-subtitle ">Lead by
                                        <strong class="text-subtitle">Mr.ABC</strong>
                                    </p>
                                </div>
                                <div class="working-schedule-item-actions">
                                    <a href="#" class="text-14 fw-semibold text-title text-capitalize hover-primary ">
                                        View
                                    </a>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </div>

            <div class="col-lg-5">
                <div class="ot-card">
                    <div class="today-activity">
                        <div class="d-flex align-items-center justify-content-between gap-15">
                            <h3 class="card-title d-flex align-items-center gap-10">
                                <span>Today Activity</span>
                            </h3>

                            <ul class="nav nav-pills tab-style-4" id="pills-tab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="pills-check-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-check" type="button" role="tab"
                                            aria-controls="pills-check"
                                            aria-selected="true">

                                        <x-common.icons name="login2" class="" size="16" stroke-width="1.5"/>
                                        <span>Check</span>

                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="pills-break-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-break" type="button" role="tab"
                                            aria-controls="pills-break"
                                            aria-selected="false">
                                        <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                        <span>Break Time</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="pills-leave-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-leave" type="button" role="tab"
                                            aria-controls="pills-leave"
                                            aria-selected="false">

                                        <x-common.icons name="export" class="" size="16" stroke-width="1.5"/>
                                        <span>Leave</span>
                                    </button>
                                </li>

                            </ul>
                        </div>

                        {{-- Tab Contents --}}
                        <div class="tab-content" id="pills-tabContent">
                            <div class="tab-pane fade show active" id="pills-check" role="tabpanel"
                                 aria-labelledby="pills-check-tab" tabindex="0">

                                {{-- Check In --}}
                                <div
                                    class="timeline max-height-335 overflow-y-auto hide-scroll mt-0 p-0 min-w-auto mb-0">
                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Laravel</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['Absent' => 'success']" :status="'Absent'"
                                                                 variant="success" class="radius-6 fw-semibold">
                                                <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                <span>10:00 AM</span>
                                            </x-common.tyne-badge>
                                        </a>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Cameron Williamson</strong><br/>
                                                    <span>Frontend Developer</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['Absent' => 'destructive']" :status="'Absent'"
                                                                 variant="destructive" class="radius-6 fw-semibold">
                                                <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                <span>10:30 AM</span>
                                            </x-common.tyne-badge>
                                        </a>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Supper Admin</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['Absent' => 'destructive']" :status="'Absent'"
                                                                 variant="destructive" class="radius-6 fw-semibold">
                                                <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                <span>10:10 AM</span>
                                            </x-common.tyne-badge>
                                        </a>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Admin</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['Absent' => 'success']" :status="'Absent'"
                                                                 variant="success" class="radius-6 fw-semibold">
                                                <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                <span>09:00 AM</span>
                                            </x-common.tyne-badge>
                                        </a>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Sales</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['Absent' => 'success']" :status="'Absent'"
                                                                 variant="success" class="radius-6 fw-semibold">
                                                <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                <span>10:00 AM</span>
                                            </x-common.tyne-badge>
                                        </a>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Sales</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['Absent' => 'success']" :status="'Absent'"
                                                                 variant="success" class="radius-6 fw-semibold">
                                                <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                <span>10:00 AM</span>
                                            </x-common.tyne-badge>
                                        </a>
                                    </div>
                                </div>
                                {{-- --}}

                            </div>
                            <div class="tab-pane fade" id="pills-break" role="tabpanel"
                                 aria-labelledby="pills-break-tab"
                                 tabindex="0">

                                {{-- Break In --}}
                                <div
                                    class="timeline max-height-335 overflow-y-auto hide-scroll mt-0 p-0 min-w-auto mb-0">
                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Laravel</span>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-10 align-items-center">

                                            <span class="text-subtitle text-12 fw-semibold text-capitalize">10:00 AM -
                                                10:10 AM</span>
                                                <x-common.tyne-badge :data="['Absent' => 'warning']" :status="'Absent'"
                                                                     variant="warning" class="radius-6 fw-semibold">
                                                    <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                    <span>10 Min</span>
                                                </x-common.tyne-badge>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Laravel</span>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-10 align-items-center">

                                            <span class="text-subtitle text-12 fw-semibold text-capitalize">10:00 AM -
                                                10:10 AM</span>
                                                <x-common.tyne-badge :data="['Absent' => 'warning']" :status="'Absent'"
                                                                     variant="warning" class="radius-6 fw-semibold">
                                                    <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                    <span>10 Min</span>
                                                </x-common.tyne-badge>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Laravel</span>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-10 align-items-center">

                                            <span class="text-subtitle text-12 fw-semibold text-capitalize">10:00 AM -
                                                10:10 AM</span>
                                                <x-common.tyne-badge :data="['Absent' => 'warning']" :status="'Absent'"
                                                                     variant="warning" class="radius-6 fw-semibold">
                                                    <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                    <span>10 Min</span>
                                                </x-common.tyne-badge>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Laravel</span>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-10 align-items-center">

                                            <span class="text-subtitle text-12 fw-semibold text-capitalize">10:00 AM -
                                                10:10 AM</span>
                                                <x-common.tyne-badge :data="['Absent' => 'warning']" :status="'Absent'"
                                                                     variant="warning" class="radius-6 fw-semibold">
                                                    <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                    <span>10 Min</span>
                                                </x-common.tyne-badge>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Laravel</span>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-10 align-items-center">

                                            <span class="text-subtitle text-12 fw-semibold text-capitalize">10:00 AM -
                                                10:10 AM</span>
                                                <x-common.tyne-badge :data="['Absent' => 'warning']" :status="'Absent'"
                                                                     variant="warning" class="radius-6 fw-semibold">
                                                    <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                    <span>10 Min</span>
                                                </x-common.tyne-badge>
                                            </div>
                                        </a>
                                    </div>
                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Laravel</span>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-10 align-items-center">

                                            <span class="text-subtitle text-12 fw-semibold text-capitalize">10:00 AM -
                                                10:10 AM</span>
                                                <x-common.tyne-badge :data="['Absent' => 'warning']" :status="'Absent'"
                                                                     variant="warning" class="radius-6 fw-semibold">
                                                    <x-common.icons name="time" class="" size="16" stroke-width="1.5"/>
                                                    <span>10 Min</span>
                                                </x-common.tyne-badge>
                                            </div>
                                        </a>
                                    </div>

                                </div>
                                {{-- --}}

                            </div>
                            <div class="tab-pane fade" id="pills-leave" role="tabpanel"
                                 aria-labelledby="pills-leave-tab"
                                 tabindex="0">
                                <div
                                    class="timeline max-height-335 overflow-y-auto hide-scroll mt-0 p-0 min-w-auto mb-0">
                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Laravel</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['On leave' => 'info']" :status="'On leave'"
                                                                 variant="info"/>
                                        </a>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Cameron Williamson</strong><br/>
                                                    <span>Frontend Developer</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['On leave' => 'info']" :status="'On leave'"
                                                                 variant="info"/>
                                        </a>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <div class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Supper Admin</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['On leave' => 'info']" :status="'On leave'"
                                                                 variant="info"/>
                                        </div>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <div class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Admin</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['On leave' => 'info']" :status="'On leave'"
                                                                 variant="info"/>
                                        </div>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Sales</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['On leave' => 'info']" :status="'On leave'"
                                                                 variant="info"/>
                                        </a>
                                    </div>

                                    <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                                        <a href="#" class="content m-0 p-0">
                                            <div class="user">
                                                <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm"
                                                     width="40">
                                                <div>
                                                    <strong>Theresa Webb</strong><br/>
                                                    <span>Sales</span>
                                                </div>
                                            </div>
                                            <x-common.tyne-badge :data="['On leave' => 'info']" :status="'On leave'"
                                                                 variant="info"/>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- / --}}
                    </div>
                </div>
            </div>
            <div class="ot-card h-calc">
                <div class="dashboard-heading-wrapper d-flex gap-10">
                    <img src="https://onest-hrm.test/assets/images/gallery/welcome_badge.gif" alt="onest-hrm"
                         class="welcome-icon">
                    <div class="dashboard-heading">
                        <h3 class="title fw-semi-bold">
                            Welcome to
                            Demo inc
                            <span class="user-title text-primary">Super Admin</span>
                        </h3>
                        <p class="paragraph">Manage employee records, track performance and ensure compliance
                            effortlessly. Your hub for all HR needs.</p>
                    </div>
                </div>
            </div>
        </div>
        {{-- / --}}

        {{-- Card Component --}}
        <div class="row mb-3 g-y-24">
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="ot-card border radius-8 p-24 d-flex flex-column">
                    <h3 class="text-16 fw-semibold">Sticky Note Title</h3>
                    <div class="note-widget-date text-14 text-subtile font-normal mb-14">06 June 2025</div>
                    <div class="border-top mt-0 mb-10"></div>
                    <div class="note_body flex-grow-1">
                        <p class="note-widget-content text-14 font-normal mb-15 text-subtile lh-base line-clamp-5 ">
                            Lorem ipsum dolor sit amet consectetur adipisicing elit. Ullam eos earum odio reiciendis
                            facilis
                            praesentium corporis exercitationem iure,
                        </p>
                    </div>
                    <div class="note-widget-footer d-flex align-items-center gap-10">
                        <div class="flex-fill">
                        <span class="tyne-badge" variant="primary" title="">
                            <span title="">
                                <svg class="type-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                                     viewBox="0 0 24 24" fill="none">
                                    <path d="M14.43 5.93L20.5 12l-6.07 6.07M3.5 12h16.83" stroke="currentColor"
                                          stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                </svg>
                            </span>
                            Medium
                        </span>
                        </div>
                        <div class="action-button">
                            <a href="javascript:void(0)" class="dropdown-item">
                            <span class="action-icon rounded-circle" variant="danger" size="icon">
                                <x-common.icons name="trash" class="" size="16" stroke-width="2"/>
                            </span>
                            </a>

                            <a href="#">
                            <span class="action-icon rounded-circle" variant="primary" size="icon">
                                <x-common.icons name="edit" class="" size="16" stroke-width="1.5"/>
                            </span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3">
                <div class="ot-card border credential-card radius-8 p-24 d-flex flex-column">
                    <div class="icon border rounded-circle wh-40 mb-16 overflow-hidden">
                        <img class="img-fluid" src="https://i.pravatar.cc/40?img=1" alt="github">
                    </div>

                    <h3 class="text-16 fw-semibold">
                        <a class="credentials-link" href="#">Github
                            Credentials</a>
                    </h3>
                    <div class="note_body flex-grow-1">
                        <p class="note-widget-content text-14 font-normal mb-15 text-subtile lh-base line-clamp-5 ">
                            Development &amp; Coding
                        </p>
                    </div>
                    <div class="border-top mt-0 mb-16"></div>
                    <div class="note-widget-footer d-flex align-items-center gap-10">
                        <div class="flex-fill">
                        <span class="tyne-badge" variant="warning" title="">
                            <x-common.icons name="gift" class="" size="20" stroke-width="1.5"/>
                            <span class="badge-count">3 Credentials</span>
                        </span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3">
                <div class="ot-card border credential-card radius-8 p-24 d-flex flex-column">
                    <h3 class="text-16 fw-semibold overflow-hidden">Enim quasi voluptate</h3>
                    <div class="note_body flex-grow-1 mb-3">
                        <p class="note-widget-content text-14 font-normal text-subtile lh-base mb-2">
                            Username: vodazahoq
                        </p>
                        <p class="note-widget-content text-14 font-normal text-subtile lh-base mb-2">
                            Password: Ut ullamco harum imp
                        </p>
                        <p class="note-widget-content text-14 font-normal text-subtile lh-base mb-2">
                            Last Updated: June 3, 2025
                        </p>
                    </div>
                    <div class="border-top mt-0 mb-16"></div>
                    <div class="note-widget-footer d-flex align-items-center gap-10">
                        <div class="flex-fill position-relative z-10">
                            <a href="#">
                                <div class="avatar-group">
                                    <img src="https://i.pravatar.cc/40?img=1" alt="User 1" class="avatar">
                                    <img src="https://i.pravatar.cc/40?img=2" alt="User 1" class="avatar">
                                    <img src="https://i.pravatar.cc/40?img=3" alt="User 1" class="avatar">
                                </div>
                            </a>
                        </div>
                        <div class="d-flex align-items-center gap-2">


                        <span class="tyne-badge icon" variant="success" size="icon" title="Active">
                            <x-common.icons name="eye" class="text-success" size="14" stroke-width="1.5"/>
                        </span>
                            <span class="tyne-badge icon" variant="info" size="icon" title="Quisquam inventore e">
                            <x-common.icons name="text-document" class="text-info" size="16" stroke-width="1.5"/>
                        </span>
                            <span class="tyne-badge icon" variant="primary" size="icon" title="">
                            <a href="#">
                                <x-common.icons name="edit" class="text-primary" size="14" stroke-width="1.5"/>
                            </a>
                        </span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-lg-4 col-md-6">
                <div class="ot-card">
                    <div class="avatar-group">
                        <img src="https://i.pravatar.cc/40?img=1" alt="User 1" class="avatar">
                        <img src="https://i.pravatar.cc/40?img=2" alt="User 2" class="avatar">
                        <img src="https://i.pravatar.cc/40?img=3" alt="User 3" class="avatar">
                        <div class="more-count">+3</div>
                    </div>
                </div>
                <div class="ot-card">
                    {{-- User Info --}}
                    <div class="attendant_report_info">
                        <div class="avatar_img overflow-hidden rounded-circle">
                            <img class="img-fluid rounded-circle" src="https://i.pravatar.cc/40?img=3" alt="avater">
                        </div>
                        <a href="#" class="attendant_content">
                            <h4 class="attendant_name text-14 fw-semibold mb-0 text-nowrap">Alamin Hossain</h4>
                            <div class="d-flex items-center gap-8 align-items-center">
                                <span class="text-nowrap">STF-6320</span>
                                <div class="horizontal-separator"></div>
                                <span class="link">Account</span>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        {{-- / --}}

        {{-- Card --}}
        <div class="ot-card">
            <div class="col-lg-12">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    <span>Today Time Log</span>
                </h3>
                <div class="ot-card box-shadow-primary mb-24 border-left-success radius-4 p-30">
                    <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20">
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    0h 0m</h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    Late In Time</p>
                            </div>
                        </div>
                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    0h 0m
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    Early in time
                                </p>
                            </div>
                        </div>
                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    0h 0m
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    Break Time</p>
                            </div>
                        </div>
                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    0h 0m
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    Total Working Time</p>
                            </div>
                        </div>

                        <a href="https://onest-hrm.test/admin/profile?slug=time-log"
                           class="btn-approve-soft border-0 dashboard-btn-soft-success fw-semibold">View profile</a>
                    </div>
                </div>
            </div>


            <div class="col-lg-12">
                <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                    <span>This Month</span>
                </h3>
                <div class="ot-card box-shadow-primary border-left-primary radius-4 p-30">
                    <div
                        class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20 mb-22">

                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <div class="contents">
                                    <h6 class="title text-16 fw-bold mb-8">
                                        16 Days
                                    </h6>
                                    <p class="paragraph mb-0 text-subtitle">
                                        Working</p>
                                </div>
                            </div>
                        </div>

                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    89h 0m
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    Worked Time</p>
                            </div>
                        </div>

                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    5h 17m
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    Over Time</p>
                            </div>
                        </div>
                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">
                                    11h 27m
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    Break Time</p>
                            </div>
                        </div>

                        <span class="line-style"></span>
                        <div class="user-related-info-item d-flex align-items-center gap-10">
                            <div class="contents">
                                <h6 class="title text-16 fw-bold mb-8">0 - Days
                                </h6>
                                <p class="paragraph mb-0 text-subtitle">
                                    Total Leaves</p>
                            </div>
                        </div>
                        <a href="https://onest-hrm.test/admin/profile?slug=monthly-report"
                           class="btn-regular-soft border-0 dashboard-btn-soft-primary fw-semibold">View report</a>
                    </div>
                    <div class="d-flex align-items-center gap-8">
                        <div class="icon icon-size-16 fw-semibold text-subtitle line-height-1">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                 fill="none">
                                <path
                                    d="M12 22.75C6.07 22.75 1.25 17.93 1.25 12S6.07 1.25 12 1.25 22.75 6.07 22.75 12 17.93 22.75 12 22.75Zm0-20C6.9 2.75 2.75 6.9 2.75 12S6.9 21.25 12 21.25s9.25-4.15 9.25-9.25S17.1 2.75 12 2.75Z"
                                    fill="currentColor"></path>
                                <path
                                    d="M12 13.75c-.41 0-.75-.34-.75-.75V8c0-.41.34-.75.75-.75s.75.34.75.75v5c0 .41-.34.75-.75.75ZM12 16.999c-.13 0-.26-.03-.38-.08s-.23-.12-.33-.21c-.09-.1-.16-.2-.21-.33a.995.995 0 0 1-.08-.38c0-.13.03-.26.08-.38s.12-.23.21-.33c.1-.09.21-.16.33-.21a1 1 0 0 1 .76 0c.12.05.23.12.33.21.09.1.16.21.21.33.05.12.08.25.08.38s-.03.26-.08.38c-.05.13-.12.23-.21.33-.1.09-.21.16-.33.21-.12.05-.25.08-.38.08Z"
                                    fill="currentColor"></path>
                            </svg>
                        </div>
                        <p class="text-subtitle text-normal text-14 mb-0 line-height-1">
                            Monthly working report &amp; schedule summary
                        </p>
                    </div>
                </div>
            </div>
        </div>
        {{-- / --}}


        {{-- Phone Book --}}
        <div class="ot-card mb-3">
            <div class="row">
                <div class="col-12">
                    <h5 class="card-title">Phone Book</h5>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="phone-book-card active-status-employee p-24 rounded-3 border hover-border">
                        <div class="card-header d-flex align-items-center gap-14 mb-22">
                            <div class="profile-image rounded-circle">
                                <img
                                    src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=40&h=40&fit=crop&crop=face"
                                    alt="image"
                                    class="w-70 h-70 d-block overflow-hidden rounded-circle object-fit-cover ">
                            </div>
                            <div class="card-header-info d-flex flex-column gap-6 align-items-start">
                                <h5 class="text-16 fw-bold text-capitalize mb-0">Jenny Wilson</h5>
                                <p class="text-14 mb-0 fw-normal line-height-1">UI/UX Designer</p>
                                <x-common.tyne-badge :data="['active' => 'success']" :status="'Active'"
                                                     variant="success"
                                                     class="fw-bold"/>
                            </div>
                        </div>
                        <div class="card-details d-flex flex-column gap-8">
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="call" class="text-subtitle flex-shrink-0" size="18"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal line-height-1">+123 456 7890</p>
                            </div>
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="chat" class="text-subtitle flex-shrink-0" size="18"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal line-height-1">demo@gmail.com</p>
                            </div>
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="location" class="text-subtitle flex-shrink-0" size="18"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal ">13/B, Banani, Dhaka-1213</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="phone-book-card leave-status-employee p-24 rounded-3 border hover-border">
                        <div class="card-header d-flex align-items-center gap-14 mb-22">
                            <div class="profile-image rounded-circle">
                                <img
                                    src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=40&h=40&fit=crop&crop=face"
                                    alt="image"
                                    class="w-70 h-70 d-block overflow-hidden rounded-circle object-fit-cover ">
                            </div>
                            <div class="card-header-info d-flex flex-column gap-6 align-items-start">
                                <h5 class="text-16 fw-bold text-capitalize mb-0">Jenny Wilson</h5>
                                <p class="text-14 mb-0 fw-normal line-height-1">UI/UX Designer</p>
                                <x-common.tyne-badge :data="['on Leave' => 'destructive']" :status="'On Leave'"
                                                     variant="destructive" class="fw-bold pv-0"/>
                            </div>
                        </div>
                        <div class="card-details d-flex flex-column gap-8">
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="call" class="text-subtitle flex-shrink-0" size="18"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal line-height-1">+123 456 7890</p>
                            </div>
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="chat" class="text-subtitle flex-shrink-0" size="18"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal line-height-1">demo@gmail.com</p>
                            </div>
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="location" class="text-subtitle flex-shrink-0" size="18"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal ">13/B, Banani, Dhaka-1213</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="phone-book-card break-status-employee p-24 rounded-3 border hover-border">
                        <div class="card-header d-flex align-items-center gap-14 mb-22">
                            <div class="profile-image rounded-circle">
                                <img
                                    src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=40&h=40&fit=crop&crop=face"
                                    alt="image"
                                    class="w-70 h-70 d-block overflow-hidden rounded-circle object-fit-cover ">
                            </div>
                            <div class="card-header-info d-flex flex-column gap-6 align-items-start">
                                <h5 class="text-16 fw-bold text-capitalize mb-0">Jenny Wilson</h5>
                                <p class="text-14 mb-0 fw-normal line-height-1">UI/UX Designer</p>
                                <x-common.tyne-badge :data="['on Leave' => 'warning']" :status="'Break'"
                                                     variant="warning"
                                                     class="fw-bold pv-0"/>
                            </div>
                        </div>
                        <div class="card-details d-flex flex-column gap-8">
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="call" class="text-subtitle flex-shrink-0" size="18"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal line-height-1">+123 456 7890</p>
                            </div>
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="chat" class="text-subtitle flex-shrink-0" size="20"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal line-height-1">demo@gmail.com</p>
                            </div>
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="location" class="text-subtitle flex-shrink-0" size="20"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal ">13/B, Banani, Dhaka-1213</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="phone-book-card inactive-status-employee p-24 rounded-3 border hover-border">
                        <div class="card-header d-flex align-items-center gap-14 mb-22">
                            <div class="profile-image rounded-circle">
                                <img
                                    src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=40&h=40&fit=crop&crop=face"
                                    alt="image"
                                    class="w-70 h-70 d-block overflow-hidden rounded-circle object-fit-cover ">
                            </div>
                            <div class="card-header-info d-flex flex-column gap-6 align-items-start">
                                <h5 class="text-16 fw-bold text-capitalize mb-0">Jenny Wilson</h5>
                                <p class="text-14 mb-0 fw-normal line-height-1">UI/UX Designer</p>
                                <x-common.tyne-badge :data="['on Leave' => 'info']" :status="'Not Checked in'"
                                                     variant="info" class="fw-bold pv-0"/>
                            </div>
                        </div>
                        <div class="card-details d-flex flex-column gap-8">
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="call" class="text-subtitle flex-shrink-0" size="18"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal line-height-1">+123 456 7890</p>
                            </div>
                            <div class="d-flex align-items-center gap-10">
                                <x-common.icons name="chat" class="text-subtitle flex-shrink-0" size="18"
                                                stroke-width="1.5"/>
                                <p class="text-14 mb-0 fw-normal line-height-1">demo@gmail.com</p>
                            </div>
                            <div class="d-flex align-items-center gap-10">
                                <div class="icon text-subtitle text-18">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                         fill="none">
                                        <path
                                            d="M12.61 2.21a.991.991 0 0 0-1.22 0C9.49 3.66 3.88 8.39 3.91 13.9c0 4.46 3.63 8.1 8.1 8.1s8.1-3.63 8.1-8.09c.01-5.43-5.61-10.24-7.5-11.7Z"
                                            stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10"></path>
                                    </svg>
                                </div>
                                <p class="text-14 mb-0 fw-normal ">O+</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- / --}}


        {{-- Table --}}
        <div class="ot-card mb-3">
            <h3 class="card-title d-flex align-items-center gap-10">
                Table Components
            </h3>
            {{-- / --}}
            <div class="row">
                <div class="col-lg-12">
                    <x-container :title="@$title">
                        <x-table :searchBox="true" :searchPlaceholder="'Search By Employee Name'" :bulkAction="false"
                                 :exportOption="false">
                            <x-slot name="filters">
                                <div class="form-group w-lg-100">
                                    <select class="form-select ot-input select2" name="status">
                                        <option value="">{{ _trans('common.Filter With Type') }}</option>
                                        @foreach ($status ?? [] as $key => $value)
                                            <option value="{{ $key }}" @selected(request()->status == $key)>
                                                {{ $key }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="align-self-center w-lg-100">
                                    <div class="table-toolbar">
                                        <button type="button" class="btn-daterange" id="daterange">
                                        <span class="icon"><i class="las la-calendar-day"></i>
                                        </span>
                                            <span class="d-none d-xl-inline">{{ _trans('common.Date Range') }}</span>
                                        </button>
                                        <input type="hidden" id="daterange-input" onchange="depositDatatable()">
                                    </div>
                                </div>

                            </x-slot>


                            <table class="table table-bordered" id="table">
                                <thead class="thead">
                                <tr>
                                    <th class="sorting-asc w-60">
                                        <div class="check-box">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="all_check"/>
                                            </div>
                                        </div>
                                    </th>
                                    <th class="w-90">{{ _trans('common.SL') }}</th>
                                    <th>{{ _trans('common.Employee Name') }}</th>
                                    <th>{{ _trans('common.Designation') }}</th>
                                    <th>{{ _trans('common.Leave Type') }}</th>
                                    <th>{{ _trans('common.Leave From') }}</th>
                                    <th>{{ _trans('common.Leave To') }}</th>
                                    <th>{{ _trans('common.Days') }}</th>
                                    <th>{{ _trans('common.Status') }}</th>
                                    <th class="w-90">{{ _trans('common.Action') }}</th>
                                </tr>

                                </thead>
                                <tbody class="tbody">
                                @forelse ($collection ?? [] as $row)
                                    <tr>
                                        <td>
                                            <div class="check-box">
                                                <div class="form-check">
                                                    <input class="form-check-input column_id" id="column_{{ $row->id }}"
                                                           onclick="columnID({{ $row->id }})" type="checkbox"
                                                           name="column_id[]" value="{{ $row->id }}">
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ @$collection->firstItem() + $loop->index }}</td>
                                        <td>{{ $row->applicant->name }}</td>
                                        <td>{{ $row->applicant?->designation?->title ?? '—' }}</td>
                                        <td>{{ @$row->type->name }}</td>
                                        <td>{{ @$row->leave_from }}</td>
                                        <td>{{ @$row->leave_to }}</td>
                                        <td>{{ @$row->days }}</td>
                                        <td>
                                            <x-common.badge :status="$row->status" :data="$status"/>
                                        </td>
                                        <td class="text-center">
                                            <x-table.action>
                                                @if (hasPermission('promotion_update'))
                                                    <a href="{{ route('leave.request.action', $row->id) }}"
                                                       class="dropdown-item">
                                                        Take Action
                                                    </a>
                                                @endif
                                                @if (hasPermission('promotion_delete'))
                                                    <x-table.action.delete
                                                        url="{{ route('leave.request.destroy', $row->id) }}">
                                                    </x-table.action.delete>
                                                @endif
                                            </x-table.action>
                                        </td>
                                    </tr>

                                @empty
                                    <x-table.empty :colspan="10"/>
                                @endforelse
                                </tbody>

                                {{-- <div class="ot-pagination">
                                {!! $collection->links() !!}
                            </div> --}}
                            </table>
                        </x-table>
                    </x-container>
                </div>
            </div>
        </div>
        {{-- / --}}

        {{-- Employee Profile --}}
        <div class="ot-card mb-3">
            <h3 class="card-title border-bottom d-flex align-items-center gap-10 mb-40 pb-20">
                employee Profile
            </h3>

            <div class="row g-x-60 g-y-40">
                <div class="col-xxl-3 col-xl-5 col-lg-6 border-right mr-lg-0">
                    <div class="profile-basic-details">

                        {{-- Profile --}}
                        <div class="profile border-bottom mb-20 pb-20">
                            <div class="profile-photos">
                                <img src="{{ @$user->avatar }}" alt="" width="50" height="50">
                            </div>
                            <div class="title text-20 fw-semibold text-capitalize">Mr.Employee</div>
                            <p class="para text-14 text-capitalize mb-20">UI/UX Designer</p>
                            <a href="#" class="btn-primary-outline">Update Profile</a>
                        </div>
                        {{-- / --}}

                        {{-- Professional info --}}
                        <div class="professional-info border-bottom mb-20 pb-20">
                            <h3 class="card-title">Professional info</h3>

                            <div class="listing-wrapper d-flex flex-column gap-10">
                                <div class="d-flex align-items-center gap-15">
                                    <div class="icon icon-size-20 text-subtitle">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"
                                             viewBox="0 0 24 24"
                                             fill="none">
                                            <path
                                                d="M17 20.5H7c-3 0-5-1.5-5-5v-7c0-3.5 2-5 5-5h10c3 0 5 1.5 5 5v7c0 3.5-2 5-5 5Z"
                                                stroke="currentColor" stroke-width="1.5" stroke-miterlimit="10"
                                                stroke-linecap="round" stroke-linejoin="round"></path>
                                            <path d="m17 9-3.13 2.5c-1.03.82-2.72.82-3.75 0L7 9" stroke="currentColor"
                                                  stroke-width="1.5" stroke-miterlimit="10" stroke-linecap="round"
                                                  stroke-linejoin="round"></path>
                                        </svg>
                                    </div>
                                    <span class="on-half-expanded"><span
                                            class="text-subtitle">employee@gmail.com</span></span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="call" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">(088)
                                        018XXXXXXXX</span></span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="dollar-circle" class="text-subtitle" size="18"
                                                    stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Salary </span>50,000
                                    BTD</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="calendar" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Joined </span>
                                    23-Dec-2025</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="users" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Employee ID</span>
                                    EMP-1025</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="chart-analytics" class="text-subtitle" size="18"
                                                    stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Employee Status</span>
                                    Full-Time</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="export" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Designation </span> UI/UX
                                    Designer</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="chart" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Reporting To </span> Team
                                    Lead
                                    / Manager Name</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="personalcard" class="text-subtitle" size="18"
                                                    stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Shift </span> Night (09:00 PM
                                    to
                                    06:00 AM)</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="dollar-circle" class="text-subtitle" size="18"
                                                    stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Payroll Type </span> Monthly
                                    /
                                    Hourly / Contractual</span>
                                </div>
                            </div>
                        </div>
                        {{-- / --}}

                        {{-- Others info --}}
                        <div class="others-info">
                            <h3 class="card-title">Other Info</h3>

                            <div class="listing-wrapper d-flex flex-column gap-10">
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="edit" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Gender </span>Male</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="edit" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span
                                            class="text-subtitle">Blood Group </span> A+</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="edit" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Banani ,Dhaka,
                                        Bangladesh </span>50,000 BTD</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="edit" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Joined </span> 23
                                    Dev,2025</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="edit" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Work Floor</span>
                                    4th</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="edit" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span class="text-subtitle">Nationality</span>
                                    N/A</span>
                                </div>
                                <div class="d-flex align-items-center gap-15">
                                    <x-common.icons name="edit" class="text-subtitle" size="18" stroke-width="1.5"/>
                                    <span class="on-half-expanded"><span
                                            class="text-subtitle">Religion </span> N/A</span>
                                </div>
                            </div>
                        </div>
                        {{-- / --}}

                    </div>
                </div>
                <div class="col-xxl-8 col-xl-7 col-lg-6">
                    <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                        employee lifecycle
                    </h3>
                    <div class="timeline ml-100 ml-lg-0 pb-0">
                        <!-- Step 01 -->
                        <div class="timeline-entry">
                            <span class="timeline-date">01-Jan-2025</span>
                            <div class="timeline-content">
                                <h4>Joining at : january</h4>
                                <p>Position Level : Intern</p>
                                <p>Status : Promotion</p>
                                <p>Salary : 30,000 BDT</p>
                            </div>
                        </div>

                        <!-- Step 02 -->
                        <div class="timeline-entry">
                            <span class="timeline-date">05-May-2025</span>
                            <div class="timeline-content">
                                <h4>Promoted at : May</h4>
                                <p>Position Level : Mid-level</p>
                                <p>Status : Part-time</p>
                                <p>Salary : 40,000 BDT</p>
                            </div>
                        </div>

                        <!-- Step 03 -->
                        <div class="timeline-entry">
                            <span class="timeline-date">01-Feb-2026</span>
                            <div class="timeline-content">
                                <h4>Promoted : N/A </h4>
                                <p>Position Level : Junior</p>
                                <p>Status : Full-time</p>
                                <p>Salary : N/A</p>
                            </div>
                        </div>

                        <!-- Step 04 -->
                        <div class="timeline-entry">
                            <span class="timeline-date">01-Mar-2027</span>
                            <div class="timeline-content">
                                <h4>Promoted at : March </h4>
                                <p>Position Level : Senior</p>
                                <p>Status : Full-time</p>
                                <p>Salary : 50,000 BDT</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- / --}}

        <div class="row g-y-16 mb-3">
            {{-- General Info --}}
            <div class="col-lg-6">
                <div class="card ot-card h-calc">
                    <h3 class="card-title d-flex align-items-center gap-10">
                        General Info
                    </h3>
                    <div class="what-happens-bg p-16 radius-8 mb-16">
                        <h4 class="text-title text-16 font-weight-600">What happens next?</h4>

                        <ul class="list-bullet px-4 text-subtitle space-y-12 mb-0 mt-16 text-14">
                            <li>Payroll data will be calculated</li>
                            <li>Employee records will be processed</li>
                            <li>Payslips will be generated</li>
                            <li>Notifications will be sent</li>
                        </ul>
                    </div>
                    <div class="processing-bg p-16 radius-8 mb-16">
                        <h4 class="text-title text-16 font-weight-600">Processing Time</h4>

                        <ul class="list-bullet px-4 text-subtitle space-y-12 mb-0 mt-16 text-14">
                            <li>Typical processing time is 5-10 minutes depending on the number of employees</li>
                        </ul>
                    </div>
                    <div class="quick-tips-bg p-16 radius-8">
                        <h4 class="text-title text-16 font-weight-600">Quick Tips</h4>

                        <ul class="list-bullet px-4 text-subtitle space-y-12 mb-0 mt-16 text-14">
                            <li>Use descriptive titles for easy identification</li>
                            <li>Double check the date range</li>
                            <li>Review department selection carefully</li>
                            <li>Add notes for future reference</li>
                        </ul>
                    </div>
                </div>
            </div>
            {{-- General Info --}}

            {{-- Holiday Calender --}}
            <div class="col-lg-3 col-md-6 col-sm-12 col-xl-5">
                <div class="form-group">
                    <div id="salary_date" class="theme-datePicker"></div>
                </div>
                {{-- / --}}
            </div>
            {{-- Holiday Calender --}}

            {{-- Total Leave --}}
            <div class="col-lg-4">
                <div class="card ot-card h-calc">
                    <div class="total-leave">
                        <h3 class="card-title text-16 d-flex align-items-center gap-10 mb-25">
                            <span>Total Leave</span>
                        </h3>

                        <div class="user-related-info d-flex flex-column justify-content-between flex-wrap gap-20">

                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-green"></span>
                                    <h6 class="title fw-semibold mb-0">22 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Annual Leave</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-pink"></span>
                                    <h6 class="title fw-semibold mb-0">12 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Total Taken</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-yellow"></span>
                                    <h6 class="title fw-semibold mb-0">6 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Casual Leave</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-blue"></span>
                                    <h6 class="title fw-semibold mb-0">0 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Half Days</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-red"></span>
                                    <h6 class="title fw-semibold mb-0">0 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Unpaid Leave</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-skye"></span>
                                    <h6 class="title fw-semibold mb-0">1 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Pending Leave Requests</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-dark"></span>
                                    <h6 class="title fw-semibold mb-0">1 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Rejected Leave Requests</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-red"></span>
                                    <h6 class="title fw-semibold mb-0">2 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Absent</p>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
            {{-- / --}}

            {{-- Addon --}}
            <div class="col-xl-3 col-lg-4 col-md-6">

                <div
                    class="ot-card border setting-card radius-8 p-24 d-flex flex-column addon-widget position-relative overflow-hidden mb-20">
                    <div class="edit-title-icon">
                <span class="tyne-badge icon" variant="primary" size="icon" title="">
                    <x-common.icons name="edit" class="text-primary" size="14" stroke-width="1.5"/>
                </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-0">
                        <div class="addon-icon mb-0 position-relative overflow-hidden ">
                            <img class="addon-preview img-fluid object-cover w-100"
                                 src="{{ asset('assets/images/blank_small.png') }}" alt="addon-icon">
                        </div>
                        <input type="file" class="addon-file-input d-none" accept="image/*">
                        <label class="btn-primary-outline upload-trigger cursor-pointer" size="sm">Upload</label>
                    </div>
                    <div class="setting-title position-relative">
                        <h3 class="text-16 fw-semibold  addon-title w-full title-text mb-0 mt-12">
                            Title
                        </h3>
                        <input type="text" class="form-control title-input ot-form-control ot-input d-none"
                               value="Title">
                    </div>
                    <div class="addon_footer d-flex align-items-center gap-10">
                        <div class="d-flex align-items-center gap-10 flex-fill justify-content-between">
                            <label class="switch">
                                <input type="checkbox" class="setup_switch" data-name="addon_status" data-id="4"
                                       name="addon_status" value=" 1">
                                <span class="slider round"></span>
                            </label>

                            <button class="btn-primary-fill" size="sm">Update</button>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Notice Board --}}
            <div class="col-xl-4 col-lg-4 col-md-6">
                <div class="ot-card">
                    <div class="notice-board">
                        <h3 class="card-title text-16 d-flex align-items-center gap-10 mb-25">
                            <span>{{ _trans('common.Notice Board') }}</span>
                        </h3>
                        <div class="notice-board-content max-height-300 overflow-y-auto hide-scroll mt-0 p-0">

                            <div class="notice-board-item mb-10 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-center gap-10">
                                    <a href="#" class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                                        <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">Company
                                            Holiday
                                            Notice</h5>
                                        <div class="notice-meta d-flex align-items-center gap-3 text-12">
                                            <x-common.tyne-badge :data="['new' => 'success']" :status="'Holiday'"
                                                                 variant="success"/>
                                            <span class="notice-date text-muted fw-semibold">25 Dec, 2024</span>
                                        </div>
                                    </a>
                                    <a href="#" class="line-height-1 text-20 text-primary">
                                        <i class="las la-download"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="notice-board-item mb-10 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-center gap-10">
                                    <a href="#" class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                                        <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">Team
                                            Meeting
                                            Schedule</h5>
                                        <div class="notice-meta d-flex align-items-center gap-3 text-12">
                                            <x-common.tyne-badge :data="['custom' => 'primary']" :status="'Meeting'"
                                                                 variant="primary"/>
                                            <span class="notice-date text-muted fw-semibold">20 Dec, 2024</span>
                                        </div>
                                    </a>
                                    <a href="#" class="line-height-1 text-20 text-primary">
                                        <i class="las la-download"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="notice-board-item mb-10 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-center gap-10">
                                    <a href="#" class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                                        <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">Office
                                            Maintenance Update</h5>
                                        <div class="notice-meta d-flex align-items-center gap-3 text-12">
                                            <x-common.tyne-badge :data="['warning' => 'warning']"
                                                                 :status="'Maintenance'"
                                                                 variant="warning"/>
                                            <span class="notice-date text-muted fw-semibold">18 Dec, 2024</span>
                                        </div>
                                    </a>
                                    <a href="#" class="line-height-1 text-20 text-primary">
                                        <i class="las la-download"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="notice-board-item mb-10 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-center gap-10">
                                    <a href="#" class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                                        <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">New
                                            Policy
                                            Implementation</h5>
                                        <div class="notice-meta d-flex align-items-center gap-3 text-12">
                                            <x-common.tyne-badge :data="['urgent' => 'destructive']"
                                                                 :status="'Important'"
                                                                 variant="destructive"/>
                                            <span class="notice-date text-muted fw-semibold">15 Dec, 2024</span>
                                        </div>
                                    </a>
                                    <a href="#" class="line-height-1 text-20 text-primary">
                                        <i class="las la-download"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Departments Employe Progress --}}
            <div class="col-lg-4">
                <div class="department-by-present ot-card border h-calc">
                    <h3 class="card-title d-flex align-items-center gap-10 mb-30">
                        <span>Department by Present</span>
                    </h3>
                    <div
                        class="department-by-present-content max-height-335 overflow-x-hidden overflow-y-auto hide-scroll mt-0 pt-20 d-flex flex-column gap-28">

                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Executive
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 100%;" aria-valuenow="100"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">1</span>
                                </div>
                            </div>
                            <span class="total-employee">1</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                HR
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 50%;" aria-valuenow="50"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">2</span>
                                </div>
                            </div>
                            <span class="total-employee">4</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Finance
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 40%;" aria-valuenow="40"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">2</span>
                                </div>
                            </div>
                            <span class="total-employee">5</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                IT
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 33%;" aria-valuenow="33"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">1</span>
                                </div>
                            </div>
                            <span class="total-employee">3</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Operations
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 33%;" aria-valuenow="33"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">1</span>
                                </div>
                            </div>
                            <span class="total-employee">3</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Departments Employe Progress --}}

        </div>

        <div class="row g-y-16">
            {{-- Activity Feed --}}
            <div class="col-lg-4">
                <div class="card ot-card h-calc">
                    <h3 class="card-title d-flex align-items-center gap-10">
                        <span>Activity Feed</span>
                    </h3>
                    <div class="appointment-schedule">
                        <div class="timeline max-height-300 overflow-y-auto hide-scrolls mt-0 p-0">
                            <div class="timeline-item">
                                <div class="time">10:00 AM<br><span>19-05-2025</span></div>
                                <div class="circle"></div>
                                <div class="content">
                                    <div class="user">
                                        <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm" width="40">
                                        <div>
                                            <strong>Theresa Webb</strong><br/>
                                            <span>Laravel</span>
                                        </div>
                                    </div>
                                    <div class="status in">In</div>
                                </div>
                            </div>

                            <div class="timeline-item">
                                <div class="time">10:30 AM<br><span>19-05-2025</span></div>
                                <div class="circle"></div>
                                <div class="content">
                                    <div class="user">
                                        <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm" width="40">
                                        <div>
                                            <strong>Theresa Webb</strong><br/>
                                            <span>UI/UX</span>
                                        </div>
                                    </div>
                                    <div class="status out">Out</div>
                                </div>
                            </div>

                            <div class="timeline-item">
                                <div class="time">11:00 AM<br><span>19-05-2025</span></div>
                                <div class="circle"></div>
                                <div class="content">
                                    <div class="user">
                                        <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm" width="40">
                                        <div>
                                            <strong>Theresa Webb</strong><br/>
                                            <span>Supper Admin</span>
                                        </div>
                                    </div>
                                    <div class="status break">Break</div>
                                </div>
                            </div>

                            <div class="timeline-item">
                                <div class="time">11:20 AM<br><span>19-05-2025</span></div>
                                <div class="circle"></div>
                                <div class="content">
                                    <div class="user">
                                        <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm" width="40">
                                        <div>
                                            <strong>Theresa Webb</strong><br/>
                                            <span>Admin</span>
                                        </div>
                                    </div>
                                    <div class="status message">Message</div>
                                </div>
                            </div>

                            <div class="timeline-item">
                                <div class="time">12:40 PM<br><span>19-05-2025</span></div>
                                <div class="circle"></div>
                                <div class="content">
                                    <div class="user">
                                        <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm" width="40">
                                        <div>
                                            <strong>Theresa Webb</strong><br/>
                                            <span>Sales</span>
                                        </div>
                                    </div>
                                    <div class="status break">Break</div>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="time">12:40 PM<br><span>19-05-2025</span></div>
                                <div class="circle"></div>
                                <div class="content">
                                    <div class="user">
                                        <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm" width="40">
                                        <div>
                                            <strong>Theresa Webb</strong><br/>
                                            <span>Sales</span>
                                        </div>
                                    </div>
                                    <div class="status break">Break</div>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="time">12:40 PM<br><span>19-05-2025</span></div>
                                <div class="circle"></div>
                                <div class="content">
                                    <div class="user">
                                        <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm" width="40">
                                        <div>
                                            <strong>Theresa Webb</strong><br/>
                                            <span>Sales</span>
                                        </div>
                                    </div>
                                    <div class="status break">Break</div>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="time">12:40 PM<br><span>19-05-2025</span></div>
                                <div class="circle"></div>
                                <div class="content">
                                    <div class="user">
                                        <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm" width="40">
                                        <div>
                                            <strong>Theresa Webb</strong><br/>
                                            <span>Sales</span>
                                        </div>
                                    </div>
                                    <div class="status break">Break</div>
                                </div>
                            </div>
                            <div class="timeline-item">
                                <div class="time">12:40 PM<br><span>19-05-2025</span></div>
                                <div class="circle"></div>
                                <div class="content">
                                    <div class="user">
                                        <img src=" {{ asset('assets/images/avater.png') }}" alt="onest-hrm" width="40">
                                        <div>
                                            <strong>Theresa Webb</strong><br/>
                                            <span>Sales</span>
                                        </div>
                                    </div>
                                    <div class="status break">Break</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- / --}}

            {{-- Total Leave --}}
            <div class="col-lg-4">
                <div class="card ot-card h-calc">
                    <div class="total-leave">
                        <h3 class="card-title text-16 d-flex align-items-center gap-10 mb-25">
                            <span>Total Leave</span>
                        </h3>

                        <div class="user-related-info d-flex flex-column justify-content-between flex-wrap gap-20">

                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-green"></span>
                                    <h6 class="title fw-semibold mb-0">22 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Annual Leave</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-pink"></span>
                                    <h6 class="title fw-semibold mb-0">12 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Total Taken</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-yellow"></span>
                                    <h6 class="title fw-semibold mb-0">6 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Casual Leave</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-blue"></span>
                                    <h6 class="title fw-semibold mb-0">0 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Half Days</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-red"></span>
                                    <h6 class="title fw-semibold mb-0">0 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Unpaid Leave</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-skye"></span>
                                    <h6 class="title fw-semibold mb-0">1 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Pending Leave Requests</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-dark"></span>
                                    <h6 class="title fw-semibold mb-0">1 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Rejected Leave Requests</p>
                                </div>
                            </div>
                            <div class="user-related-info-item d-flex align-items-center gap-10">
                                <div class="contents d-flex align-items-center gap-10">
                                    <span class="dot-style bg-red"></span>
                                    <h6 class="title fw-semibold mb-0">2 days</h6>
                                    <p class="paragraph mb-0 text-subtitle text-14">Absent</p>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
            {{-- / --}}

            {{-- Addon --}}
            <div class="col-xl-3 col-lg-4 col-md-6">

                <div
                    class="ot-card border setting-card radius-8 p-24 d-flex flex-column addon-widget position-relative overflow-hidden mb-20">
                    <div class="edit-title-icon">
                    <span class="tyne-badge icon" variant="primary" size="icon" title="">
                        <x-common.icons name="edit" class="text-primary" size="14" stroke-width="1.5"/>
                    </span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-0">
                        <div class="addon-icon mb-0 position-relative overflow-hidden ">
                            <img class="addon-preview img-fluid object-cover w-100"
                                 src="{{ asset('assets/images/blank_small.png') }}" alt="addon-icon">
                        </div>
                        <input type="file" class="addon-file-input d-none" accept="image/*">
                        <label class="btn-primary-outline upload-trigger cursor-pointer" size="sm">Upload</label>
                    </div>
                    <div class="setting-title position-relative">
                        <h3 class="text-16 fw-semibold  addon-title w-full title-text mb-0 mt-12">
                            Title
                        </h3>
                        <input type="text" class="form-control title-input ot-form-control ot-input d-none"
                               value="Title">
                    </div>
                    <div class="addon_footer d-flex align-items-center gap-10">
                        <div class="d-flex align-items-center gap-10 flex-fill justify-content-between">
                            <label class="switch">
                                <input type="checkbox" class="setup_switch" data-name="addon_status" data-id="4"
                                       name="addon_status" value=" 1">
                                <span class="slider round"></span>
                            </label>

                            <button class="btn-primary-fill" size="sm">Update</button>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Notice Board --}}
            <div class="col-xl-4 col-lg-4 col-md-6">
                <div class="ot-card">
                    <div class="notice-board">
                        <h3 class="card-title text-16 d-flex align-items-center gap-10 mb-25">
                            <span>{{ _trans('common.Notice Board') }}</span>
                        </h3>
                        <div class="notice-board-content max-height-300 overflow-y-auto hide-scroll mt-0 p-0">

                            <div class="notice-board-item mb-10 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-center gap-10">
                                    <a href="#" class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                                        <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">Company
                                            Holiday
                                            Notice</h5>
                                        <div class="notice-meta d-flex align-items-center gap-3 text-12">
                                            <x-common.tyne-badge :data="['new' => 'success']" :status="'Holiday'"
                                                                 variant="success"/>
                                            <span class="notice-date text-muted fw-semibold">25 Dec, 2024</span>
                                        </div>
                                    </a>
                                    <a href="#" class="line-height-1 text-20 text-primary">
                                        <i class="las la-download"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="notice-board-item mb-10 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-center gap-10">
                                    <a href="#" class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                                        <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">Team
                                            Meeting
                                            Schedule</h5>
                                        <div class="notice-meta d-flex align-items-center gap-3 text-12">
                                            <x-common.tyne-badge :data="['custom' => 'primary']" :status="'Meeting'"
                                                                 variant="primary"/>
                                            <span class="notice-date text-muted fw-semibold">20 Dec, 2024</span>
                                        </div>
                                    </a>
                                    <a href="#" class="line-height-1 text-20 text-primary">
                                        <i class="las la-download"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="notice-board-item mb-10 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-center gap-10">
                                    <a href="#" class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                                        <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">Office
                                            Maintenance Update</h5>
                                        <div class="notice-meta d-flex align-items-center gap-3 text-12">
                                            <x-common.tyne-badge :data="['warning' => 'warning']"
                                                                 :status="'Maintenance'"
                                                                 variant="warning"/>
                                            <span class="notice-date text-muted fw-semibold">18 Dec, 2024</span>
                                        </div>
                                    </a>
                                    <a href="#" class="line-height-1 text-20 text-primary">
                                        <i class="las la-download"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="notice-board-item mb-10 p-3 border rounded">
                                <div class="d-flex justify-content-between align-items-center gap-10">
                                    <a href="#" class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                                        <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">New
                                            Policy
                                            Implementation</h5>
                                        <div class="notice-meta d-flex align-items-center gap-3 text-12">
                                            <x-common.tyne-badge :data="['urgent' => 'destructive']"
                                                                 :status="'Important'"
                                                                 variant="destructive"/>
                                            <span class="notice-date text-muted fw-semibold">15 Dec, 2024</span>
                                        </div>
                                    </a>
                                    <a href="#" class="line-height-1 text-20 text-primary">
                                        <i class="las la-download"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Departments Employe Progress --}}
            <div class="col-lg-4">
                <div class="department-by-present ot-card border h-calc">
                    <h3 class="card-title d-flex align-items-center gap-10 mb-30">
                        <span>Department by Present</span>
                    </h3>
                    <div
                        class="department-by-present-content max-height-335 overflow-x-hidden overflow-y-auto hide-scroll mt-0 pt-20 d-flex flex-column gap-28">

                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Executive
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 100%;" aria-valuenow="100"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">1</span>
                                </div>
                            </div>
                            <span class="total-employee">1</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                HR
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 50%;" aria-valuenow="50"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">2</span>
                                </div>
                            </div>
                            <span class="total-employee">4</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Finance
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 40%;" aria-valuenow="40"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">2</span>
                                </div>
                            </div>
                            <span class="total-employee">5</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                IT
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 33%;" aria-valuenow="33"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">1</span>
                                </div>
                            </div>
                            <span class="total-employee">3</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Operations
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 33%;" aria-valuenow="33"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">1</span>
                                </div>
                            </div>
                            <span class="total-employee">3</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                        <div class="single-progress d-flex align-items-baseline justify-content-end gap-4">
                            <h6 class="text-title text-16 fw-600 d-flex align-items-center gap-6 mb-0 min-w-100">
                                Sales
                            </h6>
                            <div class="progress progress custom-progress">
                                <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <span class="total-present">0</span>
                                </div>
                            </div>
                            <span class="total-employee">0</span>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Departments Employe Progress --}}
        </div>
        {{-- Activity Feed --}}


        {{-- Support Ticket --}}
        <div class="mt-20 mb-3">
            <x-common.support-ticket-common/>
        </div>

        {{-- Chat Bot --}}
        <div class="mt-20 mb-3">
            <x-common.chat-bot-common/>
        </div>

        {{-- Default Chat --}}
        <div class="mt-20 mb-3">
            <x-common.default-chat/>
        </div>


        {{-- Month Summary Card Two --}}
        <div class="row g-y-16 mb-3">
            <div class="d-flex align-items-start justify-content-between gap-10 mb-0">
                <h5 class="card-title mb-0">Total Time Log</h5>
            </div>
            <div class="col-sm-6 col-xs-6 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
                <div class="summery-card-two h-calc">
                    <x-common.icons name="time" class="text-primary mb-6" size="24" stroke-width="1.5"/>
                    <div class="card-heading">
                        <div class="card-content">
                            <span class="count">7.30 /<span class="text-subtitle text-20">10</span> </span>
                            <span class="text-subtitle text-14 text-capitalize pb-0">Total Hours Today</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xs-6 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
                <div class="summery-card-two h-calc">
                    <x-common.icons name="time" class="text-primary mb-6" size="24" stroke-width="1.5"/>
                    <div class="card-heading">
                        <div class="card-content">
                            <span class="count">7.30 /<span class="text-subtitle text-20">10</span> </span>
                            <span class="text-subtitle text-14 text-capitalize pb-0">Total Hours Week</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xs-6 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
                <div class="summery-card-two h-calc">
                    <x-common.icons name="chart-analytics" class="text-primary text-primary mb-6" size="24"
                                    stroke-width="1.5"/>
                    <div class="card-heading">
                        <div class="card-content">
                            <span class="count">7.30 /<span class="text-subtitle text-20">10</span> </span>
                            <span class="text-subtitle text-14 text-capitalize pb-0">Total Hours Month</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-xs-6 col-md-4 col-lg-4 col-xl-4 col-xxl-3">
                <div class="summery-card-two h-calc">
                    <x-common.icons name="calendar" class="text-primary text-primary mb-6" size="24"
                                    stroke-width="1.5"/>
                    <div class="card-heading">
                        <div class="card-content">
                            <span class="count">7.30 /<span class="text-subtitle text-20">10</span> </span>
                            <span class="text-subtitle text-14 text-capitalize pb-0">Overtime Hours This
                            Month</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- / --}}


        {{-- Month Days Summary --}}
        <div class="month-time-log border p-3 mb-24 rounded-3">

            {{-- Time Log Summary --}}
            <div class="user-related-info d-flex align-items-center justify-content-between flex-wrap gap-20 mb-30">

                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <p class="paragraph mb-6 text-title"><span class="doted bg-dark"></span> Total Working
                            Hours</p>
                        <h6 class="title fw-bold mb-0 text-24">12h 30m</h6>
                    </div>
                </div>
                <span class="line-style"></span>
                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <p class="paragraph mb-6 text-title"><span class="doted bg-green"></span> Productive
                            Hours</p>
                        <h6 class="title fw-bold mb-0 text-24">8h 12m</h6>
                    </div>
                </div>
                <span class="line-style"></span>
                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <p class="paragraph mb-6 text-title"><span class="doted bg-yellow"></span> Break
                            Hours
                        </p>
                        <h6 class="title fw-bold mb-0 text-24">34m 26s</h6>
                    </div>
                </div>
                <span class="line-style"></span>
                <div class="user-related-info-item d-flex align-items-center gap-10">
                    <div class="contents">
                        <p class="paragraph mb-6 text-title"><span class="doted bg-blue"></span> Overtime</p>
                        <h6 class="title fw-bold mb-0 text-24">5h 47m</h6>
                    </div>
                </div>
            </div>
            {{-- /Time Log Summary --}}

            {{-- Time Log Timeline --}}
            <div class="monthly-attendance-summary overflow-y-auto">
                <div class="flex-fill overflow-y-auto">
                    <div class="timeline w-auto p-0" style="width: 100%;">
                        <div class="block working" style="width: 25%;"></div>
                        <div class="block break" style="width: 25%;"></div>
                        <div class="block working" style="width: 25%;"></div>
                        <div class="block overtime" style="width: 25%;"></div>
                    </div>

                    <div class="time-labels">
                        <span>10:00</span>
                        <span>10:30</span>
                        <span>11:00</span>
                        <span>11:30</span>
                        <span>12:00</span>
                        <span>12:30</span>
                        <span>01:00</span>
                        <span>01:30</span>
                        <span>02:00</span>
                        <span>02:30</span>
                        <span>03:00</span>
                        <span>03:30</span>
                        <span>04:00</span>
                        <span>04:30</span>
                        <span>05:00</span>
                        <span>05:30</span>
                        <span>06:00</span>
                    </div>
                </div>
            </div>
            {{-- /Time Log Timeline --}}

        </div>
        {{-- / --}}


        {{-- Notice Template --}}
        <div class="row mt-20 mb-16">
            <div class="col-lg-6 mx-auto">
                <div class="ot-card">
                    <div class="bg-white p-24 rounded-lg shadow-md">
                        <!-- Logo + Org -->
                        <div class="text-center">
                            <div class="d-flex justify-content-center">
                                <a href="{{ route('staff.dashboard') }}" class="img-tag sidebar-logo">
                                    <img class="full-logo" src="{{ globalSetting('logo', 'brand') }}"
                                         alt="onest-hrm">
                                </a>
                            </div>
                            <p class="text-sm text-subtitle mb-0 mt-8">Block- E, House# 148 Road-13/B, Dhaka 1213,
                                Bangladesh
                            </p>
                            <p class="mb-0">Call: +880-123-4567890 | Email: info@onesttech.com | Web:
                                www.onesttech.com</p>
                        </div>

                        <div class="border-bottom border-primary mb-18 mt-32 w-full"></div>

                        <!-- Notice Date -->
                        <p class="text-subtitle">April 28, 2025</p>

                        <!-- Notice Heading -->
                        <p class="text-title fs-3 fw-bold text-uppercase text-center mb-16">Notice</p>

                        <!-- Notice Body -->
                        <p class="text-subtitle text-base leading-relaxed">
                            This is to kindly inform all staff that the office will remain closed on
                            <strong class="font-semibold text-title">closed on Wednesday, May 1st, 2025,</strong> in
                            observance
                            of
                            <strong class="text-title">National Labour Day</strong>.
                        </p>

                        <p class="text-subtitle text-base leading-relaxed">National Labour Day is observed worldwide to
                            honor
                            the dedication, hard work, and contributions of workers across all sectors. At Onest Tech
                            Solutions
                            Ltd., we take this opportunity to express our gratitude to every team member for their
                            commitment
                            and efforts.
                        </p>

                        <p class="mt-4 text-subtitle text-base">
                            Regular operations will resume on
                            <strong class="text-title">Thursday, May 2nd, 2025,</strong> at
                            <strong class="text-title">10:00 AM</strong>.
                        </p>

                        <p class="text-subtitle text-base leading-relaxed">All departments are advised to manage their
                            responsibilities accordingly and coordinate with their team leads as needed. For any urgent
                            matters
                            during the holiday, please reach out to HR via email.
                        </p>
                        <p class="text-subtitle text-base leading-relaxed">We thank each of you for your continued
                            efforts
                            and
                            wish you a safe and meaningful Labour Day.
                        </p>

                        <!-- Signature -->
                        <div class="mt-70">
                            <img src="https://banner2.cleanpng.com/20180604/xko/aa9qgu4c2.webp" alt="Signature"
                                 style="width: 100px; " class="d-block mb-4"/>
                            <p class="text-subtitle text-17 fw-bold mb-0">Fr. Joseph Raj</p>
                            <p class="text-subtitle mb-0">Managing Director</p>
                            <p class="text-subtitle mb-0">Onest Tech Solutions Ltd.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Notice Template --}}

        {{-- Table Container And Search Box --}}
        <div class="mb-16" style="height: 150px;">

            <x-container title="Table Title">
                <x-table buttonTitile="Add New" buttonRoute="{{ route('user.form') }}" permission="user_create">
                    <x-slot name="filters">
                        <a href="{{ route('user.trashed') }}" class="btn-primary-fill d-flex align-items-center gap-1">
                            <x-common.icons name="trash" class="text-white" size="18" stroke-width="1.5"/>
                            {{ _trans('common.Trash') }}
                        </a>

                    </x-slot>
                </x-table>
            </x-container>

        </div>
        {{-- /Table Container And Search Box --}}





        @php
            $tableHeaders = '
    <th rowspan="2" valign="middle" class="text-center">Check In</th>
    <th rowspan="2" valign="middle" class="text-center">Check Out</th>
    <th rowspan="2" valign="middle" class="text-center">Total Hours</th>
    <th colspan="2" class="text-center">Entry</th>
    <th colspan="2" class="text-center">Exit</th>
    <th rowspan="2" valign="middle" class="text-center">Net Hours</th>
    ';
        @endphp

        @php
            $tableBodyTh = '
    <th class="text-center">Early</th>
    <th class="text-center">late</th>
    <th class="text-center">Early</th>
    <th class="text-center">late</th>';

    $tableCheckInOutData = '
    <td class="text-center">10:00 AM</td>
    <td class="text-center">06:30 PM</td>
    <td class="text-center">08h:30m</td>
    <td class="text-center text-success">+00:00</td>
    <td class="text-center">--</td>
    <td class="text-center text-danger">01:30</td>
    <td class="text-center">--</td>
    <td class="text-center text-success">+01:24</td>';
        @endphp


        {{-- Attendance Report Component --}}
        <div class="attendance-report-container mb-3">
            <div class="ot-card">
                <h3 class="card-title d-flex align-items-center gap-10 mb-4">
                    Attendance Report - August 2025
                </h3>
                <p class="text-14 fw-normal text-muted mb-3">Generated at: 01 August 2025, 02:30PM by Super Admin</p>
                <div class="d-flex gap-10 flex-wrap mb-10 align-items-center mb-20">
                    <span class="tag-variant"> <span class="badge" variant="success"></span> P = Present</span>
                    <div class="horizontal-separator"></div>
                    <span class="tag-variant"> <span class="badge" variant="danger"></span> A = Absent</span>
                    <div class="horizontal-separator"></div>
                    <span class="tag-variant"> <span class="badge" variant="secondary"></span> W = Weekend</span>
                    <div class="horizontal-separator"></div>
                    <span class="tag-variant"> <span class="badge" variant="info"></span> H = Holiday</span>
                    <div class="horizontal-separator"></div>
                    <span class="tag-variant"> <span class="badge" variant="warning"></span> L = Leave</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered tyne-bordered-table">
                        <thead>
                        <tr>
                            <th>Employee List</th>
                            <th colspan="8" class="text-center">01 August 2025</th>
                            <th colspan="8" class="text-center">02 August 2025</th>
                            <th colspan="2" class="text-center" rowspan="1">
                                <span class="tag-variant"> <span class="badge" variant="secondary"></span> W =
                                    Weekend</span>
                            </th>
                            <th colspan="1" class="text-center" rowspan="1">
                                <span class="tag-variant"> <span class="badge" variant="info"></span> H = Holiday</span>
                            </th>
                            <th colspan="8" class="text-center">07 August 2025</th>
                            {{-- absent-cell --}}
                            <th colspan="1" class="text-center" rowspan="1">
                                <span class="tag-variant"> <span class="badge" variant="danger"></span> A =
                                    Absent</span>
                            </th>
                            {{-- present-cell --}}
                            <th colspan="1" class="text-center" rowspan="1">
                                <span class="tag-variant"> <span class="badge" variant="success"></span> P =
                                    Present</span>
                            </th>
                        </tr>
                        </thead>
                        <tbody>
                        {{-- // first row --}}
                        <tr>
                            <th rowspan="2" valign="middle">Attendance Information</th>
                            {!! $tableHeaders !!}
                            {!! $tableHeaders !!}
                            {{-- weekend --}}
                            <th rowspan="3" class="text-center weekend-cell">
                                <span class="d-block text-14 fw-normal">w</span>
                                <span class="d-block text-14 fw-normal">03 Aug 2025</span>
                            </th>
                            {{-- weekend-cell --}}
                            <th rowspan="3" class="text-center weekend-cell">
                                <span class="d-block text-14 fw-normal day_indicator">w</span>
                                <span class="d-block text-14 fw-normal">04 Aug 2025</span>
                            </th>
                            {{-- holiday-cell --}}
                            <th rowspan="3" class="text-center holiday-cell">
                                <span class="d-block text-14 fw-normal day_indicator">H</span>
                                <span class="d-block text-14 fw-normal">05 Aug 2025</span>
                            </th>
                            {!! $tableHeaders !!}
                            <th class="text-center cell_bg_gray" colspan="1" rowspan="2">Total Absent</th>
                            <th class="text-center cell_bg_gray" colspan="1" rowspan="2">Total Present</th>
                        </tr>
                        <tr>
                            {!! $tableBodyTh !!}
                            {!! $tableBodyTh !!}
                            {!! $tableBodyTh !!}
                        </tr>
                        {{-- for each employee --}}
                        <tr>
                            <td>
                                <div class="attendant_report_info">
                                    <div class="avatar_img overflow-hidden rounded-circle">
                                        <img class="img-fluid rounded-circle"
                                             src="{{ asset('assets/images/avatar.png') }}" alt="avater">
                                    </div>
                                    <a href="#" class="attendant_content">
                                        <h4 class="attendant_name text-14 fw-semibold mb-0 text-nowrap">Alamin Hossain
                                        </h4>
                                        <div class="d-flex items-center gap-8 align-items-center">
                                            <span class="text-nowrap">STF-6320</span>
                                            <div class="horizontal-separator"></div>
                                            <span class="link">Account</span>
                                        </div>
                                    </a>
                                </div>
                            </td>
                            {{!! $tableCheckInOutData !!}}
                            <td colspan="8" class="text-center">
                                <span class="tag-variant"> <span class="badge" variant="danger"></span> A =
                                    Absent</span>
                            </td>
                            {{-- // if leave or absent use this cell --}}
                            <td colspan="8" class="text-center">
                                <span class="tag-variant"> <span class="badge" variant="warning"></span> L =
                                    Leave</span>
                            </td>
                            <td class="text-center text-danger cell_bg_gray">
                                <div class="d-block">
                                    <span class="text-14 fw-normal d-block font-semibold">2</span>
                                    <span class="text-14 fw-normal text-muted">Days</span>
                                </div>
                            </td>
                            <td class="text-center text-success cell_bg_gray">
                                <div class="d-block">
                                    <span class="text-14 fw-normal d-block font-semibold">10</span>
                                    <span class="text-14 fw-normal text-muted">Days</span>
                                </div>
                            </td>
                        </tr>

                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Attendance Report Component --}}
        <div class="attendance-report-container mb-3">
            <div class="ot-card">
                <div class="d-flex flex-column gap-10 align-items-center justify-content-center mb-20">
                    <h3 class="card-title d-flex align-items-center gap-10 mb-2">
                        Attendance Report - August 2025
                    </h3>
                    <p class="text-14 fw-normal text-muted mb-2">Generated at: 01 August 2025, 02:30PM by Super
                        Admin</p>
                    <div class="d-flex gap-10 flex-wrap mb-10 align-items-center">
                        <span class="tag-variant"> <span class="badge" variant="success"></span> P = Present</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="danger"></span> A = Absent</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="secondary"></span> W = Weekend</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="info"></span> H = Holiday</span>
                        <div class="horizontal-separator"></div>
                        <span class="tag-variant"> <span class="badge" variant="warning"></span> L = Leave</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered tyne-bordered-table">
                        <thead>
                        <tr>
                            <th>Employee List</th>
                            @for ($i = 1; $i <= 30; $i++)
                                <th class="text-center">{{ $i }}</th>
                            @endfor
                            <th colspan="1" class="text-center cell_bg_gray" rowspan="1">
                                TA
                            </th>
                            <th colspan="1" class="text-center cell_bg_gray" rowspan="1">
                                TP
                            </th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td>
                                <div class="attendant_report_info">
                                    <div class="avatar_img overflow-hidden rounded-circle">
                                        <img class="img-fluid rounded-circle"
                                             src="{{ asset('assets/images/avatar.png') }}" alt="avater">
                                    </div>
                                    <a href="#" class="attendant_content">
                                        <h4 class="attendant_name text-14 fw-semibold mb-0 text-nowrap">Alamin Hossain
                                        </h4>
                                        <div class="d-flex items-center gap-8 align-items-center">
                                            <span class="text-nowrap">STF-6320</span>
                                            <div class="horizontal-separator"></div>
                                            <span class="link">Account</span>
                                        </div>
                                    </a>
                                </div>
                            </td>
                            @for ($i = 1; $i <= 30; $i++)
                                @php $dayOfWeek=($i - 1) % 7; $isWeekend=$dayOfWeek==5 ||
                                $dayOfWeek==6; if (!$isWeekend) { $isPresent=rand(0, 1); } @endphp
                                <td
                                    class="text-center {{ $isWeekend ? 'weekend-cell' : '' }}">
                                    @if ($isWeekend)
                                        <span class="text-secondary text-14 fw-semibold font-semibold">W</span>
                                    @elseif ($isPresent)
                                        <span class="text-success text-14 fw-semibold font-semibold">P</span>
                                    @else
                                        <span class="text-danger text-14 fw-semibold font-semibold">A</span>
                                    @endif
                                </td>
                            @endfor
                            <td class="text-center cell_bg_gray text-14 fw-semibold text-danger ">25</td>
                            <td class="text-center cell_bg_gray text-14 fw-semibold text-success">5</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6 mx-auto">
                <div class="ot-card mb-3">
                    <div class="bg-white p-24 rounded-lg shadow-md" id="notice-content">
                        <!-- Logo + Org -->
                        <div class="text-center">
                            <div class="d-flex justify-content-center">
                                <a href="{{ route('staff.dashboard') }}" class="img-tag sidebar-logo">
                                    <img class="full-logo" src="{{ @globalSetting('logo', 'brand') }}"
                                         alt="onest-hrm">
                                </a>
                            </div>
                            <p class="text-sm text-subtitle mb-0 mt-8">{{ globalSetting('address', 'brand') }}</p>
                            <p class="mb-0">Call: {{ globalSetting('phone', 'brand') }} | Email:
                                {{ globalSetting('email', 'brand') }} | Web:
                                {{ globalSetting('company_domain', 'brand') }} </p>
                        </div>

                        <div class="border-bottom border-primary mb-18 mt-32 w-full"></div>
                        <!-- Report Heading -->
                        <h3 class="text-title fs-5 fw-bold text-capitalize text-center  mb-16">Monthly Time sheet</h3>

                        {{-- Employee Info --}}
                        <div class="d-flex flex-column gap-1 mb-20">
                            <div class="d-flex align-items-center gap-5">
                                <span class="text-title fw-semibold text-capitalize min-w-100">staff name</span>
                                <span class="text-title  text-capitalize">: Mr. Jonh Diclar</span>
                            </div>
                            <div class="d-flex align-items-center gap-5">
                                <span class="text-title fw-semibold text-capitalize min-w-100">Designation</span>
                                <span class="text-title  text-capitalize">: Mr. Jonh Diclar</span>
                            </div>
                            <div class="d-flex align-items-center gap-5">
                                <span class="text-title fw-semibold text-capitalize min-w-100">Month</span>
                                <span class="text-title  text-capitalize">: August 2025</span>
                            </div>
                        </div>
                        {{-- / --}}

                        {{-- Time sheet Table --}}
                        <div class="attendance-report-container mb-30">
                            <div class="table-responsive">
                                <table class="table table-bordered tyne-bordered-table">
                                    <thead>
                                    <tr>
                                        <th class="text- cell_bg_gray">
                                            day
                                        </th>
                                        <th class="cell_bg_gray">
                                            Date
                                        </th>
                                        <th class="cell_bg_gray">
                                            Start Time
                                        </th>
                                        <th class="cell_bg_gray">
                                            End Time
                                        </th>
                                        <th class="cell_bg_gray">
                                            T.Hours
                                        </th>
                                        <th class="cell_bg_gray">
                                            Notes
                                        </th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <tr>
                                        <td class="text-title fw-semibold text-capitalize ">Friday</td>
                                        <td>01-08-25</td>
                                        <td>10:00 AM</td>
                                        <td>06:00PM</td>
                                        <td>8h 36m</td>
                                        <td class="text-capitalize"></td>
                                    </tr>
                                    <tr>
                                        <td class="text-title fw-semibold text-capitalize ">Saturday</td>
                                        <td>02-08-25</td>
                                        <td>10:00 AM</td>
                                        <td>06:00PM</td>
                                        <td>8h 36m</td>
                                        <td class="text-capitalize"></td>
                                    </tr>
                                    <tr>
                                        <td class="text-title fw-semibold text-capitalize ">sunday</td>
                                        <td>03-08-25</td>
                                        <td>--</td>
                                        <td>--</td>
                                        <td>--</td>
                                        <td class="text-capitalize">annual leave</td>
                                    </tr>
                                    <tr>
                                        <td class="text-title fw-semibold text-capitalize ">monday</td>
                                        <td>04-08-25</td>
                                        <td>10:00 AM</td>
                                        <td>06:00PM</td>
                                        <td>8h 36m</td>
                                        <td class="text-capitalize"></td>
                                    </tr>
                                    <tr>
                                        <td class="text-title fw-semibold text-capitalize ">Tuesday</td>
                                        <td>05-08-25</td>
                                        <td>--</td>
                                        <td>--</td>
                                        <td>--</td>
                                        <td class="text-capitalize">sick leave</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        {{-- / --}}


                        {{-- Employee Summary --}}
                        <div class="d-flex flex-column gap-1 mb-20">
                            <div class="d-flex align-items-center gap-5">
                                <span class="text-title fw-semibold text-capitalize min-w-150">Percentage</span>
                                <span class="text-title  text-capitalize">: 98% / 100%</span>
                            </div>
                            <div class="d-flex align-items-center gap-5">
                                <span class="text-title fw-semibold text-capitalize min-w-150">Hours</span>
                                <span class="text-title  text-capitalize">: 142.36 / 150.50</span>
                            </div>
                            <div class="d-flex align-items-center gap-5">
                                <span class="text-title fw-semibold text-capitalize min-w-150">Day</span>
                                <span class="text-title  text-capitalize">: 21 / 22</span>
                            </div>
                        </div>
                        {{-- / --}}

                        <!-- Signature -->
                        <div class="mt-50 d-flex align-items-center justify-content-between">
                            <div class="signature">
                                <div class="border-bottom border-primary mb-18 mt-32 min-w-100"></div>
                                <span class="fw-semibold"> Managing Director</span>
                                <p>Onest Tech Solutions Ltd.</p>
                            </div>
                            <div class="signature">
                                <div class="border-bottom border-primary mb-18 mt-32 min-w-100"></div>
                                <span class="fw-semibold">Employee</span>
                                <p>Onest Tech Solutions Ltd.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-center gap-23 align-items-center mt-32 mb-30">
                    <a href="#" onclick="printReport()" class="btn-primary-outline">
                        <span>Print </span>
                    </a>
                    <a href="#" class="btn-primary-fill">
                        <x-common.icons name="download" class="" size="16" stroke-width="1.5"/>
                        <span>Download</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- metting create form --}}
        <div class="mb-16">
            {{-- Meeting Location Section --}}
            <div class="">
                <div class="ot-card mb-20">
                    <div class="row">
                        {{-- Physical Meeting --}}
                        <div class="col-lg-6">
                            <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                                <span>Physically</span>
                            </h3>
                            <div class="border radius-8 p-4 ">
                                {{-- Radio Options --}}
                                <div class="d-flex flex-column gap-6">
                                    <div class="radio-wrap">
                                        <input type="radio" id="in_office" name="meeting_location_type"
                                               value="in_office"
                                               checked>
                                        <label for="in_office" class="text-title text-14 fw-medium">In Office</label>
                                    </div>
                                    {{-- Floor and Room Number --}}
                                    <div class="row g-y-20 mb-3">
                                        <x-form.input column="col-lg-6" label="Floor" name="floor" placeholder="7th"
                                                      value="7th"/>
                                        <x-form.input column="col-lg-6" label="Room Number" name="room_number"
                                                      placeholder="101" value="101"/>
                                    </div>
                                    {{-- out site office --}}
                                    <div class="radio-wrap">
                                        <input type="radio" id="out_site" name="meeting_location_type" value="out_site">
                                        <label for="out_site" class="text-title text-14 fw-medium">Out Site
                                            Office</label>
                                    </div>
                                    <div class="Outside-Office">
                                        {{-- Address --}}
                                        <div class="row g-y-20 mb-3">
                                            <div class="col-lg-6">
                                                <x-form.input column="col-lg-12" label="Address" name="address"
                                                              placeholder="Dhaka, Bangladesh"
                                                              value="Dhaka, Bangladesh"/>
                                            </div>
                                            <div class="col-lg-6">
                                                <x-form.input column="col-lg-12" label="Google Map" name="google_map"
                                                              placeholder="Name"/>
                                            </div>
                                            <div class="col-xl-12">
                                                <div class="map-preview">
                                                    <div style="width: 100%">
                                                        <iframe width="100%" height="200"
                                                                frameborder="0" scrolling="no" marginheight="0"
                                                                marginwidth="0"
                                                                src="https://maps.google.com/maps?width=100%25&amp;height=200&amp;hl=en&amp;q=dhaka+(Software)&amp;t=p&amp;z=11&amp;ie=UTF8&amp;iwloc=B&amp;output=embed">
                                                            <a
                                                                href="https://www.mapsdirections.info/fr/calculer-la-population-sur-une-carte">Calculateur
                                                                de carte de population</a></iframe>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                        {{-- Virtual Meeting --}}
                        <div class="col-lg-6">
                            <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                                <span>Virtual</span>
                            </h3>
                            <div class="d-flex flex-column gap-24">
                                <div class="border radius-8 p-4">
                                    {{-- Select Meeting Way --}}
                                    <div class="mb-3">
                                        <label class="form-label text-16  fw-semibold mb-16">Select Meeting Way</label>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <label for="zoom-meeting"
                                                   class="meeting-option border radius-4 p-16 flex-fill gap-14 d-flex align-items-center position-relative"
                                                   data-option="zoom">

                                                <div class="icon wh-32px flex-shrink-0">
                                                    <img class="img-fluid"
                                                         src="{{ asset('assets/images/meeting/zoom-meet.png') }}"
                                                         alt="Zoom Meeting" class="img-fluid">
                                                </div>
                                                <span
                                                    class="text-14 fw-semibold text-title text-nowrap">Zoom Meeting</span>
                                                <div class="check-box">
                                                    <div class="form-check">
                                                        <input class="form-check-input role-child rounded-pill"
                                                               type="radio"
                                                               name="meeting_platform" value="zoom" id="zoom-meeting">
                                                    </div>
                                                </div>
                                            </label>
                                            <label for="google-meeting"
                                                   class="meeting-option border radius-4 p-16 flex-fill gap-14 d-flex align-items-center position-relative"
                                                   data-option="google">

                                                <div class="icon wh-32px flex-shrink-0">
                                                    <img class="img-fluid"
                                                         src="{{ asset('assets/images/meeting/google-meet.png') }}"
                                                         alt="Google Meet" class="img-fluid">
                                                </div>
                                                <span
                                                    class="text-14 fw-semibold text-title text-nowrap">Google Meet</span>
                                                <div class="check-box">
                                                    <div class="form-check">
                                                        <input class="form-check-input role-child rounded-pill"
                                                               type="radio"
                                                               name="meeting_platform" value="google"
                                                               id="google-meeting">
                                                    </div>
                                                </div>
                                            </label>
                                            <label for="teams-meeting"
                                                   class="meeting-option border radius-4 p-16 flex-fill gap-14 d-flex align-items-center position-relative"
                                                   data-option="teams">

                                                <div class="icon wh-32px flex-shrink-0">
                                                    <img class="img-fluid"
                                                         src="{{ asset('assets/images/meeting/teams-meet.png') }}"
                                                         alt="Microsoft Teams" class="img-fluid">
                                                </div>
                                                <span class="text-14 fw-semibold text-title text-nowrap">Microsoft
                                                Teams</span>
                                                <div class="check-box">
                                                    <div class="form-check">
                                                        <input class="form-check-input role-child rounded-pill"
                                                               type="radio"
                                                               name="meeting_platform" value="teams" id="teams-meeting">
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="border radius-8 p-4">
                                    {{-- Select Meeting Way --}}
                                    <div class="mb-3">
                                        <label class="form-label text-16  fw-semibold mb-16">Custom Link</label>
                                        <div class="d-flex gap-2">
                                            <div
                                                class="meeting-option border radius-4 p-16 flex-fill gap-14 d-flex align-items-center">
                                                <div class="icon wh-32px flex-shrink-0">
                                                    <img class="img-fluid"
                                                         src="{{ asset('assets/images/meeting/link-icon.png') }}"
                                                         alt="Zoom Meeting" class="img-fluid">
                                                </div>
                                                <span class="text-14 fw-semibold">Custom Meeting</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <x-form.input column="col-lg-12" label="Custom Link" name="link"
                                                      placeholder="link"
                                                      value="https://www.customlink.com"/>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- Department Selection Section --}}
                <div class="ot-card mb-3">
                    <div class="row">
                        <div class="col-xl-6">
                            <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                                <span>Department Wise</span>
                            </h3>
                            <div class="border radius-8 p-4">
                                {{-- Select Department --}}
                                <div class="mb-3">
                                    <label class="form-label text-title text-14 fw-semibold mb-14 d-block">Select
                                        Department</label>
                                    <select class="form-select select2" name="department" data-placeholder="Choose One">
                                        <option value="" selected></option>
                                        <option value="hr">HR Department</option>
                                        <option value="it">IT Department</option>
                                        <option value="finance">Finance Department</option>
                                        <option value="marketing">Marketing Department</option>
                                    </select>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="table">
                                        <thead class="thead">
                                        <tr>
                                            <th>
                                                <div class="d-flex align-items-center gap-16">
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                   type="checkbox" name="permissions[]"
                                                                   value="edit-user"
                                                                   id="edit-user" checked="">
                                                        </div>
                                                    </div>
                                                    Employee List
                                                </div>
                                            </th>
                                            <th>
                                                <div class="d-flex align-items-center gap-16">
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                   type="checkbox" name="permissions[]"
                                                                   value="edit-user"
                                                                   id="edit-user" checked="">
                                                        </div>
                                                    </div>
                                                    VIrtual
                                                </div>
                                            </th>
                                            <th>
                                                <div class="d-flex align-items-center gap-16">
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                   type="checkbox" name="permissions[]"
                                                                   value="edit-user"
                                                                   id="edit-user" checked="">
                                                        </div>
                                                    </div>
                                                    Physical
                                                </div>
                                            </th>
                                        </tr>

                                        </thead>
                                        <tbody class="tbody">
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-16">
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                   type="checkbox" name="permissions[]"
                                                                   value="edit-user"
                                                                   id="edit-user" checked="">
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-16">
                                                        <div class="employee_img wh-44 flex-shrink-0">
                                                            <img class="img-fluid rounded-circle"
                                                                 src="https://i.pravatar.cc/100?img=1" alt="img">
                                                        </div>
                                                        <div class="user-name">
                                                            <h4 class="text-16 fw-bold text-capitalize mb-2">Ralph
                                                                Edwards
                                                            </h4>
                                                            <p class="text-14 fw-normal mb-0">UI/UX Designer</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="check-box">
                                                    <div class="form-check">
                                                        <input class="form-check-input role-child rounded-pill"
                                                               type="checkbox" name="permissions[]" value="edit-user"
                                                               id="edit-user" checked="">
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="check-box">
                                                    <div class="form-check">
                                                        <input class="form-check-input role-child rounded-pill"
                                                               type="checkbox" name="permissions[]" value="edit-user"
                                                               id="edit-user" checked="">
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-6">
                            <h3 class="card-title d-flex align-items-center gap-10 mb-25">
                                <span>Custom Select Employee</span>
                            </h3>
                            <div class="border radius-8 p-4">
                                {{-- Select Department --}}
                                <div class="mb-3">
                                    <label class="form-label text-title text-14 fw-semibold mb-14 d-block">Select
                                        Employee</label>
                                    <select class="form-select select2" name="department" data-placeholder="Choose One">
                                        <option value="" selected></option>
                                        <option value="hr">HR Department</option>
                                        <option value="it">IT Department</option>
                                        <option value="finance">Finance Department</option>
                                        <option value="marketing">Marketing Department</option>
                                    </select>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered" id="table">
                                        <thead class="thead">
                                        <tr>
                                            <th>
                                                <div class="d-flex align-items-center gap-16">
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                   type="checkbox" name="permissions[]"
                                                                   value="edit-user"
                                                                   id="edit-user" checked="">
                                                        </div>
                                                    </div>
                                                    Employee List
                                                </div>
                                            </th>
                                            <th>
                                                <div class="d-flex align-items-center gap-16">
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                   type="checkbox" name="permissions[]"
                                                                   value="edit-user"
                                                                   id="edit-user" checked="">
                                                        </div>
                                                    </div>
                                                    VIrtual
                                                </div>
                                            </th>
                                            <th>
                                                <div class="d-flex align-items-center gap-16">
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                   type="checkbox" name="permissions[]"
                                                                   value="edit-user"
                                                                   id="edit-user" checked="">
                                                        </div>
                                                    </div>
                                                    Physical
                                                </div>
                                            </th>
                                        </tr>

                                        </thead>
                                        <tbody class="tbody">
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-16">
                                                    <div class="check-box">
                                                        <div class="form-check">
                                                            <input class="form-check-input role-child rounded-pill"
                                                                   type="checkbox" name="permissions[]"
                                                                   value="edit-user"
                                                                   id="edit-user" checked="">
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-16">
                                                        <div class="employee_img wh-44 flex-shrink-0">
                                                            <img class="img-fluid rounded-circle"
                                                                 src="https://i.pravatar.cc/100?img=1" alt="img">
                                                        </div>
                                                        <div class="user-name">
                                                            <h4 class="text-16 fw-bold text-capitalize mb-2">Ralph
                                                                Edwards
                                                            </h4>
                                                            <p class="text-14 fw-normal mb-0">UI/UX Designer</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="check-box">
                                                    <div class="form-check">
                                                        <input class="form-check-input role-child rounded-pill"
                                                               type="checkbox" name="permissions[]" value="edit-user"
                                                               id="edit-user" checked="">
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="check-box">
                                                    <div class="form-check">
                                                        <input class="form-check-input role-child rounded-pill"
                                                               type="checkbox" name="permissions[]" value="edit-user"
                                                               id="edit-user" checked="">
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{--/ metting create form --}}


        {{-- Create page, Back button --}}
        <div class="mb-16" style="height: 100px;">

            <x-container title="Create Page" buttonTitle="Back" buttonRoute="{{ route('user.form') }}"
                         permission="user_create">
            </x-container>

        </div>
        {{-- /Back button --}}

        {{-- Summary --}}
        <div class="row g-y-16 mb-30">
            <div class="col-lg-12">
                <div class="ot-card">
                    <h3 class="card-title d-flex align-items-center justify-content-between gap-10">
                        <span>Summary</span>
                    </h3>
                    <div class="row g-y-16">

                        <div class="col-xxl-4 col-xl-6 col-lg-12">

                            <div class="appointment-schedule ot-card off-filter-drop-shadow border h-calc">
                                <h3 class="card-title d-flex align-items-center gap-10">
                                    <span>Appointment Schedule</span>
                                </h3>
                                <div class="timeline max-height-300 overflow-y-auto hide-scroll mt-0 p-0">
                                    <div class="timeline-item">
                                        <div class="time">
                                            05:00 PM<br><span>2025-09-20</span>
                                        </div>
                                        <div class="circle"></div>
                                        <div class="content">
                                            <div class="user">

                                                <div>
                                                    <strong>Appointment #4</strong><br>
                                                    <span>Office Room #4</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="time">
                                            04:00 PM<br><span>2025-09-26</span>
                                        </div>
                                        <div class="circle"></div>
                                        <div class="content">
                                            <div class="user">

                                                <div>
                                                    <strong>Appointment #10</strong><br>
                                                    <span>Office Room #10</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xxl-4 col-xl-6 col-lg-12">

                            <div class="appointment-schedule ot-card border off-filter-drop-shadow h-calc">
                                <h3 class="card-title d-flex align-items-center gap-10">
                                    <span>Meeting Schedule</span>
                                </h3>
                                <div class="timeline max-height-300 overflow-y-auto hide-scroll mt-0 p-0">
                                    <div class="no-data-found-wrapper text-center mt-40">
                                        <img src="https://onest-hrm.test/assets/images/empty.png" alt="onest-hrm"
                                             class="mb-primary empty-table">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xxl-4 col-xl-6 col-lg-12">

                            <div class="appointment-schedule ot-card off-filter-drop-shadow border h-calc">
                                <h3 class="card-title d-flex align-items-center gap-10">
                                    <span>Appointment Schedule</span>
                                </h3>
                                <div class="timeline max-height-300 overflow-y-auto hide-scroll mt-0 p-0">
                                    <div class="timeline-item">
                                        <div class="time">
                                            05:00 PM<br><span>2025-09-20</span>
                                        </div>
                                        <div class="circle"></div>
                                        <div class="content">
                                            <div class="user">

                                                <div>
                                                    <strong>Appointment #4</strong><br>
                                                    <span>Office Room #4</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="time">
                                            04:00 PM<br><span>2025-09-26</span>
                                        </div>
                                        <div class="circle"></div>
                                        <div class="content">
                                            <div class="user">

                                                <div>
                                                    <strong>Appointment #10</strong><br>
                                                    <span>Office Room #10</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Our Premium Addons --}}
        <div class="row">
            <div class="col-lg-12">
                <div class="ot-card mb-3">
                    <div class="card-title d-flex align-items-center gap-10 flex-wrap mb-20">
                        <h3 class="text-20 fw-semibold flex-fill mb-0">Our Premium Addons </h3>
                    </div>
                    <div class="addons-list">
                        <div
                            class="ot-card border radius-8 p-24 d-flex flex-column addon-widget position-relative overflow-hidden">
                            <div class="premium-addon-badge position-absolute">
                                <span class="text-14 fw-semibold text-white">Premium</span>
                            </div>
                            <div class="addon-icon mb-16">
                                <img class="img-fluid" src="{{ asset('assets/images/blank_small.png') }}"
                                     alt="addon-icon">
                            </div>
                            <h3 class="text-16 fw-semibold mb-12 addon-title">
                                <a href="#" target="_blank"
                                   class="text-decoration-none text-title lh-base min-height-95 d-block">
                                    Human Resource Management Solution Web & App Bundle
                                </a>
                            </h3>
                        </div>
                    </div>
                </div>
                {{-- / --}}
            </div>
        </div>

        {{-- Modal --}}
        <div class="checkout-modal modal lead-modal" id="modal_name" aria-labelledby="modalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content data">
                    <div class="modal-header modal-header-style mb-3">
                        <h5 class="modal-title text-white">Modal Title </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                            <i class="las la-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">

                        <div class="row g-y-16 pb-4">
                            <x-form.input column="col-lg-12" label="Input box" name="input_box"
                                          value="{{ @$user->input_box }}">
                            </x-form.input>

                            <div class="col-lg-12 col-md-12 form-group mb-3">
                                <label for="66" class="form-label">Text Area
                                    <span class="text-danger">*</span>
                                </label>
                                <textarea name="" id="66" class="form-control" placeholder="" rows="3">    </textarea>
                            </div>

                            <div class="modal-footer border-0 m-0 pb-0">
                                <button type="button" class="btn-cancel-soft" data-bs-dismiss="modal">Rejected</button>
                                <button type="button" class="btn-primary-fill">Update Now</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- / --}}

        {{-- Canvas --}}
        <div class="offcanvas offcanvas-end offcanvas_select2" tabindex="-1" id="canvas_name"
             aria-labelledby="offcanvasRightLabel">
            <div class="offcanvas-header">
                <h5 id="offcanvasRightLabel" class="mb-0">Canvas Title</h5>
                <button type="button" class="btn-close btn-canvas text-reset" data-bs-dismiss="offcanvas"
                        aria-label="Close"></button>
            </div>
            <div class="offcanvas-body">

                <form id="createDutyScheduleForm" action="{{ route('user.duty_schedule.create') }}" method="post"
                      class="over-flow-y-auto over-flow-x-hidden h-90vh-minus-160 hide-scrollbar">
                    @csrf
                    <div class="row mb-30">
                        @csrf
                        <x-form.input column="col-md-12" name="shift" label="Shift" required></x-form.input>
                        <x-form.input column="col-md-12" name="consider_time" label="Consider Time" type="number"
                                      max="60"
                                      min="0" value="0"></x-form.input>
                        <x-form.input column="col-md-12" name="start_time" label="Start Time" type="time"
                                      value="{{ now()->format('H:i') }}" required></x-form.input>
                        <x-form.input column="col-md-12" name="end_time" label="End Time" type="time"
                                      value="{{ now()->format('H:i') }}" required></x-form.input>
                        <x-form.select column="col-md-12" name="status_id" label="Status" required>
                            <option value="1">Active</option>
                        </x-form.select>

                    </div>
                    <div class="position-absolute bottom-20 end-0 start-0 border-top pt-0 bg-white">
                        <div class="mx-4">
                            <x-form.button></x-form.button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
        {{-- / Canvas --}}

        <div id="copyNotification" style="position: fixed; top: 0px; right: 20px; z-index: 9999; display: none;"
             class="alert alert-success">
        </div>


        @endsection

        @php
            $prevArrow = view('components.common.icons', [
    'name' => 'arrow_left',
    'class' => 'text-subtitle',
    'size' => '14',
    'strokeWidth' => '1.5',
    ])->render();
    $nextArrow = view('components.common.icons', [
    'name' => 'arrow_right_alt',
    'class' => 'text-subtitle',
    'size' => '14',
    'strokeWidth' => '1.5',
    ])->render();
        @endphp

        @push('script')

            {{-- Open calendar --}}
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const elem = document.getElementById('salary_date');
                    new Datepicker(elem, {
                        autohide: false,
                        format: 'yyyy-mm-dd',
                        inline: true,
                        type: 'inline',
                        daysOfWeekDisabled: [0, 6],
                        // minDate: new Date(),
                        // clearButton: true,
                        // todayButton: true,
                        daysOfWeekHighlighted: [1, 2, 3, 4, 5],
                        showOnFocus: true,
                        todayHighlight: true,
                        weekStart: 1,
                        nextArrow: {!! json_encode($nextArrow) !!},
                        prevArrow: {!! json_encode($prevArrow) !!},
                    });

                    // === Function to structure header ===
                    function restructureHeader() {
                        const header = elem.querySelector('.datepicker-header');
                        const prev = header?.querySelector('.prev-button');
                        const next = header?.querySelector('.next-button');
                        const viewSwitch = header?.querySelector('.view-switch');

                        if (!header || !prev || !next || !viewSwitch) return;

                        const leftGroup = document.createElement('div');
                        const rightGroup = document.createElement('div');
                        const title = document.createElement('div');

                        leftGroup.classList.add('left-group');
                        rightGroup.classList.add('right-group');
                        title.classList.add('datepicker-title');
                        title.textContent = 'Holiday Calendar';

                        leftGroup.appendChild(title);
                        rightGroup.appendChild(prev);
                        rightGroup.appendChild(viewSwitch);
                        rightGroup.appendChild(next);

                        header.innerHTML = '';
                        header.appendChild(leftGroup);
                        header.appendChild(rightGroup);
                    }

                    // === Function to inject SVG into .view-switch ===
                    function injectSVG() {
                        const viewSwitch = elem.querySelector('.view-switch');
                        if (viewSwitch && !viewSwitch.querySelector('svg')) {
                            viewSwitch.style.display = 'flex';
                            viewSwitch.style.alignItems = 'center';
                            viewSwitch.style.gap = '6px';

                            viewSwitch.insertAdjacentHTML('beforeend', `
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 16 16">
                      <path d="M5.33333 1.33301V3.33301M10.6667 1.33301V3.33301M2.33333 6.05967H13.6667M14 5.66634V11.333C14 13.333 13 14.6663 10.6667 14.6663H5.33333C3 14.6663 2 13.333 2 11.333V5.66634C2 3.66634 3 2.33301 5.33333 2.33301H10.6667C13 2.33301 14 3.66634 14 5.66634Z" stroke="#545C66" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                      <path d="M10.4652 9.13379H10.4713M10.4652 11.1338H10.4713M7.99858 9.13379H8.00525M7.99858 11.1338H8.00525M5.53125 9.13379H5.53792M5.53125 11.1338H5.53792" stroke="#545C66" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                `);
                        }
                    }

                    // Handle events that cause re-render
                    function attachReapplyListeners() {
                        const header = elem.querySelector('.datepicker-header');
                        if (!header) return;

                        const prev = header.querySelector('.prev-button');
                        const next = header.querySelector('.next-button');
                        const viewSwitch = header.querySelector('.view-switch');

                        [prev, next, viewSwitch].forEach(btn => {
                            if (btn) {
                                btn.addEventListener('click', applyCustomizations, {
                                    once: true
                                });
                            }
                        });
                    }

                    // === Run header restructure and inject SVG after slight delay ===
                    function applyCustomizations() {
                        setTimeout(() => {
                            restructureHeader();
                            injectSVG();
                            attachReapplyListeners()
                        }, 10);
                    }

                    // Initial customization
                    applyCustomizations();

                    // On view change (month/year/decade)
                    elem.addEventListener('changeView', applyCustomizations);
                });
            </script>

            {{-- Copy Icon --}}
            <script>
                $(document).ready(function () {
                    $(document).on('click', '.copyable-icon', function (e) {
                        e.preventDefault();
                        const $this = $(this);
                        const iconName = $this.data('name');
                        if (iconName) {
                            const x = "<x-common.icons";
                            const componentCode =
                                `${x} name="${iconName}" class="text-subtitle" size="20" stroke-width="1.5" />`;
                            copyToClipboard(componentCode, $this, iconName);
                        }
                    });

                    // Function to copy text to clipboard
                    function copyToClipboard(text, element, iconName) {
                        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                            navigator.clipboard.writeText(text).then(function () {
                                const originalHtml = element.html();
                                element.html('<span class="text-success">Copied!</span>');
                                setTimeout(function () {
                                    element.html(originalHtml);
                                }, 2000);
                            }).catch(function (err) {
                                console.error('Could not copy text: ', err);
                            });
                        } else {
                            // Fallback for older browsers
                            const tempInput = $('<textarea>');
                            $('body').append(tempInput);
                            tempInput.val(text).select();
                            try {
                                document.execCommand('copy');
                                const originalHtml = element.html();
                                element.html('<span class="text-success">Copied!</span>');
                                setTimeout(function () {
                                    element.html(originalHtml);
                                }, 2000);
                            } catch (err) {
                                console.error('Fallback copy failed:', err);
                            }
                            tempInput.remove();
                        }
                    }
                });
            </script>
    @endpush
