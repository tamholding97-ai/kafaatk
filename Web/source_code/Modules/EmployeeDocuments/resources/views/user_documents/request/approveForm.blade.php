@extends('layouts.app')
@section('title', @$data['title'])
@section('content')
    <x-container :title="@$data['title']" buttonTitle="Back" buttonRoute="{{ route('document-request.index') }}">
        <h4 class="card-title"> {{ _trans('common.Request for') }} {{ @$data['document']->userDocumentType->name }}
        </h4>
        <p class="lead">{!! @$data['document']->request_description !!} </p>

        <div class="row g-y-20">
            <div class="col-md-6">
                <h5>{{ _trans('common.Applicant') }}</h5>
                <p>
                <h4>{{ @$data['document']->requestBy->name }}</h4>
                {{ _trans('common.Email') }} : {{ @$data['document']->requestBy->email }} <br>
                {{ _trans('common.Designation') }} : {{ @$data['document']->requestBy->designation->title }} <br>
                {{ _trans('common.Department') }} : {{ @$data['document']->requestBy->department->title }} <br>
                </p>
            </div>
            <div class="col-md-3">
                <h5>{{ _trans('common.Request Date') }}</h5>
                <p>{{ @$data['document']->request_date }}</p>
            </div>
            <div class="col-md-3">
                <h5>{{ _trans('common.Request File') }}</h5>
                @if ($data['document']->request_file)
                    <a href="{{ getFilePath(@$data['document']->request_file) }}" target="_blank" class="text-primary">
                        <x-common.icons name="eye" class="text-subtitle" size="20" stroke-width="1.5" />
                        {{ _trans('common.View') }}
                    </a>
                @else
                    <p>{{ _trans('common.No File') }}</p>
                @endif
            </div>
        </div>


        <form action="{{ route('document-request.approve.store', @$data['document']->id) }}" method="POST"
            enctype="multipart/form-data">
            @csrf
            <div class="row g-y-20">
                <h5 class="mb-3">{{ _trans('common.Manage Reply Letter') }}</h5>

                <div class="row">
                    <!-- Employee Information Column -->
                    <div class="col-md-12 d-flex justify-content-center">
                        <div class="variable-item mb-2 pb-2">
                            <code class="px-2 py-1 rounded text-primary bg-light">$date</code>
                            <code class="px-2 py-1 rounded text-info bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Today') }}</code>

                            <code class="px-2 py-1 rounded text-primary bg-light">$name</code>
                            <code class="px-2 py-1 rounded text-info bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Employee Name') }}</code>

                            <code class="px-2 py-1 rounded text-primary bg-light">$employee_id</code>
                            <code class="px-2 py-1 rounded text-success bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Employee ID') }}</code>

                            <code class="px-2 py-1 rounded text-primary bg-light">$passport_no</code>
                            <code class="px-2 py-1 rounded text-info bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Passport Number') }}</code>

                            <code class="px-2 py-1 rounded text-primary bg-light">$email</code>
                            <code class="px-2 py-1 rounded text-success bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Email Address') }}</code>

                            <code class="px-2 py-1 rounded text-primary bg-light">$phone</code>
                            <code class="px-2 py-1 rounded text-info bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Phone Number') }}</code>

                            <code class="px-2 py-1 rounded text-primary bg-light">$designation</code>
                            <code class="px-2 py-1 rounded text-success bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Designation') }}</code>

                            <code class="px-2 py-1 rounded text-primary bg-light">$department</code>
                            <code class="px-2 py-1 rounded text-success bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Department') }}</code>

                            <code class="px-2 py-1 rounded text-primary bg-light">$company_name</code>
                            <code class="px-2 py-1 rounded text-success bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Company Name') }}</code>

                            <code class="px-2 py-1 rounded text-primary bg-light">$joining_date</code>
                            <code class="px-2 py-1 rounded text-success bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Joining Date') }}</code>


                            <code class="px-2 py-1 rounded text-primary bg-light">$salary</code>
                            <code class="px-2 py-1 rounded text-success bg-light">=></code>
                            <code class="px-2 py-1 rounded bg-light">{{ _trans('common.Monthly Salary') }}</code>
                        </div>
                    </div>
                    <span
                        class="text-muted mt-2">{{ _trans('common.Notes: You can use these variables in your request and response template.') }}</span>
                </div>

                <x-form.editor name="response_description" id="quill-editor-response_description"
                    label="{{ _trans('common.Response Letter') }}" :value="@$data['document']->response_description ??
                        @$data['document']->userDocumentType->response_template" />

                @if (@$data['document']->note)
                    <div class="row g-y-20">
                        <div class="col-md-12">
                            <div class="border-start border-4 shadow-sm mb-4">
                                <div class="d-flex align-items-start">
                                    <div class="flex-shrink-0 me-3">
                                        <x-common.icons name="personalcard" class="text-info" size="24"
                                            stroke-width="2" />
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="alert-heading mb-3 d-flex align-items-center">
                                            {{ _trans('common.Note') }}
                                        </h5>
                                        <div class="mb-3">
                                            <p class="mb-0 text-dark">{!! @$data['document']->note !!}</p>
                                        </div>
                                        <hr class="my-2">
                                        <div class="d-flex align-items-center text-muted small mb-2">
                                            <x-common.icons name="users" class="me-2" size="16" stroke-width="2" />
                                            <span class="fw-semibold">{{ _trans('common.Note By') }}:</span>
                                            <span class="ms-2">{{ @$data['document']->informedTo->name }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="row g-y-20">
                    <x-form.select label="{{ _trans('common.Authorized Person') }}" name="authorized_person"
                        column="col-lg-6">
                        <option value="">{{ _trans('common.Select Authorized Person') }}</option>
                        @foreach ($data['authorized_persons'] ?? [] as $authorized_person)
                            <option value="{{ $authorized_person->id }}"
                                {{ $data['document']->authorized_person == $authorized_person->id ? 'selected' : '' }}>
                                {{ $authorized_person->name }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.select label="{{ _trans('common.Forward Person') }}" name="forward_person" column="col-lg-6">
                        <option value="">{{ _trans('common.Select Forward Person') }}</option>
                        @foreach ($data['authorized_persons'] ?? [] as $row)
                            <option value="{{ $row->id }}"
                                {{ $data['document']->forward_person == $row->id ? 'selected' : '' }}>
                                {{ $row->name }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.file column="col-lg-6" id="2" label="Official Seal" name="official_seal"></x-form.file>

                    <x-form.select label="Status" name="status" :required="true" column="col-lg-6">
                        <option value="">{{ _trans('common.Select Status') }}</option>
                        <option value="approved" {{ $data['document']->status == 'approved' ? 'selected' : '' }}>
                            {{ _trans('common.Approved') }}</option>
                        <option value="rejected" {{ $data['document']->status == 'rejected' ? 'selected' : '' }}>
                            {{ _trans('common.Rejected') }}</option>
                        <option value="forward" {{ $data['document']->status == 'forward' ? 'selected' : '' }}>
                            {{ _trans('common.Forward') }}</option>
                    </x-form.select>

                    @if (!$data['document']->note)
                        <x-form.editor name="note" id="quill-editor-note" label="{{ _trans('common.Note') }}" />
                    @endif
                </div>



                <input type="hidden" name="document_request_id" value="{{ @$data['document']->id }}">
                <input type="hidden" name="user_id" value="{{ @$data['document']->user_id }}">
                <input type="hidden" name="document_type_id" value="{{ @$data['document']->document_type_id }}">

                @if ($data['document']->status == 'pending' || $data['document']->status == 'forward')
                    <x-form.button></x-form.button>
                @endif
            </div>
        </form>
    </x-container>
@endsection
