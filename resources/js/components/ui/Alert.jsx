import { cn } from '@/lib/utils'
import Icon from './Icon'

// Cuatro tipos: éxito (verde), error (rojo), aviso (dorado) e información (azul).
// Radio 12 px, borde 1 px, ícono a la izquierda.
const TONOS = {
  exito: {
    icono: 'check_circle',
    caja: 'border-[#bfe6d2] bg-exito-soft text-[#0b5d3f] dark:border-exito/40 dark:bg-exito/15 dark:text-[#a7e8c9]',
    color: 'text-exito dark:text-[#7fdcb3]',
  },
  error: {
    icono: 'error',
    caja: 'border-[#f5c6c1] bg-peligro-soft text-[#7a1a12] dark:border-peligro/45 dark:bg-peligro/15 dark:text-[#fbc4be]',
    color: 'text-peligro dark:text-[#f8a59d]',
  },
  aviso: {
    icono: 'warning',
    caja: 'border-[#ead9bd] bg-secondary-faint text-[#5b4a2e] dark:border-secondary/35 dark:bg-secondary/10 dark:text-[#e7d3b1]',
    color: 'text-secondary-dark dark:text-secondary',
  },
  info: {
    icono: 'info',
    caja: 'border-primary-soft bg-primary-faint text-primary dark:border-primary-bright/30 dark:bg-primary-bright/10 dark:text-[#c5d8ee]',
    color: 'text-primary dark:text-[#a9c6e6]',
  },
}

export default function Alert({ tono = 'info', titulo, children, accion, className }) {
  const t = TONOS[tono] ?? TONOS.info
  return (
    <div
      role={tono === 'error' ? 'alert' : 'status'}
      className={cn('flex items-start gap-3 rounded-xl border px-4 py-3 text-sm', t.caja, className)}
    >
      <Icon name={t.icono} relleno size={20} className={cn('mt-px', t.color)} />
      <div className="min-w-0 flex-1">
        {titulo && <p className="font-semibold">{titulo}</p>}
        {children && <div className={titulo ? 'mt-0.5' : undefined}>{children}</div>}
      </div>
      {accion && <div className="shrink-0 self-center">{accion}</div>}
    </div>
  )
}
