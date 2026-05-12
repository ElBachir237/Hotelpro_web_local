<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 – Diagnostic</title>
    <style>
        body { font-family: sans-serif; max-width: 900px; margin: 2rem auto; padding: 0 1rem; background: #f5f5f5; }
        .box { background: #fff; padding: 1.25rem; margin-bottom: 1rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        h1 { color: #c00; margin-top: 0; }
        h2 { font-size: 1rem; color: #333; margin: 1rem 0 .5rem; }
        .url { word-break: break-all; background: #fff3cd; padding: .5rem; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th, td { text-align: left; padding: .4rem .6rem; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; }
        .tip { background: #e7f3ff; padding: .75rem; border-radius: 4px; margin-top: 1rem; }
        code { background: #f0f0f0; padding: 0 .25rem; }
    </style>
</head>
<body>
    <div class="box">
        <h1>404 – Page non trouvée (mode diagnostic)</h1>
        <p>Laravel a bien reçu la requête mais <strong>aucune route ne correspond</strong>. Voici ce qui a été reçu :</p>
        <h2>Requête reçue</h2>
        <p><strong>URL complète :</strong><br><span class="url">{{ $requestUrl }}</span></p>
        <p><strong>Chemin (path) :</strong> <code>{{ $requestPath }}</code></p>
        <p><strong>Méthode HTTP :</strong> <code>{{ $requestMethod }}</code></p>
    </div>

    <div class="box">
        <h2>Routes enregistrées contenant "hotel"</h2>
        <p>Si votre URL est <code>/hotel/cleaning-assignments</code>, le path doit être exactement <code>hotel/cleaning-assignments</code> (sans slash initial).</p>
        @if(!empty($routesHotel))
            <table>
                <thead><tr><th>Méthode</th><th>URI</th><th>Nom</th></tr></thead>
                <tbody>
                    @foreach($routesHotel as $r)
                        <tr>
                            <td>{{ $r['method'] ?? '-' }}</td>
                            <td><code>{{ $r['uri'] ?? $r['error'] ?? '-' }}</code></td>
                            <td>{{ $r['name'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p>Aucune route trouvée.</p>
        @endif
    </div>

    <div class="box">
        <h2>Routes enregistrées contenant "housekeeping"</h2>
        @if(!empty($routesHousekeeping))
            <table>
                <thead><tr><th>Méthode</th><th>URI</th><th>Nom</th></tr></thead>
                <tbody>
                    @foreach($routesHousekeeping as $r)
                        <tr>
                            <td>{{ $r['method'] ?? '-' }}</td>
                            <td><code>{{ $r['uri'] ?? $r['error'] ?? '-' }}</code></td>
                            <td>{{ $r['name'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p>Aucune route trouvée.</p>
        @endif
    </div>

    <div class="box tip">
        <strong>À vérifier :</strong>
        <ul style="margin-bottom: 0;">
            <li>Le <strong>path</strong> ci‑dessus doit correspondre à l’URI d’une route (ex. <code>hotel/cleaning-assignments</code>).</li>
            <li>Si le path est différent (ex. avec un préfixe comme <code>hotelpro/public/hotel/...</code>), le serveur web (Apache/Nginx) n’envoie pas la bonne URL à Laravel : vérifier la racine du site (DocumentRoot = <code>public</code>).</li>
            <li>Si vous utilisez <code>php artisan serve</code>, lancer avec <code>--host=0.0.0.0</code> et vérifier qu’aucun autre logiciel n’écoute sur le même port.</li>
        </ul>
    </div>
</body>
</html>
