<?php

namespace App\Http\Controllers\Web\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use Illuminate\Http\Response;

class IndexacionController extends Controller
{
    public function robots(): Response
    {
        return response('User-agent: *'."\n".'Sitemap: '.route('tienda.sitemap')."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        $productos = Producto::enTienda()->orderBy('id')->pluck('slug');

        $contenido = '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('tienda.sitemap', compact('productos'))->render();

        return response($contenido, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
