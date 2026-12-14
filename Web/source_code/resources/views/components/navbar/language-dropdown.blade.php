{{-- New Style Language Dropdown --}}
@if (globalSetting('show_language_switcher_on_header', 'base') == '1')
    <div class="header-control-item d-none d-md-flex">
        <div class="item-content">
            <input type="hidden" id="change_lang_url" value="{{ route('language.ajaxLangChange') }}">
            <button
                {{-- class="btn-regular-soft soft-light-primary text-title bg-transparent min-w-80 text-capitalize position-relative fw-semibold text-14" --}}
                class="btn-primary-outline text-title no-hover-effect"
                type="button" id="language-change" data-bs-toggle="dropdown" aria-expanded="false">
                @php
                    $currentLang = $languages->firstWhere('code', $activeLanguage);
                    $currentLangName = $currentLang ? $currentLang->native : 'Language';
                @endphp
                {{ strtolower($currentLangName) }}
                <x-common.icons name="chevron_up" class="text-title" size="14" stroke-width="1.5" />
            </button>

            <div class="create-menu dropdown-menu dropdown-menu-end max-w-230 topbar-dropdown-menu mt-10 top-20"
                aria-labelledby="language-change">

                <h4
                    class="text-16 text-title mb-18 fw-semibold border-0 border-bottom pb-10 border-style-dashed pl-20 pr-20">
                    {{ _trans('common.Language') }}
                </h4>

                <ul class="max-height-300 overflow-auto hide-scrollbar">
                    @foreach ($languages as $language)
                        <li class="d-flex align-items-center gap-10 text-capitalize">
                            <a class="text-decoration-none text-title" href="javascript:void(0)"
                                onclick="changeLanguage('{{ $language->code }}')" data-language="{{ $language->code }}">
                                {{ strtolower($language->name) }} - {{ strtoupper($language->native) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <script>
        function changeLanguage(languageCode) {
            const url = document.getElementById('change_lang_url').value;
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (!csrfToken) {
                return;
            }

            fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        lang: languageCode
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Language change failed: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error changing language: ' + error.message + '\n\nPlease check console for details.');
                })
                .finally(() => {
                    button.textContent = originalText;
                    button.style.pointerEvents = 'auto';
                });
        }
    </script>
@endif
