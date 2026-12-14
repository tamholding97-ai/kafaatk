<div class="probation-salary-review ot-card off-filter-drop-shadow border h-calc">
    <h3 class="card-title d-flex align-items-center justify-content-between gap-10">
        <span>{{ _trans('common.Probation & Salary Review') }}</span>
        <a href="{{ route('salary-review.index') }}" class="btn btn-primary-outline btn-sm">
            {{ _trans('common.Take Action') }}
        </a>
    </h3>
    <div class="timeline max-height-335 overflow-y-auto hide-scroll mt-0 p-0 min-w-auto mb-0">
        @forelse ($probationSalaryReviews ?? [] as $review)
            <div class="timeline-item mb-10 p-2 border radius-4 border-style-dashed">
                <a href="{{ hasPermission('profile_read') ? route('user.profile', ['id' => $review->id]) : 'javascript:void(0);' }}" class="content m-0 p-0">
                    <div class="user">
                        <img src="{{ $review->avatar }}" alt="trustedhrm" width="40">
                        <div>
                            <strong>{{ $review->name }}</strong><br />
                            <span>{{ @$review->department->title }}</span>
                        </div>
                    </div>
                    <x-common.tyne-badge :data="[$review->days_text => $review->badge_variant]" :status="$review->days_text" :variant="$review->badge_variant" />
                </a>
            </div>
        @empty
            <div class="text-center text-muted py-4">
                {{ _trans('common.No upcoming reviews') }}
            </div>
        @endforelse
    </div>
</div>
