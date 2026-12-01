<?php

namespace Hop\Envios\Test\Unit\Model;

use Hop\Envios\Model\DispatchError;
use PHPUnit\Framework\TestCase;

/**
 * Clasificación del rechazo de credenciales (tarea 12908).
 */
class DispatchErrorTest extends TestCase
{
    /**
     * @return array [mensaje, código esperado]
     */
    public static function messageCases(): array
    {
        return [
            'corte del módulo por rechazo del inicio de sesión' => ['Hop rechazó las credenciales de inicio de sesión (Nombre de usuario y/o contraseña incorrecta).', DispatchError::CODE_CREDENTIALS],
            // Hop responde así también cuando acepta el inicio de sesión pero rechaza la llamada
            // (por ejemplo, un vendedor que no corresponde al cliente): no es de credenciales.
            '401 de una llamada no es credenciales' => ['Hubo un error al enviar su pedido a Hop: Authorization fail. ', null],
            'Hop no responde no es credenciales' => ['Sin respuesta de la API de Hop (error de conexión o timeout).', null],
            'otro error conocido sigue igual' => ['El código postal de origen es inválido', DispatchError::CODE_ORIGIN_ZIP],
        ];
    }

    /**
     * @dataProvider messageCases
     */
    public function testClassify($message, $expected): void
    {
        $this->assertSame($expected, DispatchError::classify($message));
    }

    public function testCredentialsAreNotRetriedByTime(): void
    {
        $this->assertNull(DispatchError::retryDelayMinutes(1, 401, DispatchError::CODE_CREDENTIALS));
        $this->assertSame(1, DispatchError::retryDelayMinutes(1, 503, null), 'el reintento por errores del servidor no cambia');
    }

    public function testCredentialsCanBeRetriedByHand(): void
    {
        $this->assertTrue(DispatchError::isRetryable(DispatchError::CODE_CREDENTIALS));
        $this->assertNotNull(DispatchError::getInstruction(DispatchError::CODE_CREDENTIALS));
    }

    public function testDispatchStateReadsTheRecord(): void
    {
        $this->assertNull(DispatchError::dispatchState(null));
        $this->assertSame(
            ['status' => 'failed', 'error' => 'motivo', 'code' => DispatchError::CODE_CLIENT_ID, 'attempts' => 2],
            DispatchError::dispatchState(new \Magento\Framework\DataObject([
                'status_shipment' => 'failed',
                'last_error' => 'motivo',
                'last_error_code' => DispatchError::CODE_CLIENT_ID,
                'attempts' => '2',
            ]))
        );
    }

    /**
     * @return array [antes, después, credenciales repetidas cuentan, motivo esperado]
     */
    public static function attemptReasonCases(): array
    {
        $credentials = ['status' => 'failed', 'error' => 'Hop rechazó las credenciales', 'code' => DispatchError::CODE_CREDENTIALS, 'attempts' => 0];
        $clientId = ['status' => 'failed', 'error' => 'falta el documento', 'code' => DispatchError::CODE_CLIENT_ID, 'attempts' => 1];
        return [
            'fallo nuevo' => [null, $clientId, false, 'falta el documento'],
            'mismo motivo con un intento más' => [$clientId, array_merge($clientId, ['attempts' => 2]), false, 'falta el documento'],
            'el intento no registró nada' => [$clientId, $clientId, true, null],
            'credenciales repetidas en "Enviar a HOP"' => [$credentials, $credentials, false, null],
            'credenciales repetidas en la acción masiva' => [$credentials, $credentials, true, 'Hop rechazó las credenciales'],
            'despachado' => [$clientId, ['status' => 'completed', 'error' => '', 'code' => '', 'attempts' => 1], true, null],
            'fallido sin motivo' => [null, ['status' => 'failed', 'error' => '', 'code' => '', 'attempts' => 1], true, null],
            'sin registro' => [null, null, true, null],
        ];
    }

    /**
     * @dataProvider attemptReasonCases
     */
    public function testAttemptReason(?array $before, ?array $after, bool $repeatedCredentials, ?string $expected): void
    {
        $this->assertSame($expected, DispatchError::attemptReason($before, $after, $repeatedCredentials));
    }

    public function testReferenceInUseCannotBeRetried(): void
    {
        $this->assertFalse(DispatchError::isRetryable(DispatchError::CODE_REFERENCE_IN_USE));
        $this->assertFalse(DispatchError::isRetryable(DispatchError::CODE_MULTIBULTO_PARTIAL));
        $this->assertTrue(DispatchError::isRetryable(DispatchError::CODE_ORIGIN_ZIP));
        $this->assertTrue(DispatchError::isRetryable(null));
    }
}
