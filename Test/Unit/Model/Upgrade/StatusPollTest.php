<?php
/**
 * Copyright (c) GetDropFlow. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace GetDropFlow\FreeShippingBar\Test\Unit\Model\Upgrade;

use GetDropFlow\FreeShippingBar\Model\Upgrade\ServiceFactory;
use GetDropFlow\FreeShippingBar\Model\Upgrade\StatusPoll;
use GetDropFlow\FreeShippingBar\Model\Upgrade\UpgradeStatus;
use PHPUnit\Framework\TestCase;

/**
 * web/1013: the status poll answers from the status file while an upgrade is in progress.
 */
class StatusPollTest extends TestCase
{
    public function testRunningAndQueuedGetAStaticAnswer(): void
    {
        foreach (['running', 'queued'] as $state) {
            $status = ['state' => $state, 'step' => 5, 'total' => 6, 'label' => 'Compiling', 'to' => '1.2.1'];
            $answer = StatusPoll::inProgress($status);
            $this->assertNotNull($answer, $state);
            $this->assertSame($status, $answer['status']);
            foreach (['current', 'latest', 'newer', 'notes', 'error', 'checked_at', 'blocked_by', 'status'] as $key) {
                $this->assertArrayHasKey($key, $answer, 'the card expects ' . $key);
            }
            $this->assertSame([], $answer['blocked_by']);
        }
    }

    public function testOtherStatesTakeTheNormalPath(): void
    {
        foreach (['idle', 'done', 'failed', 'rolled_back', 'needs_manual'] as $state) {
            $this->assertNull(StatusPoll::inProgress(['state' => $state]), $state);
        }
        $this->assertNull(StatusPoll::inProgress([]));
    }

    public function testDeadRunningUpgradeStillGoesToRecovery(): void
    {
        $this->assertNull(StatusPoll::inProgress(['state' => 'running', 'stale' => true]));
    }

    public function testRealStatusFileDuringUpgrade(): void
    {
        $dir = sys_get_temp_dir() . '/fsb-poll-' . bin2hex(random_bytes(4));
        mkdir($dir);
        $status = new UpgradeStatus($dir . '/status.json');
        $status->write(UpgradeStatus::RUNNING, 5, 6, 'Compiling');
        $answer = StatusPoll::inProgress($status->read());
        $this->assertSame('running', $answer['status']['state']);
        $status->write(UpgradeStatus::ROLLED_BACK, 0, 0, '', 'x');
        $this->assertNull(StatusPoll::inProgress($status->read()));
        exec('rm -rf ' . escapeshellarg($dir));
    }

    /**
     * N3189: 1.1.0's compiled DI metadata passes exactly these 6 arguments. Every argument after them must be
     * optional, otherwise "setup:upgrade --keep-generated" after a 1.1.0 -> 1.2.x swap dies with
     * "ServiceFactory::__construct() 6 passed ... exactly 7 expected".
     */
    public function testServiceFactoryAcceptsTheSixArgumentsOfVersion110(): void
    {
        $ctor = (new \ReflectionClass(ServiceFactory::class))->getConstructor();
        $names = array_map(static function (\ReflectionParameter $p): string {
            return $p->getName();
        }, $ctor->getParameters());
        $this->assertSame(['directories', 'registrar', 'state', 'stores', 'config', 'shell'], array_slice($names, 0, 6));
        $this->assertSame(6, $ctor->getNumberOfRequiredParameters());
    }

    public function testStatusControllerDoesNotBuildTheServiceWhileRunning(): void
    {
        $src = (string) file_get_contents(__DIR__ . '/../../../../Controller/Adminhtml/Upgrade/Status.php');
        $this->assertLessThan(
            strpos($src, 'factory->create()'),
            strpos($src, 'StatusPoll::inProgress'),
            'the static answer must come before the service is built'
        );
    }
}
