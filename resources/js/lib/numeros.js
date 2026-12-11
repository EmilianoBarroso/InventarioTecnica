// Números y pesos como se leen en Argentina: 12.500 y $ 94.500,00.
const entero = new Intl.NumberFormat('es-AR')
const pesos = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' })

/** «12.500» */
export const numero = (n) => (n === null || n === undefined ? '—' : entero.format(n))

/** «1 día», «41 días» */
export const dias = (n) => `${numero(n)} ${n === 1 ? 'día' : 'días'}`

/** «$ 94.500,00» */
export const moneda = (n) => (n === null || n === undefined ? '—' : pesos.format(n).replace(/\s/g, ' '))
