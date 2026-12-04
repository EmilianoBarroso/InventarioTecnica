import Icon from '@/components/ui/Icon'
import { useAuth } from '@/hooks/contexto'
import { fechaCorta, hoyISO } from '@/lib/fechas'

/** Aviso de las ventanas del Depósito: la fecha y el usuario del movimiento no se cargan, los pone el sistema. */
export default function AvisoRegistro() {
  const { usuario } = useAuth()
  return (
    <div role="note" className="flex items-start gap-2 rounded-xl border border-line-soft bg-primary-faint px-4 py-3 text-[13px] text-muted dark:bg-white/5">
      <Icon name="schedule" size={16} className="mt-px" />
      <span>
        Se registra con la <strong className="font-semibold text-title">fecha de hoy</strong> ({fechaCorta(hoyISO())}) y a
        nombre de <strong className="font-semibold text-title">{usuario.nombre}</strong>.
      </span>
    </div>
  )
}
