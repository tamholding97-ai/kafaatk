<table class="table table-bordered" id="table">
    <thead class="thead">
        <tr>
            <th>{{ _trans('common.Sl') }}</th>
            <th>{{ _trans('common.Title') }}</th>
            <th>{{ _trans('common.Appointment With') }}</th>
            <th>{{ _trans('common.Created By') }}</th>
            <th>{{ _trans('common.Date') }}</th>
            <th>{{ _trans('common.Start Time') }}</th>
            <th>{{ _trans('common.End Time') }}</th>
            <th>{{ _trans('common.Location') }}</th>
        </tr>
    </thead>
    <tbody class="tbody">
        @forelse ($appointments as $row)
            <tr>
                <td>{{ $row->id }}</td>
                <td>{{ $row->title }}</td>
                <td>{{ @$row->appointmentWith->name }}</td>
                <td>{{ @$row->createdBy->name }}</td>
                <td>{{ formatDate($row->date) }}</td>
                <td>{{ $row->start_time ?? '-' }}</td>
                <td>{{ $row->end_time ?? '-' }}</td>
                <td>{{ $row->location ?? '-' }}</td>
            </tr>
        @empty
            <x-table.empty colspan="9"></x-table.empty>
        @endforelse
    </tbody>
</table>
