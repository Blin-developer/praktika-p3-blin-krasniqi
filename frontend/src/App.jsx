import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { AppLayout } from './components/layout/AppLayout';
import { AuthProvider } from './context/AuthContext';
import { ForbiddenPage } from './pages/auth/ForbiddenPage';
import { LoginPage } from './pages/auth/LoginPage';
import { CatalogPage } from './pages/catalog/CatalogPage';
import { ContractsPage } from './pages/contracts/ContractsPage';
import { ClientDetailPage } from './pages/crm/ClientDetailPage';
import { ClientsPage } from './pages/crm/ClientsPage';
import { DashboardPage } from './pages/dashboard/DashboardPage';
import { InvoiceDetailPage } from './pages/invoices/InvoiceDetailPage';
import { InvoiceFormPage } from './pages/invoices/InvoiceFormPage';
import { InvoicesPage } from './pages/invoices/InvoicesPage';
import { QuotationDetailPage } from './pages/quotations/QuotationDetailPage';
import { QuotationFormPage } from './pages/quotations/QuotationFormPage';
import { QuotationsPage } from './pages/quotations/QuotationsPage';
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
                <Route path="/catalog" element={<CatalogPage />} />
                <Route path="/quotations" element={<QuotationsPage />} />
                <Route path="/quotations/:id" element={<QuotationDetailPage />} />
                <Route path="/contracts" element={<ContractsPage />} />
              </Route>

              <Route element={<ProtectedRoute allowedRoles={['admin', 'finance_manager', 'sales_manager']} />}>
                <Route path="/invoices" element={<InvoicesPage />} />
                <Route path="/invoices/:id" element={<InvoiceDetailPage />} />
              </Route>

              <Route element={<ProtectedRoute allowedRoles={['admin', 'finance_manager']} />}>
                <Route path="/invoices/new" element={<InvoiceFormPage />} />
                <Route path="/invoices/:id/edit" element={<InvoiceFormPage />} />
              </Route>

              <Route element={<ProtectedRoute allowedRoles={['admin', 'sales_manager']} />}>
                <Route path="/quotations/new" element={<QuotationFormPage />} />
                <Route path="/quotations/:id/edit" element={<QuotationFormPage />} />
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
