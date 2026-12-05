import { usePage } from '@inertiajs/react'
import { useMemo } from 'react'
import { Sugerencias } from '@/components/equipos/PasosAlta'
import Button from '@/components/ui/Button'
import { Field, Input, Select } from '@/components/ui/Campos'
import Segmented from '@/components/ui/Segmented'
import {
  ACCIONES_COMPONENTE,
  OTRO_COMPONENTE,
  REPUESTOS_FRECUENTES,
  detalleComponente,
  opcionesComponente,
  opcionesDeCampo,
  sugerido,
  textoComponente,
  valorDeLista,
} from '@/lib/equipo'
import { configDe, delEquipo, generoDe } from '@/lib/tipos'
import { normalizar } from '@/lib/utils'
import {
  Botones,
  CampoDescripcion,
  CampoEquipo,
  TecnicoTipoYFecha,
  FormularioBase,
  useFormularioMantenimiento,
} from './CamposComunes'

// Clave estable para cada fila de componentes (React la usa al agregar y quitar).
let ultimaClave = 0
const filaNueva = (f = {}) => ({
  componente: '',
  accion: 'reemplazado',
  detalle: '',
  nombre: '',
  marca: '',
  modelo: '',
  anterior: '',
  ...f,
  clave: ++ultimaClave,
})

// Al cambiar de componente se borra lo que se había cargado de por cuál se reemplazó (era de otro componente).
const SIN_DETALLE = {
  detalle: '',
  nombre: '',
  marca: '',
  modelo: '',
  otro_nombre: undefined,
  otro_marca: undefined,
  otro_modelo: undefined,
}

/**
 * Un campo del componente reemplazado (marca, tipo, capacidad o modelo) como desplegable con sus opciones y «Otro…», que
 * muestra debajo un campo de texto para escribir lo que no esté en la lista. Un valor guardado que no está en la lista
 * se muestra como «Otro…». La marca del procesador es de la que dependen sus modelos: al cambiarla se limpia el modelo.
 */
function CampoLista({ id, campo, valor: guardado, otro, error, opciones, limpiaModelo = false, onCambiar }) {
  const valor = guardado ?? ''
  const esOtro = otro ?? (valor.trim() !== '' && !opciones.some((o) => normalizar(o) === normalizar(valor)))
  const elegida = esOtro ? OTRO_COMPONENTE : (opciones.find((o) => normalizar(o) === normalizar(valor)) ?? '')
  const claveOtro = `otro_${campo.campo}`
  const alElegir = (nuevo) => {
    const cambios = nuevo === OTRO_COMPONENTE ? { [campo.campo]: '', [claveOtro]: true } : { [campo.campo]: nuevo, [claveOtro]: false }
    // Los modelos dependen de la marca: el que estaba elegido era de la otra.
    if (limpiaModelo && nuevo !== valor) Object.assign(cambios, { modelo: '', otro_modelo: false })
    onCambiar(cambios)
  }

  return (
    <Field id={id} etiqueta={campo.etiqueta} requerido={campo.requerido} error={error}>
      <Select
        id={id}
        name={id}
        value={elegida}
        onChange={(e) => alElegir(e.target.value)}
        placeholder={campo.requerido ? 'Elegí una opción…' : 'Sin marca'}
        opciones={[...opciones.map((o) => ({ valor: o, etiqueta: o })), { valor: OTRO_COMPONENTE, etiqueta: 'Otro…' }]}
        invalido={Boolean(error) && !esOtro}
        aria-required={campo.requerido || undefined}
        aria-invalid={error && !esOtro ? true : undefined}
        aria-describedby={error && !esOtro ? `${id}-error` : undefined}
      />
      {esOtro && (
        <Input
          id={`${id}-otro`}
          name={`${id}-otro`}
          value={valor}
          onChange={(e) => onCambiar({ [campo.campo]: e.target.value, [claveOtro]: true })}
          placeholder="Escribí cuál"
          maxLength={60}
          autoComplete="off"
          aria-label={`${campo.etiqueta}: escribí cuál`}
          invalido={Boolean(error)}
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? `${id}-error` : undefined}
        />
      )}
    </Field>
  )
}

/**
 * Una fila de «Componentes cambiados»: qué componente (un desplegable), si se reemplazó o se reparó y, si se reemplazó,
 * por cuál. El procesador, la RAM y el disco piden sus campos, como en el alta de la PC; los otros, un texto libre.
 */
function FilaComponente({ fila, indice, errores, pc, pcs, reemplazos, edicion, onCambiar, onQuitar }) {
  const id = (campo) => `componentes.${indice}.${campo}`
  const reemplazado = fila.accion === 'reemplazado'
  // «la PC» o «el servidor», según el equipo elegido.
  const laPc = generoDe('pc', pc).nombre
  const opciones = useMemo(() => opcionesComponente((pc?.componentes ?? []).map((c) => c.tipo)), [pc])
  const deLista = valorDeLista(fila.componente, opciones)
  // «Otro componente…»: se eligió esa opción, o el componente guardado no está en la lista.
  const esOtro = fila.otro ?? (fila.componente.trim() !== '' && !deLista)
  const principal = esOtro ? null : sugerido(fila.componente)
  // Un mantenimiento viejo reemplazó el procesador, la RAM o el disco con un texto libre: se edita igual, sin pedir campos.
  const deMantenimientoViejo = edicion && principal && !fila.nombre && !fila.marca && !fila.modelo && Boolean(fila.detalle)
  const conCampos = principal && !deMantenimientoViejo
  const actual = pc?.componentes?.find((c) => normalizar(c.tipo) === normalizar(fila.componente))
  const tenia = edicion ? fila.anterior : textoComponente(actual)
  // Para «Por cuál se reemplazó» en texto: lo ya escrito en otros mantenimientos de ese componente, lo que tienen otras
  // PC y los repuestos habituales, para que siempre haya algo que elegir.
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
  const elegir = (valor) =>
    onCambiar(
      fila.clave,
      valor === OTRO_COMPONENTE ? { ...SIN_DETALLE, otro: true, componente: '' } : { ...SIN_DETALLE, otro: false, componente: valor },
    )

  return (
    <li className="rounded-xl border border-line-soft p-3.5">
      <Field id={id(esOtro ? 'opcion' : 'componente')} etiqueta="Componente" requerido error={esOtro ? undefined : errorComponente}>
        <Select
          id={id(esOtro ? 'opcion' : 'componente')}
          value={esOtro ? OTRO_COMPONENTE : (deLista ?? '')}
          onChange={(e) => elegir(e.target.value)}
          opciones={opciones}
          placeholder="Elegí un componente"
          invalido={Boolean(errorComponente) && !esOtro}
          aria-invalid={errorComponente && !esOtro ? true : undefined}
          aria-describedby={errorComponente && !esOtro ? `${id('componente')}-error` : undefined}
        />
      </Field>

      {esOtro && (
        <Field id={id('componente')} etiqueta="Cuál es el componente" requerido error={errorComponente && 'Indicá qué componente es.'} className="mt-3">
          <Input
            id={id('componente')}
            value={fila.componente}
            onChange={(e) => onCambiar(fila.clave, 'componente', e.target.value)}
            placeholder="Ej.: Placa serial"
            maxLength={80}
            autoComplete="off"
            invalido={Boolean(errorComponente)}
            aria-invalid={errorComponente ? true : undefined}
            aria-describedby={errorComponente ? `${id('componente')}-error` : undefined}
          />
        </Field>
      )}

      <Segmented
        className="mt-3"
        etiqueta="Qué se hizo con el componente"
        opciones={ACCIONES_COMPONENTE}
        valor={fila.accion}
        onCambiar={(accion) => onCambiar(fila.clave, 'accion', accion)}
      />

      {reemplazado && conCampos && (
        <fieldset className="mt-3 min-w-0">
          <legend className="mb-2 text-sm font-semibold text-title">Por cuál se reemplazó</legend>
          <div className={`grid gap-3 ${principal.campos.length > 2 ? 'sm:grid-cols-3' : 'sm:grid-cols-2'}`}>
            {principal.campos.map((campo) => (
              <CampoLista
                key={campo.campo}
                id={id(campo.campo)}
                campo={campo}
                valor={fila[campo.campo]}
                otro={fila[`otro_${campo.campo}`]}
                error={errores[id(campo.campo)]}
                opciones={opcionesDeCampo(pcs, fila.componente, campo.campo, fila.marca)}
                limpiaModelo={campo.campo === 'marca' && principal.campos.some((c) => c.porMarca)}
                onCambiar={(cambios) => onCambiar(fila.clave, cambios)}
              />
            ))}
          </div>
        </fieldset>
      )}

      {reemplazado && !conCampos && (
        <Field id={id('detalle')} etiqueta="Por cuál se reemplazó" requerido error={errorDetalle} className="mt-3">
          <Input
            id={id('detalle')}
            value={fila.detalle}
            onChange={(e) => onCambiar(fila.clave, 'detalle', e.target.value)}
            placeholder="Escribí marca y modelo, por ejemplo: Fuente 500 W"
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

      <div className="mt-2 flex items-start justify-between gap-3">
        <p className="text-[13px] text-muted">
          {!reemplazado
            ? `Queda anotado en el historial; la ficha ${delEquipo(configDe('pc', pc))} no cambia.`
            : tenia
              ? `Tenía: ${tenia}`
              : !edicion && fila.componente.trim() && pc
                ? `${laPc.charAt(0).toUpperCase() + laPc.slice(1)} no lo tenía cargado: se agrega a sus componentes.`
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
  const deLaPc = delEquipo(configDe('pc', pc))
  return (
    <fieldset className="flex flex-col gap-3">
      <div>
        <legend className="text-sm font-semibold text-title">
          Componentes cambiados <span className="font-normal text-muted">(opcional)</span>
        </legend>
        <p className="mt-1 text-[13px] text-muted">
          {edicion
            ? `Los cambios acá no modifican los componentes ${deLaPc}.`
            : `Si se arregló o se reemplazó algo, anotalo. Lo reemplazado se actualiza en la ficha ${deLaPc}.`}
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

/** Mantenimiento de una PC: técnico, tipo, fecha, componentes cambiados y qué se hizo. */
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
  // `campoFila` es el nombre de un campo (con su `valor`) o un objeto con varios campos a la vez.
  const cambiarFila = (clave, campoFila, valor) => {
    const cambios = typeof campoFila === 'object' ? campoFila : { [campoFila]: valor }
    setValores((v) => ({ ...v, componentes: v.componentes.map((c) => (c.clave === clave ? { ...c, ...cambios } : c)) }))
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
      <TecnicoTipoYFecha formulario={formulario} tecnicos={sugerencias?.tecnicos} />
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
      <Botones formulario={formulario} mantenimiento={mantenimiento} onCerrar={onCerrar} />
    </FormularioBase>
  )
}
