export function toMoneyBRL(value) {
    const number = Number(value || 0);

    if (Number.isNaN(number)) {
        return 'R$ 0,00';
    }

    return `R$ ${number
        .toFixed(2)
        .replace('.', ',')
        .replace(/\B(?=(\d{3})+(?!\d))/g, '.')}`;
}
