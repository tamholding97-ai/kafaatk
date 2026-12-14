<div class="permission-tab nav flex-row flex-sm-column gap-1 align-items-start nav-pills" id="v-pills-tab"
    role="tablist" aria-orientation="vertical">
    @foreach ($permissions ?? [] as $attribute => $keywords)
    <button class="nav-link {{ $loop->first ? 'active' : '' }}" id="v-pills-{{ $attribute }}-tab" data-bs-toggle="pill"
        data-bs-target="#v-pills-{{ $attribute }}" type="button" role="tab" aria-controls="v-pills-{{ $attribute }}"
        aria-selected="true" style="transition: all 0.3s ease-in-out;">
        <i class="bi bi-shield-lock-fill text-primary"></i>
        {{ ucwords(str_replace('_', ' ', $attribute)) }}
    </button>
    @endforeach
</div>