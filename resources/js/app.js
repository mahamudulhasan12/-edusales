document.addEventListener('DOMContentLoaded', () => {
    const filter = document.querySelector('[data-price-filter]');

    if (!filter) {
        return;
    }

    const rangeControl = filter.querySelector('[data-price-range]');
    const sliders = {
        min: filter.querySelector('[data-price-slider="min"]'),
        max: filter.querySelector('[data-price-slider="max"]'),
    };
    const updateRangeHighlight = () => {
        const minimum = Number(sliders.min.min);
        const range = Number(sliders.min.max) - minimum;
        const firstValue = Number(sliders.min.value);
        const secondValue = Number(sliders.max.value);
        const start = ((Math.min(firstValue, secondValue) - minimum) / range) * 100;
        const end = ((Math.max(firstValue, secondValue) - minimum) / range) * 100;

        rangeControl.style.setProperty('--range-start', `${start}%`);
        rangeControl.style.setProperty('--range-end', `${end}%`);
    };

    for (const boundary of ['min', 'max']) {
        const slider = sliders[boundary];
        const input = filter.querySelector(`[data-price-input="${boundary}"]`);
        const label = filter.querySelector(`[data-${boundary}-label]`);

        slider.addEventListener('input', () => {
            const otherBoundary = boundary === 'min' ? 'max' : 'min';
            const otherSlider = filter.querySelector(`[data-price-slider="${otherBoundary}"]`);

            if (boundary === 'min' && Number(slider.value) > Number(otherSlider.value)) {
                slider.value = otherSlider.value;
            } else if (boundary === 'max' && Number(slider.value) < Number(otherSlider.value)) {
                slider.value = otherSlider.value;
            }

            input.value = slider.value;
            label.textContent = slider.value;
            updateRangeHighlight();
        });

        input.addEventListener('input', () => {
            if (input.value !== '') {
                slider.value = input.value;
            }

            label.textContent = input.value || slider.value;
            updateRangeHighlight();
        });
    }

    updateRangeHighlight();
});

document.addEventListener('DOMContentLoaded', () => {
    const search = document.querySelector('[data-product-search]');

    if (!search) {
        return;
    }

    const input = search.querySelector('[data-product-search-input]');
    const suggestions = search.querySelector('[role="listbox"]');
    let debounceTimer;
    let requestController;

    const closeSuggestions = () => {
        suggestions.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    };

    const renderSuggestions = (products) => {
        suggestions.replaceChildren();

        if (products.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'search-suggestions-empty';
            emptyMessage.textContent = 'No matching products found.';
            suggestions.append(emptyMessage);
        } else {
            for (const product of products) {
                const link = document.createElement('a');
                link.className = 'search-suggestion';
                link.href = product.url;
                link.setAttribute('role', 'option');

                const name = document.createElement('span');
                name.className = 'search-suggestion-name';
                name.textContent = product.name;

                const price = document.createElement('span');
                price.className = 'search-suggestion-price';
                price.textContent = `৳${product.price}`;

                link.append(name, price);
                suggestions.append(link);
            }
        }

        suggestions.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        requestController?.abort();

        const query = input.value.trim();
        if (query.length < 1) {
            closeSuggestions();

            return;
        }

        debounceTimer = setTimeout(async () => {
            requestController = new AbortController();

            try {
                const url = new URL(search.dataset.suggestionsUrl, window.location.origin);
                url.searchParams.set('q', query);

                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: requestController.signal,
                });

                if (!response.ok) {
                    throw new Error(`Product suggestions request failed (${response.status}).`);
                }

                const products = await response.json();
                if (input.value.trim() === query) {
                    renderSuggestions(products);
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('Unable to load product suggestions.', error);
                    closeSuggestions();
                }
            }
        }, 250);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSuggestions();
        } else if (event.key === 'ArrowDown' && !suggestions.hidden) {
            suggestions.querySelector('a')?.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!search.contains(event.target)) {
            closeSuggestions();
        }
    });
});

document.addEventListener('DOMContentLoaded', () => {
    for (const toggle of document.querySelectorAll('[data-password-toggle]')) {
        const input = document.getElementById(toggle.dataset.passwordToggle);
        const icon = toggle.querySelector('[data-password-icon]');

        if (!input || !icon) {
            continue;
        }

        toggle.addEventListener('click', () => {
            const isVisible = input.type === 'password';

            input.type = isVisible ? 'text' : 'password';
            toggle.setAttribute('aria-label', `${isVisible ? 'Hide' : 'Show'} ${toggle.dataset.passwordLabel}`);
            toggle.setAttribute('aria-pressed', String(isVisible));
            icon.classList.toggle('fa-eye', !isVisible);
            icon.classList.toggle('fa-eye-slash', isVisible);
        });
    }
});
