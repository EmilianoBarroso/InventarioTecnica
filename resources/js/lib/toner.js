/** Un tóner está «bajo el mínimo» cuando el stock es menor al mínimo que se quiere tener. */
export const estaBajo = (toner) => toner.cantidad < toner.minimo
