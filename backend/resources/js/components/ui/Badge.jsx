import { FAMILIAS_WINDOWS, familiaWindows } from '@/lib/equipo'
import { cn } from '@/lib/utils'

const TONOS = {
  exito: 'border-[#bfe6d2] bg-exito-soft text-exito dark:border-exito/40 dark:bg-exito/15 dark:text-[#7fdcb3]',
  info: 'border-primary-soft bg-primary-faint text-primary dark:border-primary-bright/30 dark:bg-primary-bright/15 dark:text-[#a9c6e6]',
  aviso: 'border-[#ead9bd] bg-secondary-faint text-secondary-dark dark:border-secondary/30 dark:bg-secondary/15 dark:text-secondary-light',
  peligro: 'border-[#f5c6c1] bg-peligro-soft text-peligro dark:border-peligro/40 dark:bg-peligro/20 dark:text-[#f8a59d]',
  neutro: 'border-brand-text-soft bg-[#f3f3f4] text-brand-text-muted dark:border-white/10 dark:bg-white/5 dark:text-brand-text-muted-dark',
}

export default function Badge({ tono = 'neutro', grande = false, children, className, title }) {
  return (
    <span
      title={title}
      className={cn(
        'inline-flex items-center rounded-full border font-semibold whitespace-nowrap',
        grande ? 'gap-1.5 px-4 py-1.5 text-base' : 'gap-1 px-2.5 py-0.5 text-xs',
        TONOS[tono] ?? TONOS.neutro,
        className,
      )}
    >
      {children}
    </span>
  )
}

/** Versión de Windows con color según su soporte. `resumido`: en pantallas angostas oculta el «Windows » del principio. */
export function WindowsBadge({ version, className, resumido = false }) {
  const familia = FAMILIAS_WINDOWS[familiaWindows(version)]
  const prefijo = resumido ? version?.match(/^Windows\s+/i)?.[0] : null
  return (
    <Badge tono={familia.tono} className={className} title={familia.etiqueta}>
      {prefijo ? (
        <>
          <span className="max-xl:sr-only">{prefijo}</span>
          {version.slice(prefijo.length)}
        </>
      ) : (
        version || '—'
      )}
    </Badge>
  )
}
