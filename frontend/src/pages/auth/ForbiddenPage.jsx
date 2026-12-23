import { Link } from 'react-router-dom';
import { ShieldAlert } from 'lucide-react';

export function ForbiddenPage() {
  return (
    <div className="flex min-h-[70vh] flex-col items-center justify-center text-center">
      <div className="rounded-full bg-red-100 p-4 text-red-600">
        <ShieldAlert className="h-10 w-10" />
      </div>
      <h1 className="mt-4 text-2xl font-bold text-slate-900">403 · Qasje e ndaluar</h1>
      <p className="mt-2 max-w-md text-sm text-slate-600">
        Nuk keni leje të mjaftueshme për ta hapur këtë faqe ose për të kryer këtë veprim.
      </p>
      <Link
        to="/dashboard"
        className="mt-6 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
      >
        Kthehu te Dashboard
      </Link>
    </div>
  );
}
