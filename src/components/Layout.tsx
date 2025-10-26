// src/components/Layout.tsx
export default function Layout({
  header,
  children,
}: {
  header?: React.ReactNode;
  children: React.ReactNode;
}) {
  return (
    <div className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-900 dark:text-slate-100">
      {header}
      <main id="main" className="max-w-6xl mx-auto px-4 py-6">
        {children}
      </main>
      <footer className="mt-10 border-t border-slate-200/70 dark:border-slate-800">
        <div className="max-w-6xl mx-auto px-4 py-6 text-sm opacity-80">
          React Movie Browser • Workshop
        </div>
      </footer>
    </div>
  );
}
