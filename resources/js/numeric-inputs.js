const selector = 'input[data-number-format], input[type="number"]';
function decimalsFor(input) {
    if (input.dataset.decimals !== undefined) return Number(input.dataset.decimals);
    const step = input.getAttribute('step') || '1';
    return step === 'any' ? 2 : (step.split('.')[1]?.length || 0);
}
function formatValue(value, decimals) {
    const cleaned = value.replace(/[^0-9,]/g, '');
    const [whole, ...fraction] = cleaned.split(',');
    const integer = whole.replace(/^0+(?=\d)/, '');
    const grouped = integer.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    if (!decimals || !cleaned.includes(',')) return grouped;
    return `${grouped || '0'},${fraction.join('').slice(0, decimals)}`;
}
export function numericValue(input) {
    return input.value.replaceAll('.', '').replace(',', '.').replace(/\.$/, '');
}
export function setNumericValue(input, value) {
    const decimals = decimalsFor(input);
    const displayValue = String(value ?? '');
    input.value = formatValue(decimals ? displayValue.replace('.', ',') : displayValue, decimals);
}
export function initializeNumericInputs() {
    document.querySelectorAll(selector).forEach(input => {
        const initialValue = input.value;
        input.dataset.decimals = String(decimalsFor(input));
        input.dataset.numberFormat ||= 'number';
        input.type = 'text';
        input.inputMode = Number(input.dataset.decimals) > 0 ? 'decimal' : 'numeric';
        input.autocomplete = 'off';
        setNumericValue(input, initialValue);
    });
    document.addEventListener('beforeinput', event => {
        const input = event.target;
        if (!input.matches?.(selector) || !event.data || event.isComposing) return;
        const allowed = Number(input.dataset.decimals) > 0 ? /^[0-9,]+$/ : /^[0-9]+$/;
        if (event.inputType === 'insertText' && !allowed.test(event.data)) event.preventDefault();
    });
    document.addEventListener('input', event => {
        const input = event.target;
        if (!input.matches?.(selector)) return;
        const cursor = input.selectionStart ?? input.value.length;
        const charactersBeforeCursor = input.value.slice(0, cursor).replace(/[^0-9,]/g, '').length;
        input.value = formatValue(input.value, decimalsFor(input));
        let position = 0;
        let seen = 0;
        while (position < input.value.length && seen < charactersBeforeCursor) {
            if (/[0-9,]/.test(input.value[position])) seen++;
            position++;
        }
        input.setSelectionRange(position, position);
    });
    document.addEventListener('formdata', event => {
        event.target.querySelectorAll(selector).forEach(input => {
            if (input.name && !input.disabled) event.formData.set(input.name, numericValue(input));
        });
    }, true);
}
