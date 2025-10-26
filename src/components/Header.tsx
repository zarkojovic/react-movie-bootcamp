import { Link, NavLink } from "react-router-dom";

export default function Header() {
  const link = ({ isActive }: { isActive: boolean }) =>
    `px-3 py-2 rounded hover:bg-slate-200/60 dark:hover:bg-slate-800 ${isActive ? "font-semibold underline" : ""}`;

  return (
    <header className="border-b border-slate-200/60 dark:border-slate-800">
      <div className="max-w-6xl mx-auto px-4 py-4 flex items-center gap-4">
        <Link to="/" className="text-lg font-bold">
          React Movie Browser
        </Link>
        <nav className="ml-auto flex gap-2">
          <NavLink to="/" className={link}>
            Explore
          </NavLink>
          <NavLink to="/favorites" className={link}>
            Favorites
          </NavLink>
        </nav>
      </div>
    </header>
  );
}
