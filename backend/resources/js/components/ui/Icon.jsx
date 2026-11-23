import { cn } from '@/lib/utils'

/**
 * Ícono de Google (Material Symbols Outlined).
 * `relleno` para la variante rellena (por ejemplo, la sección activa del menú).
 * Nombres: https://fonts.google.com/icons
 */
export default function Icon({ name, relleno = false, size = 20, className, style, ...props }) {
  const opsz = Math.min(48, Math.max(20, size))
  return (
    <span
      aria-hidden="true"
      className={cn('material-symbols-outlined shrink-0 overflow-hidden leading-none select-none', className)}
      style={{
        fontSize: size,
        width: size,
        height: size,
        fontVariationSettings: `'FILL' ${relleno ? 1 : 0}, 'wght' 400, 'GRAD' 0, 'opsz' ${opsz}`,
        ...style,
      }}
      {...props}
    >
      {name}
    </span>
  )
}
