<?php

namespace Hop\Envios\Test\Unit\Controller\Adminhtml\Order;

use Hop\Envios\Controller\Adminhtml\Order\MassDispatch;
use Hop\Envios\Helper\ShippingMethod;
use Hop\Envios\Logger\LoggerInterface;
use Hop\Envios\Model\DispatchError;
use Hop\Envios\Model\HopEnviosRepository;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\DataObject;
use Magento\Framework\Message\Collection as MessageCollection;
use Magento\Framework\Message\ManagerInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\ResourceModel\Order\Collection;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Ui\Component\MassAction\Filter;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Acción masiva "Despachar a Hop": el resumen "con error" lleva el motivo que registró cada
 * intento. Como el lote descarta los avisos de Webservice, un rechazo por credenciales repetido
 * (que deja el registro idéntico) también tiene que mostrar su motivo.
 */
class MassDispatchTest extends TestCase
{
    private const ORDER_ID = 30;
    private const INCREMENT_ID = '000000030';

    /** @var DataObject|null registro del despacho (hop_envios) */
    private $hopEnvios;

    /** @var string[] textos de los avisos de error que deja la acción */
    private $errors;

    /** @var ShippingMethod|MockObject */
    private $shippingMethod;

    /** @var MassDispatch */
    private $controller;

    protected function setUp(): void
    {
        $this->hopEnvios = null;
        $this->errors = [];

        $messageManager = $this->createMock(ManagerInterface::class);
        $messageManager->method('getMessages')->willReturn(new MessageCollection());
        $messageManager->method('addErrorMessage')->willReturnCallback(function ($text) use (&$messageManager) {
            $this->errors[] = (string)$text;
            return $messageManager;
        });

        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnSelf();
        $resultFactory = $this->createMock(ResultFactory::class);
        $resultFactory->method('create')->willReturn($redirect);

        $context = $this->createMock(Context::class);
        $context->method('getMessageManager')->willReturn($messageManager);
        $context->method('getResultFactory')->willReturn($resultFactory);

        $order = $this->getMockBuilder(Order::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getId', 'getIncrementId', 'getShippingMethod', 'getState', 'hasShipments', 'canShip'])
            ->getMock();
        $order->method('getId')->willReturn(self::ORDER_ID);
        $order->method('getIncrementId')->willReturn(self::INCREMENT_ID);
        $order->method('getShippingMethod')->willReturn('hop_hop');
        $order->method('getState')->willReturn(Order::STATE_PROCESSING);
        $order->method('hasShipments')->willReturn(true);
        $order->method('canShip')->willReturn(false);

        $collection = $this->createMock(Collection::class);
        $collection->method('getSize')->willReturn(1);
        $collection->method('getIterator')->willReturn(new \ArrayIterator([$order]));
        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);
        $filter = $this->createMock(Filter::class);
        $filter->method('getCollection')->willReturn($collection);

        $hopEnviosRepository = $this->createMock(HopEnviosRepository::class);
        $hopEnviosRepository->method('getByOrderId')->willReturnCallback(fn () => $this->hopEnvios);

        $this->shippingMethod = $this->createMock(ShippingMethod::class);

        $this->controller = new MassDispatch(
            $context,
            $filter,
            $collectionFactory,
            $this->shippingMethod,
            $hopEnviosRepository,
            $this->createMock(LoggerInterface::class)
        );
    }

    /**
     * El despacho del intento falla y deja el registro como queda después (null = no lo cambia).
     *
     * @param array|null $after
     * @return void
     */
    private function failureLeaves(?array $after): void
    {
        $this->shippingMethod->expects($this->once())->method('retryDispatch')
            ->willReturnCallback(function () use ($after) {
                if ($after !== null) {
                    $this->hopEnvios = new DataObject($after);
                }
                return false;
            });
    }

    /**
     * Resumen "con error" del lote para un pedido con este motivo.
     *
     * @param string $reason
     * @return string[]
     */
    private function failedWith(string $reason): array
    {
        return ['1 pedido(s) con error: ' . self::INCREMENT_ID . ' (' . $reason . ')'];
    }

    public function testRepeatedCredentialsRejectionShowsItsReason(): void
    {
        // Mismo texto, mismo código y markFailed no suma intentos: el registro queda idéntico.
        $reason = 'Hop rechazó las credenciales de inicio de sesión (Nombre de usuario y/o contraseña incorrecta).';
        $state = [
            'status_shipment' => 'failed',
            'last_error_code' => DispatchError::CODE_CREDENTIALS,
            'last_error' => $reason,
            'attempts' => 0,
        ];
        $this->hopEnvios = new DataObject($state);
        $this->failureLeaves($state);

        $this->controller->execute();

        $this->assertSame($this->failedWith($reason), $this->errors);
    }

    public function testFailureWithANewReasonShowsIt(): void
    {
        $reason = 'Hubo un error al enviar su pedido a Hop: El campo client.id number es obligatorio.';
        $this->failureLeaves([
            'status_shipment' => 'failed',
            'last_error_code' => DispatchError::CODE_CLIENT_ID,
            'last_error' => $reason,
            'attempts' => 1,
        ]);

        $this->controller->execute();

        $this->assertSame($this->failedWith($reason), $this->errors);
    }

    public function testFailureWithoutANewReasonShowsTheGenericText(): void
    {
        // Un fallo anterior que no es de credenciales y un intento que no registró nada: el
        // motivo guardado no explica este intento.
        $this->hopEnvios = new DataObject([
            'status_shipment' => 'failed',
            'last_error_code' => DispatchError::CODE_CLIENT_ID,
            'last_error' => 'Hubo un error al enviar su pedido a Hop: El campo client.id number es obligatorio.',
            'attempts' => 1,
        ]);
        $this->failureLeaves(null);

        $this->controller->execute();

        $this->assertSame($this->failedWith('error al enviar a Hop'), $this->errors);
    }
}
