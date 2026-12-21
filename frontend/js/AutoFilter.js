document.querySelectorAll('form[data-auto-filter]').forEach((form) => {
    const resultsTargetId = form.dataset.resultsTarget;
    const countTargetId = form.dataset.countTarget;
    const statusTarget = document.getElementById(form.dataset.filterStatus);
    let debounceTimer;
    let activeRequest;

    async function updateResults() {
        if (activeRequest) {
            activeRequest.abort();
        }

        const controller = new AbortController();
        activeRequest = controller;
        if (statusTarget) {
            statusTarget.classList.remove('text-red-600');
            statusTarget.textContent = 'Updating results...';
        }

        const url = new URL(form.action || window.location.href, window.location.href);
        url.search = '';
        new FormData(form).forEach((value, key) => {
            if (typeof value === 'string' && value !== '') {
                url.searchParams.set(key, value);
            }
        });

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                signal: controller.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) {
                throw new Error(`Filter request failed with status ${response.status}.`);
            }

            const html = await response.text();
            const parsedPage = new DOMParser().parseFromString(html, 'text/html');
            const newResults = parsedPage.getElementById(resultsTargetId);
            const newCount = parsedPage.getElementById(countTargetId);
            const currentResults = document.getElementById(resultsTargetId);
            const currentCount = document.getElementById(countTargetId);

            if (!newResults || !newCount || !currentResults || !currentCount) {
                throw new Error('Could not update the filtered results.');
            }

            currentResults.replaceWith(newResults);
            currentCount.textContent = newCount.textContent;
            window.history.replaceState({}, '', url.toString());
            if (statusTarget) statusTarget.textContent = 'Results updated.';
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Automatic filtering failed:', error);
                if (statusTarget) {
                    statusTarget.classList.remove('text-red-600');
                    statusTarget.textContent = 'Loading results...';
                }
                window.location.assign(url.toString());
            }
        } finally {
            if (activeRequest === controller) {
                activeRequest = null;
            }
        }
    }

    function scheduleSearch() {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(updateResults, 250);
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(debounceTimer);
        updateResults();
    });

    form.querySelector('input[name="search"]')?.addEventListener('input', scheduleSearch);
    form.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => {
            window.clearTimeout(debounceTimer);
            updateResults();
        });
    });
});
