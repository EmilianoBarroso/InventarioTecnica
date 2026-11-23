import { cn } from '@/lib/utils'
import Icon from './Icon'

// Variantes de la Plantilla HU (página 6 · Piezas).
const VARIANTES = {
  primario:
    'bg-primary text-white hover:bg-primary-light dark:bg-primary-light dark:hover:bg-[#15568f]',
  secundario: 'bg-secondary text-primary hover:bg-secondary-light',
  exito: 'bg-exito text-white hover:bg-[#0c6645]',
  peligro: 'bg-peligro text-white hover:bg-[#931c13]',
  contorno:
    'border border-primary text-primary hover:bg-primary-faint dark:border-primary-bright dark:text-white dark:hover:bg-white/5',
  contornoPeligro:
    'border border-peligro text-peligro hover:bg-peligro-soft dark:border-[#f2867c] dark:text-[#f8a59d] dark:hover:bg-peligro/15',
  contornoExito:
    'border border-exito text-exito hover:bg-exito-soft dark:border-[#5fcf9f] dark:text-[#7fdcb3] dark:hover:bg-exito/15',
  suave:
    'bg-primary-faint text-primary hover:bg-primary-soft dark:bg-white/5 dark:text-brand-text-dark dark:hover:bg-white/10',
  fantasma: 'text-ink hover:bg-hover',
  fantasmaPeligro: 'text-peligro hover:bg-peligro-soft dark:text-[#f8a59d] dark:hover:bg-peligro/15',
  fantasmaExito: 'text-exito hover:bg-exito-soft dark:text-[#7fdcb3] dark:hover:bg-exito/15',
}

const TAMANOS = {
  sm: 'h-8 px-3 text-[13px] font-semibold gap-1.5',
  md: 'h-[42px] px-5 text-sm font-semibold gap-2',
  // Botón «Ingresar»: 52 px, a todo el ancho, 14 px · 900 en mayúsculas.
  ingreso: 'h-[52px] w-full px-6 text-sm font-black uppercase tracking-[0.14em] gap-2',
}

/**
 * Botón de la plantilla.
 * forma="redondo": envía un formulario o cierra una acción (por defecto).
 * forma="esquinas": navega, elige o alterna opciones (12 px de radio).
 */
export default function Button({
  as: Componente = 'button',
  variante = 'primario',
  forma = 'redondo',
  tamano = 'md',
  icono,
  iconoFinal,
  cargando = false,
  className,
  children,
  type,
  disabled,
  ...props
}) {
  const esBoton = Componente === 'button'
  const tamIcono = tamano === 'sm' ? 16 : 18
  return (
    <Componente
      type={esBoton ? (type ?? 'button') : undefined}
      disabled={esBoton ? disabled || cargando : undefined}
      aria-busy={cargando || undefined}
      className={cn(
        'inline-flex shrink-0 items-center justify-center whitespace-nowrap transition-colors disabled:cursor-not-allowed disabled:opacity-60',
        forma === 'redondo' ? 'rounded-full' : 'rounded-xl',
        TAMANOS[tamano],
        VARIANTES[variante],
        className,
      )}
      {...props}
    >
      {cargando ? (
        <Icon name="progress_activity" size={tamIcono} className="animate-spin" />
      ) : (
        icono && <Icon name={icono} size={tamIcono} />
      )}
      {children}
      {iconoFinal && <Icon name={iconoFinal} size={tamIcono} />}
    </Componente>
  )
}

/** Botón cuadrado solo con ícono. `etiqueta` es obligatoria (lectores de pantalla). */
export function IconButton({ icono, etiqueta, className, tamano = 36, relleno, ...props }) {
  return (
    <button
      type="button"
      aria-label={etiqueta}
      title={etiqueta}
      className={cn(
        'grid shrink-0 place-items-center rounded-xl text-ink transition-colors hover:bg-hover',
        className,
      )}
      style={{ width: tamano, height: tamano }}
      {...props}
    >
      <Icon name={icono} size={20} relleno={relleno} />
    </button>
  )
}
