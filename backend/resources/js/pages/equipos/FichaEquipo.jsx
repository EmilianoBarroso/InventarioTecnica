import { useState } from 'react'
import ModalBaja from '@/components/equipos/ModalBaja'
import ModalReparacion from '@/components/equipos/ModalReparacion'
import ResumenEquipo from '@/components/equipos/ResumenEquipo'
import Alert from '@/components/ui/Alert'
import ModalMantenimiento from '@/components/mantenimiento/ModalMantenimiento'
import TablaMantenimientos from '@/components/mantenimiento/TablaMantenimientos'
import Button from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Menu from '@/components/ui/Menu'
import { Confirmar } from '@/components/ui/Modal'
import TextoLargo from '@/components/ui/TextoLargo'
import { usePagina, useToast } from '@/hooks/contexto'
import { estaDeBaja, estaEnReparacion } from '@/lib/equipo'
import { fechaLarga } from '@/lib/fechas'
import { TIPOS, generoDe } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'

/** Ficha de un equipo de cualquier tipo. En las PC suma el historial de mantenimiento. */
export default function FichaEquipo({ tipo, equipo, mantenimientos }) {
  const config = TIPOS[tipo]
  const esPc = tipo === 'pc'
  const esImpresora = tipo === 'impresora'
  const toast = useToast()
  const [confirmando, setConfirmando] = useState(false)
  const [eliminando, setEliminando] = useState(false)
  const [ventana, setVentana] = useState({ abierta: false, mantenimiento: null })
  const [dandoDeBaja, setDandoDeBaja] = useState(false)
  const [confirmandoAlta, setConfirmandoAlta] = useState(false)
  const [dandoDeAlta, setDandoDeAlta] = useState(false)
  const [reparando, setReparando] = useState(false)
  const [confirmandoReparada, setConfirmandoReparada] = useState(false)
  const [marcandoReparada, setMarcandoReparada] = useState(false)

  usePagina({
    titulo: equipo.nombre,
    subtitulo: `N.º de inventario ${equipo.numero_inventario} · cargado el ${fechaLarga(equipo.created_at).toLowerCase()}`,
    volver: config.ruta,
  })

  const eliminar = async () => {
    setEliminando(true)
    try {
      await equiposApi.eliminar(equipo.id)
      toast.exito(`Se eliminó «${equipo.nombre}».`)
    } catch (e) {
      setEliminando(false)
      toast.error(e.message || 'No se pudo eliminar.')
    }
  }

  const darDeAlta = async () => {
    setDandoDeAlta(true)
    try {
      await equiposApi.darDeAlta(equipo.id)
      toast.exito(`«${equipo.nombre}» volvió a estar de alta.`)
    } catch (e) {
      toast.error(e.message || 'No se pudo dar de alta.')
    } finally {
      setDandoDeAlta(false)
      setConfirmandoAlta(false)
    }
  }

  const marcarReparada = async () => {
    setMarcandoReparada(true)
    try {
      await equiposApi.marcarReparada(equipo.id)
      toast.exito(`«${equipo.nombre}» volvió de la reparación.`)
    } catch (e) {
      toast.error(e.message || 'No se pudo marcar como reparada.')
    } finally {
      setMarcandoReparada(false)
      setConfirmandoReparada(false)
    }
  }

  const abrirMantenimiento = (mantenimiento = null) => setVentana({ abierta: true, mantenimiento })


  const g = generoDe(tipo)
  const deBaja = estaDeBaja(equipo)
  const enReparacion = estaEnReparacion(equipo)

  return (
    <div className="mx-auto flex max-w-5xl flex-col gap-5">
      <div className="flex flex-wrap justify-end gap-2">
        {!deBaja && (
          <Button variante="contorno" forma="esquinas" icono="build" onClick={() => abrirMantenimiento()}>
            Mantenimiento
          </Button>
        )}
        <Menu
          items={[
            { etiqueta: 'Editar', icono: 'edit', a: `${config.ruta}/${equipo.id}/editar` },
            (esPc || esImpresora) && !deBaja
              ? enReparacion
                ? { etiqueta: 'Marcar como reparada', icono: 'build_circle', onClick: () => setConfirmandoReparada(true) }
                : esPc
                  ? { etiqueta: 'Enviar a reparación', icono: 'build_circle', onClick: () => setReparando(true) }
                  : null
              : null,
            deBaja
              ? { etiqueta: 'Volver a dar de alta', icono: 'unarchive', onClick: () => setConfirmandoAlta(true) }
              : { etiqueta: 'Dar de baja', icono: 'archive', onClick: () => setDandoDeBaja(true) },
            'separador',
            { etiqueta: 'Eliminar', icono: 'delete', peligro: true, onClick: () => setConfirmando(true) },
          ]}
        >
          {(props) => (
            <Button variante="contorno" forma="esquinas" iconoFinal="expand_more" {...props}>
              Acciones
            </Button>
          )}
        </Menu>
      </div>

      {deBaja && (
        <Alert
          tono="aviso"
          titulo={`${g.este} ${config.singular} está de baja desde el ${fechaLarga(equipo.fecha_baja).toLowerCase()}`}
          accion={
            <Button variante="contorno" forma="esquinas" tamano="sm" icono="unarchive" onClick={() => setConfirmandoAlta(true)}>
              Volver a dar de alta
            </Button>
          }
        >
          <TextoLargo>
            Motivo: {equipo.motivo_baja || '—'}
            {equipo.observacion_baja ? ` · ${equipo.observacion_baja.replace(/[.\s]+$/, '')}` : ''}.
          </TextoLargo>
          <p className="mt-0.5">Conserva su historial, pero no se le pueden registrar mantenimientos.</p>
        </Alert>
      )}

      {enReparacion && (
        <Alert
          tono="aviso"
          titulo={`${g.este} ${config.singular} está en reparación desde el ${fechaLarga(equipo.fecha_reparacion).toLowerCase()}`}
          accion={
            <Button variante="contorno" forma="esquinas" tamano="sm" icono="build_circle" onClick={() => setConfirmandoReparada(true)}>
              Marcar como reparada
            </Button>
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

      <ResumenEquipo tipo={tipo} equipo={equipo} />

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
              ? `${g.este} ${config.singular} está de baja y no tuvo mantenimientos.`
              : `Cuando se le haga un mantenimiento a ${g.este.toLowerCase()} ${config.singular}, registralo con el botón de arriba.`}
          </Vacio>
        ) : (
          <TablaMantenimientos
            items={mantenimientos}
            tipo={equipo.tipo}
            sinPc
            onEditar={(m) => abrirMantenimiento(m)}
          />
        )}
      </Card>

      <Confirmar
        abierto={confirmando}
        onCerrar={() => !eliminando && setConfirmando(false)}
        onConfirmar={eliminar}
        cargando={eliminando}
        titulo={`Eliminar ${config.articulo} ${config.singular}`}
        textoConfirmar="Eliminar"
        icono="delete"
      >
        Vas a eliminar <strong className="font-semibold text-title">{equipo.nombre}</strong>
        {esPc ? ', con todos sus componentes y su historial de mantenimiento' : ', con su historial de mantenimiento'}. No se puede deshacer.{' '}
        {!deBaja && `Si dejó de usarse, conviene dar${config.articulo === 'la' ? 'la' : 'lo'} de baja: así se conserva el historial.`}
      </Confirmar>

      <ModalReparacion
        abierto={reparando}
        onCerrar={() => setReparando(false)}
        equipo={equipo}
        onGuardado={() => {
          toast.exito(`«${equipo.nombre}» quedó en reparación.`)
          setReparando(false)
            }}
      />

      <Confirmar
        abierto={confirmandoReparada}
        onCerrar={() => !marcandoReparada && setConfirmandoReparada(false)}
        onConfirmar={marcarReparada}
        cargando={marcandoReparada}
        titulo="Marcar como reparada"
        textoConfirmar="Marcar como reparada"
        variante="primario"
        icono="build_circle"
      >
        Va a volver a estar en servicio. Si le hiciste algo, registrale el mantenimiento.
      </Confirmar>

      <ModalBaja
        abierto={dandoDeBaja}
        onCerrar={() => setDandoDeBaja(false)}
        equipo={equipo}
        onGuardado={() => {
          toast.exito(`«${equipo.nombre}» quedó de baja.`)
          setDandoDeBaja(false)
            }}
      />

      <Confirmar
        abierto={confirmandoAlta}
        onCerrar={() => !dandoDeAlta && setConfirmandoAlta(false)}
        onConfirmar={darDeAlta}
        cargando={dandoDeAlta}
        titulo="Volver a dar de alta"
        textoConfirmar="Dar de alta"
        variante="primario"
        icono="unarchive"
      >
        Va a volver a aparecer en la lista y se le podrán registrar mantenimientos.
      </Confirmar>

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
    </div>
  )
}
