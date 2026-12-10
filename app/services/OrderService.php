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
        $customerId = $this->parsePositiveInteger($customerId);
        $quantitiesResult = $this->normalizeQuantities($quantities);
        $values = array(
            'customer_id' => $customerId === false ? '' : $customerId,
            'quantities' => $quantitiesResult['quantities']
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

        $transactionStarted = false;
        try {
            $this->pdo->exec('BEGIN IMMEDIATE');
            $transactionStarted = true;

            if (!$this->repository->activeCustomerExists($customerId)) {
                $errors['customer_id'] = 'Ce passager n’est pas disponible.';
                $this->pdo->exec('ROLLBACK');
                $transactionStarted = false;
                return array('valid' => false, 'values' => $values, 'errors' => $errors);
            }

            $products = $this->repository->findProductsForReservation(
                array_keys($quantitiesResult['quantities'])
            );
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

            $orderId = $this->repository->createOrder($customerId, $userId);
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
                'error' => 'Les départs sélectionnés sont invalides.'
            );
        }

        $normalized = array();
        foreach ($quantities as $productId => $quantity) {
            $productId = $this->parsePositiveInteger($productId);
            if ($productId === false || !is_scalar($quantity)) {
                return array(
                    'quantities' => $normalized,
                    'error' => 'Une quantité de départ est invalide.'
                );
            }

            $quantity = trim((string)$quantity);
            if ($quantity === '0' || $quantity === '') {
                continue;
            }

            $quantity = $this->parsePositiveInteger($quantity);
            if ($quantity === false) {
                return array(
                    'quantities' => $normalized,
                    'error' => 'Chaque quantité doit être un nombre entier supérieur à zéro.'
                );
            }
            $normalized[$productId] = $quantity;
        }

        return array('quantities' => $normalized, 'error' => '');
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
