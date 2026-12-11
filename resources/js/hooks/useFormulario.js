import { useCallback, useState } from 'react'

function enfocar(campo) {
  requestAnimationFrame(() => document.getElementById(campo)?.focus())
}

/**
 * Estado de un formulario con validación por campo.
 * Los errores pueden venir de `validar` (en el navegador) o del servicio,
 * con la misma forma que un 422 de Laravel: { campo: 'mensaje' }.
 */
export function useFormulario(valoresIniciales, validar = () => ({})) {
  const [valores, setValores] = useState(valoresIniciales)
  const [errores, setErrores] = useState({})
  const [errorGeneral, setErrorGeneral] = useState('')
  const [enviando, setEnviando] = useState(false)

  const cambiar = useCallback((campo, valor) => {
    setValores((v) => ({ ...v, [campo]: valor }))
    setErrores((e) => {
      if (!e[campo]) return e
      const resto = { ...e }
      delete resto[campo]
      return resto
    })
  }, [])

  /** Props listas para <Input>, <Select> o <Textarea>. */
  const campo = (nombre, { ayuda } = {}) => ({
    id: nombre,
    name: nombre,
    value: valores[nombre] ?? '',
    onChange: (e) => cambiar(nombre, e.target.value),
    invalido: Boolean(errores[nombre]),
    'aria-invalid': errores[nombre] ? true : undefined,
    'aria-describedby': errores[nombre] ? `${nombre}-error` : ayuda ? `${nombre}-ayuda` : undefined,
  })

  const enviar = (accion) => async (evento) => {
    evento?.preventDefault()
    setErrorGeneral('')
    const encontrados = validar(valores) ?? {}
    if (Object.keys(encontrados).length) {
      setErrores(encontrados)
      enfocar(Object.keys(encontrados)[0])
      return
    }
    setErrores({})
    setEnviando(true)
    try {
      await accion(valores)
    } catch (error) {
      if (error?.errores) {
        setErrores(error.errores)
        setErrorGeneral(error.general ?? '')
        enfocar(Object.keys(error.errores)[0])
      } else {
        setErrorGeneral(error?.message || 'No se pudo guardar. Probá de nuevo en unos minutos.')
      }
    } finally {
      setEnviando(false)
    }
  }

  return {
    valores,
    setValores,
    cambiar,
    campo,
    errores,
    setErrores,
    errorGeneral,
    setErrorGeneral,
    enviando,
    setEnviando,
    enviar,
  }
}
