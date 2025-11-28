import { useState } from "react";

export default function App() {
  const [query, setQuery] = useState("");
  const [result, setResult] = useState("");

  const runAgent = async () => {
    const res = await fetch("http://localhost:8000/run-agent", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ query }),
    });
    const data = await res.json();
    setResult(data.response);
  };

  return (
    <div className="h-screen bg-black text-green-400 font-mono flex items-center justify-center">
      <div className="border-4 border-green-400 rounded-2xl w-3/4 h-3/4 p-6 flex flex-col shadow-lg">
        <div className="flex-1 overflow-auto bg-black p-4 rounded-xl border border-green-400">
          <pre>{result}</pre>
        </div>
        <div className="mt-4 flex">
          <input
            className="flex-1 bg-black border border-green-400 p-2 text-green-400 rounded-lg"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Digite seu comando..."
          />
          <button
            onClick={runAgent}
            className="ml-2 px-4 py-2 bg-green-400 text-black rounded-lg hover:bg-green-300"
          >
            Executar
          </button>
        </div>
      </div>
    </div>
  );
}