import { useState } from 'react'
import Button from '@/components/ui/Button'
import { Field, Select } from '@/components/ui/Campos'
import { usePermisos } from '@/hooks/contexto'
import ModalNombreNuevo, { NOMBRE_NUEVO } from './ModalNombreNuevo'

/**
 * Un campo de la ubicación (área o sector): se elige de la lista. Para que un error de tipeo no mande el equipo
 * a otro lugar, agregar uno nuevo es una acción aparte, con ventana de confirmación.
 * Lo usan la tarjeta «Ubicación» del alta, las ventanas que cambian la ubicación y la de eliminar (para elegir a
 * dónde pasan los equipos). Agregar es solo del administrador: el resto elige de la lista y, si no está, se lo pide.
 * `id`: el del select (por defecto, `que`). `pendiente`: el que se agregó y todavía no se guardó (se muestra como
 * «X (nueva)» / «X (nuevo)»). `onEliminar` (opcional): «Eliminar» actúa sobre lo elegido.
 */
export default function CampoUbicacion({
  que,
  id = que,
  etiqueta,
  valor,
  pendiente,
  existentes,
  error,
  ayuda,
  placeholder,
  deshabilitado,
  area,
  onElegir,
  onEliminar,
}) {
  const [ventana, setVentana] = useState(false)
  const { administrador } = usePermisos()
  const nueva = que === 'area' ? 'nueva' : 'nuevo'
  const opciones = [
    ...existentes.map((n) => ({ valor: n, etiqueta: n })),
    ...(pendiente ? [{ valor: pendiente, etiqueta: `${pendiente} (${nueva})` }] : []),
  ]
  const elegir = (nombre, esNuevo) => {
    onElegir(nombre, esNuevo)
    setVentana(false)
  }

  return (
    <div className="flex flex-col gap-3">
      <Field id={id} etiqueta={etiqueta} requerido error={error} ayuda={ayuda}>
        <Select
          id={id}
          name={id}
          value={valor}
          onChange={(e) => onElegir(e.target.value, pendiente !== null && e.target.value === pendiente)}
          placeholder={placeholder}
          opciones={opciones}
          disabled={deshabilitado}
          invalido={Boolean(error)}
          aria-required
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? `${id}-error` : `${id}-ayuda`}
        />
      </Field>

      {administrador ? (
        <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
          <span className="text-[13px] text-muted">¿No está en la lista?</span>
          <Button
            variante={!deshabilitado && existentes.length === 0 && !pendiente ? 'primario' : 'contorno'}
            forma="esquinas"
            tamano="sm"
            icono="add"
            disabled={deshabilitado}
            onClick={() => setVentana(true)}
          >
            {NOMBRE_NUEVO[que].titulo}
          </Button>
          {onEliminar && (
            <Button
              variante="fantasmaPeligro"
              forma="esquinas"
              tamano="sm"
              icono="delete"
              disabled={deshabilitado || !valor}
              onClick={onEliminar}
              aria-label={valor ? `Eliminar ${que === 'area' ? 'el área' : 'el sector'} «${valor}»` : undefined}
              title={valor ? undefined : `Elegí ${que === 'area' ? 'un área' : 'un sector'} para eliminar${que === 'area' ? 'la' : 'lo'}`}
            >
              Eliminar
            </Button>
          )}
        </div>
      ) : (
        <p className="text-[13px] text-muted">
          ¿No está en la lista? Pedile al administrador que {que === 'area' ? 'la agregue' : 'lo agregue'}.
        </p>
      )}

      {administrador && (
        <ModalNombreNuevo
          que={que}
          area={area}
          abierto={ventana}
          onCerrar={() => setVentana(false)}
          existentes={existentes}
          onUsar={(nombre) => elegir(nombre, false)}
          onAgregar={(nombre) => elegir(nombre, true)}
        />
      )}
    </div>
  )
}
