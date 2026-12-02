import { usePage } from '@inertiajs/react'
import { useEffect, useState } from 'react'
import Logo from '@/components/Logo'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Checkbox, Field, Input } from '@/components/ui/Campos'
import Icon from '@/components/ui/Icon'
import { APP } from '@/config'
import { useFormulario } from '@/hooks/useFormulario'
import { enviar as enviarIngreso } from '@/services/http'

function validar({ email, password }) {
  const errores = {}
  if (!email.trim()) errores.email = 'Ingresá tu correo electrónico.'
  else if (!/^\S+@\S+\.\S+$/.test(email.trim())) errores.email = 'Revisá el formato del correo.'
  if (!password) errores.password = 'Ingresá tu contraseña.'
  return errores
}

/** Ingreso: panel azul a la izquierda, formulario a la derecha (Plantilla HU · 1). */
export default function Ingreso() {
  const { usuariosDePrueba } = usePage().props
  const [verPassword, setVerPassword] = useState(false)
  const { valores, cambiar, campo, errores, errorGeneral, enviando, enviar } = useFormulario(
    { email: '', password: '', recordarme: true },
    validar,
  )

  useEffect(() => {
    document.title = `Iniciar sesión · ${APP.nombre}`
  }, [])

  // Si el ingreso es correcto, Laravel redirige al tablero (o a la página que se quería abrir).
  const alEnviar = enviar((datos) => enviarIngreso('post', '/ingresar', datos))

  return (
    <div className="grid min-h-dvh place-items-center bg-app p-4 sm:p-8">
      <div className="w-full max-w-[1000px] overflow-hidden rounded-3xl bg-card shadow-[0_24px_60px_rgba(0,40,74,0.16)] md:grid md:min-h-[600px] md:grid-cols-[minmax(0,42fr)_minmax(0,58fr)] dark:shadow-[0_24px_60px_rgba(0,0,0,0.5)]">
        {/* Panel azul (se oculta en celular) */}
        <aside className="sobre-azul relative hidden flex-col justify-between overflow-hidden bg-primary p-10 text-white md:flex">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-28 -right-28 size-80 rounded-full bg-[radial-gradient(circle,rgba(199,163,110,0.32),transparent_65%)]"
          />
          <Logo variante="blanco" className="relative w-[168px]" />
          <div className="relative">
            <p className="text-[40px] leading-[1.05] font-black uppercase">
              Inventario
              <br />
              Técnica
            </p>
            <p className="mt-4 max-w-[270px] text-sm text-white/80">
              Equipos informáticos del hospital: qué hay, dónde está y con qué componentes cuenta cada uno.
            </p>
          </div>
          <div className="relative">
            <span aria-hidden="true" className="mb-3 block h-[3px] w-6 bg-white" />
            <p className="text-[10px] tracking-[0.22em] text-white/60 uppercase">{APP.institucion}</p>
          </div>
        </aside>

        {/* Formulario */}
        <main className="flex flex-col justify-center px-6 py-10 sm:px-12 md:px-14">
          <div className="mb-8 md:hidden">
            <Logo className="w-32" />
            <p className="mt-4 text-xs font-black tracking-[0.14em] text-accent uppercase">{APP.nombre}</p>
          </div>

          <h1 className="text-[30px] leading-tight font-black text-title">Iniciar sesión</h1>
          <p className="mt-1 text-sm font-semibold text-muted">Accedé con tu usuario del hospital.</p>

          <form onSubmit={alEnviar} noValidate className="mt-8 flex flex-col gap-5">
            {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

            <Field id="email" etiqueta="Correo electrónico" variante="ingreso" error={errores.email}>
              <Input
                {...campo('email')}
                variante="ingreso"
                type="email"
                autoComplete="username"
                placeholder="nombre@hospital.uncu.edu.ar"
                autoFocus
              />
            </Field>

            <Field id="password" etiqueta="Contraseña" variante="ingreso" error={errores.password}>
              <div className="relative">
                <Input
                  {...campo('password')}
                  variante="ingreso"
                  type={verPassword ? 'text' : 'password'}
                  autoComplete="current-password"
                  placeholder="••••••••"
                  className="pr-12"
                />
                <button
                  type="button"
                  onClick={() => setVerPassword((v) => !v)}
                  aria-label={verPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}
                  aria-pressed={verPassword}
                  className="absolute top-1/2 right-2 grid size-9 -translate-y-1/2 place-items-center rounded-lg text-muted transition-colors hover:text-title"
                >
                  <Icon name={verPassword ? 'visibility_off' : 'visibility'} size={20} />
                </button>
              </div>
            </Field>

            <div className="flex flex-wrap items-center justify-between gap-3">
              <Checkbox
                etiqueta="Recordarme"
                checked={valores.recordarme}
                onChange={(e) => cambiar('recordarme', e.target.checked)}
              />
              {APP.catalogoUrl && (
                <a href={APP.catalogoUrl} className="text-[13px] font-semibold text-accent hover:underline">
                  Volver al catálogo
                </a>
              )}
            </div>

            <Button type="submit" tamano="ingreso" cargando={enviando} className="mt-1">
              Ingresar
            </Button>
          </form>

          {usuariosDePrueba && (
            <Alert tono="info" className="mt-8">
              <p>
                <strong className="font-semibold">Usuarios de prueba</strong> · contraseña{' '}
                <strong className="font-semibold">{usuariosDePrueba.password}</strong>
              </p>
              {usuariosDePrueba.usuarios.map((u) => (
                <p key={u.email} className="mt-1">
                  {u.email} · <strong className="font-semibold">{u.rol}</strong>
                </p>
              ))}
            </Alert>
          )}
        </main>
      </div>
    </div>
  )
}
