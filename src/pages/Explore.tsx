const FEATURED_IDS = [
  "tt0133093",
  "tt0111161",
  "tt0068646",
  "tt0468569",
  "tt0109830",
  "tt1375666",
  "tt0120737",
  "tt4154796",
];
import { useEffect, useMemo, useState } from "react";
import SearchBar from "../components/SearchBar";
import MovieCard from "../components/MovieCard";
import { getManyMoviesById, searchMovies } from "../lib/api";
import { useDebounce } from "../hooks/useDebounce";
import type { MovieSummary } from "../lib/types";

export default function Explore() {
  const [query, setQuery] = useState("");
  const debounced = useDebounce(query, 500);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [items, setItems] = useState<MovieSummary[]>([]);
  const [total, setTotal] = useState(0);
  const [featured, setFeatured] = useState<MovieSummary[] | null>(null);
  const [featError, setFeatError] = useState<string | null>(null);
  useEffect(() => {
    let cancelled = false;
    async function run() {
      if (!debounced.trim()) {
        setItems([]);
        setTotal(0);
        setError(null);
        return;
      }
      setLoading(true);
      setError(null);
      const res = await searchMovies(debounced);
      if (!cancelled) {
        setItems(res.items);
        setTotal(res.total);
        setError(res.error ?? null);
        setLoading(false);
      }
    }
    run();
    return () => {
      cancelled = true;
    };
  }, [debounced]);

  useEffect(() => {
    let cancelled = false;
    async function loadFeatured() {
      try {
        const items = await getManyMoviesById(FEATURED_IDS);
        if (!cancelled) setFeatured(items);
      } catch (e) {
        if (!cancelled) setFeatError("Could not load featured movies");
      }
    }
    loadFeatured();
    return () => {
      cancelled = true;
    };
  }, []);
  const header = useMemo(() => {
    if (loading) return `Searching “${debounced}”…`;
    if (error) return `Error: ${error}`;
    if (!debounced) return "Search movies";
    return `${total} results for “${debounced}”`;
  }, [debounced, loading, error, total]);

  return (
    <section className="space-y-4">
      <h1 className="text-2xl font-bold">Explore Movies</h1>
      <SearchBar value={query} onChange={setQuery} />

      <p className="text-sm opacity-80">{header}</p>

      {!debounced && (
        <section className="space-y-3">
          <h2 className="text-xl font-semibold">Featured</h2>

          {!featured && !featError && (
            <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
              {Array.from({ length: 8 }).map((_, i) => (
                <div
                  key={i}
                  className="rounded-lg bg-white dark:bg-slate-800 shadow overflow-hidden"
                >
                  <div className="aspect-[2/3] animate-pulse bg-slate-200 dark:bg-slate-700" />
                  <div className="p-3 space-y-2">
                    <div className="h-4 w-2/3 bg-slate-200 dark:bg-slate-700 animate-pulse rounded" />
                    <div className="h-3 w-1/3 bg-slate-200 dark:bg-slate-700 animate-pulse rounded" />
                  </div>
                </div>
              ))}
            </div>
          )}

          {featError && <p className="text-red-600">{featError}</p>}

          {featured && (
            <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
              {featured.map((m) => (
                <MovieCard key={m.id} movie={m} />
              ))}
            </div>
          )}
        </section>
      )}

      {loading && (
        <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
          {Array.from({ length: 8 }).map((_, i) => (
            <div
              key={i}
              className="rounded-lg bg-white dark:bg-slate-800 shadow overflow-hidden"
            >
              <div className="aspect-[2/3] animate-pulse bg-slate-200 dark:bg-slate-700" />
              <div className="p-3 space-y-2">
                <div className="h-4 w-2/3 bg-slate-200 dark:bg-slate-700 animate-pulse rounded" />
                <div className="h-3 w-1/3 bg-slate-200 dark:bg-slate-700 animate-pulse rounded" />
              </div>
            </div>
          ))}
        </div>
      )}

      {!loading && !error && debounced && items.length === 0 && (
        <div className="opacity-80">No movies found. Try another search.</div>
      )}

      {!loading && !error && items.length > 0 && (
        <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
          {items.map((m) => (
            <MovieCard key={m.id} movie={m} />
          ))}
        </div>
      )}

      {error && (
        <div className="text-red-600">
          Something went wrong. Please try again.
        </div>
      )}
    </section>
  );
}
