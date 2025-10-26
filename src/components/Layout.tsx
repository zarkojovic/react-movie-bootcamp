// src/components/Layout.tsx
export default function Layout({
  header,
  children,
}: {
  header?: React.ReactNode;
  children: React.ReactNode;
}) {
  return (
    <div className="min-h-screen bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100">
      {header}
      <main className="max-w-6xl mx-auto px-4 py-6">{children}</main>
    </div>
  );
}
