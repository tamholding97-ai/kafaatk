<div class="row g-y-20">
    <x-form.tyne-datepicker label="Date" type="date" name="date" required value="{{ @$performance->date }}" />

    <x-form.select label="Employee" name="user_id" required>
        <option value="">{{ _trans('common.Select') }}</option>
        @foreach ($users as $user)
            <option value="{{ $user->id }}"
                {{ old('user_id', @$performance->user_id) == $user->id ? 'selected' : '' }}>
                {{ $user->name }}
            </option>
        @endforeach
    </x-form.select>

    <x-form.input label="Team Leader / Rep" type="text" required name="team_leader_or_rep"
        value="{{ @$performance->team_leader_or_rep }}" />

    <x-form.input label="Shift" type="text" name="shift" required value="{{ @$performance->shift }}" />

    <x-form.select label="Employment Status" name="employment_status" required>
        <option value="Permanent" {{ @$performance->employment_status == 'Permanent' ? 'selected' : '' }}>
            Permanent</option>
        <option value="On Probation" {{ @$performance->employment_status == 'On Probation' ? 'selected' : '' }}>
            On Probation</option>
    </x-form.select>

    <x-form.select label="Overall Performance" name="overall_performance" required>
        <option value="Below Average" {{ @$performance->overall_performance == 'Below Average' ? 'selected' : '' }}>
            Below Average
        </option>
        <option value="Average" {{ @$performance->overall_performance == 'Average' ? 'selected' : '' }}>Average
        </option>
        <option value="Good" {{ @$performance->overall_performance == 'Good' ? 'selected' : '' }}>Good
        </option>
    </x-form.select>

    <x-form.select label="Leave Status" name="leave_status" required>
        <option value="Less" {{ @$performance->leave_status == 'Less' ? 'selected' : '' }}>Less</option>
        <option value="Moderate" {{ @$performance->leave_status == 'Moderate' ? 'selected' : '' }}>Moderate
        </option>
        <option value="High" {{ @$performance->leave_status == 'High' ? 'selected' : '' }}>High</option>
        <option value="Excessive" {{ @$performance->leave_status == 'Excessive' ? 'selected' : '' }}>Excessive
        </option>
    </x-form.select>

    <x-form.select label="Leaves on Monday or Friday" name="leaves_on_monday_or_friday" required>
        <option value="0" {{ @$performance->leaves_on_monday_or_friday == '0' ? 'selected' : '' }}>No
        </option>
        <option value="1" {{ @$performance->leaves_on_monday_or_friday == '1' ? 'selected' : '' }}>Yes
        </option>
    </x-form.select>

    <x-form.input label="Verbal Warning Count" type="number" min="0" name="verbal_warning_count"
        value="{{ @$performance->verbal_warning_count }}" required />

    <x-form.input label="Write Up Count" type="number" min="0" name="write_up_count"
        value="{{ @$performance->write_up_count }}" required />

    <x-form.select label="TL Ranking" name="tl_ranking" required>
        <option value="Below Average" {{ @$performance->tl_ranking == 'Below Average' ? 'selected' : '' }}>
            Below Average</option>
        <option value="Average" {{ @$performance->tl_ranking == 'Average' ? 'selected' : '' }}>Average</option>
        <option value="Good" {{ @$performance->tl_ranking == 'Good' ? 'selected' : '' }}>Good</option>
    </x-form.select>

    <x-form.select label="HR Ranking" name="hr_ranking" require>
        <option value="Below Average" {{ @$performance->hr_ranking == 'Below Average' ? 'selected' : '' }}>
            Below Average</option>
        <option value="Average" {{ @$performance->hr_ranking == 'Average' ? 'selected' : '' }}>Average</option>
        <option value="Good" {{ @$performance->hr_ranking == 'Good' ? 'selected' : '' }}>Good</option>
    </x-form.select>

    <x-form.textarea label="TL Review" name="tl_review" rows="3" value="{{ @$performance->tl_review }}" />

    <x-form.textarea label="HR Review" name="hr_review" rows="3" value="{{ @$performance->hr_review }}" />

</div>
