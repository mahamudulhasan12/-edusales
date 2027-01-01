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

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-checkout-form]');

    if (!form) {
        return;
    }

    const panels = form.querySelectorAll('[data-checkout-panel]');
    const progressItems = form.querySelectorAll('[data-checkout-progress]');
    const stepValue = form.querySelector('[data-checkout-step-value]');
    const submitButton = form.querySelector('[data-checkout-submit]');
    const bKashOption = form.querySelector('[data-bkash-option]');
    const bKashDetails = form.querySelector('[data-bkash-details]');
    const bKashTransaction = form.querySelector('[data-bkash-transaction]');
    const showStep = (step) => {
        for (const panel of panels) {
            panel.hidden = panel.dataset.checkoutPanel !== String(step);
        }

        for (const item of progressItems) {
            if (item.dataset.checkoutProgress === String(step)) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        }

        stepValue.value = String(step);
        form.querySelector(`[data-checkout-panel="${step}"] h2`).focus();
    };

    form.querySelector('[data-checkout-next]').addEventListener('click', () => {
        const firstInvalidField = form.querySelector('[data-checkout-panel="1"] :is(input, textarea, select):invalid');

        if (firstInvalidField) {
            firstInvalidField.reportValidity();

            return;
        }

        showStep(2);
    });

    form.querySelector('[data-checkout-back]').addEventListener('click', () => showStep(1));
    const updatePaymentDetails = () => {
        const isBKashSelected = bKashOption?.checked ?? false;

        if (bKashDetails) {
            bKashDetails.hidden = !isBKashSelected;
        }

        if (bKashTransaction) {
            bKashTransaction.required = isBKashSelected;
        }
    };

    for (const option of form.querySelectorAll('input[name="payment_method"]')) {
        option.addEventListener('change', updatePaymentDetails);
    }

    updatePaymentDetails();
    form.addEventListener('submit', (event) => {
        if (form.dataset.submitting === 'true') {
            event.preventDefault();

            return;
        }

        form.dataset.submitting = 'true';
        submitButton.disabled = true;
        submitButton.textContent = 'Processing order...';
        stepValue.value = '2';
    });

    showStep(stepValue.value === '2' ? 2 : 1);
});

document.addEventListener('DOMContentLoaded', () => {
    const assistant = document.querySelector('[data-product-assistant]');

    if (!assistant) {
        return;
    }

    const panel = assistant.querySelector('[data-assistant-panel]');
    const toggle = assistant.querySelector('[data-assistant-toggle]');
    const close = assistant.querySelector('[data-assistant-close]');
    const messages = assistant.querySelector('[data-assistant-messages]');
    const form = assistant.querySelector('[data-assistant-form]');
    const input = assistant.querySelector('[data-assistant-input]');
    const sendButton = assistant.querySelector('[data-assistant-send]');
    const history = [];

    const updateCartCount = (count) => {
        if (!Number.isSafeInteger(count) || count < 0) {
            console.error('The cart response contained an invalid item count.');

            return;
        }

        const countBadge = document.querySelector('[data-cart-count]');
        const cartLink = document.querySelector('[data-cart-link]');

        if (!countBadge || !cartLink) {
            return;
        }

        countBadge.textContent = String(count);
        countBadge.hidden = count === 0;
        cartLink.setAttribute('aria-label', `Shopping cart, ${count} ${count === 1 ? 'item' : 'items'}`);
    };

    const appendMessage = (text, sender) => {
        const message = document.createElement('p');
        message.className = `assistant-message ${sender === 'user' ? 'assistant-message-user' : 'assistant-message-bot'}`;
        message.textContent = text;
        messages.append(message);
        messages.scrollTop = messages.scrollHeight;

        return message;
    };

    const appendProducts = (products) => {
        if (!Array.isArray(products) || products.length === 0) {
            return;
        }

        const list = document.createElement('div');
        list.className = 'assistant-product-list';

        for (const product of products) {
            const card = document.createElement('article');
            card.className = 'assistant-product-card';

            const name = document.createElement('strong');
            name.textContent = product.name;

            const price = document.createElement('span');
            price.className = 'assistant-product-price';
            price.textContent = `৳${product.price}`;

            card.append(name, price);

            if (product.description) {
                const description = document.createElement('p');
                description.textContent = product.description;
                card.append(description);
            }

            const actions = document.createElement('div');
            actions.className = 'assistant-product-actions';

            const detailsLink = document.createElement('a');
            detailsLink.href = product.url;
            detailsLink.textContent = 'Details';
            actions.append(detailsLink);

            if (product.available) {
                const addButton = document.createElement('button');
                addButton.type = 'button';
                addButton.className = 'assistant-add-button';
                addButton.dataset.addToCart = '';
                addButton.dataset.addUrl = product.addToCartUrl;
                addButton.textContent = 'Add to cart';
                actions.append(addButton);
            } else {
                const unavailable = document.createElement('span');
                unavailable.className = 'assistant-product-unavailable';
                unavailable.textContent = 'Out of stock';
                actions.append(unavailable);
            }

            card.append(actions);
            list.append(card);
        }

        messages.append(list);
        messages.scrollTop = messages.scrollHeight;
    };

    const setOpen = (isOpen) => {
        panel.hidden = !isOpen;
        toggle.setAttribute('aria-expanded', String(isOpen));

        if (isOpen) {
            input.focus();
        }
    };

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    close.addEventListener('click', () => setOpen(false));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const message = input.value.trim();
        if (!message) {
            return;
        }

        appendMessage(message, 'user');
        input.value = '';
        sendButton.disabled = true;

        try {
            const response = await fetch(assistant.dataset.chatUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ message, history: history.slice(-8) }),
            });
            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'The assistant could not answer. Please try again.');
            }

            appendMessage(payload.message, 'assistant');
            appendProducts(payload.products);
            history.push({ role: 'user', text: message }, { role: 'model', text: payload.message });
            history.splice(0, Math.max(0, history.length - 8));
        } catch (error) {
            console.error('Unable to send product assistant message.', error);
            appendMessage(error.message || 'The assistant could not answer. Please try again.', 'assistant');
        } finally {
            sendButton.disabled = false;
            input.focus();
        }
    });

    messages.addEventListener('click', async (event) => {
        const addButton = event.target.closest('[data-add-to-cart]');

        if (!addButton) {
            return;
        }

        addButton.disabled = true;

        try {
            const response = await fetch(addButton.dataset.addUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'This product could not be added to your cart.');
            }

            updateCartCount(payload.cartCount);

            const confirmation = appendMessage(payload.message, 'assistant');
            const checkoutLink = document.createElement('a');
            checkoutLink.className = 'assistant-checkout-link';
            checkoutLink.href = payload.checkoutUrl;
            checkoutLink.textContent = 'Continue to checkout';
            confirmation.append(document.createElement('br'), checkoutLink);
        } catch (error) {
            console.error('Unable to add product from the assistant.', error);
            appendMessage(error.message || 'This product could not be added to your cart.', 'assistant');
            addButton.disabled = false;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });
});
