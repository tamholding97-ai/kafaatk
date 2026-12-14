@if (!@$collection->isEmpty())
    <table class="table table-bordered" id="table">
        <thead class="thead">
            <tr>
                <th>{{ _trans('common.SL') }}</th>
                <th>{{ _trans('common.Assets') }}</th>
                <th>{{ _trans('common.Categories') }}</th>
                <th>{{ _trans('common.Serial Number') }}</th>
                <th>{{ _trans('common.Invoice Number') }}</th>
                <th>{{ _trans('common.Logged') }}</th>
                <th>{{ _trans('common.Purchased') }}</th>
                <th>{{ _trans('common.Status') }}</th>
                <th>{{ _trans('common.Action') }}</th>
            </tr>
        </thead>
        <tbody class="tbody">
            @forelse ($collection as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        <x-form.user-info link='javascript:void(0);' :image="getFilePath(@$row->assignedAsset->attachments)" :name="@$row->assignedAsset->name" :showEmployeeId="false" :showDesignation="false" />
                    </td>
                    <td>
                        <x-form.user-info link='javascript:void(0);' :image="getFilePath(@$row->assignedAsset->category->attachments)" :name="@$row->assignedAsset->category->title" :showEmployeeId="false" :showDesignation="false" />
                    </td>
                    <td>{{ $row->assignedAsset->serial_number }}</td>
                    <td>{{ $row->assignedAsset->invoice_number }}</td>
                    <td>{{ formatDate(@$row->logged_at) }}</td>
                    <td>{{ formatDate(@$row->assignedAsset->purchase_date) }}</td>
                    <td>
                        <x-common.badge status="{{ ucfirst(@$row->assignedAsset->status) }}" variant="success" />
                    </td>
                    <td class="text-center">
                        <x-table.action :permissions="['asset_read']">
                            <x-table.action.item :route="['assets.asset.view', ['id' => $row->id]]" icon="eye" title="Show" permission="asset_read" />
                        </x-table.action>
                    </td>
                </tr>
            @empty
                <x-table.empty colspan="5"></x-table.empty>
            @endforelse
        </tbody>
    </table>
@else
    <x-table.empty colspan="5"></x-table.empty>
@endif
