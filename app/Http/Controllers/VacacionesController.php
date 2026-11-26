<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vacacion;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class VacacionesController extends Controller
{
    private const MESES_ES = [
        1 => 'Enero',
        2 => 'Febrero',
        3 => 'Marzo',
        4 => 'Abril',
        5 => 'Mayo',
        6 => 'Junio',
        7 => 'Julio',
        8 => 'Agosto',
        9 => 'Septiembre',
        10 => 'Octubre',
        11 => 'Noviembre',
        12 => 'Diciembre',
    ];

    private function timezone(): string
    {
        return (string) config('app.timezone', 'America/Mexico_City');
    }

    private function shouldReturnJson(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    private function isPasswordConfigured(): bool
    {
        return filled(config('vacaciones.auth_password_hash'))
            || filled(config('vacaciones.auth_password'));
    }

    private function verifyAuthorizationPassword(string $providedPassword): bool
    {
        $hash = config('vacaciones.auth_password_hash');
        if (filled($hash)) {
            return Hash::check($providedPassword, (string) $hash);
        }

        $plain = config('vacaciones.auth_password');
        if (filled($plain)) {
            return hash_equals((string) $plain, $providedPassword);
        }

        return false;
    }

    private function hasOverlappingActiveVacacion(
        int $employeeNumber,
        string $fechaInicio,
        string $fechaFin,
        ?int $excludeId = null
    ): bool {
        return Vacacion::where('employee_number', $employeeNumber)
            ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
            ->whereIn('estado', [Vacacion::ESTADO_PENDIENTE, Vacacion::ESTADO_AUTORIZADA])
            ->where('fecha_inicio', '<=', $fechaFin)
            ->where('fecha_fin', '>=', $fechaInicio)
            ->exists();
    }

    private function errorResponse(
        Request $request,
        string $message,
        int $status = 422,
        array $errors = []
    ): JsonResponse|RedirectResponse {
        if ($this->shouldReturnJson($request)) {
            $payload = ['message' => $message];
            if ($errors !== []) {
                $payload['errors'] = $errors;
            }
            return response()->json($payload, $status);
        }

        $redirect = back()->withInput($request->except(['password', 'auth_password', 'PASS_FOR_AUTH']));
        if ($errors !== []) {
            return $redirect->withErrors($errors)->with('error', $message);
        }

        return $redirect->with('error', $message);
    }

    public function calendario(Request $request): View
    {
        $tz = $this->timezone();
        $monthInput = trim((string) $request->query('month', ''));

        if ($monthInput !== '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthInput)) {
            try {
                $monthStart = Carbon::createFromFormat('Y-m', $monthInput, $tz)->startOfMonth();
            } catch (\Throwable) {
                $monthStart = Carbon::now($tz)->startOfMonth();
            }
        } else {
            $monthStart = Carbon::now($tz)->startOfMonth();
        }

        $monthEnd = $monthStart->copy()->endOfMonth();
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $employeeFilter = $request->filled('employee_number')
            ? (int) $request->query('employee_number')
            : null;
        $estadoFilter = $request->filled('estado')
            && in_array($request->query('estado'), [
                Vacacion::ESTADO_PENDIENTE,
                Vacacion::ESTADO_AUTORIZADA,
                Vacacion::ESTADO_RECHAZADA,
            ], true)
            ? (string) $request->query('estado')
            : null;

        $query = Vacacion::with('user:employee_number,name,role,turno')
            ->where('fecha_inicio', '<=', $gridEnd->toDateString())
            ->where('fecha_fin', '>=', $gridStart->toDateString())
            ->orderBy('fecha_inicio')
            ->orderBy('id');

        if ($employeeFilter !== null && $employeeFilter > 0) {
            $query->where('employee_number', $employeeFilter);
        }

        if ($estadoFilter !== null) {
            $query->where('estado', $estadoFilter);
        }

        $vacacionesGrid = $query->get();

        $vacacionesDelMes = $vacacionesGrid->filter(function (Vacacion $v) use ($monthStart, $monthEnd) {
            $inicio = $v->fecha_inicio?->toDateString();
            $fin = $v->fecha_fin?->toDateString();
            return $inicio !== null
                && $fin !== null
                && $inicio <= $monthEnd->toDateString()
                && $fin >= $monthStart->toDateString();
        })->values();

        $todayStr = Carbon::now($tz)->toDateString();
        $days = [];
        for ($cursor = $gridStart->copy(); $cursor->lte($gridEnd); $cursor->addDay()) {
            $dateStr = $cursor->toDateString();
            $items = $vacacionesGrid->filter(function (Vacacion $v) use ($dateStr) {
                return $v->fecha_inicio?->toDateString() <= $dateStr
                    && $v->fecha_fin?->toDateString() >= $dateStr;
            })->values();

            $days[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'inMonth' => $cursor->month === $monthStart->month && $cursor->year === $monthStart->year,
                'isToday' => $dateStr === $todayStr,
                'isWeekend' => $cursor->isWeekend(),
                'vacaciones' => $items,
            ];
        }

        $resumen = [
            'total' => $vacacionesDelMes->count(),
            'pendientes' => $vacacionesDelMes->where('estado', Vacacion::ESTADO_PENDIENTE)->count(),
            'autorizadas' => $vacacionesDelMes->where('estado', Vacacion::ESTADO_AUTORIZADA)->count(),
            'rechazadas' => $vacacionesDelMes->where('estado', Vacacion::ESTADO_RECHAZADA)->count(),
        ];

        $empleados = User::orderBy('employee_number')
            ->get(['employee_number', 'name', 'role', 'turno']);

        return view('vacaciones.calendario', [
            'monthParam' => $monthStart->format('Y-m'),
            'monthLabel' => (self::MESES_ES[$monthStart->month] ?? $monthStart->format('F')) . ' ' . $monthStart->year,
            'prevMonth' => $monthStart->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $monthStart->copy()->addMonth()->format('Y-m'),
            'currentMonth' => Carbon::now($tz)->format('Y-m'),
            'todayStr' => $todayStr,
            'days' => $days,
            'vacacionesMes' => $vacacionesDelMes,
            'resumen' => $resumen,
            'empleados' => $empleados,
            'filters' => [
                'employee_number' => $employeeFilter,
                'estado' => $estadoFilter,
            ],
            'isPasswordConfigured' => $this->isPasswordConfigured(),
        ]);
    }

    public function listar_vacaciones(Request $request): JsonResponse
    {
        $query = Vacacion::with('user:employee_number,name,role,turno')
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id');

        if ($request->filled('employee_number')) {
            $query->where('employee_number', $request->integer('employee_number'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', (string) $request->query('estado'));
        }

        if ($request->filled('month') && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month'))) {
            $monthStart = Carbon::createFromFormat('Y-m', (string) $request->query('month'), $this->timezone())->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $query->where('fecha_inicio', '<=', $monthEnd->toDateString())
                ->where('fecha_fin', '>=', $monthStart->toDateString());
        } elseif ($request->filled('from') || $request->filled('to')) {
            try {
                if ($request->filled('from')) {
                    $query->where('fecha_fin', '>=', Carbon::parse((string) $request->query('from'))->toDateString());
                }
                if ($request->filled('to')) {
                    $query->where('fecha_inicio', '<=', Carbon::parse((string) $request->query('to'))->toDateString());
                }
            } catch (\Throwable) {
                return response()->json(['message' => 'Rango de fechas inválido.'], 422);
            }
        }

        return response()->json($query->get());
    }

    public function crear_vacaciones(Request $request): JsonResponse|RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'employee_number' => 'required|integer|min:1|exists:users,employee_number',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required|date|after_or_equal:fecha_inicio',
            'motivo' => 'nullable|string|max:255',
        ], [
            'employee_number.required' => 'El número de empleado es obligatorio.',
            'employee_number.integer' => 'El número de empleado debe ser un número entero.',
            'employee_number.min' => 'El número de empleado debe ser válido.',
            'employee_number.exists' => 'No existe un empleado registrado con ese número de empleado.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date' => 'La fecha de inicio no es válida.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.date' => 'La fecha de fin no es válida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la fecha de inicio.',
            'motivo.max' => 'El motivo no puede exceder 255 caracteres.',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                $request,
                $validator->errors()->first(),
                422,
                $validator->errors()->toArray()
            );
        }

        $validated = $validator->validated();
        $empleado = User::where('employee_number', (int) $validated['employee_number'])->firstOrFail();
        $fechaInicio = Carbon::parse($validated['fecha_inicio'])->toDateString();
        $fechaFin = Carbon::parse($validated['fecha_fin'])->toDateString();
        $motivo = isset($validated['motivo']) && trim((string) $validated['motivo']) !== ''
            ? trim((string) $validated['motivo'])
            : null;

        if ($this->hasOverlappingActiveVacacion($empleado->employee_number, $fechaInicio, $fechaFin)) {
            $msg = 'El empleado ya tiene una solicitud pendiente o autorizada que se traslapa con esas fechas.';
            return $this->errorResponse($request, $msg, 422, ['fecha_inicio' => [$msg]]);
        }

        $vacacion = Vacacion::create([
            'employee_number' => $empleado->employee_number,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'motivo' => $motivo,
            'estado' => Vacacion::ESTADO_PENDIENTE,
        ]);

        $vacacion->load('user:employee_number,name,role,turno');

        if ($this->shouldReturnJson($request)) {
            return response()->json([
                'message' => 'Solicitud de vacaciones creada correctamente.',
                'vacacion' => $vacacion,
            ], 201);
        }

        return redirect()
            ->route('vacaciones.calendario', ['month' => Carbon::parse($fechaInicio)->format('Y-m')])
            ->with('success', "Solicitud de vacaciones registrada para {$empleado->name} (#{$empleado->employee_number}).");
    }

    public function autorizar_vacaciones(Request $request, ?Vacacion $vacacion = null): JsonResponse|RedirectResponse
    {
        return $this->processDecision($request, Vacacion::ESTADO_AUTORIZADA, $vacacion);
    }

    public function retirar_peticion(Request $request, ?Vacacion $vacacion = null): JsonResponse|RedirectResponse
    {
        $rawEmpNumber = $request->input('employee_number')
            ?? $request->input('retirar_employee_number')
            ?? $request->input('autorizador_employee_number');

        $payload = [
            'id' => $vacacion?->id ?? $request->input('id'),
            'employee_number' => is_string($rawEmpNumber) ? trim($rawEmpNumber) : $rawEmpNumber,
        ];

        $validator = Validator::make($payload, [
            'id' => 'required|integer',
            'employee_number' => 'required|integer|min:1|exists:users,employee_number',
        ], [
            'id.required' => 'El id de la solicitud es obligatorio.',
            'id.integer' => 'El id de la solicitud debe ser un número entero.',
            'employee_number.required' => 'Tu número de empleado es obligatorio para retirar la petición.',
            'employee_number.integer' => 'El número de empleado debe ser un número entero.',
            'employee_number.min' => 'El número de empleado debe ser válido.',
            'employee_number.exists' => 'No existe un empleado registrado con ese número de empleado.',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                $request,
                $validator->errors()->first(),
                422,
                $validator->errors()->toArray()
            );
        }

        $targetVacacion = $vacacion ?? Vacacion::find((int) $payload['id']);
        if (!$targetVacacion) {
            return $this->errorResponse($request, 'Solicitud de vacaciones no encontrada.', 404);
        }

        if (!$targetVacacion->esPendiente()) {
            return $this->errorResponse(
                $request,
                "Solo se pueden retirar solicitudes pendientes (estado actual: {$targetVacacion->estado}).",
                409
            );
        }

        if ((int) $payload['employee_number'] !== (int) $targetVacacion->employee_number) {
            $msg = 'El número de empleado no coincide con el solicitante de esta petición.';
            return $this->errorResponse($request, $msg, 403, ['employee_number' => [$msg]]);
        }

        $month = $targetVacacion->fecha_inicio?->format('Y-m') ?? Carbon::now($this->timezone())->format('Y-m');
        $targetVacacion->delete();

        $message = 'Petición de vacaciones retirada correctamente.';

        if ($this->shouldReturnJson($request)) {
            return response()->json(['message' => $message]);
        }

        return redirect()
            ->route('vacaciones.calendario', ['month' => $month])
            ->with('success', $message);
    }

    // Alias de compatibilidad si alguna ruta o cliente llama a authorizar_vacaciones
    public function authorizar_vacaciones(Request $request, ?Vacacion $vacacion = null): JsonResponse|RedirectResponse
    {
        return $this->autorizar_vacaciones($request, $vacacion);
    }

    public function rechazar_vacaciones(Request $request, ?Vacacion $vacacion = null): JsonResponse|RedirectResponse
    {
        return $this->processDecision($request, Vacacion::ESTADO_RECHAZADA, $vacacion);
    }

    private function processDecision(
        Request $request,
        string $targetEstado,
        ?Vacacion $vacacion = null
    ): JsonResponse|RedirectResponse {
        if (!$this->isPasswordConfigured()) {
            return $this->errorResponse(
                $request,
                'La contraseña de autorización no está configurada. Define VACACIONES_AUTH_PASSWORD o VACACIONES_AUTH_PASSWORD_HASH en tu archivo .env.',
                503
            );
        }

        $providedPassword = $request->input('password')
            ?? $request->input('auth_password')
            ?? $request->input('PASS_FOR_AUTH');

        $rawEmpNumber = $request->input('autorizador_employee_number')
            ?? $request->input('employee_number')
            ?? $request->input('autorizadas_por');

        $payload = [
            'id' => $vacacion?->id ?? $request->input('id'),
            'autorizador_employee_number' => is_string($rawEmpNumber) ? trim($rawEmpNumber) : $rawEmpNumber,
        ];

        $validator = Validator::make($payload, [
            'id' => 'required|integer',
            'autorizador_employee_number' => 'required|integer|min:1|exists:users,employee_number',
        ], [
            'id.required' => 'El id de la solicitud es obligatorio.',
            'id.integer' => 'El id de la solicitud debe ser un número entero.',
            'autorizador_employee_number.required' => 'El número de empleado de quien autoriza o rechaza es obligatorio.',
            'autorizador_employee_number.integer' => 'El número de empleado debe ser un número entero.',
            'autorizador_employee_number.min' => 'El número de empleado debe ser válido.',
            'autorizador_employee_number.exists' => 'No existe un empleado registrado con ese número de empleado.',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                $request,
                $validator->errors()->first(),
                422,
                $validator->errors()->toArray()
            );
        }

        if (!is_string($providedPassword) || $providedPassword === '') {
            $msg = 'La contraseña de autorización es obligatoria.';
            return $this->errorResponse($request, $msg, 422, ['password' => [$msg]]);
        }

        $targetVacacion = $vacacion ?? Vacacion::find((int) $payload['id']);
        if (!$targetVacacion) {
            return $this->errorResponse($request, 'Solicitud de vacaciones no encontrada.', 404);
        }

        if (!$this->verifyAuthorizationPassword($providedPassword)) {
            $msg = 'Contraseña de autorización incorrecta.';
            return $this->errorResponse($request, $msg, 403, ['password' => [$msg]]);
        }

        if ($targetEstado === Vacacion::ESTADO_AUTORIZADA) {
            if ($targetVacacion->esAutorizada()) {
                return $this->errorResponse(
                    $request,
                    'La solicitud ya fue autorizada previamente.',
                    409
                );
            }

            if ($targetVacacion->esRechazada() && $this->hasOverlappingActiveVacacion(
                (int) $targetVacacion->employee_number,
                $targetVacacion->fecha_inicio->toDateString(),
                $targetVacacion->fecha_fin->toDateString(),
                $targetVacacion->id
            )) {
                return $this->errorResponse(
                    $request,
                    'No se puede volver a aprobar porque ya existe otra solicitud pendiente o autorizada en esas fechas.',
                    422
                );
            }
        }

        if ($targetEstado === Vacacion::ESTADO_RECHAZADA && $targetVacacion->esRechazada()) {
            return $this->errorResponse(
                $request,
                'La solicitud ya fue rechazada previamente.',
                409
            );
        }

        // Cualquier empleado registrado (incluido el mismo solicitante) puede autorizar o rechazar si tiene la contraseña
        $autorizadorUser = User::where('employee_number', (int) $payload['autorizador_employee_number'])->firstOrFail();

        $targetVacacion->estado = $targetEstado;
        $targetVacacion->autorizadas_por = "{$autorizadorUser->name} (#{$autorizadorUser->employee_number})";
        $targetVacacion->save();
        $targetVacacion->load('user:employee_number,name,role,turno');

        $verb = $targetEstado === Vacacion::ESTADO_AUTORIZADA ? 'autorizadas' : 'rechazadas';
        $message = "Vacaciones {$verb} correctamente.";

        if ($this->shouldReturnJson($request)) {
            return response()->json([
                'message' => $message,
                'vacacion' => $targetVacacion,
            ]);
        }

        $month = $targetVacacion->fecha_inicio?->format('Y-m') ?? Carbon::now($this->timezone())->format('Y-m');

        return redirect()
            ->route('vacaciones.calendario', ['month' => $month])
            ->with('success', $message);
    }
}
