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
