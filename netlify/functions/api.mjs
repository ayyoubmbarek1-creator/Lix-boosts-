// LIXBOOST Netlify function — production redeploy trigger
export default async (request) => {
  const headers = {
    "Content-Type": "application/json; charset=utf-8",
    "Cache-Control": "no-store",
    "Access-Control-Allow-Origin": "*",
    "Access-Control-Allow-Headers": "Content-Type",
    "Access-Control-Allow-Methods": "POST, OPTIONS"
  };

  const json = (statusCode, data) => new Response(JSON.stringify(data), { status: statusCode, headers });

  if (request.method === "OPTIONS") return new Response(null, { status: 204, headers });
  if (request.method !== "POST") return json(405, { error: "Méthode non autorisée." });

  const key = process.env.ZEFAME_API_KEY;
  if (!key) return json(503, { error: "Clé API absente. Ajoute ZEFAME_API_KEY dans les variables d'environnement Netlify." });

  let input;
  try { input = await request.json(); } catch { return json(400, { error: "Requête JSON invalide." }); }

  const action = input?.action;
  if (!["balance", "services", "add", "status"].includes(action)) {
    return json(400, { error: "Action inconnue." });
  }

  const params = new URLSearchParams({ key, action });
  if (action === "add") {
    const service = Number.parseInt(input.service, 10);
    const quantity = Number.parseInt(input.quantity, 10);
    let validUrl = false;
    try { const u = new URL(input.link); validUrl = u.protocol === "https:" || u.protocol === "http:"; } catch {}
    if (!Number.isInteger(service) || service <= 0 || !Number.isInteger(quantity) || quantity <= 0 || !validUrl) {
      return json(400, { error: "Service, lien et quantité valides obligatoires." });
    }
    params.set("service", String(service));
    params.set("link", input.link);
    params.set("quantity", String(quantity));
    if (typeof input.comments === "string" && input.comments.trim()) params.set("comments", input.comments.trim());
    if (typeof input.username === "string" && input.username.trim()) params.set("username", input.username.trim());
  }
  if (action === "status") {
    const order = Number.parseInt(input.order, 10);
    if (!Number.isInteger(order) || order <= 0) return json(400, { error: "Identifiant de commande invalide." });
    params.set("order", String(order));
  }

  try {
    const response = await fetch("https://zefame.com/api/v2", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: params,
      signal: AbortSignal.timeout(25000)
    });
    const raw = await response.text();
    let data;
    try { data = JSON.parse(raw); } catch { return json(502, { error: "Réponse fournisseur invalide." }); }
    if (!response.ok || data?.error) return json(502, { error: String(data?.error || "Erreur du fournisseur.") });
    return json(200, data);
  } catch {
    return json(502, { error: "Connexion au fournisseur impossible. Réessaie plus tard." });
  }
};
