<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vacacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VacacionesTest extends TestCase
{
    use RefreshDatabase;

    private User $empleado;
    private User $otroEmpleado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empleado = User::create([
            'employee_number' => 4501,
            'name' => 'Ana Pérez',
            'role' => 'tecnico',
            'turno' => 'A',
        ]);

        $this->otroEmpleado = User::create([
            'employee_number' => 9802,
            'name' => 'Carlos Ruiz',
            'role' => 'lider',
            'turno' => 'B',
        ]);

        Config::set('vacaciones.auth_password', 'clave-super-secreta');
        Config::set('vacaciones.auth_password_hash', null);
    }

    public function test_puede_solicitar_vacaciones_usando_employee_number_y_queda_pendiente(): void
    {
        $response = $this->postJson('/api/vacaciones', [
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-22',
            'motivo' => 'Descanso familiar',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('vacacion.employee_number', 4501)
            ->assertJsonPath('vacacion.estado', 'pendiente')
            ->assertJsonPath('vacacion.user.name', 'Ana Pérez');

        $this->assertDatabaseHas('vacacions', [
            'employee_number' => 4501,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-22',
            'estado' => 'pendiente',
        ]);
    }

    public function test_rechaza_id_empleado_en_lugar_de_employee_number_y_numeros_inexistentes(): void
    {
        // Enviar el viejo campo id_empleado o un número que no sea un employee_number real debe fallar
        $resOldField = $this->postJson('/api/vacaciones', [
            'id_empleado' => 1,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-21',
        ]);
        $resOldField->assertStatus(422)
            ->assertJsonValidationErrors(['employee_number']);

        // Un ID secuencial (1) que no corresponde a ningún employee_number real (4501, 9802) debe fallar
        $resIdSecuencial = $this->postJson('/api/vacaciones', [
            'employee_number' => 1,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-21',
        ]);
        $resIdSecuencial->assertStatus(422)
            ->assertJsonValidationErrors(['employee_number']);
    }

    public function test_valida_rango_de_fechas_y_traslapes_activos(): void
    {
        $resInvalidRange = $this->postJson('/api/vacaciones', [
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-25',
            'fecha_fin' => '2026-11-23',
        ]);
        $resInvalidRange->assertStatus(422)
            ->assertJsonValidationErrors(['fecha_fin']);

        $this->postJson('/api/vacaciones', [
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-22',
        ])->assertStatus(201);

        $resOverlap = $this->postJson('/api/vacaciones', [
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-21',
            'fecha_fin' => '2026-11-24',
        ]);
        $resOverlap->assertStatus(422);
    }

    public function test_cualquier_persona_incluido_el_mismo_empleado_puede_autorizar_si_tiene_la_contrasena(): void
    {
        $vacacion = Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-21',
            'estado' => Vacacion::ESTADO_PENDIENTE,
        ]);

        // Mismo empleado (4501) autorizándose con la contraseña correcta
        $resSelfAuth = $this->postJson('/api/vacaciones/autorizar', [
            'id' => $vacacion->id,
            'password' => 'clave-super-secreta',
            'autorizadas_por' => (string) $this->empleado->employee_number,
        ]);

        $resSelfAuth->assertStatus(200)
            ->assertJsonPath('vacacion.estado', 'autorizada')
            ->assertJsonPath('vacacion.autorizadas_por', 'Ana Pérez (#4501)');

        $this->assertDatabaseHas('vacacions', [
            'id' => $vacacion->id,
            'estado' => 'autorizada',
            'autorizadas_por' => 'Ana Pérez (#4501)',
        ]);
    }

    public function test_rechazar_vacaciones_requiere_contrasena_y_cambia_a_rechazada(): void
    {
        $vacacion = Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-21',
            'estado' => Vacacion::ESTADO_PENDIENTE,
        ]);

        // Sin contraseña
        $this->postJson('/api/vacaciones/rechazar', [
            'id' => $vacacion->id,
            'autorizador_employee_number' => $this->otroEmpleado->employee_number,
        ])->assertStatus(422);

        // Sin número de empleado o con número inexistente
        $this->postJson('/api/vacaciones/rechazar', [
            'id' => $vacacion->id,
            'password' => 'clave-super-secreta',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['autorizador_employee_number']);

        $this->postJson('/api/vacaciones/rechazar', [
            'id' => $vacacion->id,
            'password' => 'clave-super-secreta',
            'autorizador_employee_number' => 999999,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['autorizador_employee_number']);

        // Contraseña incorrecta (incluyendo la vieja hardcoded GST2027)
        $this->postJson('/api/vacaciones/rechazar', [
            'id' => $vacacion->id,
            'password' => 'GST2027',
            'autorizador_employee_number' => $this->otroEmpleado->employee_number,
        ])->assertStatus(403);

        // Contraseña correcta configurada
        $resOk = $this->postJson('/api/vacaciones/rechazar', [
            'id' => $vacacion->id,
            'password' => 'clave-super-secreta',
            'autorizadas_por' => (string) $this->otroEmpleado->employee_number,
        ]);

        $resOk->assertStatus(200)
            ->assertJsonPath('vacacion.estado', 'rechazada')
            ->assertJsonPath('vacacion.autorizadas_por', 'Carlos Ruiz (#9802)');

        // Si fue rechazada, el empleado puede volver a solicitar esas fechas
        $this->postJson('/api/vacaciones', [
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-21',
        ])->assertStatus(201);
    }

    public function test_soporta_hash_y_permite_rechazar_vacaciones_ya_aprobadas(): void
    {
        $vacacion = Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-20',
            'estado' => Vacacion::ESTADO_PENDIENTE,
        ]);

        // Sin contraseña configurada en entorno, ni siquiera 'GST2027' funciona
        Config::set('vacaciones.auth_password', null);
        Config::set('vacaciones.auth_password_hash', null);

        $this->postJson('/api/vacaciones/autorizar', [
            'id' => $vacacion->id,
            'password' => 'GST2027',
            'autorizador_employee_number' => $this->empleado->employee_number,
        ])->assertStatus(503);

        // Con hash bcrypt configurado
        Config::set('vacaciones.auth_password_hash', Hash::make('mi-hash-seguro'));

        $this->postJson("/api/vacaciones/{$vacacion->id}/autorizar", [
            'password' => 'mi-hash-seguro',
            'autorizador_employee_number' => $this->empleado->employee_number,
        ])->assertStatus(200)
            ->assertJsonPath('vacacion.estado', 'autorizada');

        // No permite volver a autorizar una ya autorizada
        $this->postJson("/api/vacaciones/{$vacacion->id}/autorizar", [
            'password' => 'mi-hash-seguro',
            'autorizador_employee_number' => $this->otroEmpleado->employee_number,
        ])->assertStatus(409);

        // Sí permite rechazar una ya aprobada usando contraseña y número de empleado
        $this->postJson("/api/vacaciones/{$vacacion->id}/rechazar", [
            'password' => 'mi-hash-seguro',
            'autorizador_employee_number' => $this->otroEmpleado->employee_number,
        ])->assertStatus(200)
            ->assertJsonPath('vacacion.estado', 'rechazada')
            ->assertJsonPath('vacacion.autorizadas_por', 'Carlos Ruiz (#9802)');

        // Ya rechazada no se puede volver a rechazar, pero sí se puede volver a aprobar
        $this->postJson("/api/vacaciones/{$vacacion->id}/rechazar", [
            'password' => 'mi-hash-seguro',
            'autorizador_employee_number' => $this->otroEmpleado->employee_number,
        ])->assertStatus(409);

        $this->postJson("/api/vacaciones/{$vacacion->id}/autorizar", [
            'password' => 'mi-hash-seguro',
            'autorizador_employee_number' => $this->empleado->employee_number,
        ])->assertStatus(200)
            ->assertJsonPath('vacacion.estado', 'autorizada')
            ->assertJsonPath('vacacion.autorizadas_por', 'Ana Pérez (#4501)');
    }

    public function test_rechazada_no_puede_reaprobarse_si_ya_hay_otra_solicitud_activa_traslapada(): void
    {
        $rechazada = Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-21',
            'estado' => Vacacion::ESTADO_RECHAZADA,
        ]);

        // Empleado crea nueva solicitud para las mismas fechas
        $this->postJson('/api/vacaciones', [
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-20',
            'fecha_fin' => '2026-11-21',
        ])->assertStatus(201);

        // Intentar re-aprobar la rechazada antigua debe bloquear por traslape
        $this->postJson("/api/vacaciones/{$rechazada->id}/autorizar", [
            'password' => 'clave-super-secreta',
            'autorizador_employee_number' => $this->otroEmpleado->employee_number,
        ])->assertStatus(422);
    }

    public function test_vista_calendario_muestra_estados_amarillo_verde_y_rojo(): void
    {
        Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-10',
            'fecha_fin' => '2026-11-10',
            'estado' => Vacacion::ESTADO_PENDIENTE,
        ]);
        Vacacion::create([
            'employee_number' => $this->otroEmpleado->employee_number,
            'fecha_inicio' => '2026-11-12',
            'fecha_fin' => '2026-11-12',
            'estado' => Vacacion::ESTADO_AUTORIZADA,
        ]);
        Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-15',
            'fecha_fin' => '2026-11-15',
            'estado' => Vacacion::ESTADO_RECHAZADA,
        ]);

        $response = $this->get('/vacaciones?month=2026-11');

        $response->assertStatus(200)
            ->assertSee('Calendario de Vacaciones')
            ->assertSee('Noviembre 2026')
            ->assertSee('vac-pill--pendiente')
            ->assertSee('vac-pill--autorizada')
            ->assertSee('vac-pill--rechazada')
            ->assertSee('#4501 Ana Pérez')
            ->assertSee('#9802 Carlos Ruiz');
    }

    public function test_rutas_web_permiten_crear_y_autorizar_vacaciones_sin_js(): void
    {
        $createRes = $this->post('/vacaciones', [
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-18',
            'fecha_fin' => '2026-11-19',
            'motivo' => 'Trámite personal',
        ]);

        $createRes->assertRedirect('/vacaciones?month=2026-11');

        $vac = Vacacion::firstOrFail();

        $authRes = $this->post('/vacaciones/autorizar', [
            'id' => $vac->id,
            'password' => 'clave-super-secreta',
            'autorizador_employee_number' => $this->empleado->employee_number,
        ]);

        $authRes->assertRedirect('/vacaciones?month=2026-11');
        $this->assertSame('autorizada', $vac->fresh()->estado);

        $rejectRes = $this->post('/vacaciones/rechazar', [
            'id' => $vac->id,
            'password' => 'clave-super-secreta',
            'autorizador_employee_number' => $this->otroEmpleado->employee_number,
        ]);

        $rejectRes->assertRedirect('/vacaciones?month=2026-11');
        $this->assertSame('rechazada', $vac->fresh()->estado);
        $this->assertSame('Carlos Ruiz (#9802)', $vac->fresh()->autorizadas_por);
    }

    public function test_solicitante_puede_retirar_peticion_pendiente_con_su_employee_number_y_sin_contrasena(): void
    {
        $vacacion = Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-24',
            'fecha_fin' => '2026-11-25',
            'estado' => Vacacion::ESTADO_PENDIENTE,
        ]);

        // Otro empleado no puede retirarla aunque exista
        $this->postJson('/api/vacaciones/retirar', [
            'id' => $vacacion->id,
            'employee_number' => $this->otroEmpleado->employee_number,
        ])->assertStatus(403);

        $this->assertDatabaseHas('vacacions', ['id' => $vacacion->id]);

        // Número de empleado inválido o ausente falla validación
        $this->postJson('/api/vacaciones/retirar', [
            'id' => $vacacion->id,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['employee_number']);

        // Mismo solicitante la retira sin necesidad de contraseña
        $this->postJson('/api/vacaciones/retirar', [
            'id' => $vacacion->id,
            'employee_number' => $this->empleado->employee_number,
        ])->assertStatus(200);

        $this->assertDatabaseMissing('vacacions', ['id' => $vacacion->id]);
    }

    public function test_no_se_puede_retirar_peticion_si_ya_fue_aprobada_o_rechazada_y_ruta_web_funciona(): void
    {
        $aprobada = Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-26',
            'fecha_fin' => '2026-11-26',
            'estado' => Vacacion::ESTADO_AUTORIZADA,
        ]);

        $this->deleteJson("/api/vacaciones/{$aprobada->id}", [
            'employee_number' => $this->empleado->employee_number,
        ])->assertStatus(409);

        $this->assertDatabaseHas('vacacions', ['id' => $aprobada->id]);

        // Vía web tradicional con una petición pendiente
        $pendiente = Vacacion::create([
            'employee_number' => $this->otroEmpleado->employee_number,
            'fecha_inicio' => '2026-11-28',
            'fecha_fin' => '2026-11-28',
            'estado' => Vacacion::ESTADO_PENDIENTE,
        ]);

        $webRes = $this->post('/vacaciones/retirar', [
            'id' => $pendiente->id,
            'employee_number' => $this->otroEmpleado->employee_number,
        ]);

        $webRes->assertRedirect('/vacaciones?month=2026-11');
        $this->assertDatabaseMissing('vacacions', ['id' => $pendiente->id]);
    }

    public function test_relacion_eloquent_usuario_y_empleado_funciona_con_employee_number(): void
    {
        $vacacion = Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-18',
            'fecha_fin' => '2026-11-18',
            'estado' => Vacacion::ESTADO_PENDIENTE,
        ]);

        $this->assertSame('Ana Pérez', $vacacion->user->name);
        $this->assertSame('Ana Pérez', $vacacion->empleado->name);
        $this->assertCount(1, $this->empleado->vacaciones);
    }

    public function test_listar_vacaciones_filtra_por_empleado_estado_y_mes(): void
    {
        Vacacion::create([
            'employee_number' => $this->empleado->employee_number,
            'fecha_inicio' => '2026-11-10',
            'fecha_fin' => '2026-11-12',
            'estado' => Vacacion::ESTADO_PENDIENTE,
        ]);
        Vacacion::create([
            'employee_number' => $this->otroEmpleado->employee_number,
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-03',
            'estado' => Vacacion::ESTADO_AUTORIZADA,
        ]);

        $res = $this->getJson('/api/vacaciones?employee_number=4501&estado=pendiente&month=2026-11');
        $res->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonPath('0.employee_number', 4501)
            ->assertJsonPath('0.user.name', 'Ana Pérez');
    }
}
