/**
 * Normalize a typed time value into HH:MM form while preserving partial input.
 * Examples: "730" -> "07:30", "7:30" -> "07:30", "123" -> "12:3".
 */
export function maskTimeInput(value) {
    let digits = String(value ?? '').replace(/\D/g, '').slice(0, 4);

    if (digits.length === 3 && parseInt(digits.slice(0, 2), 10) > 23) {
        digits = '0' + digits;
    }

    return digits.length > 2 ? digits.slice(0, 2) + ':' + digits.slice(2) : digits;
}
