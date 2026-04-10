<?php

require_once __DIR__ . '/config.php';

$apiKey = GEMINI_API_KEY;
$url = "https://generativelanguage.googleapis.com/v1beta/models?key=" . $apiKey;

echo "<h3>Listando modelos disponíveis para sua chave API:</h3>";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    echo "Erro na requisição. Código HTTP: $httpCode <br>";
    echo "Resposta Bruta: <pre>" . htmlspecialchars($response) . "</pre>";
} else {
    $data = json_decode($response, true);
    if (isset($data['models'])) {
        echo "<table><tr><th>Nome</th><th>Display Name</th></tr>";
        foreach ($data['models'] as $model) {
            echo "<tr><td><code>" . $model['name'] . "</code></td><td>" . $model['displayName'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "Nenhum modelo encontrado na resposta JSON.";
        echo "<pre>" . print_r($data, true) . "</pre>";
    }
}
?>
<style>
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
    code { background: #eee; padding: 2px 4px; }
</style>
