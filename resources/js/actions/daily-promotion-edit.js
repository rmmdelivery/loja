export function initDailyPromotionEditPage() {
    const root = document.querySelector('[data-daily-promotion-page]');
    if (!root) {
        return;
    }

    const comparePriceInput = root.querySelector('[data-promotion-compare-price]');
    const productInputs = Array.from(root.querySelectorAll('[data-promotion-product]'));
    const beverageInputs = Array.from(root.querySelectorAll('[data-promotion-beverage]'));

    if (!comparePriceInput) {
        return;
    }

    const toPrice = (input) => {
        const raw = input?.dataset?.price ?? '0';
        const parsed = Number.parseFloat(raw);

        return Number.isFinite(parsed) ? parsed : 0;
    };

    const formatCurrency = (value) => value.toLocaleString('pt-BR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    const getCheckedPrice = (inputs) => {
        const selected = inputs.find((input) => input.checked);

        return selected ? toPrice(selected) : 0;
    };

    const updateComparePrice = () => {
        const total = getCheckedPrice(productInputs) + getCheckedPrice(beverageInputs);
        comparePriceInput.value = formatCurrency(total);
    };

    [...productInputs, ...beverageInputs].forEach((input) => {
        input.addEventListener('change', updateComparePrice);
    });

    updateComparePrice();
}