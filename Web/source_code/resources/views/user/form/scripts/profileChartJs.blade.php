<script src="{{ asset('assets/plugins/chart/chart.js') }}"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        // 1. Function to count filled and total fields
        function getTotalFilledAndTotalFields() {
            let total = 0;
            let filled = 0;

            const tabIds = ['employeeSetup', 'personalInfo', 'officialSetup', 'personalDocument',
                'dutyCalendar', 'salaryConfiguration'
            ];
            tabIds.forEach(tabId => {
                const $tab = $('#' + tabId);
                if ($tab.length === 0) return;

                const $inputs = $tab.find('input:not([type="hidden"]):not([disabled]):not(.ignore)');
                const $selects = $tab.find('select:not([disabled]):not(.ignore)');

                $inputs.each(function() {
                    total++;
                    const $input = $(this);

                    if ($input.attr('type') === 'file') {
                        // Check if a file is selected or if the value attribute is non-empty
                        const hasSelectedFile = this.files && this.files.length > 0;
                        const hasExistingValue = $input.attr('value') && $input.attr('value')
                            .trim() !== '';

                        if (hasSelectedFile || hasExistingValue) {
                            filled++;
                        }
                    } else if ($input.val().trim() !== '') {
                        filled++;
                    }
                });

                $selects.each(function() {
                    total++;
                    const val = $(this).val();
                    if (val && val.toString().trim() !== '') filled++;
                });
            });

            return {
                filled,
                total
            };
        }

        // 2. Function to update center percentage
        function updateCompletionPercentage(filled, total) {
            const percent = total > 0 ? Math.round((filled / total) * 100) : 0;
            $('.profile_percentage').val(percent);
            document.querySelector('.percentage-value').textContent = percent + '%';
        }

        // 3. Get initial data
        const {
            filled,
            total
        } = getTotalFilledAndTotalFields();
        updateCompletionPercentage(filled, total);

        // 4. Create Chart.js doughnut chart
        const ctx = document.getElementById('completionChart').getContext('2d');
        window.completionChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                datasets: [{
                    data: [filled, total - filled],
                    cutout: '90%',
                    backgroundColor: ['#2978E5', '#e1e1e1'],
                    borderWidth: 0,
                    circumference: 180,
                    rotation: 270
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    animateRotate: true,
                    animateScale: true,
                    duration: 1000
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        enabled: false
                    }
                }
            }
        });

        // 5. Watch all fields for changes to update chart and percentage
        function bindLiveChartUpdate(tabId) {
            const $tab = $('#' + tabId);
            if ($tab.length === 0) return;

            $tab.find('input, select').each(function() {
                $(this).on('input change', function() {
                    const {
                        filled,
                        total
                    } = getTotalFilledAndTotalFields();
                    window.completionChart.data.datasets[0].data = [filled, total - filled];
                    window.completionChart.update();
                    updateCompletionPercentage(filled, total);
                });
            });
        }

        ['employeeSetup', 'personalInfo', 'officialSetup', 'personalDocument', 'dutyCalendar',
            'salaryConfiguration'
        ].forEach(bindLiveChartUpdate);
    });
</script>
