<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        foreach (['smft' => 'SMFT', 'bpmft' => 'BPMFT'] as $kunci => $jenis) {
            $data[$kunci] = DB::table('calons')
                ->select(DB::raw('count(suaras.id) as voted, calons.nama_panggilan'))
                ->leftJoin('suaras', 'calons.id', '=', 'suaras.calon_id')
                ->where('calons.jenis_calon', '=', $jenis)
                ->groupBy('calons.nama_panggilan')
                ->orderBy('voted', 'desc')
                ->get();
        }

        $data['jml_milih'] = Mahasiswa::where('status', 'voted')->get()->count();
        $data['jml_golput'] = Mahasiswa::where('status', 'terverifikasi')->get()->count();

        return view('admin/index', ['data' => $data]);
    }
}
