import { Link } from '@/lib/navegacion'
import Button from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { usePagina } from '@/hooks/contexto'

/** Un 403 dentro de la app: el visor que entra a un formulario, o el usuario común en una pantalla del administrador. */
export default function SinPermiso({ mensaje }) {
  usePagina({ titulo: 'Sin permiso' })
  return (
    <Card className="mx-auto max-w-xl">
      <Vacio
        icono="lock"
        titulo="Sin permiso"
        accion={
          <Button as={Link} to="/" icono="home">
            Volver al inicio
          </Button>
        }
      >
        {mensaje}
      </Vacio>
    </Card>
  )
}
