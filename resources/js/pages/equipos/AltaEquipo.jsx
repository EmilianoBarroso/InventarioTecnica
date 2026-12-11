import { useEffect, useMemo, useRef, useState } from 'react'
import { useLocation, useNavigate } from '@/lib/navegacion'
import AvisoCoincidencias from '@/components/equipos/AvisoCoincidencias'
import { PasoComponentes, PasoDatos, PasoUbicacion } from '@/components/equipos/PasosAlta'
import ResumenEquipo from '@/components/equipos/ResumenEquipo'
import ModalMantenimiento from '@/components/mantenimiento/ModalMantenimiento'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Confirmar } from '@/components/ui/Modal'
import Pasos from '@/components/ui/Pasos'
import { usePagina, useToast } from '@/hooks/contexto'
import { useFormulario } from '@/hooks/useFormulario'
import { buscarCoincidencias } from '@/lib/duplicados'
import {
  CLASIFICACIONES,
  CLASIFICACIONES_RED,
  COMPONENTES_SUGERIDOS,
  PRINCIPALES,
  componenteVacio,
  esServidor,
  indicesPrincipales,
  sugerido,
} from '@/lib/equipo'
import { configDe, delEquipo, TIPOS, erroresComponentes, erroresDatos, erroresUbicacion, generoDe, valoresVacios } from '@/lib/tipos'
import { normalizar } from '@/lib/utils'
import { equiposApi } from '@/services/equipos'

// Clave estable para cada componente de la lista (React la usa al agregar y quitar).
let ultimaClave = 0
const conClave = (c) => ({ ...componenteVacio(), ...c, clave: ++ultimaClave, libre: !sugerido(c.tipo) })

function pasosDe(config) {
  return [
    // El paso 1 incluye la ubicación (área) junto a los datos del equipo.
    config.pasoDatos,
    ...(config.conComponentes ? [{ titulo: 'Componentes', descripcion: 'Procesador y otros' }] : []),
    { titulo: 'Resumen', descripcion: 'Revisá y guardá' },
  ]
}

/**
 * Con qué clasificación arranca el alta, según el filtro o la pestaña de la lista (`?clasificacion=`). Entrando directo,
 * una PC es «PC» y a un equipo de red no le viene ninguna.
 */
function clasificacionInicial(tipo, pedida) {
  const lista = tipo === 'pc' ? CLASIFICACIONES : CLASIFICACIONES_RED
  if (lista.some((c) => c.valor === pedida)) return pedida
  return tipo === 'pc' ? 'pc' : ''
}

function valoresIniciales(tipo, equipo, pedida) {
  const config = TIPOS[tipo]
  const valores = valoresVacios(tipo)
  if (tipo === 'pc' || tipo === 'red') {
    valores.clasificacion = clasificacionInicial(tipo, pedida)
    valores.ubicacion_fisica = equipo?.ubicacion_fisica ?? ''
  }
  if (equipo) {
    for (const c of config.campos) valores[c.campo] = equipo[c.campo] ?? ''
    valores.area = equipo.area
    valores.sector = equipo.sector
  }
  if (config.conComponentes) {
    const cargados = equipo ? equipo.componentes.map(conClave) : []
    // Los principales que falten (por ejemplo, una PC cargada antes sin procesador) aparecen vacíos para completarlos.
    const faltan = PRINCIPALES.filter((p) => !cargados.some((c) => normalizar(c.tipo) === normalizar(p.tipo)))
    const iniciales = equipo ? [] : COMPONENTES_SUGERIDOS.filter((s) => s.inicial && !s.principal)
    const todos = cargados.concat([...faltan, ...iniciales].map((s) => conClave(componenteVacio(s.tipo))))
    // Los principales primero y en su orden (procesador, RAM, disco), así se guardan como se ven.
    const principales = indicesPrincipales(todos)
    valores.componentes = [...principales.map((i) => todos[i]), ...todos.filter((_, i) => !principales.includes(i))]
  }
  return valores
}

/** Para comparar si hubo cambios, sin las claves internas. */
const huella = ({ componentes = [], ...resto }) =>
  JSON.stringify({
    ...resto,
    componentes: componentes.map(({ tipo, nombre, marca, modelo }) => ({ tipo, nombre, marca, modelo })),
  })

const enfocarLuego = (id) => setTimeout(() => document.getElementById(id)?.focus(), 60)

/** Antes de guardar un equipo nuevo de «PC y Servidores» o de red: lo que se eligió después no se puede cambiar. */
function AvisoClasificacion({ tipo, valores }) {
  if (tipo === 'red') {
    return (
      <Alert tono="aviso">
        Se va a guardar como <strong className="font-semibold">{configDe(tipo, valores).singular}</strong>. Después no se
        puede cambiar el tipo de equipo: si está mal, volvé al paso 1 y cambialo ahora. Una vez guardado, para corregirlo
        hay que darlo de baja, que el administrador lo elimine y volver a cargarlo.
      </Alert>
    )
  }
  const servidor = esServidor(valores)
  return (
    <Alert tono="aviso">
      Se va a guardar como <strong className="font-semibold">{servidor ? 'servidor' : 'PC'}</strong>. Después no se puede
      pasar a {servidor ? 'PC' : 'servidor'}: si está mal, volvé al paso 1 y cambialo ahora. Una vez{' '}
      {servidor ? 'guardado' : 'guardada'}, para corregirlo hay que darlo de baja, que el administrador lo elimine y volver
      a cargarlo.
    </Alert>
  )
}

function Asistente({ tipo, equipo, ubicaciones, toners, mismos }) {
  const navigate = useNavigate()
  const toast = useToast()
  const edicion = Boolean(equipo)
  const [paraMantenimiento, setParaMantenimiento] = useState(null)
  const [confirmadaClave, setConfirmadaClave] = useState('')

  const { search } = useLocation()
  const [inicio] = useState(() => valoresIniciales(tipo, equipo, new URLSearchParams(search).get('clasificacion')))
  const form = useFormulario(inicio)
  const { valores, setValores, errores, setErrores, errorGeneral, setErrorGeneral, enviando, setEnviando } = form
  // Las palabras cambian si se está cargando un servidor o según el tipo de equipo de red.
  const config = configDe(tipo, valores)
  const pasos = pasosDe(config)
  const RESUMEN = pasos.length - 1
  const PASO_COMPONENTES = config.conComponentes ? 1 : -1

  const [paso, setPaso] = useState(0)
  const [alcanzado, setAlcanzado] = useState(edicion ? RESUMEN : 0)
  const [confirmarSalida, setConfirmarSalida] = useState(false)
  const tituloPaso = useRef(null)
  const montado = useRef(false)
  const sucio = huella(valores) !== huella(inicio)

  // Si lo escrito es igual o se parece a un equipo ya cargado del mismo tipo, se avisa (para no repetir el mismo equipo).
  const coincidencias = useMemo(
    () => buscarCoincidencias(valores, mismos, equipo?.id ?? null, tipo),
    [tipo, valores, mismos, equipo?.id],
  )
  const g = generoDe(tipo, valores)
  const clave = coincidencias.map((c) => c.equipo.id).join(',')
  // En el alta, si hay parecidas hay que confirmar que es otra PC antes de guardar.
  const pendienteConfirmar = !edicion && coincidencias.length > 0 && confirmadaClave !== clave

  // En los equipos de red y en PC y Servidores, la lista se abre en la pestaña de lo que se estaba cargando.
  const lista =
    (tipo === 'red' || tipo === 'pc') && valores.clasificacion ? `${config.ruta}?clasificacion=${valores.clasificacion}` : config.ruta
  const volver = edicion ? `${config.ruta}/${equipo.id}` : lista

  usePagina({
    titulo: edicion ? config.editar : config.nueva,
    subtitulo: edicion
      ? `${equipo.nombre} · ${equipo.numero_inventario}`
      : `Cargá ${config.articulo} ${config.singular} en ${pasos.length} pasos`,
    volver,
  })

  // Al cambiar de paso: arriba de todo y foco en el título (para lectores de pantalla).
  useEffect(() => {
    if (!montado.current) {
      montado.current = true
      return
    }
    window.scrollTo({ top: 0, behavior: 'smooth' })
    tituloPaso.current?.focus({ preventScroll: true })
  }, [paso])

  // Avisa antes de cerrar la pestaña con datos sin guardar.
  useEffect(() => {
    if (!sucio) return
    const avisar = (e) => e.preventDefault()
    window.addEventListener('beforeunload', avisar)
    return () => window.removeEventListener('beforeunload', avisar)
  }, [sucio])

  const ir = (destino) => {
    setErrorGeneral('')
    setPaso(destino)
    setAlcanzado((a) => Math.max(a, destino))
  }

  /** En qué paso está cada campo (para volver al paso con el error). */
  const pasoDelCampo = (campo) => (campo.startsWith('componentes') ? PASO_COMPONENTES : 0)

  const mostrarErrores = (encontrados) => {
    setErrores(encontrados)
    const primero = Object.keys(encontrados)[0]
    setPaso(pasoDelCampo(primero))
    enfocarLuego(primero)
  }

  // --- Ubicación (área y sector) ---------------------------------------------
  const sacarErrores = (...campos) =>
    setErrores((e) => {
      if (!campos.some((c) => e[c])) return e
      const resto = { ...e }
      for (const c of campos) delete resto[c]
      return resto
    })

  // Cada área tiene sus sectores: si cambia el área, el sector se vacía y hay que elegir otro.
  const elegirArea = (area, nueva) => {
    setValores((v) =>
      v.area === area && v.area_nueva === nueva ? v : { ...v, area, area_nueva: nueva, sector: '', sector_nuevo: false },
    )
    sacarErrores('area', 'sector')
  }

  const elegirSector = (sector, nuevo) => {
    setValores((v) => ({ ...v, sector, sector_nuevo: nuevo }))
    sacarErrores('sector')
  }

  // --- Componentes -------------------------------------------------------
  const cambiarComponente = (clave, campo, valor) => {
    const indice = valores.componentes.findIndex((c) => c.clave === clave)
    setValores((v) => ({
      ...v,
      componentes: v.componentes.map((c) => (c.clave === clave ? { ...c, [campo]: valor } : c)),
    }))
    const claveError = `componentes.${indice}.${campo}`
    if (errores[claveError]) {
      setErrores((e) => {
        const resto = { ...e }
        delete resto[claveError]
        return resto
      })
    }
  }

  const quitarComponente = (clave) => {
    setValores((v) => ({ ...v, componentes: v.componentes.filter((c) => c.clave !== clave) }))
    setErrores((e) => Object.fromEntries(Object.entries(e).filter(([k]) => !k.startsWith('componentes.'))))
  }

  const agregarComponente = (nombre) => {
    const indice = valores.componentes.length
    setValores((v) => ({ ...v, componentes: [...v.componentes, conClave(componenteVacio(nombre))] }))
    // El primer campo del componente: «Tipo de memoria» en la RAM, la marca en los otros, qué es en «Otro componente».
    enfocarLuego(`componentes.${indice}.${nombre ? (sugerido(nombre)?.campos?.[0].campo ?? 'marca') : 'tipo'}`)
  }

  // --- Avanzar / guardar -------------------------------------------------
  const avanzar = async (evento) => {
    evento.preventDefault()
    setErrorGeneral('')

    if (paso === 0) {
      const encontrados = { ...erroresDatos(tipo, valores), ...erroresUbicacion(tipo, valores) }
      // Al editar no se revisa lo que no se puede cambiar (ver `fijosAlEditar` de cada tipo).
      if (edicion && config.fijosAlEditar) {
        for (const fijo of Object.keys(config.fijosAlEditar)) {
          for (const campo of fijo === 'ubicacion' ? ['area', 'sector', 'ubicacion_fisica'] : [fijo]) delete encontrados[campo]
        }
      }
      if (Object.keys(encontrados).length) return mostrarErrores(encontrados)
      setEnviando(true)
      try {
        await equiposApi.verificar(tipo, valores, equipo?.id)
      } catch (error) {
        setEnviando(false)
        if (error.errores) {
          mostrarErrores(error.errores)
          return setErrorGeneral(error.general ?? '')
        }
        return setErrorGeneral(error.message)
      }
      setEnviando(false)
      return ir(1)
    }

    if (paso === PASO_COMPONENTES) {
      const encontrados = erroresComponentes(valores)
      if (Object.keys(encontrados).length) return mostrarErrores(encontrados)
      return ir(RESUMEN)
    }

    if (pendienteConfirmar) return setErrorGeneral(`Confirmá que es ${g.otra} ${config.singular} antes de guardar${config.articulo === 'la' ? 'la' : 'lo'}.`)

    setEnviando(true)
    try {
      // Al guardar, Laravel redirige a la ficha del equipo.
      if (edicion) await equiposApi.actualizar(equipo.id, valores)
      else await equiposApi.crear(tipo, valores)
      toast.exito(
        edicion
          ? `Se guardaron los cambios ${delEquipo(config)}.`
          : `Se guardó ${config.articulo} ${config.singular}.`,
      )
    } catch (error) {
      setEnviando(false)
      if (error.errores) {
        mostrarErrores(error.errores)
        setErrorGeneral(error.general ?? '')
      } else setErrorGeneral(error.message || 'No se pudo guardar. Probá de nuevo en unos minutos.')
    }
  }

  const cancelar = () => (sucio ? setConfirmarSalida(true) : navigate(volver))

  return (
    <div className="mx-auto flex max-w-5xl flex-col gap-5">
      <Card className="px-4 py-4 sm:px-5">
        <Pasos pasos={pasos} actual={paso} alcanzado={alcanzado} onIr={ir} />
      </Card>

      <form onSubmit={avanzar} noValidate className="flex flex-col gap-5">
        <h2 ref={tituloPaso} tabIndex={-1} className="sr-only">
          Paso {paso + 1} de {pasos.length}: {pasos[paso].titulo}
        </h2>

        {errorGeneral && (
          <Alert tono="error" titulo="No se pudo continuar">
            {errorGeneral}
          </Alert>
        )}

        {paso === 0 && (
          <>
            <PasoDatos
              tipo={tipo}
              edicion={edicion}
              form={form}
              toners={toners}
              equipos={mismos}
              coincidencias={coincidencias}
              onMantenimiento={setParaMantenimiento}
            />
            <PasoUbicacion
              tipo={tipo}
              edicion={edicion}
              form={form}
              ubicaciones={ubicaciones}
              onElegirArea={elegirArea}
              onElegirSector={elegirSector}
            />
          </>
        )}
        {paso === PASO_COMPONENTES && (
          <PasoComponentes
            config={config}
            componentes={valores.componentes}
            errores={errores}
            pcs={mismos}
            onCambiar={cambiarComponente}
            onQuitar={quitarComponente}
            onAgregar={agregarComponente}
          />
        )}
        {paso === RESUMEN && (
          <>
            {pendienteConfirmar ? (
              <AvisoCoincidencias
                tipo={tipo}
                coincidencias={coincidencias}
                onMantenimiento={setParaMantenimiento}
                pie={
                  <div className="mt-3 flex flex-wrap items-center gap-2 border-t border-current/20 pt-3">
                    <span className="text-sm font-semibold">¿Seguro que es {g.otra} {config.singular}?</span>
                    <Button variante="secundario" forma="esquinas" tamano="sm" icono="check" onClick={() => setConfirmadaClave(clave)}>
                      Sí, es {g.otra} {config.singular}
                    </Button>
                  </div>
                }
              />
            ) : (
              <Alert tono="info">
                {!edicion && coincidencias.length > 0
                  ? `Confirmaste que es ${g.otra} ${config.singular}, distint${config.articulo === 'la' ? 'a' : 'o'} de lo que se le parecía. Revisá lo cargado antes de guardar.`
                  : 'Revisá lo cargado antes de guardar. Con «Editar» volvés a cualquier paso sin perder nada.'}
              </Alert>
            )}
            <ResumenEquipo tipo={tipo} equipo={valores} onEditar={ir} toners={toners} edicion={edicion} />
            {(tipo === 'pc' || tipo === 'red') && !edicion && <AvisoClasificacion tipo={tipo} valores={valores} />}
          </>
        )}

        <div className="flex flex-wrap items-center gap-3 pt-1">
          {paso > 0 && (
            <Button variante="contorno" forma="esquinas" icono="arrow_back" onClick={() => ir(paso - 1)} disabled={enviando}>
              Anterior
            </Button>
          )}
          <div className="ml-auto flex flex-wrap items-center gap-2">
            <Button variante="fantasma" onClick={cancelar} disabled={enviando}>
              Cancelar
            </Button>
            {paso < RESUMEN ? (
              <Button type="submit" forma="esquinas" iconoFinal="arrow_forward" cargando={enviando}>
                Siguiente
              </Button>
            ) : (
              <Button type="submit" icono="save" cargando={enviando} disabled={pendienteConfirmar}>
                {edicion ? 'Guardar los cambios' : `Guardar ${config.articulo} ${config.singular}`}
              </Button>
            )}
          </div>
        </div>
      </form>

      {/* Fuera del <form>: su propio formulario no puede ir adentro del del asistente. */}
      <ModalMantenimiento
        abierto={Boolean(paraMantenimiento)}
        onCerrar={() => setParaMantenimiento(null)}
        equipo={paraMantenimiento}
        onGuardado={() => {
          toast.exito(`Se registró el mantenimiento de «${paraMantenimiento.nombre}».`)
          navigate(`${config.ruta}/${paraMantenimiento.id}`)
        }}
      />

      <Confirmar
        abierto={confirmarSalida}
        onCerrar={() => setConfirmarSalida(false)}
        onConfirmar={() => navigate(volver)}
        titulo="Descartar lo cargado"
        textoConfirmar="Descartar"
      >
        {edicion
          ? 'Los cambios que hiciste no se van a guardar.'
          : `Lo que cargaste ${delEquipo(config)} no se va a guardar.`}
      </Confirmar>
    </div>
  )
}

/** Alta por pasos (/…/nuevo) y edición con el mismo asistente (/…/:id/editar). Los datos llegan con la página. */
export default function AltaEquipo({ tipo, equipo, ubicaciones, toners, equipos }) {
  return (
    <Asistente
      key={`${tipo}-${equipo?.id ?? 'nuevo'}`}
      tipo={tipo}
      equipo={equipo}
      ubicaciones={ubicaciones}
      toners={toners}
      mismos={equipos}
    />
  )
}
