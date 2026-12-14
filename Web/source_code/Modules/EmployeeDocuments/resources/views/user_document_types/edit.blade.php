@extends('layouts.app')
@section('title', @$data['title'])
@section('content')
    <x-container :title="@$data['title']" buttonTitle="Back" buttonRoute="{{ route('documents.types.index') }}">
        <form action="{{ route('documents.types.update', $data['documentType']->id) }}" method="post"
            enctype="multipart/form-data">
            @csrf
            @method('put')
            @include('employeedocuments::user_document_types.form')
            <x-form.button></x-form.button>
        </form>
    </x-container>
@endsection
