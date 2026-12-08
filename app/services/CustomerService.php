<?php
class CustomerService
{
    private $repository;

    public function __construct(CustomerRepository $repository)
    {
        $this->repository = $repository;
    }

    public function validate(array $input, $excludeId = null)
    {
        $values = array(
            'last_name' => trim((string)($input['last_name'] ?? '')),
            'first_name' => trim((string)($input['first_name'] ?? '')),
            'phone' => trim((string)($input['phone'] ?? '')),
            'cin' => trim((string)($input['cin'] ?? ''))
        );
        $errors = array(
            'last_name' => '',
            'first_name' => '',
            'phone' => '',
            'cin' => ''
        );

        if ($values['last_name'] === '') {
            $errors['last_name'] = 'Le nom est obligatoire.';
        }
        if ($values['first_name'] === '') {
            $errors['first_name'] = 'Le prénom est obligatoire.';
        }
        if ($values['phone'] === '') {
            $errors['phone'] = 'Le téléphone est obligatoire.';
        } elseif ($this->repository->phoneExists($values['phone'], $excludeId)) {
            $errors['phone'] = 'Ce numéro de téléphone est déjà utilisé.';
        }
        if ($values['cin'] !== '' && !preg_match('/^[0-9]{12}$/D', $values['cin'])) {
            $errors['cin'] = 'La CIN doit contenir exactement 12 chiffres.';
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
        }

        return $result;
    }
}
