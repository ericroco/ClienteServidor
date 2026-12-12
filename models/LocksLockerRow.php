<?php

trait LocksLockerRow
{
    private function withLockedLocker(int $lockerId, callable $operation): mixed
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $lock = $this->db->prepare('SELECT id FROM lockers WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $lockerId]);
            $result = $operation();
        } catch (Throwable $error) {
            if ($ownsTransaction) {
                $this->db->rollBack();
            }
            throw $error;
        }

        if ($ownsTransaction) {
            $this->db->commit();
        }

        return $result;
    }
}
