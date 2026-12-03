<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Fuente extends Model
{
    public const AUTORIZACION = 'autorizacion';

    public const TIPOS = [
        'entrevista' => 'Entrevista',
        'cotizacion' => 'Cotización',
        'factura' => 'Factura',
        'estado_financiero' => 'Registro contable',
        self::AUTORIZACION => 'Carta de autorización',
        'foto' => 'Foto o documento',
        'observacion' => 'Observación',
    ];

    protected $table = 'fuentes';
    public $timestamps = false;
    protected $fillable = ['tipo', 'descripcion', 'referencia', 'fecha', 'anexo', 'demo', 'archivo', 'url', 'importe'];

    public function trazas() { return $this->hasMany(Traza::class, 'fuente_id'); }
    public function asientos() { return $this->hasMany(Asiento::class, 'fuente_id'); }

    public function tieneArchivo(): bool
    {
        return (bool) $this->archivo && Storage::disk('local')->exists($this->archivo);
    }

    public static function enlacesComerciales(?string $url): array
    {
        if (!$url || !filter_var($url, FILTER_VALIDATE_URL) || !in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true)) {
            return [];
        }

        $fichas = config('sic.fichas_fabricantes', []);
        if (isset($fichas[$url])) {
            return ['Ficha del fabricante' => $fichas[$url], 'Publicación en Vidrí' => $url];
        }

        return ['Consultar fuente' => $url];
    }
}
