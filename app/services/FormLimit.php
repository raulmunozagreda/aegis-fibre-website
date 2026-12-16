<?php
// At most five messages an hour from the same connection, so nobody can fill the database.

declare(strict_types=1);

final class FormLimit
{
    private const PER_HOUR = 5;

    public static function allow(string $address): bool
    {
        try {
            $attempts = new FormAttempt();
            $origin = Auth::origin($address);
            $attempts->deleteOld();
            // Written down before counting, so requests sent at the same time see each other
            $id = $attempts->add($origin);
            if ($attempts->countOthers($id, $origin) < self::PER_HOUR) {
                return true;
            }
            $attempts->delete($id); // insisting while blocked does not make the wait longer
            return false;
        } catch (Throwable $error) {
            // Unlike the login, it lets through: losing a customer is worse than some spam
            error_log('Form limit not applied: ' . $error::class . ' ' . $error->getCode());
            return true;
        }
    }
}
