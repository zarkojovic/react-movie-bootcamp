export type MovieSummary = {
  id: string;
  title: string;
  year?: string;
  poster?: string;
};

export type SearchResult = {
  items: MovieSummary[];
  total: number;
  error?: string;
};

export type MovieDetail = MovieSummary & {
  plot?: string;
  genre?: string;
  runtime?: string;
  rated?: string;
  released?: string;
};
