import { useMemo, useState } from 'react'
import ModalAreaNueva from '@/components/tecnicos/ModalAreaNueva'
import { ModalContrasena, ModalTecnico } from '@/components/tecnicos/ModalesTecnico'
import Badge from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Buscador, Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { MenuFila } from '@/components/ui/Menu'
import { Confirmar } from '@/components/ui/Modal'
import Paginacion from '@/components/ui/Paginacion'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { usePagina, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { numero } from '@/lib/numeros'
import { coincide } from '@/lib/utils'
import { tecnicosApi } from '@/services/tecnicos'

const FILTROS = { q: '', rol: '', estado: 'activos' }

const ESTADOS = [
  { valor: 'activos', etiqueta: 'Activos' },
  { valor: 'desactivados', etiqueta: 'Desactivados' },
  { valor: 'todos', etiqueta: 'Todos' },
]

/** Técnicos: los usuarios del sistema (solo el administrador). Se desactivan; los Usuario y Visor también se eliminan. */
export default function Tecnicos({ tecnicos, roles, ubicaciones }) {
  usePagina({
    titulo: 'Técnicos',
    subtitulo: 'Quiénes usan el sistema y quiénes pueden figurar como técnico',
  })
  const toast = useToast()
  const [f, setFiltro] = useFiltros(FILTROS)
  const [edicion, setEdicion] = useState({ abierta: false, tecnico: null })
  const [contrasena, setContrasena] = useState({
    abierta: false,
    tecnico: null,
  })
  const [aDesactivar, setADesactivar] = useState(null)
  const [areaNueva, setAreaNueva] = useState(false)
  const [desactivando, setDesactivando] = useState(false)
  const [aEliminar, setAEliminar] = useState(null)
  const [eliminando, setEliminando] = useState(false)

  const filtrados = useMemo(
    () =>
      tecnicos.filter(
        (t) =>
          coincide(f.q, t.nombre, t.email) &&
          (!f.rol || t.rol === f.rol) &&
          (f.estado === 'todos' || (f.estado === 'activos') === t.activo),
      ),
    [tecnicos, f.q, f.rol, f.estado],
  )
  const { items: pagina, pagina: actual, total } = paginar(filtrados, f.pagina, POR_PAGINA)

  const desactivar = async () => {
    setDesactivando(true)
    try {
      await tecnicosApi.desactivar(aDesactivar.id)
      toast.exito(`Se desactivó a ${aDesactivar.nombre}.`)
    } catch (e) {
      toast.error(e.message || 'No se pudo desactivar al técnico.')
    } finally {
      setADesactivar(null)
      setDesactivando(false)
    }
  }

  const eliminar = async () => {
    setEliminando(true)
    try {
      await tecnicosApi.eliminar(aEliminar.id)
      toast.exito(`Se eliminó a ${aEliminar.nombre}.`)
    } catch (e) {
      toast.error(e.message || 'No se pudo eliminar al técnico.')
    } finally {
      setAEliminar(null)
      setEliminando(false)
    }
  }

  const reactivar = async (t) => {
    try {
      await tecnicosApi.activar(t.id)
      toast.exito(`Se reactivó a ${t.nombre}.`)
    } catch (e) {
      toast.error(e.message || 'No se pudo reactivar al técnico.')
    }
  }

  // Las áreas y los sectores los crea solo el administrador: el resto elige de la lista.
  const nuevo = (
    <>
      <Button variante="contorno" forma="esquinas" icono="add_location_alt" onClick={() => setAreaNueva(true)}>
        Área nueva
      </Button>
      <Button icono="add" forma="esquinas" onClick={() => setEdicion({ abierta: true, tecnico: null })}>
        Nuevo técnico
      </Button>
    </>
  )

  return (
    <Card>
      <CardHeader icono="group" titulo="Técnicos" contador={tecnicos.filter((t) => t.activo).length} acciones={nuevo} />

      <div className="flex flex-wrap items-center gap-3 px-5 pb-4">
        <Buscador
          value={f.q}
          onChange={(e) => setFiltro('q', e.target.value)}
          placeholder="Nombre o correo…"
          aria-label="Buscar técnico"
          className="min-w-56 flex-1 basis-64 lg:max-w-sm"
        />
        <Select
          aria-label="Filtrar por estado"
          compacto
          value={f.estado}
          onChange={(e) => setFiltro('estado', e.target.value)}
          opciones={ESTADOS}
        />
        <Select
          aria-label="Filtrar por rol"
          compacto
          value={f.rol}
          onChange={(e) => setFiltro('rol', e.target.value)}
          opciones={[{ valor: '', etiqueta: 'Todos los roles' }, ...roles]}
        />
      </div>

      {filtrados.length === 0 ? (
        <Vacio icono="search_off" titulo="Ningún técnico coincide">
          Probá con otra búsqueda o cambiá los filtros.
        </Vacio>
      ) : (
        <Tabla etiqueta="Técnicos">
          <thead>
            <tr>
              <Th>Nombre</Th>
              <Th>Rol</Th>
              <Th>Estado</Th>
              <Th className="text-right">Mantenimientos</Th>
              <Th>
                <span className="sr-only">Acciones</span>
              </Th>
            </tr>
          </thead>
          <tbody>
            {pagina.map((t) => (
              <Fila key={t.id}>
                <Td>
                  <Principal
                    titulo={
                      <span className="inline-flex items-center gap-2">
                        {t.nombre}
                        {t.es_vos && (
                          <Badge tono="info" chico>
                            Vos
                          </Badge>
                        )}
                      </span>
                    }
                    detalle={t.email}
                  />
                </Td>
                <Td>{t.rol_etiqueta}</Td>
                <Td>{t.activo ? <Badge tono="exito">Activo</Badge> : <Badge>Desactivado</Badge>}</Td>
                <Td className="text-right tabular-nums">{numero(t.mantenimientos)}</Td>
                <Td>
                  <div className="flex items-center justify-end">
                    <MenuFila
                      etiqueta={`Más acciones de ${t.nombre}`}
                      items={[
                        {
                          etiqueta: 'Editar',
                          icono: 'edit',
                          onClick: () =>
                            setEdicion({
                              abierta: true,
                              tecnico: t,
                            }),
                        },
                        {
                          etiqueta: 'Restablecer contraseña',
                          icono: 'lock_reset',
                          onClick: () =>
                            setContrasena({
                              abierta: true,
                              tecnico: t,
                            }),
                        },
                        'separador',
                        t.activo
                          ? {
                              etiqueta: 'Desactivar',
                              icono: 'person_off',
                              peligro: true,
                              oculto: t.es_vos,
                              onClick: () => setADesactivar(t),
                            }
                          : {
                              etiqueta: 'Reactivar',
                              icono: 'person_check',
                              onClick: () => reactivar(t),
                            },
                        {
                          etiqueta: 'Eliminar',
                          icono: 'delete',
                          peligro: true,
                          oculto: t.rol === 'administrador',
                          onClick: () => setAEliminar(t),
                        },
                      ]}
                    />
                  </div>
                </Td>
              </Fila>
            ))}
          </tbody>
        </Tabla>
      )}

      <Paginacion pagina={actual} total={total} porPagina={POR_PAGINA} onCambiar={(p) => setFiltro('pagina', p)} />

      <ModalTecnico
        abierto={edicion.abierta}
        onCerrar={() => setEdicion((e) => ({ ...e, abierta: false }))}
        tecnico={edicion.tecnico}
        roles={roles}
        onGuardado={(d) => {
          toast.exito(edicion.tecnico ? 'Se guardó el técnico.' : `Se creó a ${d.nombre}.`)
          setEdicion({ abierta: false, tecnico: null })
        }}
      />

      <ModalContrasena
        abierto={contrasena.abierta}
        onCerrar={() => setContrasena((c) => ({ ...c, abierta: false }))}
        tecnico={contrasena.tecnico}
        onGuardado={() => {
          toast.exito(`Se restableció la contraseña de ${contrasena.tecnico.nombre}.`)
          setContrasena({ abierta: false, tecnico: null })
        }}
      />

      <ModalAreaNueva
        abierto={areaNueva}
        onCerrar={() => setAreaNueva(false)}
        ubicaciones={ubicaciones}
        onGuardado={(d) => {
          toast.exito(`Se agregó «${d.sector}» en «${d.area}».`)
          setAreaNueva(false)
        }}
      />

      <Confirmar
        abierto={Boolean(aDesactivar)}
        onCerrar={() => !desactivando && setADesactivar(null)}
        onConfirmar={desactivar}
        cargando={desactivando}
        titulo="Desactivar al técnico"
        textoConfirmar="Desactivar"
        icono="person_off"
      >
        <strong className="font-semibold text-title">{aDesactivar?.nombre}</strong> no va a poder ingresar y se le
        cierra la sesión que tenga abierta. No aparece más como técnico en los mantenimientos nuevos, pero su nombre se
        conserva en los que ya hizo. Podés reactivarlo cuando quieras.
      </Confirmar>

      <Confirmar
        abierto={Boolean(aEliminar)}
        onCerrar={() => !eliminando && setAEliminar(null)}
        onConfirmar={eliminar}
        cargando={eliminando}
        titulo="Eliminar al técnico"
        textoConfirmar="Eliminar"
        icono="delete"
      >
        <strong className="font-semibold text-title">{aEliminar?.nombre}</strong> se borra del sistema y no se puede
        deshacer.{' '}
        {aEliminar?.mantenimientos > 0 &&
          `Figura en ${numero(aEliminar.mantenimientos)} ${aEliminar.mantenimientos === 1 ? 'mantenimiento: conserva' : 'mantenimientos: conservan'} su nombre, pero al editar alguno vas a tener que elegir el técnico. `}
        Si solo querés que no ingrese, desactivalo.
      </Confirmar>
    </Card>
  )
}
