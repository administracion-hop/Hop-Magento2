<?php

namespace Hop\Envios\Test\Unit\Controller\Adminhtml\Order;

use Hop\Envios\Controller\Adminhtml\Order\Send;
use Hop\Envios\Helper\ShippingMethod;
use Hop\Envios\Logger\LoggerInterface;
use Hop\Envios\Model\DispatchError;
use Hop\Envios\Model\HopEnviosRepository;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\UrlInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\DataObject;
use Magento\Framework\Message\Collection;
use Magento\Framework\Message\Error;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\Framework\Message\Notice;
use Magento\Framework\Message\Success;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Botón "Enviar a HOP" del pedido: el mensaje tiene que explicar lo que pasó, igual que la acción
 * masiva "Despachar a Hop". Si el intento registró un fallo en el pedido, se muestra solo ese
 * motivo (el mismo del bloque Hop), sin los avisos técnicos que deja el servicio de Hop. Un pedido
 * "Parcial" o "Ya existe en Hop" no se vuelve a mandar.
 */
class SendTest extends TestCase
{
    private const ORDER_ID = 30;

    /** @var Collection avisos pendientes de mostrar, como los guarda la sesión */
    private $messages;

    /** @var DataObject|null registro del despacho (hop_envios); null = el pedido no tiene */
    private $hopEnvios;

    /** @var ShippingMethod|MockObject */
    private $shippingMethod;

    /** @var Send */
    private $controller;

    protected function setUp(): void
    {
        $this->messages = new Collection();
        $this->hopEnvios = null;

        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnMap([['order_id', null, (string)self::ORDER_ID]]);

        $backendUrl = $this->createMock(UrlInterface::class);
        $backendUrl->method('getUrl')->willReturn('https://tienda.test/backend/sales/order/view/order_id/30/');

        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($request);
        $context->method('getMessageManager')->willReturn($this->messageManager());
        $context->method('getBackendUrl')->willReturn($backendUrl);

        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setUrl')->willReturnSelf();
        $redirect->method('setPath')->willReturnSelf();
        $redirectFactory = $this->createMock(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);

        $order = $this->getMockBuilder(Order::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getId', 'hasShipments', 'canShip'])
            ->getMock();
        $order->method('getId')->willReturn(self::ORDER_ID);
        $order->method('hasShipments')->willReturn(true);
        $order->method('canShip')->willReturn(false);
        $orderRepository = $this->createMock(OrderRepositoryInterface::class);
        $orderRepository->method('get')->willReturn($order);

        $hopEnviosRepository = $this->createMock(HopEnviosRepository::class);
        $hopEnviosRepository->method('getByOrderId')->willReturnCallback(fn () => $this->hopEnvios);

        $this->shippingMethod = $this->createMock(ShippingMethod::class);

        $this->controller = new Send(
            $context,
            $redirectFactory,
            $this->createMock(LoggerInterface::class),
            $orderRepository,
            $this->shippingMethod,
            $hopEnviosRepository
        );
    }

    /**
     * Gestor de avisos sobre una colección real: getMessages(true) devuelve los pendientes y los
     * vacía, como el de Magento.
     *
     * @return ManagerInterface|MockObject
     */
    private function messageManager()
    {
        $manager = $this->createMock(ManagerInterface::class);
        $manager->method('getMessages')->willReturnCallback(function ($clear = false) {
            if (!$clear) {
                return $this->messages;
            }
            $pending = clone $this->messages;
            $this->messages->clear();
            return $pending;
        });
        $manager->method('addErrorMessage')->willReturnCallback(function ($text) use (&$manager) {
            $this->messages->addMessage(new Error((string)$text));
            return $manager;
        });
        $manager->method('addSuccessMessage')->willReturnCallback(function ($text) use (&$manager) {
            $this->messages->addMessage(new Success((string)$text));
            return $manager;
        });
        $manager->method('addMessages')->willReturnCallback(function (array $messages) use (&$manager) {
            foreach ($messages as $message) {
                $this->messages->addMessage($message);
            }
            return $manager;
        });
        return $manager;
    }

    /**
     * Avisos que quedan para mostrar, como [tipo, texto].
     *
     * @return array
     */
    private function shown(): array
    {
        return array_map(
            fn (MessageInterface $message) => [$message->getType(), $message->getText()],
            array_values($this->messages->getItems())
        );
    }

    /**
     * Aviso de error con el motivo, como lo muestra el controlador.
     *
     * @param string $reason
     * @return array [tipo, texto]
     */
    private function reason(string $reason): array
    {
        return [MessageInterface::TYPE_ERROR, 'Error al enviar la orden a Hop: ' . $reason];
    }

    /**
     * El despacho del intento: deja el aviso del servicio de Hop (si hay) y escribe el registro.
     *
     * @param bool $result lo que devuelve retryDispatch
     * @param string|null $webserviceNotice aviso que deja Webservice durante el intento
     * @param array|null $after registro del despacho después del intento (null = no lo cambia)
     * @return void
     */
    private function dispatchWill(bool $result, ?string $webserviceNotice, ?array $after): void
    {
        $this->shippingMethod->expects($this->once())->method('retryDispatch')
            ->willReturnCallback(function () use ($result, $webserviceNotice, $after) {
                if ($webserviceNotice !== null) {
                    $this->messages->addMessage(new Error($webserviceNotice));
                }
                if ($after !== null) {
                    $this->hopEnvios = new DataObject($after);
                }
                return $result;
            });
    }

    public function testFailedSearchShowsOnlyTheRecordedReason(): void
    {
        $this->hopEnvios = new DataObject([
            'status_shipment' => 'failed',
            'last_error_code' => DispatchError::CODE_UNCONFIRMED_DISPATCH,
            'last_error' => DispatchError::unconfirmedDispatchMessage(),
            'attempts' => 0,
        ]);
        $this->dispatchWill(false, 'Se produjo un error: Failed to connect to sandbox-api port 443', [
            'status_shipment' => 'failed',
            'last_error_code' => DispatchError::CODE_UNCONFIRMED_DISPATCH,
            'last_error' => DispatchError::existingSearchFailedMessage(),
            'attempts' => 1,
        ]);

        $this->controller->execute();

        $this->assertSame(
            [$this->reason(DispatchError::existingSearchFailedMessage())],
            $this->shown()
        );
    }

    public function testRepeatedFailureWithTheSameReasonStillShowsIt(): void
    {
        // Mismo motivo que el intento anterior: el intento cuenta igual (suma un intento).
        $state = [
            'status_shipment' => 'failed',
            'last_error_code' => DispatchError::CODE_UNCONFIRMED_DISPATCH,
            'last_error' => DispatchError::existingSearchFailedMessage(),
            'attempts' => 1,
        ];
        $this->hopEnvios = new DataObject($state);
        $this->dispatchWill(false, 'Se produjo un error: Failed to connect', array_merge($state, ['attempts' => 2]));

        $this->controller->execute();

        $this->assertSame(
            [$this->reason(DispatchError::existingSearchFailedMessage())],
            $this->shown()
        );
    }

    public function testHopRejectionShowsASingleMessageWithTheReason(): void
    {
        $reason = 'Hubo un error al enviar su pedido a Hop: El campo client.id number es obligatorio.';
        $this->dispatchWill(false, $reason, [
            'status_shipment' => 'failed',
            'last_error_code' => DispatchError::CODE_CLIENT_ID,
            'last_error' => $reason,
            'attempts' => 1,
        ]);

        $this->controller->execute();

        $this->assertSame([$this->reason($reason)], $this->shown());
    }

    public function testFailureWithoutANewReasonKeepsTodaysMessages(): void
    {
        // Rechazo de credenciales repetido: no suma intentos y el motivo no cambia, así que el
        // guardado no distingue este intento del anterior.
        $this->hopEnvios = new DataObject([
            'status_shipment' => 'failed',
            'last_error_code' => DispatchError::CODE_CREDENTIALS,
            'last_error' => 'Hubo un error al enviar su pedido a Hop: Authorization fail',
            'attempts' => 0,
        ]);
        $this->dispatchWill(false, 'Hubo un error al enviar su pedido a Hop: Authorization fail', null);

        $this->controller->execute();

        $this->assertSame(
            [
                [MessageInterface::TYPE_ERROR, 'Hubo un error al enviar su pedido a Hop: Authorization fail'],
                [MessageInterface::TYPE_ERROR, 'Error al enviar la orden a Hop'],
            ],
            $this->shown()
        );
    }

    /**
     * @return array
     */
    public function notRetryableProvider(): array
    {
        return [
            'Parcial' => [
                DispatchError::CODE_MULTIBULTO_PARTIAL,
                'Ya creado en Hop con bultos rechazados: 1 de 2 bultos rechazados por Hop.',
                'Ya creado en Hop con bultos rechazados: 1 de 2 bultos rechazados por Hop.',
            ],
            'Ya existe en Hop' => [
                DispatchError::CODE_REFERENCE_IN_USE,
                'Hop ya tiene un envío con la referencia de este pedido, pero no corresponde al pedido.',
                'Hop ya tiene un envío con la referencia de este pedido, pero no corresponde al pedido.',
            ],
            'Parcial sin motivo guardado' => [
                DispatchError::CODE_MULTIBULTO_PARTIAL,
                '',
                'ya creado en Hop con bultos rechazados',
            ],
            'Ya existe en Hop sin motivo guardado' => [
                DispatchError::CODE_REFERENCE_IN_USE,
                '',
                'ya existe en Hop un envío con su referencia',
            ],
        ];
    }

    /**
     * @dataProvider notRetryableProvider
     */
    public function testNotRetryableOrderIsNotSentAgain(string $code, string $stored, string $expected): void
    {
        $this->hopEnvios = new DataObject([
            'status_shipment' => 'failed',
            'last_error_code' => $code,
            'last_error' => $stored,
            'attempts' => 0,
        ]);
        $this->shippingMethod->expects($this->never())->method('retryDispatch');

        $this->controller->execute();

        $this->assertSame([$this->reason($expected)], $this->shown());
    }

    public function testSuccess(): void
    {
        $this->dispatchWill(true, null, [
            'status_shipment' => 'completed',
            'last_error_code' => null,
            'last_error' => null,
            'attempts' => 0,
        ]);

        $this->controller->execute();

        $this->assertSame([[MessageInterface::TYPE_SUCCESS, 'Orden enviada a Hop correctamente.']], $this->shown());
    }

    public function testMessagesThatWereAlreadyPendingAreKept(): void
    {
        $this->messages->addMessage(new Notice('Aviso anterior'));
        $this->dispatchWill(false, 'Se produjo un error: Failed to connect', [
            'status_shipment' => 'failed',
            'last_error_code' => DispatchError::CODE_UNCONFIRMED_DISPATCH,
            'last_error' => DispatchError::existingSearchFailedMessage(),
            'attempts' => 1,
        ]);

        $this->controller->execute();

        $this->assertSame(
            [
                [MessageInterface::TYPE_NOTICE, 'Aviso anterior'],
                $this->reason(DispatchError::existingSearchFailedMessage()),
            ],
            $this->shown()
        );
    }

    public function testExceptionKeepsPendingMessagesAndReportsTheError(): void
    {
        $this->messages->addMessage(new Notice('Aviso anterior'));
        $this->shippingMethod->method('retryDispatch')->willThrowException(new \RuntimeException('falla interna'));

        $this->controller->execute();

        $this->assertSame(
            [
                [MessageInterface::TYPE_NOTICE, 'Aviso anterior'],
                [MessageInterface::TYPE_ERROR, 'Error al enviar a Hop: falla interna'],
            ],
            $this->shown()
        );
    }
}
