import { useId, useState } from 'react'
import { cn } from '@/lib/utils'
import Icon from './Icon'

// Campos de la plantilla: radio 12 px, borde 1 px, relleno 14×10 (16×14 en el ingreso).

const BASE =
  'w-full rounded-xl border bg-field text-ink transition-colors placeholder:text-muted/80 disabled:cursor-not-allowed disabled:opacity-60'

const VARIANTE = {
  comun: 'px-3.5 py-2.5 text-sm',
  ingreso: 'px-4 py-3.5 text-sm font-semibold',
}

const borde = (invalido) =>
  invalido
    ? 'border-peligro dark:border-[#f2867c]'
    : 'border-line hover:border-[#bfc4c9] dark:hover:border-[#2c4b69]'

/** Etiqueta + control + ayuda o error. El `id` debe coincidir con el del control. */
export function Field({ id, etiqueta, requerido, ayuda, error, variante = 'comun', className, children }) {
  return (
    <div className={cn('flex flex-col gap-1.5', className)}>
      {etiqueta && (
        <label
          htmlFor={id}
          className={
            variante === 'ingreso'
              ? 'text-[11px] font-black tracking-[0.08em] text-title uppercase'
              : 'text-sm font-semibold text-title'
          }
        >
          {etiqueta}
          {requerido && (
            <span className="ml-0.5 text-peligro dark:text-[#f8a59d]" aria-hidden="true">
              *
            </span>
          )}
        </label>
      )}
      {children}
      {error ? (
        <p id={`${id}-error`} className="flex items-start gap-1.5 text-[13px] font-semibold text-peligro dark:text-[#f8a59d]">
          <Icon name="error" relleno size={16} className="mt-px" />
          {error}
        </p>
      ) : (
        ayuda && (
          <p id={`${id}-ayuda`} className="text-[13px] text-muted">
            {ayuda}
          </p>
        )
      )}
    </div>
  )
}

export function Input({ variante = 'comun', invalido, className, ...props }) {
  return <input className={cn(BASE, VARIANTE[variante], borde(invalido), className)} {...props} />
}

export function Textarea({ invalido, className, rows = 3, ...props }) {
  return <textarea rows={rows} className={cn(BASE, VARIANTE.comun, 'resize-y', borde(invalido), className)} {...props} />
}

/**
 * Select nativo con flecha propia.
 * `opciones`: [{ valor, etiqueta }] o grupos [{ grupo, opciones: [...] }].
 */
export function Select({ opciones = [], placeholder, invalido, className, compacto = false, ...props }) {
  const opcion = (o) => (
    <option key={o.valor} value={o.valor} disabled={o.deshabilitada}>
      {o.etiqueta}
    </option>
  )
  return (
    <div className={cn('relative', className)}>
      <select
        className={cn(
          BASE,
          compacto ? 'h-10 px-3 text-sm' : VARIANTE.comun,
          'cursor-pointer appearance-none pr-10',
          borde(invalido),
        )}
        {...props}
      >
        {placeholder !== undefined && <option value="">{placeholder}</option>}
        {opciones.map((o) =>
          o.grupo ? (
            <optgroup key={o.grupo} label={o.grupo}>
              {o.opciones.map(opcion)}
            </optgroup>
          ) : (
            opcion(o)
          ),
        )}
      </select>
      <Icon
        name="expand_more"
        size={20}
        className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted"
      />
    </div>
  )
}

export function Checkbox({ etiqueta, className, ...props }) {
  return (
    <label className={cn('inline-flex cursor-pointer items-center gap-2 text-sm text-ink', className)}>
      <input
        type="checkbox"
        className="size-4 cursor-pointer rounded border-line accent-primary dark:accent-primary-bright"
        {...props}
      />
      {etiqueta}
    </label>
  )
}

/**
 * Buscador con lupa. Si recibe `sugerencias`, muestra mientras se escribe una lista de lo que ya existe.
 * `sugerencias`: [{ id, titulo, detalle?, icono? }], ya filtradas por quien lo usa. `onElegir(sugerencia)`.
 * `enFlujo`: la lista empuja el contenido en vez de flotar (para usarlo dentro de una ventana con scroll).
 */
export function Buscador({
  className,
  sugerencias,
  onElegir,
  enFlujo = false,
  invalido = false,
  value,
  onChange,
  onKeyDown,
  onFocus,
  onBlur,
  id,
  ...props
}) {
  const idAuto = useId()
  const idInput = id ?? idAuto
  const idLista = `${idInput}-sugerencias`
  const [abierto, setAbierto] = useState(false)
  const [activa, setActiva] = useState(-1)

  const conSugerencias = sugerencias !== undefined
  const lista = conSugerencias && String(value ?? '').trim() ? sugerencias : []
  const visible = abierto && lista.length > 0
  const indice = visible && activa < lista.length ? activa : -1

  const elegir = (sugerencia) => {
    setAbierto(false)
    setActiva(-1)
    onElegir?.(sugerencia)
  }

  const teclas = (e) => {
    onKeyDown?.(e)
    if (!conSugerencias || e.defaultPrevented) return
    if (e.key === 'ArrowDown' && lista.length) {
      e.preventDefault()
      setAbierto(true)
      setActiva((a) => (visible ? (a + 1) % lista.length : 0))
    } else if (e.key === 'ArrowUp' && lista.length) {
      e.preventDefault()
      setAbierto(true)
      setActiva((a) => (visible && a >= 0 ? (a - 1 + lista.length) % lista.length : lista.length - 1))
    } else if (e.key === 'Enter' && indice >= 0) {
      e.preventDefault()
      elegir(lista[indice])
    } else if (e.key === 'Escape' && visible) {
      // Cierra solo la lista (no la ventana que la contiene).
      e.preventDefault()
      e.stopPropagation()
      setAbierto(false)
    }
  }

  const ariaCombo = conSugerencias
    ? {
        role: 'combobox',
        'aria-autocomplete': 'list',
        'aria-expanded': visible,
        'aria-controls': visible ? idLista : undefined,
        'aria-activedescendant': indice >= 0 ? `${idLista}-${indice}` : undefined,
        autoComplete: 'off',
      }
    : {}

  return (
    <div className={cn('relative', className)}>
      {/* La lupa se centra sobre el campo solo (no sobre la lista de sugerencias que va debajo). */}
      <div className="relative">
        <Icon name="search" size={20} className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted" />
        <input
          id={idInput}
          type="search"
          value={value}
          onChange={(e) => {
            setAbierto(true)
            setActiva(-1)
            onChange?.(e)
          }}
          onFocus={(e) => {
            setAbierto(true)
            onFocus?.(e)
          }}
          onBlur={(e) => {
            setAbierto(false)
            onBlur?.(e)
          }}
          onKeyDown={teclas}
          className={cn(BASE, borde(invalido), 'h-10 pr-3 pl-10 text-sm')}
          {...ariaCombo}
          {...props}
        />
      </div>

      {conSugerencias && (
        <p className="sr-only" aria-live="polite">
          {visible ? `${lista.length} ${lista.length === 1 ? 'sugerencia' : 'sugerencias'}` : ''}
        </p>
      )}

      {visible && (
        <ul
          id={idLista}
          role="listbox"
          aria-label="Sugerencias"
          className={cn(
            'z-30 rounded-xl border border-line-soft bg-card p-1.5 text-ink shadow-[0_12px_32px_rgba(0,40,74,0.16)] dark:shadow-[0_12px_32px_rgba(0,0,0,0.55)]',
            enFlujo ? 'mt-2' : 'absolute top-full right-0 left-0 mt-1.5',
          )}
        >
          {lista.map((s, i) => (
            <li
              key={s.id}
              id={`${idLista}-${i}`}
              role="option"
              aria-selected={i === indice}
              // Evita que el campo pierda el foco (y cierre la lista) antes del clic.
              onMouseDown={(e) => e.preventDefault()}
              onClick={() => elegir(s)}
              className={cn(
                'flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm transition-colors',
                i === indice ? 'bg-hover' : 'hover:bg-hover',
              )}
            >
              {s.icono && <Icon name={s.icono} size={18} className="shrink-0 text-muted" />}
              <span className="min-w-0 flex-1">
                <span className="block truncate font-semibold text-title">{s.titulo}</span>
                {s.detalle && <span className="block truncate text-[13px] text-muted">{s.detalle}</span>}
              </span>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
