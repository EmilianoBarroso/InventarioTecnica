import Badge from '@/components/ui/Badge'
import { Card, CardHeader, Datos } from '@/components/ui/Card'
import Icon from '@/components/ui/Icon'
import { estaDeBaja, tipoDeRed } from '@/lib/equipo'
import { fechaCorta } from '@/lib/fechas'
import { configDe } from '@/lib/tipos'
import { cn } from '@/lib/utils'
import { BotonEditar } from './ResumenEquipo'

/** Una de las dos mitades de una tarjeta, con su encabezado. */
function Bloque({ icono, titulo, editar, children, className }) {
  return (
    <div className={cn('min-w-0', className)}>
      <CardHeader icono={icono} titulo={titulo} nivel={3} acciones={editar} />
      <div className="px-5 pb-5">{children}</div>
    </div>
  )
}

/** El valor y, en el alta, el aviso de que el área o el sector se crean al guardar. */
const conAviso = (valor, aviso) =>
  aviso ? (
    <>
      {valor}
      <Badge tono="info" className="mt-1 block w-fit">
        {aviso}
      </Badge>
    </>
  ) : (
    valor
  )

/**
 * Resumen de un equipo de red: «Información del equipo», «Red», «Ubicación» y, en la ficha (sin `onEditar`),
 * «Información adicional». Se muestran solo los datos que usa su tipo.
 * `lateral`: lo que va al costado de «Ubicación» en la ficha («Acciones rápidas»).
 * `edicion`: la ubicación no tiene «Editar», porque ahí no se cambia.
 */
export default function ResumenRed({ equipo, onEditar, edicion = false, lateral }) {
  const config = configDe('red', equipo)
  const usa = (campo) => {
    const c = config.campos.find((x) => x.campo === campo)
    return !c.visible || c.visible(equipo)
  }
  const editar = (que) => onEditar && <BotonEditar onClick={() => onEditar(0)} que={que} />

  return (
    <div className="flex flex-col gap-5">
      <Card className="grid lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <Bloque icono={config.icono} titulo="Información del equipo" editar={editar('los datos')}>
          <div className="flex flex-col gap-5 sm:flex-row">
            <span className="grid size-28 shrink-0 place-items-center rounded-2xl bg-soft text-primary dark:text-primary-bright">
              <Icon name={config.icono} size={56} />
            </span>
            <Datos
              className="min-w-0 flex-1 content-start"
              items={[
                { etiqueta: 'Tipo de equipo', valor: tipoDeRed(equipo) },
                // En la ficha el nombre ya es el título de la página.
                onEditar && { etiqueta: 'Nombre', valor: equipo.nombre },
                { etiqueta: 'Marca', valor: equipo.marca },
                { etiqueta: 'Modelo', valor: equipo.modelo },
                { etiqueta: 'N.º de inventario', valor: equipo.numero_inventario },
              ]}
            />
          </div>
        </Bloque>
        <Bloque icono="lan" titulo="Red" editar={editar('los datos de red')} className="border-t border-line-soft lg:border-t-0 lg:border-l">
          <Datos
            // En pantallas anchas esta tarjeta es angosta: un dato debajo del otro.
            className="lg:grid-cols-1"
            items={[
              { etiqueta: 'Dirección IP', valor: equipo.ip && <span className="font-mono tabular-nums">{equipo.ip}</span> },
              usa('puertos') && { etiqueta: 'Cantidad de bocas', valor: equipo.puertos },
              usa('wifi') && { etiqueta: '¿Tiene Wi-Fi?', valor: { si: 'Sí', no: 'No' }[equipo.wifi] },
            ]}
          />
        </Bloque>
      </Card>

      <div className={cn('grid gap-5', lateral && 'lg:grid-cols-[minmax(0,2.4fr)_minmax(0,1fr)]')}>
        <Card className={cn(!onEditar && 'grid md:grid-cols-2')}>
          <Bloque icono="location_on" titulo="Ubicación" editar={!edicion && editar('la ubicación')}>
            <Datos
              items={[
                { etiqueta: 'Área', valor: conAviso(equipo.area, equipo.area_nueva && 'Área nueva: se crea al guardar') },
                { etiqueta: 'Sector', valor: conAviso(equipo.sector, equipo.sector_nuevo && 'Sector nuevo: se crea al guardar') },
                config.ubicacionFisica && { etiqueta: 'Ubicación física', valor: equipo.ubicacion_fisica, ancho: true },
              ]}
            />
          </Bloque>
          {!onEditar && (
            <Bloque icono="description" titulo="Información adicional" className="border-t border-line-soft md:border-t-0 md:border-l">
              <Datos
                items={[
                  { etiqueta: 'Fecha de alta', valor: fechaCorta(equipo.created_at) },
                  {
                    etiqueta: 'Estado',
                    valor: estaDeBaja(equipo) ? <Badge tono="aviso">En el Depósito</Badge> : <Badge tono="exito">De alta</Badge>,
                  },
                ]}
              />
            </Bloque>
          )}
        </Card>
        {lateral}
      </div>
    </div>
  )
}
