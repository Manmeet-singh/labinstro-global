<?php
declare(strict_types=1);

// Retry only opening the connection, never a query or a write.
function catalogue_connect(callable $connect): bool
{
    for ($attempt = 0; ; $attempt++) {
        try {
            $connect();
            return true;
        } catch (PDOException $error) {
            if ((int)($error->errorInfo[1] ?? $error->getCode()) !== 1040) {
                throw $error;
            }
            if ($attempt >= 2) {
                return false;
            }
            usleep(random_int(80000, 160000) * ($attempt + 1));
        }
    }
}
