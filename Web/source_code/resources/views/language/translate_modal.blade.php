<form class="" action="{{ route('language.updateLangTerm') }}" method="post">
    @csrf
    <table id="table" class="table table-bordered">
        <thead class="thead">
            <tr>
                <th style="width: 5%" scope="col">{{ _trans('common.SL') }}</th>
                <th style="width: 55%" scope="col">{{ _trans('common.Key') }}</th>
                <th style="width: 40%" scope="col">{{ _trans('common.Value') }}</th>
            </tr>
        </thead>
    </table>
    <div class="language-table">
        <table id="table" class="table table-bordered">
            <tbody class="tbody">
                @php
                    $i = 1;
                @endphp

                @forelse($languages as $key => $value)
                    <tr>
                        <td style="width: 5%">{{ $i }}</td>
                        <td style="width: 55%">{{ $key }}</td>
                        <td style="width: 40%">
                            @if (is_array($value))
                                <table class="table pt-0 shadow_none pt-0 pb-0">
                                    <tbody>
                                        @foreach ($value as $sub_key => $sub_value)
                                            <tr>
                                                <td width="10%">{{ $sub_key }}</td>
                                                <td>
                                                    @if (is_array($sub_value))
                                                        <table class="table pt-0 shadow_none pt-0 pb-0">
                                                            <tbody>
                                                                @foreach ($sub_value as $sub_sub_key => $sub_sub_value)
                                                                    <tr>
                                                                        <td>{{ $sub_sub_key }}</td>
                                                                        <td>
                                                                            <div class="col-lg-12">
                                                                                <input type="text"
                                                                                    class="form-control ot-form-control ot-input w-100 translation-input"
                                                                                    name="key[{{ $key }}][{{ $sub_key }}][{{ $sub_sub_key }}]"
                                                                                    data-key="{{ $key }}"
                                                                                    data-sub-key="{{ $sub_key }}"
                                                                                    data-sub-sub-key="{{ $sub_sub_key }}"
                                                                                    @isset($sub_sub_value) value="{{ $sub_sub_value }}"
                                                                            @endisset>
                                                                            </div>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    @else
                                                        <div class="col-lg-12">
                                                            <input type="text"
                                                                class="form-control ot-form-control ot-input w-100 translation-input"
                                                                name="key[{{ $key }}][{{ $sub_key }}]"
                                                                data-key="{{ $key }}"
                                                                data-sub-key="{{ $sub_key }}"
                                                                @isset($sub_value)
                                                               value="{{ $sub_value }}" @endisset>
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="col-lg-12">
                                    <input type="text"
                                        class="form-control ot-form-control ot-input w-100 translation-input"
                                        name="key[{{ $key }}]" data-key="{{ $key }}"
                                        @isset($value) value="{{ $value }}" @endisset>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @php
                        $i++;
                    @endphp
                @empty
                    <tr>
                        <td class="text-center" colspan="3">{{ _trans('common.No Data Found') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="my-3">
        <input type="hidden" name="id" value="{{ $language->id }}">
        <input type="hidden" name="translatable_file_name" value="{{ $translatable_file_name }}">
    </div>
</form>
