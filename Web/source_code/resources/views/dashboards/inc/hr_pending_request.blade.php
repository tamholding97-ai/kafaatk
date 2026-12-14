<div class="notice-board ot-card border h-calc">
    <h3 class="card-title d-flex align-items-center gap-10 mb-25">
        <span>{{ _trans('common.Pending Request') }}</span>
    </h3>
    <div class="notice-board-content max-height-335 overflow-y-auto hide-scroll mt-0 p-0">
        <div class="notice-board-item mb-10 p-3 border border-style-dashed rounded">
            <div class="d-flex justify-content-between align-items-center gap-10">
                <a href="{{ route('supportTicket.index') }}"
                    class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                    <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">
                        {{ _trans('common.Support Ticket') }}</h5>
                </a>
                <x-common.tyne-badge :data="['urgent' => 'destructive']" :status="$totalSupportTicket" variant="destructive" class="radius-20" />
            </div>
        </div>

        {{-- <div class="notice-board-item mb-10 p-3 border border-style-dashed rounded">
            <div class="d-flex justify-content-between align-items-center gap-10">
                <a href="{{ route('document-request.index') }}"
                    class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                    <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">
                        {{ _trans('common.Document Request') }}</h5>
                </a>
                <x-common.tyne-badge :data="['new' => 'success']" :status="$totalDocumentRequest" variant="success" class="radius-20" />
            </div>
        </div> --}}

        <div class="notice-board-item mb-10 p-3 border border-style-dashed rounded">
            <div class="d-flex justify-content-between align-items-center gap-10">
                <a href="{{ route('notice.index') }}" class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                    <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">
                        {{ _trans('common.Notice Board') }}
                    </h5>
                </a>
                <x-common.tyne-badge :data="['warning' => 'warning']" :status="$totalNotice" variant="warning" class="radius-20" />
            </div>
        </div>
        <div class="notice-board-item mb-10 p-3 border border-style-dashed rounded">
            <div class="d-flex justify-content-between align-items-center gap-10">
                <a href="{{ route('expense-claim.index') }}"
                    class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                    <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">
                        {{ _trans('common.Expense Claims') }}</h5>
                </a>
                <x-common.tyne-badge :data="['urgent' => 'destructive']" :status="$totalClaim" variant="destructive" class="radius-20" />
            </div>
        </div>
        <div class="notice-board-item mb-10 p-3 border border-style-dashed rounded">
            <div class="d-flex justify-content-between align-items-center gap-10">
                <a href="{{ route('leave.request.index') }}"
                    class="d-flex flex-column align-items-start gap-10 flex-grow-1">
                    <h5 class="text-title text-14 fw-semibold mb-2 line-clamp-1 max-w-300">
                        {{ _trans('common.Leave Request') }}</h5>
                </a>
                <x-common.tyne-badge :data="['urgent' => 'destructive']" :status="$totalLeaveRequest" variant="destructive" class="radius-20" />
            </div>
        </div>

    </div>
</div>
