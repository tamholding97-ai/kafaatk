<form action="{{ $route }}" class="row" method="POST" enctype="multipart/form-data">
    @csrf
    @if ($type == 'PUT')
        @method('PUT')
    @endif

    <x-form.input type="text" column="col-lg-12 mb-3" name="title" label="Title" :value="@$data->title"
        :required="true" />

    <x-form.tyne-datepicker type="date" column="col-lg-12" name="date" label="Date" :value="@$data->date"
        :required="true" />

    <x-form.tyne-datepicker type="date" column="col-lg-12" name="expire_date" label="ExpireDate" :value="@$data->expire_date"
        :required="true" />

    <x-form.file name="attachment" id="attachment" accept="image/*" label="Attachment" value="{{ @$data->attachment }}"
        column="col-md-12 mb-3">
    </x-form.file>


    <x-form.textarea label="Description" name="description" rows="3" value="{{ @$assetEdit->description }}" />

    <x-form.button></x-form.button>
</form>
