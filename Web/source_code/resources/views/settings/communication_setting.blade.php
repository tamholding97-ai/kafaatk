@extends('layouts.app')
@section('title', @$data['title'])
@section('content')
    <div class="ot-card mb-20">
        <div class="card-title d-flex align-items-center justify-content-between gap-10 mb-0 flex-wrap">
            <a href="#" class="line-height-1 d-flex align-items-center gap-10">
                <span class="action-icon rounded-circle" variant="secondary" size="icon">
                    <x-common.icons name="arrow-left" class="text-white" size="18" stroke-width="1.5" />
                </span>
                <div class="card-title d-flex align-items-center gap-10 mb-0">
                    Settings
                </div>
            </a>
        </div>
    </div>
    <div class="ot-card mb-20">
        <div class="row g-4">
            <div class="col-xl-6 col-md-12">
                <h4 class="text-20 fw-semibold text-title d-block mb-20">Meeting Setting</h4>
                <div class="border radius-8 p-4">
                    <div class="metting-setting">
                        <!-- Select Employee Section -->
                        <div class="mb-16">
                            <x-form.select name="selected_employee" column="" class="select2" label="Select Employee">
                                <option value="1" selected>Super Admin (ADM-9038) - Executive</option>
                                <option value="2">John Doe (EMP-001) - Developer</option>
                                <option value="3">Jane Smith (EMP-002) - Designer</option>
                            </x-form.select>
                        </div>
                        <div class="table-responsive mb-16">
                            <table class="table table-bordered" id="table">
                                <thead class="thead">
                                    <tr>
                                        <th>
                                            <div class="d-flex align-items-center gap-16">
                                                <div class="check-box">
                                                    <div class="form-check">
                                                        <input class="form-check-input role-child rounded-pill"
                                                            type="checkbox" name="permissions[]" value="edit-user"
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
                                                            type="checkbox" name="permissions[]" value="edit-user"
                                                            id="edit-user" checked="">
                                                    </div>
                                                </div>
                                                Created Permission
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
                                                            type="checkbox" name="permissions[]" value="edit-user"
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
                                                    <input class="form-check-input role-child rounded-pill" type="checkbox"
                                                        name="permissions[]" value="edit-user" id="edit-user"
                                                        checked="">
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Employee List Section -->

                        <!-- Create Meeting Section -->
                        <div class="mb-16">
                            <x-form.select name="meeting_type" column="" class="select2" label="Create Meeting">
                                <option value="1" selected>12 Hours Ago</option>
                                <option value="2">24 Hours Ago</option>
                                <option value="3">1 Week Ago</option>
                            </x-form.select>
                        </div>
                        <!-- Time Selection Section -->
                        <div class="mb-16">
                            <div class="row g-16">
                                <div class="col-xl-6 col-md-12">
                                    <x-form.input type="time" column="" label="Start Time" name="start_time"
                                        value="11:10"></x-form.input>
                                </div>
                                <div class="col-xl-6 col-md-12">
                                    <x-form.input type="time" column="" label="End Time" name="end_time"
                                        value="04:00"></x-form.input>
                                </div>
                            </div>
                        </div>

                        <!-- Select Days Section -->
                        <div class="mb-16">
                            <div class="bg-gray-500 rounded-8 p-16 mb-12">
                                <h5 class="text-16 fw-semibold text-title mb-0">Select Days</h5>
                            </div>
                            <div class="d-grid flex-wrap gap-1 grid-cols-4">
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="sunday"
                                            type="checkbox" name="days[]" value="sunday" checked>
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="sunday">Sunday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="monday"
                                            type="checkbox" name="days[]" value="monday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="monday">Monday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="tuesday"
                                            type="checkbox" name="days[]" value="tuesday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="tuesday">Tuesday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="wednesday"
                                            type="checkbox" name="days[]" value="wednesday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="wednesday">Wednesday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="thursday"
                                            type="checkbox" name="days[]" value="thursday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="thursday">Thursday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="friday"
                                            type="checkbox" name="days[]" value="friday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="friday">Friday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="saturday"
                                            type="checkbox" name="days[]" value="saturday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="saturday">Saturday</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6 col-md-12">
                <h4 class="text-20 fw-semibold text-title d-block mb-20">Appointment Setting</h4>
                <div class="border radius-8 p-4">
                    <div class="metting-setting">
                        <!-- Select Employee Section -->
                        <div class="mb-16">
                            <x-form.select name="selected_employee" column="" class="select2"
                                label="Select Employee">
                                <option value="1" selected>Super Admin (ADM-9038) - Executive</option>
                                <option value="2">John Doe (EMP-001) - Developer</option>
                                <option value="3">Jane Smith (EMP-002) - Designer</option>
                            </x-form.select>
                        </div>
                        <div class="table-responsive mb-16">
                            <table class="table table-bordered" id="table">
                                <thead class="thead">
                                    <tr>
                                        <th>
                                            <div class="d-flex align-items-center gap-16">
                                                <div class="check-box">
                                                    <div class="form-check">
                                                        <input class="form-check-input role-child rounded-pill"
                                                            type="checkbox" name="permissions[]" value="edit-user"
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
                                                            type="checkbox" name="permissions[]" value="edit-user"
                                                            id="edit-user" checked="">
                                                    </div>
                                                </div>
                                                Permission Single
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
                                                            type="checkbox" name="permissions[]" value="edit-user"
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
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Employee List Section -->

                        <!-- Create Meeting Section -->
                        <div class="mb-16">
                            <x-form.select name="meeting_type" column="" class="select2"
                                label="Create Appointment">
                                <option value="1" selected>12 Hours Ago</option>
                                <option value="2">24 Hours Ago</option>
                                <option value="3">1 Week Ago</option>
                            </x-form.select>
                        </div>
                        <!-- Time Selection Section -->
                        <div class="mb-16">
                            <div class="row g-16">
                                <div class="col-xl-6 col-md-12">
                                    <x-form.input type="time" column="" label="Start Time" name="start_time"
                                        value="11:10"></x-form.input>
                                </div>
                                <div class="col-xl-6 col-md-12">
                                    <x-form.input type="time" column="" label="End Time" name="end_time"
                                        value="04:00"></x-form.input>
                                </div>
                            </div>
                        </div>

                        <!-- Select Days Section -->
                        <div class="mb-16">
                            <div class="bg-gray-500 rounded-8 p-16 mb-12">
                                <h5 class="text-16 fw-semibold text-title mb-0">Select Days</h5>
                            </div>
                            <div class="d-grid flex-wrap gap-1 grid-cols-4">
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="sunday"
                                            type="checkbox" name="days[]" value="sunday" checked>
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="sunday">Sunday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="monday"
                                            type="checkbox" name="days[]" value="monday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="monday">Monday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="tuesday"
                                            type="checkbox" name="days[]" value="tuesday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="tuesday">Tuesday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="wednesday"
                                            type="checkbox" name="days[]" value="wednesday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="wednesday">Wednesday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="thursday"
                                            type="checkbox" name="days[]" value="thursday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="thursday">Thursday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="friday"
                                            type="checkbox" name="days[]" value="friday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="friday">Friday</label>
                                    </div>
                                </div>
                                <div class="check-box">
                                    <div class="form-check">
                                        <input class="form-check-input role-child rounded-pill" id="saturday"
                                            type="checkbox" name="days[]" value="saturday">
                                        <label class="form-check-label cursor-pointer text-title fw-medium"
                                            for="saturday">Saturday</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-end mb-20">
        <button class="btn-primary-fill d-flex align-items-center gap-8">
            <span>Submit Now</span>
        </button>
    </div>
@endsection
