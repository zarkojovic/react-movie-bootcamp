// src/lib/api.ts
const BASE = import.meta.env.VITE_OMDB_BASE_URL || "https://www.omdbapi.com";
const KEY = import.meta.env.VITE_OMDB_API_KEY;

export async function searchMovies(query: string) {
  if (!query.trim()) return { items: [], total: 0 };
  const res = await fetch(
    `${BASE}/?apikey=${KEY}&s=${encodeURIComponent(query)}&type=movie`
  );
  const data = await res.json();
  if (data.Response === "False")
    return { items: [], total: 0, error: data.Error };
  const items = (data.Search ?? []).map((m: any) => ({
    id: m.imdbID,
    title: m.Title,
    year: m.Year,
    poster: m.Poster !== "N/A" ? m.Poster : undefined,
  }));
  return { items, total: Number(data.totalResults ?? 0) };
}
