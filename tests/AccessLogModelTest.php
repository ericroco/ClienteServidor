<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use AccessLog;
use PDOException;

final class AccessLogModelTest extends DatabaseTestCase
{
    private const MORNING = '2030-01-10 08:00:00';
    private const NOON = '2030-01-10 12:00:00';

    private AccessLog $accessLog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->accessLog = new AccessLog($this->connection);
    }

    private function insertPayment(int $memberId, string $membershipType, string $paymentDate): void
    {
        $statement = $this->connection->prepare(
            'INSERT INTO payments (member_id, membership_type_id, amount, payment_date)
             SELECT :member_id, t.id, t.price, :payment_date FROM membership_types t WHERE t.name = :type_name'
        );
        $statement->execute([
            'member_id' => $memberId,
            'payment_date' => $paymentDate,
            'type_name' => $membershipType,
        ]);
    }

    public function testACheckedInMemberIsInsideUntilTheExit(): void
    {
        $memberId = $this->insertMember('dentro.acceso@prueba.test');

        $visitId = $this->accessLog->checkIn($memberId, self::MORNING);

        $this->assertTrue($this->accessLog->isInside($memberId));
        $this->assertContains($visitId, array_column($this->accessLog->inside(), 'id'));

        $this->assertTrue($this->accessLog->checkOut($visitId, self::NOON));
        $this->assertFalse($this->accessLog->isInside($memberId));
        $this->assertNotContains($visitId, array_column($this->accessLog->inside(), 'id'));
    }

    public function testInsideShowsTheMemberAndTheEntryTime(): void
    {
        $memberId = $this->insertMember('hora.acceso@prueba.test');
        $visitId = $this->accessLog->checkIn($memberId, self::MORNING);

        $visits = array_column($this->accessLog->inside(), null, 'id');

        $this->assertSame('Miembro de prueba', $visits[$visitId]['member_name']);
        $this->assertSame(self::MORNING, $visits[$visitId]['checked_in_at']);
    }

    public function testTheDatabaseRejectsASecondOpenVisit(): void
    {
        $memberId = $this->insertMember('doble.acceso@prueba.test');
        $this->accessLog->checkIn($memberId, self::MORNING);

        $this->expectException(PDOException::class);
        $this->accessLog->checkIn($memberId, self::NOON);
    }

    public function testAClosedVisitCannotBeClosedAgain(): void
    {
        $visitId = $this->accessLog->checkIn($this->insertMember('cerrada.acceso@prueba.test'), self::MORNING);
        $this->accessLog->checkOut($visitId, self::NOON);

        $this->assertFalse($this->accessLog->checkOut($visitId, '2030-01-10 13:00:00'));
        $this->assertFalse($this->accessLog->checkOut(999999, self::NOON));
    }

    public function testAnExitBeforeTheEntryIsSavedWithTheEntryTime(): void
    {
        $memberId = $this->insertMember('reloj.acceso@prueba.test');
        $visitId = $this->accessLog->checkIn($memberId, self::NOON);

        $this->accessLog->checkOut($visitId, self::MORNING);

        $visits = array_column($this->accessLog->recentVisits(500), null, 'id');
        $this->assertSame(self::NOON, $visits[$visitId]['checked_out_at']);
    }

    public function testAMemberWithoutPaymentsHasNoMembership(): void
    {
        $memberId = $this->insertMember('sinpago.acceso@prueba.test');

        $this->assertNull($this->accessLog->membershipValidUntil($memberId, '2030-01-10'));
    }

    public function testAPaymentCoversItsDurationIncludingTheFirstDay(): void
    {
        $memberId = $this->insertMember('mensual.acceso@prueba.test');
        $this->insertPayment($memberId, 'Mensual', '2030-01-01');

        $this->assertSame('2030-01-30', $this->accessLog->membershipValidUntil($memberId, '2030-01-10'));
    }

    public function testTheLatestCoverageWinsAndFuturePaymentsDoNotCount(): void
    {
        $memberId = $this->insertMember('varios.acceso@prueba.test');
        $this->insertPayment($memberId, 'Trimestral', '2029-12-01');
        $this->insertPayment($memberId, 'Mensual', '2030-01-05');
        $this->insertPayment($memberId, 'Anual', '2030-02-01');

        $this->assertSame('2030-02-28', $this->accessLog->membershipValidUntil($memberId, '2030-01-10'));
    }

    public function testARejectionIsRecordedWithItsReason(): void
    {
        $memberId = $this->insertMember('rechazo.acceso@prueba.test');

        $rejectionId = $this->accessLog->recordRejection($memberId, 'no_membership', self::MORNING);

        $rejections = array_column($this->accessLog->recentRejections(500), null, 'id');
        $this->assertSame('no_membership', $rejections[$rejectionId]['reason']);
        $this->assertSame('Miembro de prueba', $rejections[$rejectionId]['member_name']);
        $this->assertSame(self::MORNING, $rejections[$rejectionId]['attempted_at']);
    }

    public function testTheDatabaseRejectsAnUnknownReason(): void
    {
        $memberId = $this->insertMember('motivo.acceso@prueba.test');

        $this->expectException(PDOException::class);
        $this->accessLog->recordRejection($memberId, 'porque si', self::MORNING);
    }

    public function testRecentVisitsComeNewestFirstAndAreLimited(): void
    {
        $older = $this->accessLog->checkIn($this->insertMember('antigua.acceso@prueba.test'), '2040-01-01 08:00:00');
        $newer = $this->accessLog->checkIn($this->insertMember('nueva.acceso@prueba.test'), '2040-01-01 09:00:00');

        $this->assertSame([$newer, $older], array_column($this->accessLog->recentVisits(2), 'id'));
    }
}
