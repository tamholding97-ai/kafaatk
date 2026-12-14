<div class="customDrop">
    <div class="customDrop-selected " tabindex="0" aria-haspopup="listbox" aria-expanded="false"
        aria-labelledby="selectedLabel">
        <div class="customDrop-selected-info">
            <div class="customDrop-icon">
                <x-common.icons name="branch-round" class="line-height-1" size="20" stroke-width="1.5" />
            </div>
            <div class="selected-texts">
                <span class="selected-title" id="selectedLabel">Head Office</span>
                <span class="selected-subtitle">Available Branch</span>
            </div>
        </div>
        <div class="d-flex align-items-center flex-column">
            <x-common.icons name="chevron_down" class="text-white line-height-1" size="12" stroke-width="2" />
            <x-common.icons name="chevron_up" class="text-white line-height-1" size="12" stroke-width="2" />
        </div>
    </div>

    {{-- Items --}}
    <div class="customDrop-menu" role="listbox" aria-labelledby="selectedLabel" tabindex="-1">
        @foreach (@$branches ?? [] as $branch)
            <a href="{{ route('branches.switch', $branch->id) }}"
                class="customDrop-item {{ $branch->id == getBranchId() ? 'selected' : '' }}" tabindex="0"
                data-title="{{ $branch->name }}" data-subtitle="{{ $branch->address }}" role="option">
                <div class="customDrop-item-icon">
                    <x-common.icons name="branch-round" class="" size="20" stroke-width="1.5" />
                </div>
                <div class="item-texts">
                    <div>
                        <span class="item-title">{{ $branch->name }}</span>
                        <div class="d-flex">
                            <span class="item-subtitle">{{ $branch->address }}</span>
                            @if ($branch->is_main)
                                <x-common.badge :data="[
                                    'Main' => 'primary',
                                ]" status="Main"
                                    class="radius-20 support-ticket-badge" />
                            @endif
                        </div>
                    </div>

                </div>
                <svg class="checkmark" aria-hidden="true" viewBox="0 0 24 24">
                    <polyline points="20 6 9 17 4 12" stroke-width="3" stroke="#1e88e5" fill="none"
                        stroke-linecap="round" stroke-linejoin="round"></polyline>
                </svg>
            </a>
        @endforeach
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Get elements using class selectors
        const customDrop = document.querySelector('.customDrop');
        if (!customDrop) {
            return;
        }

        const selected = customDrop.querySelector('.customDrop-selected');
        const menu = customDrop.querySelector('.customDrop-menu');
        const items = menu.querySelectorAll('.customDrop-item');
        const arrowDown = customDrop.querySelector('.customDrop-arrow-down');
        const arrowUp = customDrop.querySelector('.customDrop-arrow-up');

        // Function to update selected item
        function updateSelected(item) {
            const title = item.getAttribute('data-title');
            const subtitle = item.getAttribute('data-subtitle');
            const color = item.getAttribute('data-color');
            const iconcolor = item.getAttribute('data-iconcolor');

            // Update selected box texts
            const selectedTitle = selected.querySelector('.selected-title');
            const selectedSubtitle = selected.querySelector('.selected-subtitle');
            selectedTitle.textContent = title;
            selectedSubtitle.textContent = subtitle;
        }

        // Function to toggle dropdown
        function toggleDropdown(open) {
            if (open === undefined) {
                open = !customDrop.classList.contains('open');
            }

            if (open) {
                customDrop.classList.add('open');
                selected.setAttribute('aria-expanded', 'true');
            } else {
                customDrop.classList.remove('open');
                selected.setAttribute('aria-expanded', 'false');
            }
        }

        // Click on selected to toggle menu
        selected.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleDropdown();
        });

        // Click on menu item to select
        items.forEach(function(item) {
            item.addEventListener('click', function(e) {
                e.stopPropagation();

                // Remove selected class from all items
                items.forEach(function(i) {
                    i.classList.remove('selected');
                    i.setAttribute('aria-selected', 'false');
                });

                // Add selected class to clicked item
                item.classList.add('selected');
                item.setAttribute('aria-selected', 'true');

                updateSelected(item);
                toggleDropdown(false);
                selected.focus();
            });
        });

        // Close dropdown if clicking outside
        document.addEventListener('click', function(e) {
            if (!customDrop.contains(e.target)) {
                toggleDropdown(false);
            }
        });

        // Initialize the selected item on load
        const initialSelected = customDrop.querySelector('.customDrop-item.selected');
        if (initialSelected) {
            updateSelected(initialSelected);
        }
    });
</script>
