import { useState } from 'react'
import { Confirmar } from '@/components/ui/Modal'
import { useToast } from '@/hooks/contexto'
import { conMantenimiento, TIPOS } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'

/** Confirmación para eliminar definitivamente un equipo del Depósito (solo la ve el administrador). */
export default function ConfirmarEliminacion({ abierto, onCerrar, equipo, onEliminado }) {
  const toast = useToast()
  const [eliminando, setEliminando] = useState(false)

  const eliminar = async () => {
    setEliminando(true)
    try {
      await equiposApi.eliminar(equipo.id)
      onEliminado(equipo)
    } catch (e) {
      toast.error(e.message || 'No se pudo eliminar.')
    } finally {
      setEliminando(false)
    }
  }

  return (
    <Confirmar
      abierto={abierto}
      onCerrar={() => !eliminando && onCerrar()}
      onConfirmar={eliminar}
      cargando={eliminando}
      titulo="Eliminar definitivamente"
      textoConfirmar="Eliminar definitivamente"
      icono="delete"
    >
      <p className="wrap-break-word">
        Vas a eliminar definitivamente <strong className="font-semibold text-title">«{equipo?.nombre}»</strong> (N.º{' '}
        {equipo?.numero_inventario}) con {equipo?.tipo === 'pc' && 'sus componentes, '}
        {equipo && conMantenimiento(TIPOS[equipo.tipo]) && 'su historial de mantenimiento y '}sus movimientos.{' '}
        {equipo?.tipo === 'impresora' ? 'Los registros de tóner quedan con su nombre. ' : 'No queda ningún registro. '}No se puede deshacer.
      </p>
    </Confirmar>
  )
}
