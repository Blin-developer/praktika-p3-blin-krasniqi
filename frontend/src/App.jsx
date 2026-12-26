import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { AppLayout } from './components/layout/AppLayout';
import { AuthProvider } from './context/AuthContext';
import { ForbiddenPage } from './pages/auth/ForbiddenPage';
import { LoginPage } from './pages/auth/LoginPage';
import { ClientDetailPage } from './pages/crm/ClientDetailPage';
import { ClientsPage } from './pages/crm/ClientsPage';
import { DashboardPage } from './pages/dashboard/DashboardPage';
import { UsersPage } from './pages/settings/UsersPage';
import { ProtectedRoute } from './routes/ProtectedRoute';

export default function App() {
  return (
    <AuthProvider>
      <BrowserRouter>
        <Routes>
          <Route path="/login" element={<LoginPage />} />

          <Route element={<ProtectedRoute />}>
            <Route element={<AppLayout />}>
              <Route path="/dashboard" element={<DashboardPage />} />
              <Route path="/forbidden" element={<ForbiddenPage />} />

              <Route
                element={
                  <ProtectedRoute
                    allowedRoles={['admin', 'sales_manager', 'finance_manager', 'project_manager']}
                  />
                }
              >
                <Route path="/clients" element={<ClientsPage />} />
                <Route path="/clients/:id" element={<ClientDetailPage />} />
              </Route>

              <Route element={<ProtectedRoute allowedRoles={['admin']} />}>
                <Route path="/users" element={<UsersPage />} />
              </Route>
            </Route>
          </Route>

          <Route path="*" element={<Navigate to="/dashboard" replace />} />
        </Routes>
      </BrowserRouter>
    </AuthProvider>
  );
}
