@if (session()->hasAny(['success', 'danger', 'warning', 'error']))
    <script>
        if (typeof window.Toast === 'undefined') {
            window.Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            });
        }

        @foreach (['success' => 'success', 'danger' => 'error', 'error' => 'error', 'warning' => 'warning'] as $key => $icon)
            @if (session()->has($key))
                Toast.fire({
                    icon: '{{ $icon }}',
                    title: @json(session($key))
                });
            @endif
        @endforeach
    </script>
@endif

<script>
    $.ajaxSetup({
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },
    });

    __globalDelete = (url) => {
        Swal.fire({
            title: `{{ _trans('common.Are you sure?') }}`,
            text: `{{ _trans('common.You want to delete this record?') }}`,
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: `{{ _trans('common.Delete') }}`,
            cancelButtonText: `{{ _trans('common.Cancel') }}`,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    };

    __globalConfirmSubmit = (form, title, text, confirmText, icon = "warning") => {
        Swal.fire({
            title: title || `{{ _trans('common.Are you sure?') }}`,
            text: text || `{{ _trans('common.Do you want to proceed?') }}`,
            icon: icon,
            showCancelButton: true,
            confirmButtonText: confirmText || `{{ _trans('common.Confirm') }}`,
            cancelButtonText: `{{ _trans('common.Cancel') }}`,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    };
</script>
