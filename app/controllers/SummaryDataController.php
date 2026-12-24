<?php
// The figures of the summary as JSON. Not an OwnerController: a script cannot follow a redirect to
// the login, it needs to be told with a 401.

declare(strict_types=1);

final class SummaryDataController extends PrivateController
{
    public function send(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!Auth::isLoggedIn(Auth::passwordHash(), time())) {
            http_response_code(401);
            echo json_encode(['error' => 'unauthorised']);
            return;
        }
        echo json_encode(['charts' => Summary::charts()], JSON_THROW_ON_ERROR);
    }
}
