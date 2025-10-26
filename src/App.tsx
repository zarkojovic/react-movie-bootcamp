import "./App.css";
import { BrowserRouter, Routes, Route, Link } from "react-router-dom";
import Layout from "./components/Layout";
import Header from "./components/Header";
import Explore from "./pages/Explore";
import Details from "./pages/Details";
import Favorites from "./pages/Favorites";

function App() {
  return (
    <BrowserRouter>
      <Layout header={<Header />}>
        <Routes>
          <Route path="/" element={<Explore />} />
          <Route path="/movie/:id" element={<Details />} />
          <Route path="/favorites" element={<Favorites />} />
        </Routes>
      </Layout>
    </BrowserRouter>
  );
}

export default App;
