import Icon from '@/components/ui/Icon'
import { useAuth } from '@/hooks/contexto'
import { fechaCorta, hoyISO } from '@/lib/fechas'

/**
 * Aviso de las ventanas que dejan un movimiento: la fecha y el usuario no se cargan, los pone el sistema.
 * `conHora`: el historial de los equipos de red guarda además la hora.
 */
export default function AvisoRegistro({ conHora = false }) {
  const { usuario } = useAuth()
  return (
    <div role="note" className="flex items-start gap-2 rounded-xl border border-line-soft bg-primary-faint px-4 py-3 text-[13px] text-muted dark:bg-white/5">
      <Icon name="schedule" size={16} className="mt-px" />
      <span>
        {conHora ? 'Queda en el historial con la ' : 'Se registra con la '}
        <strong className="font-semibold text-title">{conHora ? 'fecha y hora de ahora' : 'fecha de hoy'}</strong>
        {!conHora && ` (${fechaCorta(hoyISO())})`} y a nombre de <strong className="font-semibold text-title">{usuario.nombre}</strong>.
      </span>
    </div>
  )
}
