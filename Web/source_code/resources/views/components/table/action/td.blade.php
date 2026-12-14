@props([
    'id' => null,
    'class' => ''
])

<td>
    <div class="check-box {{ $class }}">
        <div class="form-check">
            <input class="form-check-input column_id" id="column_{{ $id }}"
                   type="checkbox"
                   name="column_id[]" value="{{ $id }}">
        </div>
    </div>
</td>