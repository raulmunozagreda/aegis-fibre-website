<?php

declare(strict_types=1);

final class ContactRequest
{
    // Expects data already checked by ContactValidator.
    public function save(array $data, string $language): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO contact_requests (company, name, phone, email, service, message, language, privacy_accepted_at)
             VALUES (:company, :name, :phone, :email, :service, :message, :language, NOW())'
        );
        $statement->execute([
            'company' => $data['company'],
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'service' => $data['service'],
            'message' => $data['message'] !== '' ? $data['message'] : null,
            'language' => $language,
        ]);
    }
}
