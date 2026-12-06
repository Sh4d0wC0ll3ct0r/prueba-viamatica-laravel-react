import { Navigate, Route, Routes } from 'react-router-dom'
import { ProtectedRoute, PublicOnlyRoute, RequireMenuOption } from './auth/ProtectedRoute'
import { AppLayout } from './components/layout/AppLayout'
import { BulkUploadPage } from './pages/BulkUploadPage'
import { DashboardPage } from './pages/DashboardPage'
import { ForgotPasswordPage } from './pages/ForgotPasswordPage'
import { LoginPage } from './pages/LoginPage'
import { NotFoundPage } from './pages/NotFoundPage'
import { ResetPasswordPage } from './pages/ResetPasswordPage'
import { UsersPage } from './pages/usuarios/UsersPage'
import { WelcomePage } from './pages/WelcomePage'

export default function App() {
  return (
    <Routes>
      <Route element={<PublicOnlyRoute />}>
        <Route path="/login" element={<LoginPage />} />
        <Route path="/recuperar" element={<ForgotPasswordPage />} />
      </Route>
      {/* El restablecimiento es accesible con o sin sesion (enlace del correo). */}
      <Route path="/restablecer" element={<ResetPasswordPage />} />

      <Route element={<ProtectedRoute />}>
        <Route element={<AppLayout />}>
          <Route index element={<Navigate to="/bienvenida" replace />} />
          <Route path="/bienvenida" element={<RequireMenuOption ruta="/bienvenida"><WelcomePage /></RequireMenuOption>} />
          <Route path="/usuarios" element={<RequireMenuOption ruta="/usuarios"><UsersPage /></RequireMenuOption>} />
          <Route path="/dashboard" element={<RequireMenuOption ruta="/dashboard"><DashboardPage /></RequireMenuOption>} />
          <Route path="/carga-masiva" element={<RequireMenuOption ruta="/carga-masiva"><BulkUploadPage /></RequireMenuOption>} />
          <Route path="*" element={<NotFoundPage />} />
        </Route>
      </Route>
    </Routes>
  )
}
