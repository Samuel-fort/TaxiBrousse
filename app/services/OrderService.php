<?php
class OrderService
{
    private $pdo;
    private $repository;

    public function __construct(PDO $pdo, OrderRepository $repository)
    {
        $this->pdo = $pdo;
        $this->repository = $repository;
    }

    public function create($userId, $customerId, $quantities)
    {
        return $this->saveReservation($userId, null, $customerId, $quantities);
    }

    public function update($orderId, $customerId, $quantities)
    {
        return $this->saveReservation(null, $orderId, $customerId, $quantities);
    }

    private function saveReservation($userId, $orderId, $customerId, $quantities)
    {
        $customerId = $this->parsePositiveInteger($customerId);
        $quantitiesResult = $this->normalizeQuantities($quantities);
        $values = array(
            'customer_id' => $customerId === false ? '' : $customerId,
            'quantities' => $quantitiesResult['values']
        );
        $errors = array(
            'customer_id' => '',
            'departures' => $quantitiesResult['error']
        );

        if ($customerId === false) {
            $errors['customer_id'] = 'Sélectionnez un passager.';
        }
        if ($quantitiesResult['error'] !== '' || empty($quantitiesResult['quantities'])) {
            if ($errors['departures'] === '') {
                $errors['departures'] = 'Sélectionnez au moins un départ et indiquez le nombre de places.';
            }
        }
        if ($errors['customer_id'] !== '' || $errors['departures'] !== '') {
            return array('valid' => false, 'values' => $values, 'errors' => $errors);
        }

        $orderId = $orderId === null ? null : $this->parsePositiveInteger($orderId);
        if ($orderId === false) {
            return array(
                'valid' => false,
                'state' => 'not_found',
                'values' => $values,
                'errors' => array('order' => 'Cette réservation est introuvable.')
            );
        }

        $transactionStarted = false;
        try {
            $this->pdo->exec('BEGIN IMMEDIATE');
            $transactionStarted = true;

            if ($orderId !== null) {
                $order = $this->repository->findActiveOrder($orderId);
                if (!$order) {
                    $this->pdo->exec('ROLLBACK');
                    $transactionStarted = false;
                    return array(
                        'valid' => false,
                        'state' => 'not_found',
                        'values' => $values,
                        'errors' => array('order' => 'Cette réservation est introuvable.')
                    );
                }
                if ($order['status'] !== 'confirmed') {
                    $this->pdo->exec('ROLLBACK');
                    $transactionStarted = false;
                    return array(
                        'valid' => false,
                        'state' => 'not_editable',
                        'values' => $values,
                        'errors' => array('order' => 'Seules les réservations confirmées peuvent être modifiées.')
                    );
                }
                if ($this->repository->orderHasPastOrDeletedProducts($orderId)) {
                    $this->pdo->exec('ROLLBACK');
                    $transactionStarted = false;
                    return array(
                        'valid' => false,
                        'state' => 'not_editable',
                        'values' => $values,
                        'errors' => array('order' => 'Cette réservation contient un départ passé ou supprimé et ne peut plus être modifiée.')
                    );
                }
            }

            if (!$this->repository->activeCustomerExists($customerId)) {
                $errors['customer_id'] = 'Ce passager n’est pas disponible.';
            }

            $productIds = array_keys($quantitiesResult['quantities']);
            $products = $this->repository->findProductsForReservation($productIds, $orderId);
            foreach ($quantitiesResult['quantities'] as $productId => $quantity) {
                if (!isset($products[$productId])) {
                    $errors['product_' . $productId] = 'Ce départ n’est plus disponible.';
                    continue;
                }

                $product = $products[$productId];
                if ((int)$product['is_upcoming'] !== 1) {
                    $errors['product_' . $productId] = 'Ce départ est déjà passé.';
                } elseif ((int)$product['seats_remaining'] <= 0) {
                    $errors['product_' . $productId] = 'Ce départ est complet.';
                } elseif ($quantity > (int)$product['seats_remaining']) {
                    $errors['product_' . $productId] = 'Il ne reste que '
                        . (int)$product['seats_remaining'] . ' place(s) pour ce départ.';
                }
            }

            foreach ($errors as $message) {
                if ($message !== '') {
                    $this->pdo->exec('ROLLBACK');
                    $transactionStarted = false;
                    return array('valid' => false, 'values' => $values, 'errors' => $errors);
                }
            }

            if ($orderId === null) {
                $orderId = $this->repository->createOrder($customerId, $userId);
            } else {
                $this->repository->updateOrderCustomer($orderId, $customerId);
                $this->repository->deleteOrderLines($orderId);
            }

            foreach ($quantitiesResult['quantities'] as $productId => $quantity) {
                $this->repository->createOrderLine(
                    $orderId,
                    $productId,
                    $quantity,
                    $products[$productId]['price']
                );
            }

            $this->pdo->exec('COMMIT');
            $transactionStarted = false;

            return array('valid' => true, 'order_id' => $orderId);
        } catch (Throwable $error) {
            if ($transactionStarted) {
                $this->pdo->exec('ROLLBACK');
            }
            throw $error;
        }
    }

    private function normalizeQuantities($quantities)
    {
        if (!is_array($quantities)) {
            return array(
                'quantities' => array(),
                'values' => array(),
                'error' => 'Les départs sélectionnés sont invalides.'
            );
        }

        $normalized = array();
        $values = array();
        foreach ($quantities as $productId => $quantity) {
            $productId = $this->parsePositiveInteger($productId);
            if ($productId === false || !is_scalar($quantity)) {
                return array(
                    'quantities' => $normalized,
                    'values' => $values,
                    'error' => 'Une quantité de départ est invalide.'
                );
            }

            $quantity = trim((string)$quantity);
            $values[$productId] = $quantity;
            if ($quantity === '0' || $quantity === '') {
                continue;
            }

            $quantity = $this->parsePositiveInteger($quantity);
            if ($quantity === false) {
                return array(
                    'quantities' => $normalized,
                    'values' => $values,
                    'error' => 'Chaque quantité doit être un nombre entier supérieur à zéro.'
                );
            }
            $normalized[$productId] = $quantity;
        }

        return array('quantities' => $normalized, 'values' => $values, 'error' => '');
    }

    private function parsePositiveInteger($value)
    {
        if (!is_scalar($value)) {
            return false;
        }

        $value = (string)$value;
        if ($value === '' || !ctype_digit($value)) {
            return false;
        }

        $value = ltrim($value, '0');
        if ($value === '') {
            return false;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        return $integer === false || $integer < 1 ? false : $integer;
    }
}
