import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Select } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { tecnicosApi } from '@/services/tecnicos'

const MINIMO = 8
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

// Los mismos mensajes que `TecnicoService`.
const erroresContrasena = (v) => ({
  ...(v.password.length < MINIMO && {
    password: `La contraseña tiene que tener al menos ${MINIMO} caracteres.`,
  }),
  ...(v.password.length >= MINIMO &&
    v.password !== v.password_confirmation && {
      password_confirmation: 'Las contraseñas no coinciden.',
    }),
})

function Botones({ enviando, onCerrar, texto }) {
  return (
    <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
      <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
        Cancelar
      </Button>
      <Button type="submit" icono="save" cargando={enviando}>
        {texto}
      </Button>
    </div>
  )
}

function CamposContrasena({ campo, errores, etiqueta = 'Contraseña', primero = false }) {
  return (
    <>
      <Field
        id="password"
        etiqueta={etiqueta}
        requerido
        error={errores.password}
        ayuda={`Al menos ${MINIMO} caracteres.`}
      >
        <Input
          {...campo('password', { ayuda: true })}
          type="password"
          autoComplete="new-password"
          autoFocus={primero}
        />
      </Field>
      <Field id="password_confirmation" etiqueta="Repetí la contraseña" requerido error={errores.password_confirmation}>
        <Input {...campo('password_confirmation')} type="password" autoComplete="new-password" />
      </Field>
    </>
  )
}

function FormularioTecnico({ tecnico, roles, onCerrar, onGuardado }) {
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario(
    {
      nombre: tecnico?.nombre ?? '',
      email: tecnico?.email ?? '',
      rol: tecnico?.rol ?? '',
      password: '',
      password_confirmation: '',
    },
    (v) => ({
      ...(!v.nombre.trim() && { nombre: 'Indicá el nombre.' }),
      ...(!v.email.trim() && { email: 'Indicá el correo.' }),
      ...(v.email.trim() &&
        !EMAIL.test(v.email.trim()) && {
          email: 'Ese correo no es válido.',
        }),
      ...(!v.rol && { rol: 'Elegí el rol.' }),
      ...(!tecnico && erroresContrasena(v)),
    }),
  )

  const guardar = async ({ password, password_confirmation, ...datos }) => {
    if (tecnico) await tecnicosApi.actualizar(tecnico.id, datos)
    else
      await tecnicosApi.crear({
        ...datos,
        password,
        password_confirmation,
      })
    onGuardado(datos)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}
      <div className="grid gap-4 sm:grid-cols-2">
        <Field id="nombre" etiqueta="Nombre" requerido error={errores.nombre}>
          <Input {...campo('nombre')} placeholder="Ej.: Mariana Torres" maxLength={255} autoComplete="off" autoFocus />
        </Field>
        <Field id="email" etiqueta="Correo" requerido error={errores.email}>
          <Input
            {...campo('email')}
            type="email"
            placeholder="nombre@hospital.uncu.edu.ar"
            maxLength={255}
            autoComplete="off"
          />
        </Field>
        <Field id="rol" etiqueta="Rol" requerido error={errores.rol}>
          <Select
            {...campo('rol')}
            opciones={roles.map((r) => ({
              valor: r.valor,
              etiqueta: r.etiqueta,
            }))}
            placeholder={tecnico ? undefined : 'Elegí el rol'}
          />
        </Field>
        {!tecnico && <div className="hidden sm:block" />}
        {!tecnico && <CamposContrasena campo={campo} errores={errores} etiqueta="Contraseña inicial" />}
      </div>
      <Botones enviando={enviando} onCerrar={onCerrar} texto={tecnico ? 'Guardar los cambios' : 'Crear técnico'} />
    </form>
  )
}

/** Alta y edición de un técnico (`tecnico` null = uno nuevo). */
export function ModalTecnico({ abierto, onCerrar, tecnico = null, roles, onGuardado }) {
  return (
    <Modal abierto={abierto} onCerrar={onCerrar} titulo={tecnico ? 'Editar técnico' : 'Nuevo técnico'} ancho="max-w-xl">
      <FormularioTecnico tecnico={tecnico} roles={roles} onCerrar={onCerrar} onGuardado={onGuardado} />
    </Modal>
  )
}

function FormularioContrasena({ tecnico, onCerrar, onGuardado }) {
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario(
    { password: '', password_confirmation: '' },
    erroresContrasena,
  )
  const guardar = async (datos) => {
    await tecnicosApi.restablecerContrasena(tecnico.id, datos)
    onGuardado()
  }
  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}
      <p className="text-sm text-ink">
        Le ponés una contraseña nueva a <strong className="font-semibold text-title">{tecnico.nombre}</strong>. Si tiene
        la sesión abierta, se le cierra.
      </p>
      <CamposContrasena campo={campo} errores={errores} etiqueta="Contraseña nueva" primero />
      <Botones enviando={enviando} onCerrar={onCerrar} texto="Restablecer" />
    </form>
  )
}

/** El administrador restablece la contraseña de un técnico. */
export function ModalContrasena({ abierto, onCerrar, tecnico, onGuardado }) {
  return (
    <Modal abierto={abierto} onCerrar={onCerrar} titulo="Restablecer contraseña" ancho="max-w-md">
      {tecnico && <FormularioContrasena tecnico={tecnico} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}

function FormularioMiContrasena({ onCerrar, onGuardado }) {
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario(
    { actual: '', password: '', password_confirmation: '' },
    (v) => ({
      ...(!v.actual && { actual: 'Indicá tu contraseña actual.' }),
      ...erroresContrasena(v),
    }),
  )
  const guardar = async (datos) => {
    await tecnicosApi.cambiarMiContrasena(datos)
    onGuardado()
  }
  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}
      <Field id="actual" etiqueta="Contraseña actual" requerido error={errores.actual}>
        <Input {...campo('actual')} type="password" autoComplete="current-password" autoFocus />
      </Field>
      <CamposContrasena campo={campo} errores={errores} etiqueta="Contraseña nueva" />
      <Botones enviando={enviando} onCerrar={onCerrar} texto="Cambiar contraseña" />
    </form>
  )
}

/** Cada usuario cambia la suya desde el menú de usuario. */
export function ModalMiContrasena({ abierto, onCerrar, onGuardado }) {
  return (
    <Modal abierto={abierto} onCerrar={onCerrar} titulo="Cambiar contraseña" ancho="max-w-md">
      <FormularioMiContrasena onCerrar={onCerrar} onGuardado={onGuardado} />
    </Modal>
  )
}
