// Números y pesos como se leen en Argentina: 12.500 y $ 94.500,00.
const entero = new Intl.NumberFormat('es-AR')
const pesosEnteros = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS', maximumFractionDigits: 0 })
const pesos = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' })

/** «12.500» */
export const numero = (n) => (n === null || n === undefined ? '—' : entero.format(n))

/** «$ 94.500,00» */
export const moneda = (n) => (n === null || n === undefined ? '—' : pesos.format(n).replace(/\s/g, ' '))

/** «$ 94.500» (sin centavos, para totales) */
export const monedaEntera = (n) => (n === null || n === undefined ? '—' : pesosEnteros.format(n).replace(/\s/g, ' '))
