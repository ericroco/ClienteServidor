<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use AccessRules;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AccessRulesTest extends TestCase
{
    private const ACTIVE_MEMBER = ['id' => 3, 'name' => 'Carlos López', 'status' => 'active'];
    private const TODAY = '2026-12-14';

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::TODAY . ' 18:30:00');
    }

    public function testNormalizeTrimsTheMemberId(): void
    {
        $this->assertSame(['member_id' => '3'], AccessRules::normalize(['member_id' => ' 3 ']));
        $this->assertSame(['member_id' => ''], AccessRules::normalize(['member_id' => ['3']]));
    }

    public function testValidateNeedsAnExistingMember(): void
    {
        $this->assertSame('Elija un miembro', AccessRules::validate(['member_id' => ''], null)['member_id']);
        $this->assertSame('El miembro no existe', AccessRules::validate(['member_id' => '999'], null)['member_id']);
        $this->assertSame([], AccessRules::validate(['member_id' => '3'], self::ACTIVE_MEMBER));
    }

    public function testAnActiveMemberWithAValidMembershipWhoIsOutsideMayEnter(): void
    {
        $this->assertNull(AccessRules::rejectionReason(self::ACTIVE_MEMBER, '2026-12-30', false, $this->today()));
    }

    public function testAMemberWhoIsNotActiveIsRejectedFirst(): void
    {
        foreach (['inactive', 'suspended'] as $status) {
            $member = ['status' => $status] + self::ACTIVE_MEMBER;

            $this->assertSame(
                AccessRules::INACTIVE_MEMBER,
                AccessRules::rejectionReason($member, '2026-12-30', true, $this->today())
            );
        }
    }

    public function testAMemberWithoutAValidMembershipIsRejected(): void
    {
        $this->assertSame(
            AccessRules::NO_MEMBERSHIP,
            AccessRules::rejectionReason(self::ACTIVE_MEMBER, null, false, $this->today())
        );
        $this->assertSame(
            AccessRules::NO_MEMBERSHIP,
            AccessRules::rejectionReason(self::ACTIVE_MEMBER, '2026-12-13', false, $this->today())
        );
    }

    public function testAMemberWhoIsAlreadyInsideIsRejected(): void
    {
        $this->assertSame(
            AccessRules::ALREADY_INSIDE,
            AccessRules::rejectionReason(self::ACTIVE_MEMBER, '2026-12-30', true, $this->today())
        );
    }

    public function testTheMembershipCoversItsLastDayCompletely(): void
    {
        $this->assertTrue(AccessRules::membershipIsValid(self::TODAY, $this->today()));
        $this->assertTrue(AccessRules::membershipIsValid('2027-01-01', $this->today()));
        $this->assertFalse(AccessRules::membershipIsValid('2026-12-13', $this->today()));
        $this->assertFalse(AccessRules::membershipIsValid(null, $this->today()));
        $this->assertFalse(AccessRules::membershipIsValid('no es fecha', $this->today()));
    }

    public function testEveryRejectionReasonHasALabel(): void
    {
        $reasons = [AccessRules::INACTIVE_MEMBER, AccessRules::NO_MEMBERSHIP, AccessRules::ALREADY_INSIDE];

        $this->assertSame($reasons, array_keys(AccessRules::REJECTION_LABELS));
    }

    public function testTheRejectionMessageNamesTheMemberAndTheReason(): void
    {
        $this->assertSame(
            'Entrada rechazada para Carlos López (Sin membresía vigente). Quedó registrada en el historial.',
            AccessRules::rejectionMessage(AccessRules::NO_MEMBERSHIP, 'Carlos López')
        );
    }

    public function testStayLabelCountsMinutesUntilNowOrUntilTheExit(): void
    {
        $now = new DateTimeImmutable('2026-12-14 10:00:00');

        $this->assertSame('40 min', AccessRules::stayLabel('2026-12-14 09:20:00', null, $now));
        $this->assertSame('2 h 05 min', AccessRules::stayLabel('2026-12-14 07:00:00', '2026-12-14 09:05:00', $now));
        $this->assertSame('0 min', AccessRules::stayLabel('2026-12-14 10:30:00', null, $now));
        $this->assertSame('-', AccessRules::stayLabel('no es hora', null, $now));
    }

    public function testDisplayTimeUsesDayMonthYearAndMinutes(): void
    {
        $this->assertSame('14/12/2026 08:05', AccessRules::displayTime('2026-12-14 08:05:00'));
        $this->assertSame('-', AccessRules::displayTime(null));
        $this->assertSame('ayer', AccessRules::displayTime('ayer'));
    }

    public function testTimestampUsesTheDatabaseFormat(): void
    {
        $this->assertSame('2026-12-14 18:30:00', AccessRules::timestamp($this->today()));
    }

    public function testMemberStatusLabelsAreInSpanish(): void
    {
        $this->assertSame('Activo', AccessRules::memberStatusLabel('active'));
        $this->assertSame('Suspendido', AccessRules::memberStatusLabel('suspended'));
        $this->assertSame('otro', AccessRules::memberStatusLabel('otro'));
    }
}
