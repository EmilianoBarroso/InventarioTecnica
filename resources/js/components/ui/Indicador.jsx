import { Link } from '@/lib/navegacion'
import { cn } from '@/lib/utils'
import Icon from './Icon'

const TONOS_NUMERO = {
  neutro: 'text-title',
  exito: 'text-exito dark:text-[#7fdcb3]',
  aviso: 'text-secondary-dark dark:text-secondary',
  peligro: 'text-peligro dark:text-[#f8a59d]',
}

export const BASE_TARJETA =
  'block w-full rounded-2xl border border-line-soft bg-card p-5 text-left shadow-[0_1px_3px_rgba(0,40,74,0.06)] transition-colors dark:shadow-none'

/** Tarjeta con un número grande, su etiqueta y una ayuda; con `a` se convierte en un enlace. `compacto`: número más chico, para cifras largas. */
export default function Indicador({ numero, etiqueta, ayuda, tono = 'neutro', a, icono, compacto = false }) {
  const contenido = (
    <>
      <div className="flex items-start justify-between gap-3">
        <p className={cn('leading-none font-black tabular-nums', compacto ? 'text-[26px] whitespace-nowrap' : 'text-[34px]', TONOS_NUMERO[tono])}>
          {numero}
        </p>
        {icono && <Icon name={icono} size={22} className="text-muted" />}
      </div>
      <p className="mt-3 text-sm font-semibold text-title">{etiqueta}</p>
      {ayuda && <p className="mt-0.5 text-xs text-muted">{ayuda}</p>}
    </>
  )
  return a ? (
    <Link to={a} className={cn(BASE_TARJETA, 'hover:border-primary-bright')}>
      {contenido}
    </Link>
  ) : (
    <div className={BASE_TARJETA}>{contenido}</div>
  )
}
