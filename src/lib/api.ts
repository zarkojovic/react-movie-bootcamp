import type { MovieDetail, MovieSummary, SearchResult } from "./types";

const BASE = import.meta.env.VITE_OMDB_BASE_URL || "https://www.omdbapi.com";
const KEY = import.meta.env.VITE_OMDB_API_KEY;

function safePoster(p: unknown) {
  return typeof p === "string" && p !== "N/A" ? p : undefined;
}

export async function searchMovies(query: string): Promise<SearchResult> {
  if (!query.trim()) return { items: [], total: 0 };
  const url = `${BASE}/?apikey=${KEY}&s=${encodeURIComponent(query)}&type=movie`;
  const res = await fetch(url);
  const data = await res.json();
  if (data.Response === "False") {
    return { items: [], total: 0, error: data.Error || "No results" };
  }
  const items = (data.Search ?? []).map((m: any) => ({
    id: m.imdbID,
    title: m.Title,
    year: m.Year,
    poster: safePoster(m.Poster),
  }));
  return { items, total: Number(data.totalResults ?? 0) };
}

export async function getManyMoviesById(
  ids: string[]
): Promise<MovieSummary[]> {
  const results = await Promise.all(
    ids.map(async (id) => {
      try {
        const d = await getMovieById(id);
        return {
          id: d.id,
          title: d.title,
          year: d.year,
          poster: d.poster,
        } as MovieSummary;
      } catch {
        return null;
      }
    })
  );
  return results.filter(Boolean) as MovieSummary[];
}

export async function getMovieById(id: string): Promise<MovieDetail> {
  const url = `${BASE}/?apikey=${KEY}&i=${encodeURIComponent(id)}&plot=full`;
  const d = await (await fetch(url)).json();
  if (d.Response === "False") throw new Error(d.Error || "Not found");
  return {
    id: d.imdbID,
    title: d.Title,
    year: d.Year,
    poster: safePoster(d.Poster),
    plot: d.Plot !== "N/A" ? d.Plot : "",
    genre: d.Genre,
    runtime: d.Runtime,
    rated: d.Rated,
    released: d.Released,
  };
}
