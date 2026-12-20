<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Puente entre la plataforma y el gateway de WhatsApp (whatsapp-qr-gateway).
 * Permite ver el QR/estado y re-vincular el número desde la UI, sin usar la terminal.
 * Hace la llamada del lado servidor (evita CORS y mantiene privado el secreto).
 */
class GatewayBridgeController extends Controller
{
    protected function base(): string
    {
        return rtrim((string)config('aiva.gateway.url', 'http://127.0.0.1:3000'), '/');
    }

    /** Estado de la sesión y QR actual del gateway. */
    public function qr(Request $request)
    {
        $tenant = $request->query('tenant', $request->input('tenant'));
        $url = $this->base() . '/qr' . (($tenant !== null && $tenant !== '') ? ('?tenant=' . urlencode((string)$tenant)) : '');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
        ]);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        curl_close($ch);

        if ($errno || $raw === false) {
            return response()->json([
                'status' => 'ERROR',
                'connected' => false,
                'message' => 'No se pudo contactar el gateway. Verifica que esté corriendo (npm run start:gateway).',
            ]);
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return response()->json(['status' => 'ERROR', 'connected' => false, 'message' => 'Respuesta inválida del gateway.']);
        }
        return response()->json($data);
    }

    /** Dispara la re-vinculación (nuevo QR) en el gateway. */
    public function relink(Request $request)
    {
        $secret = (string)config('aiva.gateway.secret', '');
        $tenant = $request->query('tenant', $request->input('tenant'));
        $url = $this->base() . '/relink' . (($tenant !== null && $tenant !== '') ? ('?tenant=' . urlencode((string)$tenant)) : '');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => '{}',
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-gateway-secret: ' . $secret,
            ],
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
        ]);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        curl_close($ch);

        if ($errno || $raw === false) {
            return response()->json([
                'status' => 'ERROR',
                'message' => 'No se pudo contactar el gateway. Verifica que esté corriendo.',
            ]);
        }
        $data = json_decode($raw, true);
        return response()->json(is_array($data) ? $data : ['status' => 'ERROR', 'message' => 'Respuesta inválida del gateway.']);
    }
}
