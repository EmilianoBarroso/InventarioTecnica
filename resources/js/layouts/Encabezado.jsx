import { useState } from 'react'
import { Link } from '@/lib/navegacion'
import { ModalMiContrasena } from '@/components/tecnicos/ModalesTecnico'
import Badge from '@/components/ui/Badge'
import { IconButton } from '@/components/ui/Button'
import Icon from '@/components/ui/Icon'
import Menu from '@/components/ui/Menu'
import { useAuth, useTema, useToast } from '@/hooks/contexto'

function MenuUsuario() {
  const { usuario, salir } = useAuth()
  const toast = useToast()
  const [cambiandoContrasena, setCambiandoContrasena] = useState(false)
  const inicial = usuario.nombre.trim().charAt(0).toUpperCase()

  return (
    <>
      <Menu
        encabezado={
          <>
            <p className="text-sm font-semibold text-title">{usuario.nombre}</p>
            <p className="truncate text-xs text-muted">{usuario.email}</p>
          </>
        }
        items={[
          {
            etiqueta: 'Cambiar contraseña',
            icono: 'lock_reset',
            onClick: () => setCambiandoContrasena(true),
          },
          {
            etiqueta: 'Cerrar sesión',
            icono: 'logout',
            onClick: salir,
          },
        ]}
      >
        {(props) => (
          <button
            type="button"
            aria-label={`Cuenta de ${usuario.nombre}`}
            className="flex items-center gap-3 rounded-xl p-1 transition-colors hover:bg-hover sm:pl-3"
            {...props}
          >
            <span className="hidden text-right leading-tight sm:block">
              <span className="block text-xs font-black text-title uppercase">{usuario.nombre}</span>
              <span className="block text-[11px] font-black tracking-[0.12em] text-accent uppercase">
                {usuario.rol}
              </span>
            </span>
            <span className="grid size-9 place-items-center rounded-lg bg-primary text-sm font-black text-white dark:bg-primary-light">
              {inicial}
            </span>
          </button>
        )}
      </Menu>
      <ModalMiContrasena
        abierto={cambiandoContrasena}
        onCerrar={() => setCambiandoContrasena(false)}
        onGuardado={() => {
          toast.exito('Se cambió tu contraseña.')
          setCambiandoContrasena(false)
        }}
      />
    </>
  )
}

/** Encabezado blanco: título en mayúsculas, subtítulo, modo oscuro y usuario. */
export default function Encabezado({ pagina, esEscritorio, onAbrirMenu }) {
  const { oscuro, alternar } = useTema()

  return (
    <header className="sticky top-0 z-30 flex min-h-16 items-center gap-2 border-b border-line-soft bg-card px-3 py-2 sm:gap-3 sm:px-6 lg:px-8">
      {!esEscritorio && (
        <IconButton
          icono="menu"
          etiqueta="Abrir menú"
          onClick={onAbrirMenu}
          aria-controls="menu-lateral"
          className="text-title"
        />
      )}
      {pagina.volver && (
        <Link
          to={pagina.volver}
          aria-label="Volver"
          title="Volver"
          className="grid size-9 shrink-0 place-items-center rounded-xl text-title transition-colors hover:bg-hover"
        >
          <Icon name="arrow_back" size={20} />
        </Link>
      )}
      <div className="min-w-0 flex-1">
        <div className="flex min-w-0 items-center gap-2">
          <h1 className="truncate text-base font-black tracking-[0.01em] text-title uppercase">{pagina.titulo}</h1>
          {pagina.insignia && (
            <Badge tono={pagina.insignia.tono} className="hidden sm:inline-flex">
              {pagina.insignia.texto}
            </Badge>
          )}
        </div>
        {pagina.subtitulo && <p className="truncate text-sm text-muted">{pagina.subtitulo}</p>}
      </div>
      <IconButton
        icono={oscuro ? 'light_mode' : 'dark_mode'}
        etiqueta={oscuro ? 'Usar modo claro' : 'Usar modo oscuro'}
        onClick={alternar}
      />
      <span aria-hidden="true" className="hidden h-8 w-px bg-line-soft sm:block" />
      <MenuUsuario />
    </header>
  )
}
