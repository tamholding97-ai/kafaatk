<script>
    $(function() {
        let count = parseInt($('#webTicker').data('count'));
        let isRTL = $('html').attr('dir') === 'rtl';

        $('#webTicker').webTicker({
            speed: 80,
            duplicate: count > 1,
            startEmpty: false,
            hoverpause: true,
            direction: isRTL ? 'right' : 'left',
            height: '35px',
            maskwidth: '1000'
        });
    });
</script>
