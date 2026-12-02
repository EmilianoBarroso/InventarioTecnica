import { cn } from '@/lib/utils'
import Alert from './Alert'
import Button from './Button'
import Icon from './Icon'

export function Cargando({ texto = 'Cargando…', className }) {
  return (
    <div role="status" className={cn('flex flex-col items-center justify-center gap-3 py-14 text-sm text-muted', className)}>
      <Icon name="progress_activity" size={28} className="animate-spin text-primary-bright" />
      {texto}
    </div>
  )
}

export function ErrorCarga({ error, onReintentar, className }) {
  return (
    <Alert
      tono="error"
      titulo="No se pudieron cargar los datos"
      className={className}
      accion={
        onReintentar && (
          <Button variante="contornoPeligro" forma="esquinas" tamano="sm" icono="refresh" onClick={onReintentar}>
            Reintentar
          </Button>
        )
      }
    >
      {error?.estado === 404 ? error.message : 'Probá de nuevo en unos minutos.'}
    </Alert>
  )
}

/**
 * Estado vacío. El manual pide ilustraciones de Storyset (estilo «Pana», celeste):
 * pasá `ilustracion` con la ruta de la imagen cuando las tengas en src/assets/ilustraciones/.
 */
export function Vacio({ icono = 'inventory_2', titulo, children, accion, ilustracion, className }) {
  return (
    <div className={cn('flex flex-col items-center px-6 py-12 text-center', className)}>
      {ilustracion ? (
        <img src={ilustracion} alt="" className="mb-4 w-48 max-w-full" />
      ) : (
        <span className="mb-4 grid size-14 place-items-center rounded-full bg-soft text-primary dark:text-primary-bright">
          <Icon name={icono} size={28} />
        </span>
      )}
      <p className="text-sm font-semibold text-title">{titulo}</p>
      {children && <p className="mt-1 max-w-sm text-sm text-muted">{children}</p>}
      {accion && <div className="mt-5">{accion}</div>}
    </div>
  )
}
