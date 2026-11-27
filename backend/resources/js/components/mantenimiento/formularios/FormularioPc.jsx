import { usePage } from '@inertiajs/react'
import { useMemo } from 'react'
import { Sugerencias } from '@/components/equipos/PasosAlta'
import Button from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Campos'
import Segmented from '@/components/ui/Segmented'
import {
  ACCIONES_COMPONENTE,
  COMPONENTES_MANTENIMIENTO,
  REPUESTOS_FRECUENTES,
  detalleComponente,
  textoComponente,
  valoresUsados,
} from '@/lib/equipo'
import { normalizar } from '@/lib/utils'
import {
  Botones,
  CampoDescripcion,
  CampoEquipo,
  CampoTecnico,
  FechaYTipo,
  FormularioBase,
  useFormularioMantenimiento,
} from './CamposComunes'

// Clave estable para cada fila de componentes (React la usa al agregar y quitar).
let ultimaClave = 0
const filaNueva = (f = {}) => ({
  componente: '',
  accion: 'reemplazado',
  detalle: '',
  anterior: '',
  ...f,
  clave: ++ultimaClave,
})

/** Una fila de «Componentes cambiados»: qué componente, si se reparó o se reemplazó y, en ese caso, por cuál. */
function FilaComponente({ fila, indice, errores, pc, pcs, reemplazos, edicion, onCambiar, onQuitar }) {
  const id = (campo) => `componentes.${indice}.${campo}`
  const reemplazado = fila.accion === 'reemplazado'
  const actual = pc?.componentes?.find((c) => normalizar(c.tipo) === normalizar(fila.componente))
  const tenia = edicion ? fila.anterior : textoComponente(actual)
  const tiposLista = useMemo(() => {
    const vistos = new Map()
    for (const t of [...COMPONENTES_MANTENIMIENTO, ...(pc?.componentes ?? []).map((c) => c.tipo), ...valoresUsados(pcs, 'tipo')]) {
      if (t && !vistos.has(normalizar(t))) vistos.set(normalizar(t), t)
    }
    return [...vistos.values()]
  }, [pc, pcs])
  // Para «Por cuál se reemplazó»: lo ya escrito en otros mantenimientos de ese componente, lo que tienen otras PC
  // y los repuestos habituales, para que siempre haya algo que elegir.
  const detallesLista = useMemo(() => {
    const vistos = new Map()
    const buscado = normalizar(fila.componente)
    const previos = reemplazos.find((r) => normalizar(r.componente) === buscado)?.textos ?? []
    const deOtrasPc = buscado
      ? pcs.flatMap((p) => p.componentes ?? []).filter((c) => normalizar(c.tipo) === buscado).map(textoComponente)
      : []
    const frecuentes = Object.entries(REPUESTOS_FRECUENTES).find(([tipo]) => normalizar(tipo) === buscado)?.[1] ?? []
    for (const t of [...previos, ...deOtrasPc, ...frecuentes]) if (t && !vistos.has(normalizar(t))) vistos.set(normalizar(t), t)
    return [...vistos.values()]
  }, [reemplazos, pcs, fila.componente])
  const errorComponente = errores[id('componente')]
  const errorDetalle = errores[id('detalle')]

  return (
    <li className="rounded-xl border border-line-soft p-3.5">
      <Field id={id('componente')} etiqueta="Componente" requerido error={errorComponente}>
        <Input
          id={id('componente')}
          value={fila.componente}
          onChange={(e) => onCambiar(fila.clave, 'componente', e.target.value)}
          placeholder="Elegí uno o escribí otro"
          maxLength={80}
          list={`${id('componente')}-lista`}
          autoComplete="off"
          invalido={Boolean(errorComponente)}
          aria-invalid={errorComponente ? true : undefined}
          aria-describedby={errorComponente ? `${id('componente')}-error` : undefined}
        />
        <Sugerencias id={`${id('componente')}-lista`} valores={tiposLista} />
      </Field>

      {reemplazado && (
        <Field id={id('detalle')} etiqueta="Por cuál se reemplazó" requerido error={errorDetalle} className="mt-3">
          <Input
            id={id('detalle')}
            value={fila.detalle}
            onChange={(e) => onCambiar(fila.clave, 'detalle', e.target.value)}
            placeholder="Escribí marca y modelo, por ejemplo: Kingston A400 480 GB"
            maxLength={120}
            list={`${id('detalle')}-lista`}
            autoComplete="off"
            invalido={Boolean(errorDetalle)}
            aria-invalid={errorDetalle ? true : undefined}
            aria-describedby={errorDetalle ? `${id('detalle')}-error` : undefined}
          />
          <Sugerencias id={`${id('detalle')}-lista`} valores={detallesLista} />
        </Field>
      )}

      <Segmented
        className="mt-3"
        etiqueta="Qué se hizo con el componente"
        opciones={ACCIONES_COMPONENTE}
        valor={fila.accion}
        onCambiar={(accion) => onCambiar(fila.clave, 'accion', accion)}
      />

      <div className="mt-2 flex items-start justify-between gap-3">
        <p className="text-[13px] text-muted">
          {!reemplazado
            ? 'Queda anotado en el historial; la ficha de la PC no cambia.'
            : tenia
              ? `Tenía: ${tenia}`
              : !edicion && fila.componente.trim() && pc
                ? 'La PC no lo tenía cargado: se agrega a sus componentes.'
                : ''}
        </p>
        <Button
          variante="fantasmaPeligro"
          forma="esquinas"
          tamano="sm"
          icono="delete"
          onClick={() => onQuitar(fila.clave)}
          aria-label={`Quitar ${fila.componente || 'componente'}`}
        >
          Quitar
        </Button>
      </div>
    </li>
  )
}

/** Sección opcional del mantenimiento de una PC. */
function ComponentesCambiados({ filas, errores, pc, pcs, reemplazos, edicion, onCambiar, onQuitar, onAgregar }) {
  return (
    <fieldset className="flex flex-col gap-3">
      <div>
        <legend className="text-sm font-semibold text-title">
          Componentes cambiados <span className="font-normal text-muted">(opcional)</span>
        </legend>
        <p className="mt-1 text-[13px] text-muted">
          {edicion
            ? 'Los cambios acá no modifican los componentes de la PC.'
            : 'Si se arregló o se reemplazó algo, anotalo. Lo reemplazado se actualiza en la ficha de la PC.'}
        </p>
      </div>
      {filas.length > 0 && (
        <ul className="flex flex-col gap-3">
          {filas.map((f, i) => (
            <FilaComponente
              key={f.clave}
              fila={f}
              indice={i}
              errores={errores}
              pc={pc}
              pcs={pcs}
              reemplazos={reemplazos}
              edicion={edicion}
              onCambiar={onCambiar}
              onQuitar={onQuitar}
            />
          ))}
        </ul>
      )}
      <div>
        <Button variante="suave" forma="esquinas" tamano="sm" icono="add" onClick={onAgregar}>
          Agregar componente
        </Button>
      </div>
    </fieldset>
  )
}

/** Mantenimiento de una PC: fecha, tipo, componentes cambiados, qué se hizo y técnico. */
export default function FormularioPc({ equipo, mantenimiento, equipos, onCerrar, onGuardado }) {
  // Las sugerencias (técnicos, frases, repuestos) y las PC cargadas llegan con la página que abre este modal.
  const { sugerencias, pcs: listaPcs, equipos: listaEquipos } = usePage().props
  const pcs = listaPcs ?? listaEquipos ?? []
  const formulario = useFormularioMantenimiento({
    tipo: 'pc',
    equipo,
    mantenimiento,
    onGuardado,
    extra: {
      componentes: (mantenimiento?.componentes ?? []).map((c) => filaNueva({ ...c, detalle: detalleComponente(c) })),
    },
  })
  const { valores, setValores, setErrores, errores } = formulario

  const pc = pcs.find((p) => p.id === Number(valores.equipo_id))
  const sinErroresDeComponentes = () =>
    setErrores((e) => Object.fromEntries(Object.entries(e).filter(([k]) => !k.startsWith('componentes.'))))
  const cambiarFila = (clave, campoFila, valor) => {
    setValores((v) => ({ ...v, componentes: v.componentes.map((c) => (c.clave === clave ? { ...c, [campoFila]: valor } : c)) }))
    sinErroresDeComponentes()
  }
  const quitarFila = (clave) => {
    setValores((v) => ({ ...v, componentes: v.componentes.filter((c) => c.clave !== clave) }))
    sinErroresDeComponentes()
  }
  const agregarFila = () => {
    const indice = valores.componentes.length
    setValores((v) => ({ ...v, componentes: [...v.componentes, filaNueva()] }))
    setTimeout(() => document.getElementById(`componentes.${indice}.componente`)?.focus(), 60)
  }

  return (
    <FormularioBase formulario={formulario}>
      <CampoEquipo formulario={formulario} tipo="pc" equipos={equipos} />
      <FechaYTipo formulario={formulario} />
      <ComponentesCambiados
        filas={valores.componentes}
        errores={errores}
        pc={pc}
        pcs={pcs}
        reemplazos={sugerencias?.reemplazos ?? []}
        edicion={Boolean(mantenimiento)}
        onCambiar={cambiarFila}
        onQuitar={quitarFila}
        onAgregar={agregarFila}
      />
      <CampoDescripcion formulario={formulario} frases={sugerencias?.descripciones} />
      <CampoTecnico formulario={formulario} tecnicos={sugerencias?.tecnicos} />
      <Botones formulario={formulario} mantenimiento={mantenimiento} onCerrar={onCerrar} />
    </FormularioBase>
  )
}
