import { useAuth } from '../../context/AuthContext';

const ROLE_DESCRIPTIONS = {
  admin: 'Administrim i plotë: përdoruesit, rolet, konfigurimet e kompanisë dhe audit log.',
  sales_manager: 'Menaxhimi i klientëve, kontakteve, katalogut, ofertave dhe kontratave.',
  finance_manager: 'Menaxhimi i faturave, pagesave, shpenzimeve dhe raporteve financiare.',
  project_manager: 'Menaxhimi i projekteve, detyrave, ekipeve, orëve të punës dhe ticket-eve.',
  employee: 'Detyrat e caktuara, regjistrimi i orëve të punës dhe ticket-et e mbështetjes.',
  client: 'Portali i klientit: ofertat, kontratat, projektet e publikuara, faturat dhe pagesat.',
};

export function DashboardPage() {
  const { user } = useAuth();

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-bold text-slate-900">
          Mirë se vini, {user?.name}
        </h1>
        <p className="mt-1 text-sm text-slate-600">
          Pamja e përshtatur sipas rolit tuaj në sistem.
        </p>
      </div>

      <div className="grid gap-4 md:grid-cols-2">
        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
          <h2 className="text-sm font-semibold tracking-wide text-slate-500 uppercase">
            Roli Aktiv
          </h2>
          <div className="mt-3 space-y-2">
            {user?.roles?.map((role) => (
              <div key={role.id} className="rounded-lg bg-slate-50 p-3">
                <p className="font-semibold text-indigo-700">{role.name}</p>
                <p className="mt-1 text-sm text-slate-600">
                  {ROLE_DESCRIPTIONS[role.slug] || 'Qasje standarde.'}
                </p>
              </div>
            ))}
          </div>
        </div>

        <div className="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
          <h2 className="text-sm font-semibold tracking-wide text-slate-500 uppercase">
            Statusi i Javës 1 (Dita 2)
          </h2>
          <ul className="mt-3 space-y-2 text-sm text-slate-700">
            <li>• Autentikimi me Laravel Sanctum &amp; token aktiv</li>
            <li>• 6 rolet zyrtare me izolim server-side &amp; UI</li>
            <li>• Tabela e përdoruesve, roleve, cilësimeve &amp; audit_logs</li>
            <li>• Hapi i radhës: CRM, kontaktet dhe katalogu (Java 2)</li>
          </ul>
        </div>
      </div>
    </div>
  );
}
