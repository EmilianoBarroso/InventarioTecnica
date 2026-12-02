import logoBlanco from '@/assets/logo-hu-blanco.svg'
import logoColor from '@/assets/logo-hu-color.svg'
import { cn } from '@/lib/utils'

/**
 * Isologotipo del Hospital Universitario (Manual de Marca HU).
 * variante="blanco": sobre el azul institucional.
 * variante="auto": color en modo claro, blanco en modo oscuro.
 */
export default function Logo({ variante = 'auto', className }) {
  if (variante === 'blanco') {
    return <img src={logoBlanco} alt="Hospital Universitario" className={className} />
  }
  return (
    <>
      <img src={logoColor} alt="Hospital Universitario" className={cn('dark:hidden', className)} />
      <img src={logoBlanco} alt="Hospital Universitario" className={cn('hidden dark:block', className)} />
    </>
  )
}
