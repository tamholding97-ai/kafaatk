<div class="table-responsive min-height-300">
    <table class="table table-bordered" id="table">
        <thead class="thead">
            <tr>
                <th>{{ _trans('common.SL') }}</th>
                <th>{{ _trans('common.Date') }}</th>
                <th>{{ _trans('common.Subject') }}</th>
                <th>{{ _trans('common.Description') }}</th>
                <th>{{ _trans('common.File') }}</th>
                <th class="w-90 text-center">{{ _trans('common.Action') }}</th>
            </tr>
        </thead>
        <tbody class="tbody">
            @forelse ($notices ?? [] as $notice)
                <tr>
                    <td>{{ @$notices->firstItem() + $loop->index }}</td>
                    <td>{{ $notice->date }}</td>
                    <td>{{ $notice->subject ?? '-' }}</td>
                    <td>{{ $notice->description ?? '-' }}</td>
                    <td>{{ $notice->attachment_file_id ?? '-' }}</td>
                    <td class="text-center">
                        <x-table.action>
                            @if (hasPermission('notice_read'))
                                <a href="{{ route('notice.show', ['id' => $notice->id]) }}" class="dropdown-item">
                                    <x-common.icons name="eye" class="text-subtitle" size="16"
                                        stroke-width="1.5" />
                                    {{ _trans('common.Show') }}
                                </a>
                            @endif
                            @if (hasPermission('notice_update'))
                                <a href="{{ route('notice.index', ['id' => $notice->id]) }}" class="dropdown-item">
                                    <x-common.icons name="edit" class="text-title" size="16"
                                        stroke-width="1.5" />
                                    {{ _trans('common.Edit') }}
                                </a>
                            @endif
                            @if (hasPermission('notice_delete'))
                                <x-table.action.delete url="{{ route('notice.delete', $notice->id) }}">
                                </x-table.action.delete>
                            @endif
                        </x-table.action>
                    </td>
                </tr>
            @empty
                <x-table.empty colspan="6"></x-table.empty>
            @endforelse
        </tbody>
    </table>
</div>
