import { Link } from '@/lib/navegacion'
import Button from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { usePagina } from '@/hooks/contexto'

export default function NoEncontrada() {
  usePagina({ titulo: 'Página no encontrada' })
  return (
    <Card className="mx-auto max-w-xl">
      <Vacio
        icono="search_off"
        titulo="No encontramos esa página"
        accion={
          <Button as={Link} to="/" icono="home">
            Ir al tablero
          </Button>
        }
      >
        Puede que el enlace esté mal escrito o que el equipo ya no exista.
      </Vacio>
    </Card>
  )
}
