import { useEffect, useState } from 'react'
import AccionesRapidas from '@/components/equipos/AccionesRapidas'
import ConfirmarEliminacion from '@/components/equipos/ConfirmarEliminacion'
import HistorialMovimientos from '@/components/equipos/HistorialMovimientos'
import HistorialTelefono from '@/components/equipos/HistorialTelefono'
import ModalBaja from '@/components/equipos/ModalBaja'
import ModalCambiarAsignacion from '@/components/equipos/ModalCambiarAsignacion'
import ModalCambiarIp from '@/components/equipos/ModalCambiarIp'
import ModalCambiarTelefono from '@/components/equipos/ModalCambiarTelefono'
import ModalCambiarUbicacion from '@/components/equipos/ModalCambiarUbicacion'
import ModalIntervencion from '@/components/equipos/ModalIntervencion'
import ModalReparada from '@/components/equipos/ModalReparada'
import ModalReparacion from '@/components/equipos/ModalReparacion'
import MovimientosDeposito from '@/components/equipos/MovimientosDeposito'
import ModalUbicacionDeposito from '@/components/equipos/ModalUbicacionDeposito'
import ModalVolverAlta from '@/components/equipos/ModalVolverAlta'
import ResumenEquipo from '@/components/equipos/ResumenEquipo'
import ModalInstalarToner from '@/components/toner/ModalInstalarToner'
import TonerImpresora from '@/components/toner/TonerImpresora'
import Alert from '@/components/ui/Alert'
import ModalMantenimiento from '@/components/mantenimiento/ModalMantenimiento'
import TablaMantenimientos from '@/components/mantenimiento/TablaMantenimientos'
import Button from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Menu from '@/components/ui/Menu'
import TextoLargo from '@/components/ui/TextoLargo'
import { usePagina, usePermisos, useToast } from '@/hooks/contexto'
import { estaDeBaja, estaEnReparacion } from '@/lib/equipo'
import { fechaLarga } from '@/lib/fechas'
import { Link } from '@/lib/navegacion'
import { configDe, conMantenimiento, generoDe } from '@/lib/tipos'

/** Baja hasta el historial (de movimientos o del teléfono). */
function verHistorial() {
  const tarjeta = document.getElementById('historial')
  tarjeta?.scrollIntoView({ behavior: 'smooth' })
  tarjeta?.focus({ preventScroll: true })
}

/**
 * Ficha de un equipo de cualquier tipo, con su historial de mantenimiento. Los equipos de red y los teléfonos no
 * tienen: muestran su propio historial y «Acciones rápidas» (los de red, solo estando de alta).
 */
export default function FichaEquipo({ tipo, equipo, mantenimientos, toners = [], impresoras = [], utilizaciones = [] }) {
  const config = configDe(tipo, equipo)
  const esPc = tipo === 'pc'
  const esImpresora = tipo === 'impresora'
  const esRed = tipo === 'red'
  const esTelefono = tipo === 'telefono'
  const mantiene = conMantenimiento(config)
  const toast = useToast()
  // El visor solo consulta: no ve «Acciones», «Acciones rápidas» ni ningún botón que cambie algo.
  const { administrador, puedeEditar } = usePermisos()
  const [eliminando, setEliminando] = useState(false)
  const [ventana, setVentana] = useState({ abierta: false, mantenimiento: null })
  const [dandoDeBaja, setDandoDeBaja] = useState(false)
  const [cambiandoUbicacion, setCambiandoUbicacion] = useState(false)
  const [volviendoAlta, setVolviendoAlta] = useState(false)
  const [reparando, setReparando] = useState(false)
  const [confirmandoReparada, setConfirmandoReparada] = useState(false)
  const [moviendo, setMoviendo] = useState(false)
  const [cambiandoIp, setCambiandoIp] = useState(false)
  const [interviniendo, setInterviniendo] = useState(false)
  const [asignando, setAsignando] = useState(false)
  const [cambiandoTelefono, setCambiandoTelefono] = useState(false)
  const [cambiandoToner, setCambiandoToner] = useState(false)

  // Desde «Ver historial» de la lista se llega con #historial.
  useEffect(() => {
    if (window.location.hash === '#historial') verHistorial()
  }, [])

  usePagina({
    titulo: equipo.nombre,
    subtitulo: `N.º de inventario ${equipo.numero_inventario} · cargado el ${fechaLarga(equipo.created_at).toLowerCase()}`,
    // Un equipo de baja ya no está en la lista de su tipo: se vuelve al Depósito.
    // En los equipos de red y en PC y Servidores, la lista se abre en la pestaña de su tipo.
    volver: estaDeBaja(equipo)
      ? '/deposito'
      : esRed || (esPc && equipo.clasificacion)
        ? `${config.ruta}?clasificacion=${equipo.clasificacion}`
        : config.ruta,
  })

  const abrirMantenimiento = (mantenimiento = null) => setVentana({ abierta: true, mantenimiento })

  const g = generoDe(tipo, equipo)
  const deBaja = estaDeBaja(equipo)
  const enReparacion = estaEnReparacion(equipo)
  // El tóner solo se cambia con la impresora de alta (en el Depósito o en reparación está fuera de servicio).
  const impresoraDeAlta = esImpresora ? (impresoras.find((i) => i.id === equipo.id) ?? null) : null
  // Las bajas viejas tienen además un motivo.
  const observacionesBaja = [
    equipo.motivo_baja && `Motivo: ${equipo.motivo_baja}`,
    equipo.observacion_baja && `Observaciones: ${equipo.observacion_baja}`,
  ]
    .filter(Boolean)
    .join(' · ')

  // En los equipos de red, «Editar» y la baja van como botones; en el resto, dentro de «Acciones».
  const cambiarEstado = deBaja
    ? { etiqueta: 'Volver a dar de alta', icono: 'unarchive', onClick: () => setVolviendoAlta(true) }
    : { etiqueta: 'Dar de baja', icono: 'archive', onClick: () => setDandoDeBaja(true) }
  // Lo propio de los equipos de red de alta y de los teléfonos: va en «Acciones rápidas» y en el menú.
  const historial = { etiqueta: 'Ver historial', icono: 'history', onClick: verHistorial }
  const propias = esTelefono
    ? [
        !deBaja && { etiqueta: 'Cambiar teléfono', icono: 'swap_horiz', onClick: () => setCambiandoTelefono(true) },
        !deBaja && administrador && { etiqueta: 'Corregir asignación', icono: 'edit_location_alt', onClick: () => setAsignando(true) },
        { etiqueta: 'Registrar intervención', icono: 'build', onClick: () => setInterviniendo(true) },
        historial,
      ].filter(Boolean)
    : esRed && !deBaja
      ? [
          historial,
          { etiqueta: 'Editar ubicación', icono: 'edit_location_alt', onClick: () => setMoviendo(true) },
          { etiqueta: 'Cambiar IP', icono: 'lan', onClick: () => setCambiandoIp(true) },
        ]
      : []
  const rapidas = puedeEditar ? propias : []
  const acciones = [
    !esRed && !deBaja && { etiqueta: 'Editar', icono: 'edit', a: `${config.ruta}/${equipo.id}/editar` },
    ...rapidas,
    impresoraDeAlta
      ? { etiqueta: impresoraDeAlta.instalado ? 'Cambiar tóner' : 'Instalar tóner', icono: 'print', onClick: () => setCambiandoToner(true) }
      : null,
    (esPc || esImpresora) && !deBaja
      ? enReparacion
        ? { etiqueta: 'Marcar como reparada', icono: 'build_circle', onClick: () => setConfirmandoReparada(true) }
        : esPc
          ? { etiqueta: 'Enviar a reparación', icono: 'build_circle', onClick: () => setReparando(true) }
          : null
      : null,
    deBaja ? { etiqueta: 'Cambiar ubicación', icono: 'edit_location_alt', onClick: () => setCambiandoUbicacion(true) } : null,
    // En el Depósito, por si su IP ya la usa otro y hay que cambiarla para volver a darlo de alta.
    esRed && deBaja ? { etiqueta: 'Cambiar IP', icono: 'lan', onClick: () => setCambiandoIp(true) } : null,
    !esRed && cambiarEstado,
    ...(deBaja && administrador
      ? ['separador', { etiqueta: 'Eliminar definitivamente', icono: 'delete_forever', peligro: true, onClick: () => setEliminando(true) }]
      : []),
  ].filter((a) => a && puedeEditar)

  return (
    <div className="mx-auto flex max-w-5xl flex-col gap-5">
      <div className="flex flex-wrap justify-end gap-2">
        {puedeEditar && mantiene && !deBaja && !(esImpresora && enReparacion) && (
          <Button variante="contorno" forma="esquinas" icono={esImpresora ? 'add' : 'build'} onClick={() => abrirMantenimiento()}>
            {esImpresora ? 'Enviar a reparación' : 'Mantenimiento'}
          </Button>
        )}
        {esRed && puedeEditar && (
          <>
            {!deBaja && (
              <Button as={Link} to={`${config.ruta}/${equipo.id}/editar`} forma="esquinas" icono="edit">
                Editar
              </Button>
            )}
            <Button variante="contorno" forma="esquinas" icono={cambiarEstado.icono} onClick={cambiarEstado.onClick}>
              {cambiarEstado.etiqueta}
            </Button>
          </>
        )}
        {acciones.length > 0 && (
          <Menu items={acciones}>
            {(props) => (
              <Button variante="contorno" forma="esquinas" iconoFinal="expand_more" {...props}>
                {esRed ? 'Más opciones' : 'Acciones'}
              </Button>
            )}
          </Menu>
        )}
      </div>

      {deBaja && (
        <Alert
          tono="aviso"
          // En pantallas chicas los dos botones van debajo del texto, no al costado.
          className="max-sm:flex-wrap max-sm:[&>div:last-child]:w-full max-sm:[&>div:last-child]:pl-8"
          titulo={`${g.este} ${config.singular} está en el Depósito desde el ${fechaLarga(equipo.fecha_baja).toLowerCase()}`}
          accion={
            puedeEditar && (
              <div className="flex flex-wrap gap-2">
                <Button variante="contorno" forma="esquinas" tamano="sm" icono="edit_location_alt" onClick={() => setCambiandoUbicacion(true)}>
                  Cambiar ubicación
                </Button>
                <Button variante="contorno" forma="esquinas" tamano="sm" icono="unarchive" onClick={() => setVolviendoAlta(true)}>
                  Volver a dar de alta
                </Button>
              </div>
            )
          }
        >
          <p className="wrap-break-word">
            Ubicación: <strong className="font-semibold">{equipo.ubicacion_deposito || 'sin indicar'}</strong>
            {' · '}
            {equipo.responsable_baja ? `${g.dada} de baja por ${equipo.responsable_baja}` : 'Sin registrar quién hizo la baja'}
          </p>
          {observacionesBaja && <TextoLargo className="mt-0.5">{observacionesBaja}</TextoLargo>}
          <p className="mt-0.5">
            {mantiene ? 'Conserva su historial, pero no se le pueden registrar mantenimientos.' : 'Conserva sus datos y su historial.'}
          </p>
        </Alert>
      )}

      {enReparacion && (
        <Alert
          tono="aviso"
          titulo={`${g.este} ${config.singular} está en reparación desde el ${fechaLarga(equipo.fecha_reparacion).toLowerCase()}`}
          accion={
            puedeEditar && (
              <Button variante="contorno" forma="esquinas" tamano="sm" icono="build_circle" onClick={() => setConfirmandoReparada(true)}>
                Marcar como reparada
              </Button>
            )
          }
        >
          <TextoLargo>
            {esImpresora ? 'Problema' : 'Qué le pasa'}: {equipo.motivo_reparacion || '—'}
          </TextoLargo>
          <p className="mt-0.5">
            {esImpresora ? 'Sigue de alta: cuando vuelva del proveedor, marcala como reparada.' : 'Sigue de alta: se le pueden registrar mantenimientos.'}
          </p>
        </Alert>
      )}

      <ResumenEquipo tipo={tipo} equipo={equipo} lateral={rapidas.length > 0 && <AccionesRapidas acciones={rapidas} />} />

      {esImpresora && (
        <TonerImpresora utilizaciones={utilizaciones} puedeCambiar={Boolean(impresoraDeAlta)} onCambiar={() => setCambiandoToner(true)} />
      )}

      {mantiene && (
        <Card>
          <CardHeader
            icono="build"
            titulo="Mantenimiento"
            contador={mantenimientos.length}
            nivel={3}
          />
          {mantenimientos.length === 0 ? (
            <Vacio icono="build" titulo="Sin mantenimientos registrados" className="pt-2">
              {deBaja
                ? `${g.este} ${config.singular} está en el Depósito y no tuvo mantenimientos.`
                : puedeEditar
                  ? `Cuando se le haga un mantenimiento a ${g.este.toLowerCase()} ${config.singular}, registralo con el botón de arriba.`
                  : `${g.este} ${config.singular} todavía no tuvo mantenimientos.`}
            </Vacio>
          ) : (
            <TablaMantenimientos
              items={mantenimientos}
              tipo={equipo.tipo}
              sinPc
              onEditar={puedeEditar ? (m) => abrirMantenimiento(m) : undefined}
            />
          )}
        </Card>
      )}

      {esRed ? (
        <HistorialMovimientos movimientos={equipo.movimientos} total={equipo.movimientos_total} />
      ) : esTelefono ? (
        <HistorialTelefono movimientos={equipo.movimientos} />
      ) : (
        equipo.movimientos_total > 0 && <MovimientosDeposito movimientos={equipo.movimientos} total={equipo.movimientos_total} />
      )}

      {esRed && (
        <>
          <ModalCambiarUbicacion
            abierto={moviendo}
            onCerrar={() => setMoviendo(false)}
            equipo={equipo}
            onGuardado={() => {
              toast.exito(`Se cambió la ubicación de «${equipo.nombre}».`)
              setMoviendo(false)
            }}
          />
          <ModalCambiarIp
            abierto={cambiandoIp}
            onCerrar={() => setCambiandoIp(false)}
            equipo={equipo}
            onGuardado={() => {
              toast.exito(`Se cambió la IP de «${equipo.nombre}».`)
              setCambiandoIp(false)
            }}
          />
        </>
      )}

      {esTelefono && (
        <>
          <ModalCambiarTelefono
            abierto={cambiandoTelefono}
            onCerrar={() => setCambiandoTelefono(false)}
            equipo={equipo}
            onGuardado={() => {
              toast.exito(`Se cambió el teléfono del interno ${equipo.interno}.`)
              setCambiandoTelefono(false)
            }}
          />
          <ModalCambiarAsignacion
            abierto={asignando}
            onCerrar={() => setAsignando(false)}
            equipo={equipo}
            onGuardado={() => {
              toast.exito(`Se corrigió la asignación de «${equipo.nombre}».`)
              setAsignando(false)
            }}
          />
          <ModalIntervencion
            abierto={interviniendo}
            onCerrar={() => setInterviniendo(false)}
            equipo={equipo}
            onGuardado={() => {
              toast.exito(`Se registró la intervención de «${equipo.nombre}».`)
              setInterviniendo(false)
            }}
          />
        </>
      )}

      {esImpresora && (
        <ModalInstalarToner
          abierto={cambiandoToner}
          onCerrar={() => setCambiandoToner(false)}
          impresoras={impresoras}
          toners={toners}
          impresora={impresoraDeAlta}
          onGuardado={(_, t) => {
            toast.exito(`Se instaló ${t.marca} ${t.modelo} en «${equipo.nombre}».`)
            setCambiandoToner(false)
          }}
        />
      )}

      <ConfirmarEliminacion
        abierto={eliminando}
        onCerrar={() => setEliminando(false)}
        equipo={equipo}
        onEliminado={() => toast.exito(`Se eliminó definitivamente «${equipo.nombre}».`)}
      />

      <ModalReparacion
        abierto={reparando}
        onCerrar={() => setReparando(false)}
        equipo={equipo}
        onGuardado={() => {
          toast.exito(`«${equipo.nombre}» quedó en reparación.`)
          setReparando(false)
            }}
      />

      <ModalReparada
        abierto={confirmandoReparada}
        onCerrar={() => setConfirmandoReparada(false)}
        equipo={equipo}
        onGuardado={() => {
          toast.exito(`«${equipo.nombre}» volvió de la reparación.`)
          setConfirmandoReparada(false)
        }}
      />

      <ModalBaja
        abierto={dandoDeBaja}
        onCerrar={() => setDandoDeBaja(false)}
        equipo={equipo}
        onGuardado={() => {
          toast.exito(`«${equipo.nombre}» pasó al Depósito.`)
          setDandoDeBaja(false)
            }}
      />

      <ModalUbicacionDeposito
        abierto={cambiandoUbicacion}
        onCerrar={() => setCambiandoUbicacion(false)}
        equipo={equipo}
        onGuardado={() => {
          toast.exito(`Se cambió la ubicación de «${equipo.nombre}».`)
          setCambiandoUbicacion(false)
        }}
      />

      <ModalVolverAlta
        abierto={volviendoAlta}
        onCerrar={() => setVolviendoAlta(false)}
        equipo={equipo}
        onGuardado={() => {
          toast.exito(`«${equipo.nombre}» volvió a estar de alta.`)
          setVolviendoAlta(false)
        }}
      />

      {mantiene && (
        <ModalMantenimiento
          abierto={ventana.abierta}
          onCerrar={() => setVentana((v) => ({ ...v, abierta: false }))}
          equipo={equipo}
          mantenimiento={ventana.mantenimiento}
          onGuardado={() => {
            toast.exito(
              ventana.mantenimiento
                ? 'Se guardó el mantenimiento.'
                : esImpresora
                  ? `Se registró el envío: «${equipo.nombre}» quedó en reparación.`
                  : 'Se registró el mantenimiento.',
            )
            setVentana({ abierta: false, mantenimiento: null })
          }}
        />
      )}
    </div>
  )
}
