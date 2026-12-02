$(function () {
    const $filterForm = $('#catalog-filter-form');
    const $catalogContainer = $('#catalog-results');

    function fetchCatalog(url) {
        if (!$catalogContainer.length) {
            return;
        }
        $catalogContainer.css('opacity', '0.55');
        $.ajax({
            url: url,
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function (html) {
                $catalogContainer.html(html).css('opacity', '1');
                window.history.replaceState({}, '', url);
            },
            error: function () {
                $catalogContainer.css('opacity', '1');
            }
        });
    }

    if ($filterForm.length && $catalogContainer.length) {
        let debounceTimer = null;

        $filterForm.on('submit', function (e) {
            e.preventDefault();
            const url = $filterForm.attr('action') + '?' + $filterForm.serialize();
            fetchCatalog(url);
        });

        $filterForm.find('select, input[type="date"], input[type="number"]').on('change', function () {
            const url = $filterForm.attr('action') + '?' + $filterForm.serialize();
            fetchCatalog(url);
        });

        $filterForm.find('input[type="search"]').on('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(function () {
                const url = $filterForm.attr('action') + '?' + $filterForm.serialize();
                fetchCatalog(url);
            }, 350);
        });

        $(document).on('click', '.js-quick-filter', function (e) {
            e.preventDefault();
            const href = $(this).attr('href');
            $('.js-quick-filter').removeClass('active');
            $(this).addClass('active');

            const parsed = new URL(href, window.location.origin);
            $('#filter-q').val(parsed.searchParams.get('q') || '');
            $('#filter-category').val(parsed.searchParams.get('category') || '');
            $('#filter-ville').val(parsed.searchParams.get('ville') || '');
            $('#filter-date').val(parsed.searchParams.get('date') || '');
            $('#filter-price').val(parsed.searchParams.get('maxPrice') || '');

            fetchCatalog(href);
        });

        $(document).on('click', '#catalog-results .pagination a', function (e) {
            e.preventDefault();
            const href = $(this).attr('href');
            if (href) {
                fetchCatalog(href);
            }
        });
    }

    $(document).on('submit', '.js-ajax-cart-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('button[type="submit"]');
        const originalText = $btn.html();

        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Ajout...');

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            data: $form.serialize(),
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            success: function (res) {
                if (typeof res.cartCount !== 'undefined') {
                    $('#nav-cart-badge').text(res.cartCount);
                }
                showToast(res.message || 'Billet ajouté au panier.', 'success');
            },
            error: function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.error)
                    ? xhr.responseJSON.error
                    : 'Erreur lors de l\'ajout au panier.';
                showToast(msg, 'danger');
            },
            complete: function () {
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });

    function showToast(message, type) {
        const $container = $('#toast-container');
        if (!$container.length) {
            return;
        }
        const id = 'toast-' + Date.now();
        const bg = type === 'success' ? 'text-bg-success' : 'text-bg-danger';
        const html = `
            <div id="${id}" class="toast align-items-center ${bg} border-0 show" role="alert">
                <div class="d-flex">
                    <div class="toast-body">${$('<div>').text(message).html()}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>`;
        $container.append(html);
        setTimeout(function () {
            $('#' + id).fadeOut(300, function () { $(this).remove(); });
        }, 3500);
    }
});
