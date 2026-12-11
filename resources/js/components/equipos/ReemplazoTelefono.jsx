import { usePage } from '@inertiajs/react'
import Alert from '@/components/ui/Alert'
import { Field, Input, Select } from '@/components/ui/Campos'
import Segmented from '@/components/ui/Segmented'
import { estaDeBaja, ubicacion } from '@/lib/equipo'
import { telefono } from '@/lib/tipos/telefono'
import { cn } from '@/lib/utils'

const ORIGENES = [
  { valor: 'deposito', etiqueta: 'Del Depósito' },
  { valor: 'nuevo', etiqueta: 'Uno nuevo' },
]

// Los datos de un teléfono nuevo, con las etiquetas y ejemplos del alta.
const CAMPOS_NUEVO = ['marca', 'modelo', 'numero_inventario', 'ip'].map((c) => telefono.campos.find((x) => x.campo === c))

/** Si no hay otro teléfono de alta en su sector (como `TelefonoService::quedaSinTelefono()`). */
export const quedaSinTelefono = (equipo, telefonos) =>
  Boolean(equipo.sector) &&
  !telefonos.some((t) => t.id !== equipo.id && !estaDeBaja(t) && t.area === equipo.area && t.sector === equipo.sector)

/** Con qué arrancan los campos del reemplazo. Las claves son las de los errores de Laravel («reemplazo.interno»). */
export const reemplazoInicial = (equipo, telefonos) => ({
  'reemplazo.origen': telefonos.some(estaDeBaja) ? 'deposito' : 'nuevo',
  'reemplazo.equipo_id': '',
  ...Object.fromEntries(CAMPOS_NUEVO.map((c) => [`reemplazo.${c.campo}`, ''])),
  'reemplazo.interno': equipo.interno,
})

/** Lo que se envía como `reemplazo`. */
export const datosReemplazo = (valores) =>
  Object.fromEntries(
    Object.entries(valores)
      .filter(([clave]) => clave.startsWith('reemplazo.'))
      .map(([clave, valor]) => [clave.slice('reemplazo.'.length), valor]),
  )

/**
 * El teléfono que entra en lugar de otro: uno del Depósito o uno nuevo. Con `internoFijo` toma el interno del que sale.
 * Va en «Cambiar teléfono», en «Dar de baja» y en «Corregir asignación». `form`: el de `useFormulario`. Lee `telefonos` de las props.
 */
export default function ReemplazoTelefono({ form, equipo, ayudaInterno, internoFijo = false, aviso }) {
  const deposito = (usePage().props.telefonos ?? []).filter(estaDeBaja)
  const { valores, campo, errores, cambiar, setErrores } = form
  const nuevo = valores['reemplazo.origen'] === 'nuevo'

  return (
    <div id="reemplazo" tabIndex={-1} className="flex flex-col gap-4 rounded-xl border border-line p-4">
      <Alert tono="aviso">
        {errores.reemplazo ?? aviso ?? `${ubicacion(equipo)} se queda sin teléfono: elegí el que lo reemplaza.`}
      </Alert>

      <Segmented
        etiqueta="De dónde sale el teléfono"
        className="self-start"
        valor={valores['reemplazo.origen']}
        onCambiar={(v) => {
          cambiar('reemplazo.origen', v)
          setErrores((e) => Object.fromEntries(Object.entries(e).filter(([clave]) => !clave.startsWith('reemplazo'))))
        }}
        opciones={ORIGENES}
      />

      {nuevo ? (
        <div className="grid gap-4 sm:grid-cols-2">
          {CAMPOS_NUEVO.map((c) => {
            const clave = `reemplazo.${c.campo}`
            return (
              <Field key={c.campo} id={clave} etiqueta={c.etiqueta} requerido error={errores[clave]}>
                <Input
                  {...campo(clave)}
                  placeholder={c.placeholder}
                  maxLength={c.maxLength}
                  className={cn(c.mono && 'font-mono')}
                  autoComplete="off"
                  aria-required
                />
              </Field>
            )
          })}
        </div>
      ) : (
        <Field
          id="reemplazo.equipo_id"
          etiqueta="Teléfono del Depósito"
          requerido
          error={errores['reemplazo.equipo_id']}
          ayuda={deposito.length ? undefined : 'No hay teléfonos en el Depósito: cargá uno nuevo.'}
        >
          <Select
            {...campo('reemplazo.equipo_id')}
            placeholder="Elegí el teléfono"
            opciones={deposito.map((t) => ({
              valor: String(t.id),
              etiqueta: [`${t.marca} ${t.modelo}`.trim(), `N.º ${t.numero_inventario}`, t.ubicacion_deposito].filter(Boolean).join(' · '),
            }))}
            aria-required
          />
        </Field>
      )}

      {internoFijo ? (
        <p className="text-sm text-muted">
          Queda con el interno <strong className="font-semibold">{equipo.interno}</strong>, en {ubicacion(equipo)}.
        </p>
      ) : (
        <Field id="reemplazo.interno" etiqueta="Interno del reemplazo" requerido error={errores['reemplazo.interno']} ayuda={ayudaInterno}>
          <Input
            {...campo('reemplazo.interno', { ayuda: true })}
            maxLength={20}
            inputMode="numeric"
            autoComplete="off"
            aria-required
          />
        </Field>
      )}
    </div>
  )
}
