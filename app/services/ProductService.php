<?php
class ProductService
{
    private $repository;

    public function __construct(ProductRepository $repository)
    {
        $this->repository = $repository;
    }

    public function validate(array $input, $excludeId = null)
    {
        $values = array(
            'category_id' => trim((string)($input['category_id'] ?? '')),
            'departure_at' => trim((string)($input['departure_at'] ?? '')),
            'price' => trim((string)($input['price'] ?? '')),
            'seats' => trim((string)($input['seats'] ?? ''))
        );
        $errors = array(
            'category_id' => '',
            'departure_at' => '',
            'price' => '',
            'seats' => ''
        );

        if ($values['category_id'] === '' || !ctype_digit($values['category_id'])
            || (int)$values['category_id'] < 1
            || !$this->repository->categoryExists($values['category_id'])) {
            $errors['category_id'] = 'Sélectionnez une ligne disponible.';
        } else {
            $values['category_id'] = (int)$values['category_id'];
        }

        $departure = DateTime::createFromFormat('!Y-m-d\TH:i', $values['departure_at']);
        if (!$departure || $departure->format('Y-m-d\TH:i') !== $values['departure_at']) {
            $errors['departure_at'] = 'Indiquez une date et une heure de départ valides.';
        } else {
            $values['departure_at'] = $departure->format('Y-m-d H:i:s');
        }

        $price = $this->parseInteger($values['price']);
        if ($price === false || $price < 0) {
            $errors['price'] = 'Le prix doit être un nombre entier positif ou nul en ariary.';
        } else {
            $values['price'] = $price;
        }

        $seats = $this->parseInteger($values['seats']);
        if ($seats === false || $seats < 1) {
            $errors['seats'] = 'Le nombre de places doit être un entier supérieur à zéro.';
        } else {
            $reservedSeats = $excludeId === null
                ? 0
                : $this->repository->confirmedReservedSeats($excludeId);
            if ($seats < $reservedSeats) {
                $errors['seats'] = 'Le nombre de places ne peut pas être inférieur aux places déjà réservées ('
                    . $reservedSeats . ').';
            } else {
                $values['seats'] = $seats;
            }
        }

        $valid = true;
        foreach ($errors as $message) {
            if ($message !== '') {
                $valid = false;
                break;
            }
        }

        return array('valid' => $valid, 'values' => $values, 'errors' => $errors);
    }

    public function create(array $input)
    {
        $result = $this->validate($input);
        if ($result['valid']) {
            $result['id'] = $this->repository->create($result['values']);
        }

        return $result;
    }

    public function update($id, array $input)
    {
        $result = $this->validate($input, $id);
        if ($result['valid']) {
            $result['updated'] = $this->repository->update($id, $result['values']);
            if (!$result['updated']) {
                $reservedSeats = $this->repository->confirmedReservedSeats($id);
                if ($result['values']['seats'] < $reservedSeats) {
                    $result['valid'] = false;
                    $result['errors']['seats'] = 'Le nombre de places ne peut pas être inférieur aux places déjà réservées ('
                        . $reservedSeats . ').';
                }
            }
        }

        return $result;
    }

    private function parseInteger($value)
    {
        if ($value === '' || !ctype_digit($value)) {
            return false;
        }

        $normalized = ltrim($value, '0');
        $normalized = $normalized === '' ? '0' : $normalized;
        $parsed = filter_var($normalized, FILTER_VALIDATE_INT);

        return $parsed === false ? false : $parsed;
    }
}
