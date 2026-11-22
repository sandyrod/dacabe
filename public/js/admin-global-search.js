(function () {
    var input = document.getElementById('admin-global-search-input');
    var results = document.getElementById('admin-global-search-results');

    if (!input || !results) {
        return;
    }

    var debounceTimer;
    var requestTimer;
    var requestNumber = 0;
    var pendingSearch = null;
    var requestInFlight = false;
    var lastRequestAt = 0;
    var requestInterval = 2000;
    var activeIndex = -1;

    function closeResults() {
        results.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    }

    function showMessage(message) {
        results.replaceChildren();
        var element = document.createElement('div');
        element.className = 'global-search-message';
        element.textContent = message;
        results.appendChild(element);
        results.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        activeIndex = -1;
    }

    function makeOption(item) {
        if (item.actions && item.actions.length) {
            var actionEntry = document.createElement('div');
            actionEntry.className = 'global-search-action-entry';
            actionEntry.setAttribute('role', 'group');
            actionEntry.setAttribute('aria-label', item.title);

            var actionHeading = document.createElement('div');
            actionHeading.className = 'global-search-action-heading';

            var itemIcon = document.createElement('span');
            itemIcon.className = 'global-search-option-icon';
            var itemIconElement = document.createElement('i');
            itemIconElement.className = 'fas ' + item.icon;
            itemIconElement.setAttribute('aria-hidden', 'true');
            itemIcon.appendChild(itemIconElement);

            var itemCopy = document.createElement('span');
            itemCopy.className = 'global-search-option-copy';

            var itemTitle = document.createElement('span');
            itemTitle.className = 'global-search-option-title d-block';
            itemTitle.textContent = item.title || '';

            var itemSubtitle = document.createElement('span');
            itemSubtitle.className = 'global-search-option-subtitle d-block';
            itemSubtitle.textContent = item.subtitle || '';

            itemCopy.appendChild(itemTitle);
            itemCopy.appendChild(itemSubtitle);
            actionHeading.appendChild(itemIcon);
            actionHeading.appendChild(itemCopy);
            actionEntry.appendChild(actionHeading);

            var actionLinks = document.createElement('div');
            actionLinks.className = 'global-search-action-links';

            item.actions.forEach(function (action) {
                var link = document.createElement('a');
                link.className = 'global-search-option global-search-action';
                link.href = action.url;
                link.setAttribute('role', 'option');
                link.setAttribute('aria-selected', 'false');
                link.setAttribute('aria-label', action.label + ': ' + item.title);
                link.title = action.label;

                var icon = document.createElement('i');
                icon.className = 'fas ' + action.icon;
                icon.setAttribute('aria-hidden', 'true');

                var label = document.createElement('span');
                label.textContent = action.label;

                link.appendChild(icon);
                link.appendChild(label);
                actionLinks.appendChild(link);
            });

            actionEntry.appendChild(actionLinks);
            return actionEntry;
        }

        var link = document.createElement('a');
        link.className = 'global-search-option';
        link.href = item.url;
        link.setAttribute('role', 'option');
        link.setAttribute('aria-selected', 'false');

        var icon = document.createElement('span');
        icon.className = 'global-search-option-icon';
        var iconElement = document.createElement('i');
        iconElement.className = 'fas ' + item.icon;
        iconElement.setAttribute('aria-hidden', 'true');
        icon.appendChild(iconElement);

        var copy = document.createElement('span');
        copy.className = 'global-search-option-copy';

        var title = document.createElement('span');
        title.className = 'global-search-option-title d-block';
        title.textContent = item.title || '';

        var subtitle = document.createElement('span');
        subtitle.className = 'global-search-option-subtitle d-block';
        subtitle.textContent = item.subtitle || '';

        copy.appendChild(title);
        copy.appendChild(subtitle);
        link.appendChild(icon);
        link.appendChild(copy);

        return link;
    }

    function renderGroups(groups) {
        results.replaceChildren();
        activeIndex = -1;

        groups.forEach(function (group) {
            if (!group.items || !group.items.length) {
                return;
            }

            var section = document.createElement('div');
            section.className = 'global-search-group';

            var heading = document.createElement('div');
            heading.className = 'global-search-group-title';
            heading.textContent = group.label;
            section.appendChild(heading);

            group.items.forEach(function (item) {
                section.appendChild(makeOption(item));
            });

            results.appendChild(section);
        });

        if (!results.childElementCount) {
            showMessage('No encontramos resultados para esta búsqueda.');
            return;
        }

        results.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    function scheduleSearch() {
        if (requestInFlight || !pendingSearch || requestTimer) {
            return;
        }

        var delay = Math.max(0, requestInterval - (Date.now() - lastRequestAt));
        requestTimer = window.setTimeout(function () {
            requestTimer = null;

            if (requestInFlight || !pendingSearch) {
                return;
            }

            var currentSearch = pendingSearch;
            pendingSearch = null;
            requestInFlight = true;
            lastRequestAt = Date.now();

            var endpoint = input.dataset.searchUrl;
            var separator = endpoint.indexOf('?') === -1 ? '?' : '&';

            $.ajax({
                url: endpoint + separator + 'q=' + encodeURIComponent(currentSearch.query),
                method: 'GET',
                dataType: 'json',
                headers: { 'Accept': 'application/json' }
            })
                .done(function (data) {
                    if (currentSearch.number === requestNumber && input.value.trim() === currentSearch.query) {
                        renderGroups(data.groups || []);
                    }
                })
                .fail(function () {
                    if (currentSearch.number === requestNumber && input.value.trim() === currentSearch.query) {
                        showMessage('No se pudo completar la búsqueda. Inténtalo nuevamente.');
                    }
                })
                .always(function () {
                    requestInFlight = false;
                    scheduleSearch();
                });
        }, delay);
    }

    input.addEventListener('focus', function () {
        if (input.value.trim().length < 2) {
            showMessage('Busca vendedores, clientes, inventario o pedidos.');
        }
    });

    input.addEventListener('input', function () {
        window.clearTimeout(debounceTimer);
        window.clearTimeout(requestTimer);
        requestTimer = null;
        pendingSearch = null;
        ++requestNumber;
        var query = input.value.trim();

        if (query.length < 2) {
            if (query.length) {
                showMessage('Escribe al menos 2 caracteres para buscar.');
            } else {
                showMessage('Busca vendedores, clientes, inventario o pedidos.');
            }
            return;
        }

        showMessage('Buscando...');
        debounceTimer = window.setTimeout(function () {
            pendingSearch = {
                query: query,
                number: requestNumber
            };
            scheduleSearch();
        }, 450);
    });

    input.addEventListener('keydown', function (event) {
        var options = results.querySelectorAll('.global-search-option');

        if (event.key === 'Escape') {
            closeResults();
            input.blur();
            return;
        }

        if (!options.length || results.hidden) {
            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            activeIndex = event.key === 'ArrowDown'
                ? (activeIndex + 1) % options.length
                : (activeIndex <= 0 ? options.length - 1 : activeIndex - 1);

            Array.prototype.forEach.call(options, function (option, index) {
                var active = index === activeIndex;
                option.classList.toggle('is-active', active);
                option.setAttribute('aria-selected', active ? 'true' : 'false');
            });
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            options[activeIndex].click();
        }
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.global-search')) {
            closeResults();
        }
    });

    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            input.focus();
            input.select();
        }
    });
})();
