(function($) {
    $(document).ready(function() {
        $('.foogallery-search-form').on('submit', function(e) {
            e.preventDefault();
            var searchQuery = $(this).find('input[name="foogallery_search"]').val();
            var url = new URL(window.location.href);
            url.searchParams.set('foogallery_search', searchQuery);
            window.location.href = url.toString();
        });
    });
})(jQuery);

