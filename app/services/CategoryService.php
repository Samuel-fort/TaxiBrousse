<?php
class CategoryService
{
    private $repository;

    public function __construct(CategoryRepository $repository)
    {
        $this->repository = $repository;
    }

    public function validate(array $input, $excludeId = null)
    {
        $values = array(
            'name' => trim((string)($input['name'] ?? '')),
            'origin' => trim((string)($input['origin'] ?? '')),
            'destination' => trim((string)($input['destination'] ?? ''))
        );
        $errors = array(
            'name' => '',
            'origin' => '',
            'destination' => ''
        );

        if ($values['name'] === '') {
            $errors['name'] = 'Le nom de la ligne est obligatoire.';
        } elseif ($this->repository->nameExists($values['name'], $excludeId)) {
            $errors['name'] = 'Ce nom de ligne est déjà utilisé.';
        }
        if ($values['origin'] === '') {
            $errors['origin'] = 'La ville de départ est obligatoire.';
        }
        if ($values['destination'] === '') {
            $errors['destination'] = 'La ville d’arrivée est obligatoire.';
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
