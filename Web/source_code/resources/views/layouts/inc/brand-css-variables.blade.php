{{--
    Per-tenant brand colours, emitted as CSS custom properties that override the
    defaults compiled into assets/css/admin.css.

    Extracted into its own partial because it was previously inline in
    layouts/inc/stylesheet.blade.php, which only the AUTHENTICATED layout
    includes. The guest and fullpage layouts link admin.css directly, so the
    login page - the first screen anyone sees - rendered in the vendor's default
    purple no matter what the tenant had configured.

    Values come from brand_settings via globalSetting(), so every tenant can
    restyle its own workspace. The fallbacks are the Kafaat brand.
--}}
<style>
    :root {
        --primary-color: {{ globalSetting('web_primary_color', 'brand') ?: '#0E6E56' }};
        --secondary-color: {{ globalSetting('web_secondary_color', 'brand') ?: '#1E9E75' }};
        --ot-primary-text: {{ globalSetting('web_text_primary', 'brand') ?: '#161F2B' }};
        --ot-secondary-text: {{ globalSetting('web_text_secondary', 'brand') ?: '#3D454F' }};
        --ot-tertiary-text: {{ globalSetting('web_text_tertiary', 'brand') ?: '#FF991A' }};
        --ot-text-subtitle: {{ globalSetting('web_text_sub_title', 'brand') ?: '#545C66' }};
        /* font */
        --heading-fonts: {{ globalSetting('web_font_family', 'brand') == '' ? 'Open Sans' : globalSetting('web_font_family', 'brand') }};
        /* buttons color */
        --ot-primary-btn: {{ globalSetting('web_button_primary', 'brand') ?: '#0E6E56' }};
        --ot-btn-text: {{ globalSetting('web_button_text_color', 'brand') ?: '#ffffff' }};
        /* border color */
        --ot-primary-border: {{ globalSetting('web_border_primary', 'brand') ?: '#eaeaea' }};
        --ot-secondary-border: {{ globalSetting('web_border_secondary', 'brand') ?: '#BDC7D2' }};
        /* background color */
        --ot-bg-primary: {{ globalSetting('web_bg_primary', 'brand') ?: '#f0f3f5' }};
        --ot-bg-secondary: {{ globalSetting('web_bg_secondary', 'brand') ?: '#ffffff' }};
    }
</style>
