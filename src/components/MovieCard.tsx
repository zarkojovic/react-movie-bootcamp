import { Link } from "react-router-dom";
import type { MovieSummary } from "../lib/types";

export default function MovieCard({
  movie,
  onFavorite,
}: {
  movie: MovieSummary;
  onFavorite?: (m: MovieSummary) => void;
}) {
  return (
    <div className="rounded-lg overflow-hidden bg-white dark:bg-slate-800 shadow">
      <Link to={`/movie/${movie.id}`} className="block">
        <div className="bg-slate-200 dark:bg-slate-700 aspect-[2/3] overflow-hidden">
          {movie.poster ? (
            <img
              src={movie.poster}
              alt={movie.title}
              className="w-full h-full object-cover"
            />
          ) : (
            <div className="w-full h-full grid place-items-center text-sm opacity-70">
              No Poster
            </div>
          )}
        </div>
      </Link>
      <div className="p-3 flex items-start gap-2">
        <div className="flex-1">
          <h3 className="font-semibold">{movie.title}</h3>
          {movie.year && <p className="text-sm opacity-80">{movie.year}</p>}
        </div>
        {onFavorite && (
          <button
            className="px-2 py-1 text-sm rounded border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700"
            onClick={() => onFavorite(movie)}
            aria-label="Add to favorites"
          >
            ☆
          </button>
        )}
      </div>
    </div>
  );
}
