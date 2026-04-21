<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class EmployeeTaskScopeSqlTest extends TestCase
{
    public function testBuildsExpectedSqlFragmentsWithDefaultAliases(): void
    {
        $scope = buildEmployeeTaskScopeSql();

        $this->assertSame(
            'LEFT JOIN taches_assignees ta ON ta.tache_id = t.id',
            $scope['join']
        );
        $this->assertSame('(ta.user_id = ? OR t.createur_id = ?)', $scope['where']);
    }

    public function testBuildsExpectedSqlFragmentsWithCustomAliases(): void
    {
        $scope = buildEmployeeTaskScopeSql('task', 'assign');

        $this->assertSame(
            'LEFT JOIN taches_assignees assign ON assign.tache_id = task.id',
            $scope['join']
        );
        $this->assertSame('(assign.user_id = ? OR task.createur_id = ?)', $scope['where']);
    }

    public function testRejectsInvalidTaskAlias(): void
    {
        $this->expectException(InvalidArgumentException::class);
        buildEmployeeTaskScopeSql('t-invalid');
    }
}
