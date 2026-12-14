<div class="tab-pane fade show {{ $isFirstItem ? 'active' : '' }}" id="v-pills-{{ $attribute }}" role="tabpanel"
    aria-labelledby="v-pills-{{ $attribute }}-tab" tabindex="0">
    @if (is_array($keywords) || is_object($keywords))
        @foreach ($keywords as $menu => $submenus)
            <div class="permission-wrapper mb-30">
                <h3 class="card-title text-18 d-flex align-items-center gap-10 mb-25 bg-primary px-3 py-2 radius-4">
                    {{ formatTitleCase($menu) }}
                </h3>
                <div class="single-permission">
                    <div class="row g-y-16">
                        @if (is_array($submenus) || is_object($submenus))
                            @foreach ($submenus as $submenu => $permissions)
                                <div class="col-lg-3 col-md-4 col-sm-6">
                                    <div class="bg-primary-light h-calc">
                                        <div class="permission-items p-3 radius-4">
                                            {{-- Parent Checkbox --}}
                                            <div class="check-box">
                                                <div class="form-check mb-3">
                                                    <input class="form-check-input" type="checkbox"
                                                        id="{{ Str::slug($submenu) }}"
                                                        onchange="toggleCheckboxes('{{ Str::slug($submenu) }}')">
                                                    <label class="form-check-label fw-semibold text-title"
                                                        for="{{ Str::slug($submenu) }}">
                                                        <i class="bi bi-folder-fill text-warning"></i>
                                                        {{ formatTitleCase(_trans("common.$submenu")) }}
                                                    </label>
                                                </div>
                                            </div>

                                            {{-- Child Permissions --}}
                                            <div class="ps-4">
                                                @if (is_array($permissions) || is_object($permissions))
                                                    @foreach ($permissions as $keyword => $permission)
                                                        @if (is_array($permission))
                                                            <div class="mb-2">
                                                                <div class="check-box">
                                                                    <div class="form-check">
                                                                        <input
                                                                            class="form-check-input {{ Str::slug($submenu) }}-child"
                                                                            type="checkbox"
                                                                            id="{{ Str::slug($keyword) }}"
                                                                            onchange="toggleCheckboxes('{{ Str::slug($keyword) }}')">
                                                                        <label class="form-check-label fw-semibold"
                                                                            for="{{ Str::slug($keyword) }}">
                                                                            <i class="bi bi-key-fill text-success"></i>
                                                                            {{ formatTitleCase($keyword) }}
                                                                        </label>
                                                                    </div>
                                                                </div>

                                                                {{-- Sub-Permissions --}}
                                                                <div class="ps-4 mt-2">
                                                                    @foreach ($permission as $key => $item)
                                                                        @if (is_string($item))
                                                                            @php
                                                                                $userPermissions = [];
                                                                                if (
                                                                                    isset(
                                                                                        $role->permissions->permissions,
                                                                                    )
                                                                                ) {
                                                                                    if (
                                                                                        is_array(
                                                                                            $role->permissions
                                                                                                ->permissions,
                                                                                        )
                                                                                    ) {
                                                                                        $userPermissions =
                                                                                            $role->permissions
                                                                                                ->permissions;
                                                                                    } elseif (
                                                                                        is_string(
                                                                                            $role->permissions
                                                                                                ->permissions,
                                                                                        )
                                                                                    ) {
                                                                                        $decoded = json_decode(
                                                                                            $role->permissions
                                                                                                ->permissions,
                                                                                            true,
                                                                                        );
                                                                                        $userPermissions = is_array(
                                                                                            $decoded,
                                                                                        )
                                                                                            ? $decoded
                                                                                            : [];
                                                                                    }
                                                                                }
                                                                            @endphp
                                                                            <div class="check-box">
                                                                                <div class="form-check mb-2">
                                                                                    <input
                                                                                        class="form-check-input {{ Str::slug($keyword) }}-child"
                                                                                        type="checkbox"
                                                                                        name="permissions[]"
                                                                                        value="{{ $item }}"
                                                                                        id="{{ Str::slug($item) }}"
                                                                                        {{ in_array($item, $userPermissions) ? 'checked' : '' }}>
                                                                                    <label
                                                                                        class="form-check-label cursor-pointer"
                                                                                        for="{{ Str::slug($item) }}">
                                                                                        <i
                                                                                            class="bi bi-check2-square text-info"></i>
                                                                                        {{ formatTitleCase($item) }}
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                        @endif
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @else
                                                            @php
                                                                $userPermissions = [];
                                                                if (isset($role->permissions->permissions)) {
                                                                    if (is_array($role->permissions->permissions)) {
                                                                        $userPermissions =
                                                                            $role->permissions->permissions;
                                                                    } elseif (
                                                                        is_string($role->permissions->permissions)
                                                                    ) {
                                                                        $decoded = json_decode(
                                                                            $role->permissions->permissions,
                                                                            true,
                                                                        );
                                                                        $userPermissions = is_array($decoded)
                                                                            ? $decoded
                                                                            : [];
                                                                    }
                                                                }
                                                            @endphp
                                                            <div class="check-box">
                                                                <div class="form-check mb-2">
                                                                    <input
                                                                        class="form-check-input {{ Str::slug($submenu) }}-child"
                                                                        type="checkbox" name="permissions[]"
                                                                        value="{{ $permission }}"
                                                                        id="{{ Str::slug($permission) }}"
                                                                        {{ in_array($permission, $userPermissions) ? 'checked' : '' }}>
                                                                    <label class="form-check-label cursor-pointer"
                                                                        for="{{ Str::slug($permission) }}">
                                                                        <i class="bi bi-check2-square text-info"></i>
                                                                        {{ formatTitleCase($keyword) }}
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</div>
