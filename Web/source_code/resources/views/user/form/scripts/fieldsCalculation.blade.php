<script>
    function updateChecklistItemFromTab(tabId, checklistLabelText) {
        const $tab = $('#' + tabId);
        if ($tab.length === 0) return;

        const $inputs = $tab.find('input:not([type="hidden"]):not([disabled]):not(.ignore)');
        const $selects = $tab.find('select:not([disabled]):not(.ignore)');

        let total = 0;
        let filled = 0;

        $inputs.each(function () {
            total++;
            const $input = $(this);

            if ($input.attr('type') === 'file') {
                // Check if a file is selected or if the value attribute is non-empty
                const hasSelectedFile = this.files && this.files.length > 0;
                const hasExistingValue = $input.attr('value') && $input.attr('value').trim() !== '';

                if (hasSelectedFile || hasExistingValue) {
                    filled++;
                }
            } else if ($input.val().trim() !== '') {
                filled++;
            }
        });

        $selects.each(function () {
            total++;
            const val = $(this).val();
            if (val && val.toString().trim() !== '') filled++;
        });

        $('.checklist-item').each(function () {
            const $item = $(this);
            const labelText = $item.find('.checklist-label').text().trim();
            const $count = $item.find('.checklist-count');

            if (labelText === checklistLabelText) {
                $count.text(`${filled}/${total}`);

                const $status = $item.find('.checklist-status');
                if (filled === total && total > 0) {
                    $status.addClass('checked');
                    $count.addClass('complete');
                } else {
                    $status.removeClass('checked');
                    $count.removeClass('complete');
                }
            }
        });
    }

    function bindFieldListeners(tabId, checklistLabelText) {
        const $tab = $('#' + tabId);
        if ($tab.length === 0) return;

        $tab.find('input, select').each(function () {
            $(this).on('input change', function () {
                updateChecklistItemFromTab(tabId, checklistLabelText);
            });
        });
    }

    $(document).ready(function () {
        updateChecklistItemFromTab('personalInfo', 'Personal Info');
        bindFieldListeners('personalInfo', 'Personal Info');

        updateChecklistItemFromTab('employeeSetup', 'Employee Setup');
        bindFieldListeners('employeeSetup', 'Employee Setup');

        updateChecklistItemFromTab('officialSetup', 'Official Setup');
        bindFieldListeners('officialSetup', 'Official Setup');

        updateChecklistItemFromTab('personalDocument', 'Personal Documents');
        bindFieldListeners('personalDocument', 'Personal Documents');

        updateChecklistItemFromTab('dutyCalendar', 'Duty calender');
        bindFieldListeners('dutyCalendar', 'Duty calender');

        updateChecklistItemFromTab('salaryConfiguration', 'Salary Configuration');
        bindFieldListeners('salaryConfiguration', 'Salary Configuration');
    });
</script>
