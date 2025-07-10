<?php

namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SoInvTienda;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\SoInvTiendasImport; // Importador personalizado

class SoInvTiendaController extends Controller
{
    // Mostrar formulario para subir el archivo Excel
    public function uploadForm()
    {
        return view('so_inv_tiendas.upload');
    }

    // Procesar el archivo Excel
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls', // Validar que sea un archivo Excel
        ]);

        $file = $request->file('file');

        // Importar el archivo usando el importador personalizado
        Excel::import(new SoInvTiendasImport, $file);

        return redirect()->back()->with('success', 'Archivo cargado y procesado correctamente.');
    }
}