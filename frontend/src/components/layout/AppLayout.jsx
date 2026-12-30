import { useState } from 'react';
import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom';
import {
  Building2,
  FileText,
  FolderKanban,
  LayoutDashboard,
  LogOut,
  Menu,
  Package,
  Receipt,
  ShieldCheck,
  Users,
  X,
} from 'lucide-react';
import { useAuth } from '../../context/AuthContext';

const NAV_ITEMS = [
  { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard, roles: null },
  {
    to: '/users',
    label: 'Përdoruesit & Rolet',
    icon: Users,
    roles: ['admin'],
  },
  {
    to: '/clients',
    label: 'Klientët (CRM)',
    icon: Building2,
    roles: ['admin', 'sales_manager', 'finance_manager', 'project_manager'],
  },
  {
    to: '/catalog',
    label: 'Katalogu',
    icon: Package,
    roles: ['admin', 'sales_manager', 'finance_manager', 'project_manager'],
  },
  {
    to: '/quotations',
    label: 'Ofertat',
    icon: FileText,
    roles: ['admin', 'sales_manager', 'finance_manager', 'project_manager'],
  },
  {
    to: '/contracts',
    label: 'Kontratat',
    icon: FileText,
    roles: ['admin', 'sales_manager', 'finance_manager', 'project_manager'],
  },
  {
    to: '/invoices',
    label: 'Faturat',
    icon: Receipt,
    roles: ['admin', 'finance_manager', 'sales_manager'],
  },
  {
    to: '/projects-preview',
    label: 'Projektet & Detyrat (Java 5)',
    icon: FolderKanban,
    roles: ['admin', 'project_manager', 'employee'],
    disabled: true,
  },
  {
    to: '/portal-preview',
    label: 'Portali i Klientit (Java 5)',
    icon: ShieldCheck,
    roles: ['client'],
    disabled: true,
  },
];

export function AppLayout() {
  const { user, logout, hasAnyRole } = useAuth();
  const navigate = useNavigate();
  const [sidebarOpen, setSidebarOpen] = useState(false);

  const visibleNav = NAV_ITEMS.filter(
    (item) => !item.roles || hasAnyRole(item.roles)
  );

  const handleLogout = async () => {
    await logout();
    navigate('/login', { replace: true });
  };

  return (
    <div className="flex min-h-screen bg-slate-50">
      {/* Mobile backdrop */}
      {sidebarOpen && (
        <div
          className="fixed inset-0 z-20 bg-slate-900/50 lg:hidden"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      {/* Sidebar */}
      <aside
        className={`fixed inset-y-0 left-0 z-30 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform lg:static lg:translate-x-0 ${
          sidebarOpen ? 'translate-x-0' : '-translate-x-full'
        }`}
      >
        <div className="flex h-16 items-center justify-between border-b border-slate-200 px-5">
          <Link to="/dashboard" className="text-lg font-bold tracking-tight text-indigo-700">
            CBMS · P03
          </Link>
          <button
            type="button"
            onClick={() => setSidebarOpen(false)}
            className="rounded p-1 text-slate-500 hover:bg-slate-100 lg:hidden"
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        <nav className="flex-1 space-y-1 p-3">
          {visibleNav.map((item) => {
            const Icon = item.icon;
            if (item.disabled) {
              return (
                <div
                  key={item.to}
                  className="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-400"
                  title="Do të aktivizohet në javët në vijim"
                >
                  <Icon className="h-4 w-4 shrink-0" />
                  <span>{item.label}</span>
                </div>
              );
            }

            return (
              <NavLink
                key={item.to}
                to={item.to}
                onClick={() => setSidebarOpen(false)}
                className={({ isActive }) =>
                  `flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ${
                    isActive
                      ? 'bg-indigo-50 text-indigo-700'
                      : 'text-slate-700 hover:bg-slate-100'
                  }`
                }
              >
                <Icon className="h-4 w-4 shrink-0" />
                <span>{item.label}</span>
              </NavLink>
            );
          })}
        </nav>

        <div className="border-t border-slate-200 p-4">
          <div className="mb-3">
            <p className="truncate text-sm font-semibold text-slate-900">{user?.name}</p>
            <p className="truncate text-xs text-slate-500">{user?.email}</p>
            <div className="mt-1.5 flex flex-wrap gap-1">
              {user?.roles?.map((r) => (
                <span
                  key={r.id}
                  className="inline-flex items-center rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-800"
                >
                  {r.name}
                </span>
              ))}
            </div>
          </div>
          <button
            type="button"
            onClick={handleLogout}
            className="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
          >
            <LogOut className="h-4 w-4" />
            Dil nga sistemi
          </button>
        </div>
      </aside>

      {/* Main Content */}
      <div className="flex flex-1 flex-col">
        <header className="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 lg:px-8">
          <button
            type="button"
            onClick={() => setSidebarOpen(true)}
            className="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
          >
            <Menu className="h-5 w-5" />
          </button>
          <div className="text-sm font-medium text-slate-600">
            Client &amp; Business Management System
          </div>
          <div className="text-xs text-slate-500">
            Praktika Profesionale 2026/27
          </div>
        </header>

        <main className="flex-1 p-4 lg:p-8">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
