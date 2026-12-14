<div class="header-bottom-bar">
    <div class="marquee-wrapper d-flex align-items-center">
        <div class="marquee-Heading d-none d-lg-flex">
            <span>{{ _trans('common.Bulletin') }} :</span>
        </div>
        <div class="tickercontainer">
            <div class="mask">
                <ul class="marquee-list mb-0 marquee-group" id="webTicker">
                    @foreach ($bulletins ?? [] as $bulletin)
                        <li style="color: #ffffff">
                            <a href="#" style="line-height: 33px" class="marquee-text">
                                <i class="las la-dot-circle"></i>
                                {{ $bulletin->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
