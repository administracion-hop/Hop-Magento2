<?php
namespace Hop\Envios\Controller\Adminhtml\Order;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\RedirectFactory;
use Hop\Envios\Logger\LoggerInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Hop\Envios\Helper\ShippingMethod;
use Hop\Envios\Model\DispatchError;
use Hop\Envios\Model\HopEnviosRepository;

class Send extends \Magento\Backend\App\Action
{
    /**
     * @var RedirectFactory
     */
    protected $resultRedirectFactory;

    /**
     * @var LoggerInterface
     */
    protected $logger;

    /**
     * @var OrderRepositoryInterface
     */
    protected $orderRepository;

    /**
     * @var ShippingMethod
     */
    protected $shippingMethodHelper;

    /**
     * @var HopEnviosRepository
     */
    protected $hopEnviosRepository;

    /**
     * Constructor
     */
    public function __construct(
        Context $context,
        RedirectFactory $resultRedirectFactory,
        LoggerInterface $logger,
        OrderRepositoryInterface $orderRepository,
        ShippingMethod $shippingMethodHelper,
        HopEnviosRepository $hopEnviosRepository
    ) {
        parent::__construct($context);
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->logger = $logger;
        $this->orderRepository = $orderRepository;
        $this->shippingMethodHelper = $shippingMethodHelper;
        $this->hopEnviosRepository = $hopEnviosRepository;
    }

    /**
     * Execute custom action
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        try {
            $orderId = (int)$this->getRequest()->getParam('order_id');

            if (!$orderId) {
                $this->messageManager->addErrorMessage(__('Error: ID de orden requerido.'));
                return $this->redirectBack(null);
            }


            $order = $this->loadOrder($orderId);
            if (!$order || !$order->getId()) {
                $this->messageManager->addErrorMessage(__('Error: Orden no encontrada.'));
                return $this->redirectBack(null);
            }


            // Con envíos parciales el despacho lo hace el observer al completar el último envío
            // (es el único que conoce los bultos); acá no hay nada que reintentar todavía.
            if ($order->hasShipments() && $order->canShip()) {
                $this->messageManager->addErrorMessage(
                    __('El pedido tiene productos sin enviar en Magento. Terminá de crear los envíos: al completar el último se despacha a Hop.')
                );
                return $this->redirectBack($orderId);
            }

            // "Parcial" o "Ya existe en Hop": el envío ya existe en Hop y reintentar no manda nada.
            // El botón no se ofrece en ese estado, pero se llega con la página abierta desde antes.
            // Mismo criterio que la acción masiva (MassDispatch::skipReason).
            $notRetryable = $this->notRetryableReason($orderId);
            if ($notRetryable !== null) {
                $this->messageManager->addErrorMessage(
                    __('Error al enviar la orden a Hop: %1', $notRetryable)
                );
                return $this->redirectBack($orderId);
            }

            // Los avisos que ya estaban se apartan y se devuelven al final, para separar los que
            // deja este intento (como hace la acción masiva).
            $previousMessages = $this->messageManager->getMessages(true)->getItems();
            try {
                $this->dispatchAndReport($order, $orderId);
            } finally {
                $attemptMessages = $this->messageManager->getMessages(true)->getItems();
                $this->messageManager->addMessages(array_merge($previousMessages, $attemptMessages));
            }
            return $this->redirectBack($orderId);
        } catch (\Exception $e) {
            $this->logger->error('Error al enviar a Hop', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'order_id' => $orderId ?? null
            ]);

            $this->messageManager->addErrorMessage(
                __('Error al enviar a Hop: %1', $e->getMessage())
            );
        }

        return $this->redirectBack(null);
    }

    /**
     * Despacha el pedido y deja el aviso que explica el resultado.
     *
     * Se llama con los avisos anteriores apartados, así que los que hay al terminar son los que
     * dejó este intento (Webservice informa cada fallo con su propio aviso, a veces técnico, como
     * un error de conexión). Si el intento registró un fallo en el pedido, ese motivo es el que
     * explica lo que pasó, el mismo que muestra el bloque Hop del pedido: se muestra solo ese y se
     * descartan los avisos del intento. Si no registró nada, el motivo guardado es de un fallo
     * anterior y no explica este: quedan los avisos del intento y el mensaje genérico.
     *
     * @param \Magento\Sales\Model\Order $order
     * @param int $orderId
     * @return void
     */
    private function dispatchAndReport($order, $orderId)
    {
        $before = $this->dispatchState($orderId);
        if ($this->shippingMethodHelper->retryDispatch($order)) {
            $this->messageManager->addSuccessMessage(__('Orden enviada a Hop correctamente.'));
            return;
        }

        $after = $this->dispatchState($orderId);
        if ($after !== null && $after !== $before && $after['status'] === 'failed' && $after['error'] !== '') {
            $this->messageManager->getMessages(true);
            $this->messageManager->addErrorMessage(__('Error al enviar la orden a Hop: %1', $after['error']));
            return;
        }

        $this->messageManager->addErrorMessage(__('Error al enviar la orden a Hop'));
    }

    /**
     * Motivo por el que el pedido no se puede reintentar, o null si se puede.
     *
     * Multibulto con bultos rechazados ("Parcial") o referencia ya en uso ("Ya existe en Hop"):
     * el envío ya existe en Hop. Se muestra el motivo guardado en el pedido; si no hay, el mismo
     * texto que usa la acción masiva.
     *
     * @param int $orderId
     * @return string|null
     */
    private function notRetryableReason($orderId)
    {
        $hopEnvios = $this->hopEnviosRepository->getByOrderId((int)$orderId);
        if (!$hopEnvios
            || $hopEnvios->getStatusShipment() !== 'failed'
            || DispatchError::isRetryable($hopEnvios->getLastErrorCode())
        ) {
            return null;
        }
        if ((string)$hopEnvios->getLastError() !== '') {
            return (string)$hopEnvios->getLastError();
        }
        return $hopEnvios->getLastErrorCode() === DispatchError::CODE_REFERENCE_IN_USE
            ? (string)__('ya existe en Hop un envío con su referencia')
            : (string)__('ya creado en Hop con bultos rechazados');
    }

    /**
     * Estado del despacho, leído de la base.
     *
     * Lo escribe markFailed() durante el intento: se compara antes y después para saber si el
     * motivo guardado es de este intento.
     *
     * @param int $orderId
     * @return array|null [status, error, code, attempts]
     */
    private function dispatchState($orderId)
    {
        $hopEnvios = $this->hopEnviosRepository->getByOrderId((int)$orderId);
        if (!$hopEnvios) {
            return null;
        }
        return [
            'status' => (string)$hopEnvios->getStatusShipment(),
            'error' => (string)$hopEnvios->getLastError(),
            'code' => (string)$hopEnvios->getLastErrorCode(),
            'attempts' => (int)$hopEnvios->getAttempts(),
        ];
    }

    /**
     * Load order by ID
     *
     * @param int $orderId
     * @return \Magento\Sales\Model\Order|null
     */
    private function loadOrder($orderId)
    {
        try {
            return $this->orderRepository->get($orderId);
        } catch (\Exception $e) {
            $this->logger->error('Error loading order: ' . $e->getMessage());
            return null;
        }
    }


    /**
     * Redirect back to the referring page
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    private function redirectBack($orderId)
    {
        $resultRedirect = $this->resultRedirectFactory->create();

        if ($orderId) {
            $orderUrl = $this->_backendUrl->getUrl('sales/order/view', ['order_id' => $orderId]);
            return $resultRedirect->setUrl($orderUrl);
        }

        // Fallback: redirigir al dashboard de órdenes
        return $resultRedirect->setPath('sales/order/index');
    }
}
