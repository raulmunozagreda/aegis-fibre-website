<?php

declare(strict_types=1);

final class QuoteRequest
{
    // Expects data already checked by QuoteValidator.
    public function save(array $data, string $language): void
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO quote_requests (name, phone, email, service, location, message, language, privacy_accepted_at)
             VALUES (:name, :phone, :email, :service, :location, :message, :language, NOW())'
        );
        $statement->execute([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?: null,
            'service' => $data['service'],
            'location' => $data['location'],
            'message' => $data['message'] ?: null,
            'language' => $language,
        ]);
    }
}
