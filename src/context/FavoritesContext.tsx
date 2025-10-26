// src/context/FavoritesContext.tsx
import React, { createContext, useContext, useReducer, useEffect } from "react";
type MovieSummary = {
  id: string;
  title: string;
  year?: string;
  poster?: string;
};
type State = { map: Record<string, MovieSummary> };
type Action =
  | { type: "add"; movie: MovieSummary }
  | { type: "remove"; id: string };

function reducer(state: State, action: Action): State {
  if (action.type === "add")
    return { map: { ...state.map, [action.movie.id]: action.movie } };
  if (action.type === "remove") {
    const { [action.id]: _, ...rest } = state.map;
    return { map: rest };
  }
  return state;
}

const Ctx = createContext<{
  favorites: MovieSummary[];
  add: (m: MovieSummary) => void;
  remove: (id: string) => void;
}>({ favorites: [], add: () => {}, remove: () => {} });

export function FavoritesProvider({ children }: { children: React.ReactNode }) {
  const initial: State = (() => {
    try {
      return JSON.parse(localStorage.getItem("favorites") || "") || { map: {} };
    } catch {
      return { map: {} };
    }
  })();
  const [state, dispatch] = useReducer(reducer, initial);
  useEffect(() => {
    localStorage.setItem("favorites", JSON.stringify(state));
  }, [state]);
  return (
    <Ctx.Provider
      value={{
        favorites: Object.values(state.map),
        add: (m) => dispatch({ type: "add", movie: m }),
        remove: (id) => dispatch({ type: "remove", id }),
      }}
    >
      {children}
    </Ctx.Provider>
  );
}
export const useFavorites = () => useContext(Ctx);
