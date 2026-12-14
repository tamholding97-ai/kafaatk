<div class="notice-board ot-card off-filter-drop-shadow border h-calc">
    <h3 class="card-title d-flex align-items-center gap-10 mb-25">
        <span>{{ _trans('common.Notice Board') }}</span>
    </h3>
    <div class="notice-board-content max-height-335 overflow-y-auto hide-scroll mt-0 p-0">
        @foreach ($notices ?? [] as $notice)
            <div class="notice-board-item mb-10 p-3 border rounded border-style-dashed">
                <div class="d-flex justify-content-between align-items-center gap-10 flex-wrap">
                    <a href="{{ route('notice.show', $notice->id) }}"
                        class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                        <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">
                            {{ $notice->title }}
                        </h5>
                        <div class="notice-meta d-flex align-items-center gap-3 text-12">
                            <div class="d-flex align-items-center gap-6">
                                <x-common.icons name="calendar" class="text-subtitle" size="16"
                                    stroke-width="1.5" />
                                <span class="notice-date text-muted fw-semibold">{{ formatDate($notice->date) }}</span>
                            </div>
                        </div>
                    </a>

                    @if ($notice->attachment)
                        <a href="{{ $notice->attachment }}" class="line-height-1 text-20 text-primary" download>
                            <i class="las la-download"></i>
                        </a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
