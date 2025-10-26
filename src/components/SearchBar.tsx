import { useState } from "react";

export default function SearchBar({
  value,
  onChange,
}: {
  value: string;
  onChange: (v: string) => void;
}) {
  const [local, setLocal] = useState(value);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    onChange(local);
  };

  return (
    <form onSubmit={submit} className="flex items-center gap-2">
      <label htmlFor="q" className="sr-only">
        Search movies
      </label>
      <input
        id="q"
        value={local}
        onChange={(e) => setLocal(e.target.value)}
        placeholder="Search movies…"
        className="w-full rounded-md border border-slate-300 bg-white px-3 py-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:bg-slate-800 dark:border-slate-700"
      />
      <button
        type="button"
        onClick={() => {
          setLocal("");
          onChange("");
        }}
        className="px-3 py-2 rounded-md border border-slate-300 dark:border-slate-700"
        aria-label="Clear"
        title="Clear"
      >
        Clear
      </button>
      <button
        type="submit"
        className="px-4 py-2 rounded-md bg-indigo-600 text-white hover:bg-indigo-700"
      >
        Search
      </button>
    </form>
  );
}
