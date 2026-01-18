<?php

namespace App\Http\Controllers;

use App\Models\Amigo;
use App\Support\Cumpleanos;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AmigoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $mes = $request->query('mes');
        $search = $request->query('search', $request->query('nombre'));

        $query = Amigo::query();

        if ($mes !== null && $mes !== '') {
            $mesInt = (int) $mes;
            if ($mesInt < 1 || $mesInt > 12) {
                throw ValidationException::withMessages(['mes' => 'Mes inválido']);
            }
            $query->whereMonth('fecha_nacimiento', $mesInt);
        }

        if ($search !== null && $search !== '') {
            $query->where('nombre_completo', 'like', '%'.$search.'%');
        }

        $driver = DB::getDriverName();
        $today = Carbon::today();
        $todayMd = $today->format('m-d');
        $todayYear = $today->year;
        $todayDate = $today->toDateString();

        if ($driver === 'mysql') {
            $orderExpression = "CASE
                WHEN DATE_FORMAT(fecha_nacimiento, '%m-%d') >= ?
                    THEN DATEDIFF(STR_TO_DATE(CONCAT(?, '-', DATE_FORMAT(fecha_nacimiento, '%m-%d')), '%Y-%m-%d'), ?)
                ELSE DATEDIFF(STR_TO_DATE(CONCAT(? + 1, '-', DATE_FORMAT(fecha_nacimiento, '%m-%d')), '%Y-%m-%d'), ?)
            END";
            $query->orderByRaw($orderExpression.' asc', [$todayMd, $todayYear, $todayDate, $todayYear, $todayDate]);
        } elseif ($driver === 'sqlite') {
            $orderExpression = "CASE
                WHEN strftime('%m-%d', fecha_nacimiento) >= ?
                    THEN CAST((julianday(CAST(? AS TEXT) || '-' || strftime('%m-%d', fecha_nacimiento)) - julianday(date(?))) AS INTEGER)
                ELSE CAST((julianday(CAST(? + 1 AS TEXT) || '-' || strftime('%m-%d', fecha_nacimiento)) - julianday(date(?))) AS INTEGER)
            END";
            $query->orderByRaw($orderExpression.' asc', [$todayMd, $todayYear, $todayDate, $todayYear, $todayDate]);
        } else {
            $query->orderBy('fecha_nacimiento');
        }

        $perPage = (int) $request->query('per_page', 10);
        if ($perPage < 1) {
            $perPage = 10;
        }
        if ($perPage > 50) {
            $perPage = 50;
        }

        $paginator = $query->paginate($perPage);

        $data = $paginator->getCollection()->map(function (Amigo $amigo): array {
            $birth = Carbon::parse($amigo->fecha_nacimiento);

            return [
                'id' => $amigo->id,
                'nombre_completo' => $amigo->nombre_completo,
                'cumple_ddmm' => Cumpleanos::cumpleDdMm($birth),
            ];
        })->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tipo_documento' => ['required', 'in:01,04'],
            'numero_documento' => ['required', 'string', 'max:20', 'unique:amigos,numero_documento'],
            'nombre_completo' => ['required', 'string', 'max:255'],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'sexo' => ['nullable', 'string', 'max:20'],
            'celular' => ['nullable', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
        ]);

        if ($validated['tipo_documento'] === '01' && ! preg_match('/^[0-9]{8}$/', $validated['numero_documento'])) {
            throw ValidationException::withMessages(['numero_documento' => 'DNI inválido']);
        }

        $amigo = Amigo::create($validated);

        return response()->json([
            'id' => $amigo->id,
            'nombre_completo' => $amigo->nombre_completo,
        ], 201);
    }
}
