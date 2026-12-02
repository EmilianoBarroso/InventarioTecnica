import { createInertiaApp } from '@inertiajs/react'
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import '@fontsource/montserrat/400.css'
import '@fontsource/montserrat/600.css'
import '@fontsource/montserrat/900.css'
import 'material-symbols/outlined.css'
import TemaProvider from '@/context/TemaProvider'
import ToastProvider from '@/context/ToastProvider'
import AppLayout from '@/layouts/AppLayout'
import { APP } from '@/config'

const paginas = import.meta.glob('./pages/**/*.jsx', { eager: true })

createInertiaApp({
  title: (titulo) => (titulo ? `${titulo} · ${APP.nombre}` : APP.nombre),
  resolve: (nombre) => {
    const pagina = paginas[`./pages/${nombre}.jsx`]
    // Menú lateral y encabezado: se dibujan una sola vez y se mantienen al cambiar de pantalla (el ingreso no los lleva).
    if (nombre !== 'Ingreso') pagina.default.layout ??= (contenido) => <AppLayout>{contenido}</AppLayout>
    return pagina
  },
  setup({ el, App, props }) {
    createRoot(el).render(
      <StrictMode>
        <TemaProvider>
          <ToastProvider>
            <App {...props} />
          </ToastProvider>
        </TemaProvider>
      </StrictMode>,
    )
  },
})
