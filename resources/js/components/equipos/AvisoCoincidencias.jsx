import { Link } from '@/lib/navegacion'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { estaDeBaja, ubicacion } from '@/lib/equipo'
import { conMantenimiento, generoDe } from '@/lib/tipos'

const MAXIMO = 3

/**
 * Avisa que lo que se está cargando es igual o se parece a equipos que ya están en el sistema.
 * `tipo`: PC, impresora… `coincidencias`: lo que devuelve buscarCoincidencias().
 * `onMantenimiento(equipo)`: abre la carga de un mantenimiento. `pie`: contenido extra al final
 * (por ejemplo, el botón para confirmar que es otro equipo).
 */
export default function AvisoCoincidencias({ tipo, coincidencias, onMantenimiento, pie, className }) {
  if (coincidencias.length === 0) return null
  // Las palabras, según la primera coincidencia (puede ser un servidor).
  const g = generoDe(tipo, coincidencias[0].equipo)
  const hayExacta = coincidencias.some((c) => c.exacta)
  const mostradas = coincidencias.slice(0, MAXIMO)
  const resto = coincidencias.length - mostradas.length
  const mantiene = conMantenimiento(g.config)
  const lo = g.config.articulo === 'la' ? 'la' : 'lo'

  return (
    <Alert
      tono={hayExacta ? 'error' : 'aviso'}
      titulo={
        hayExacta
          ? `${g.este} ${g.config.singular} ya está ${g.cargada}`
          : `Se parece a ${g.un} ${g.config.singular} que ya está ${g.cargada}`
      }
      className={className}
    >
      <p>
        {hayExacta
          ? `Si es ${g.misma} que vuelve a entrar, no hace falta cargar${lo} de nuevo: ${mantiene ? 'registrale el mantenimiento' : 'revisá su ficha'}.`
          : mantiene
            ? `¿Es ${g.misma} que vuelve a entrar? Si lo es, registrale el mantenimiento en vez de cargar${lo} de nuevo.`
            : `¿Es ${g.misma} que vuelve a entrar? Si lo es, no hace falta cargar${lo} de nuevo: revisá su ficha.`}
      </p>
      <ul className="mt-3 flex flex-col gap-3">
        {mostradas.map(({ equipo, exacta, motivos }) => (
          <li key={equipo.id} className="rounded-lg border border-current/20 bg-white/50 p-3 dark:bg-black/10">
            <p className="font-semibold">
              «{equipo.nombre}» <span className="font-normal">· N.º {equipo.numero_inventario}</span>
              {estaDeBaja(equipo) && <span className="ml-1.5 rounded-full border border-current/30 px-2 py-0.5 text-xs">De baja</span>}
            </p>
            <p className="text-[13px] opacity-90">
              {ubicacion(equipo)} · {exacta ? 'es igual en' : 'se parece en'} {motivos.join(' y ')}
            </p>
            <div className="mt-2 flex flex-wrap gap-2">
              <Button
                as={Link}
                to={`${g.config.ruta}/${equipo.id}`}
                target="_blank"
                rel="noreferrer"
                variante="contorno"
                forma="esquinas"
                tamano="sm"
                iconoFinal="open_in_new"
              >
                Ver {generoDe(tipo, equipo).nombre}
              </Button>
              {mantiene && onMantenimiento && !estaDeBaja(equipo) && (
                <Button variante="primario" forma="esquinas" tamano="sm" icono="build" onClick={() => onMantenimiento(equipo)}>
                  Registrar mantenimiento
                </Button>
              )}
            </div>
          </li>
        ))}
      </ul>
      {resto > 0 && <p className="mt-2 text-[13px]">Y {resto === 1 ? 'otro más' : `${resto} más`}.</p>}
      {pie}
    </Alert>
  )
}
