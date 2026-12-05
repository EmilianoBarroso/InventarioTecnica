import { sistemaOperativo } from '@/lib/equipo'
import { cn } from '@/lib/utils'

const TONOS = {
  exito: 'border-[#bfe6d2] bg-exito-soft text-exito dark:border-exito/40 dark:bg-exito/15 dark:text-[#7fdcb3]',
  info: 'border-primary-soft bg-primary-faint text-primary dark:border-primary-bright/30 dark:bg-primary-bright/15 dark:text-[#a9c6e6]',
  aviso: 'border-[#ead9bd] bg-secondary-faint text-secondary-dark dark:border-secondary/30 dark:bg-secondary/15 dark:text-secondary-light',
  peligro: 'border-[#f5c6c1] bg-peligro-soft text-peligro dark:border-peligro/40 dark:bg-peligro/20 dark:text-[#f8a59d]',
  neutro: 'border-brand-text-soft bg-[#f3f3f4] text-brand-text-muted dark:border-white/10 dark:bg-white/5 dark:text-brand-text-muted-dark',
}

export default function Badge({ tono = 'neutro', grande = false, chico = false, children, className, title }) {
  return (
    <span
      title={title}
      className={cn(
        'inline-flex items-center rounded-full border font-semibold whitespace-nowrap',
        grande ? 'gap-1.5 px-4 py-1.5 text-base' : chico ? 'gap-1 px-1.5 text-[10px]' : 'gap-1 px-2.5 py-0.5 text-xs',
        TONOS[tono] ?? TONOS.neutro,
        className,
      )}
    >
      {children}
    </span>
  )
}

/** La etiqueta que distingue a un servidor en las listas (va junto al nombre o al N.º de inventario). */
export function ServidorBadge({ className }) {
  return (
    <Badge tono="info" chico className={cn('shrink-0', className)}>
      Servidor
    </Badge>
  )
}

/** Sistema operativo con color según su soporte. `resumido`: en pantallas angostas oculta el «Windows » del principio. */
export function SistemaBadge({ sistema, className, resumido = false }) {
  const datos = sistemaOperativo(sistema)
  const prefijo = resumido ? sistema?.match(/^Windows\s+/i)?.[0] : null
  return (
    <Badge tono={datos?.tono} className={className} title={datos?.ayuda}>
      {prefijo ? (
        <>
          <span className="max-xl:sr-only">{prefijo}</span>
          {sistema.slice(prefijo.length)}
        </>
      ) : (
        sistema || '—'
      )}
    </Badge>
  )
}
