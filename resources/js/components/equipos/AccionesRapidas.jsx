import { Card, CardHeader } from '@/components/ui/Card'
import Icon from '@/components/ui/Icon'

/** Tarjeta de la ficha de un equipo de red de alta o de un teléfono. `acciones`: [{ etiqueta, icono, onClick }]. */
export default function AccionesRapidas({ acciones }) {
  return (
    <Card>
      <CardHeader icono="bolt" titulo="Acciones rápidas" nivel={3} />
      <div className="flex flex-col gap-2 px-4 pb-4">
        {acciones.map((a) => (
          <button
            key={a.etiqueta}
            type="button"
            onClick={a.onClick}
            className="flex items-center gap-2.5 rounded-xl border border-line px-3 py-2.5 text-left text-[13px] font-semibold text-title transition-colors hover:bg-hover"
          >
            <Icon name={a.icono} size={18} />
            {a.etiqueta}
            <Icon name="chevron_right" size={18} className="ml-auto text-muted" />
          </button>
        ))}
      </div>
    </Card>
  )
}
