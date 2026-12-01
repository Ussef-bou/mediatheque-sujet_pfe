<?php

namespace App\Service;

trait TransactionalTrait
{
    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    private function executeInTransaction(callable $callback): mixed
    {
        if ($this->entityManager === null) {
            return $callback();
        }

        if ($this->entityManager->getConnection()->isTransactionActive()) {
            $result = $callback();
            $this->entityManager->flush();

            return $result;
        }

        return $this->entityManager->wrapInTransaction(function () use ($callback): mixed {
            $result = $callback();
            $this->entityManager->flush();

            return $result;
        });
    }
}
