<?php
// Turns a message of the form into a job, with a new client or one that exists.

declare(strict_types=1);

final class ConvertMessage
{
    // Expects data already checked. $clientId null makes a client from $client. Everything is
    // saved together, or nothing is. Returns [number of the job, true if it was made now], or
    // null if the message is no longer there.
    public static function run(int $messageId, ?int $clientId, array $client, array $job): ?array
    {
        return Database::transaction(function () use ($messageId, $clientId, $client, $job): ?array {
            // Locked until the end: a second click waits here, and then finds the job made
            if (!(new ContactRequest())->lock($messageId)) {
                return null;
            }
            $jobs = new Job();
            $existing = $jobs->idFromMessage($messageId);
            if ($existing !== null) {
                return [$existing, false];
            }
            $job['client_id'] = (string) ($clientId ?? (new Client())->create($client));
            return [$jobs->create($job, $messageId), true];
        });
    }
}
